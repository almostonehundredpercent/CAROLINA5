<?php

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('an organization admin can create a staff account that can sign in', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAsStaff($admin)->get(route('admin.staff'))->assertOk()
        ->assertSee('Staff accounts')->assertSee('Create a staff account');

    $password = 'New team password 41';
    $this->post(route('admin.staff.store'), [
        'name' => 'Front Desk Member',
        'email' => 'TEAM@example.test',
        'staff_role' => 'front_desk',
        'password' => $password,
        'password_confirmation' => $password,
        'is_admin' => true,
    ])->assertRedirect(route('admin.staff'))->assertSessionHasNoErrors();

    $staff = User::where('email', 'team@example.test')->firstOrFail();
    expect($staff->staff_role)->toBe('front_desk')
        ->and($staff->isAdmin())->toBeFalse()
        ->and($staff->password)->not->toBe($password)
        ->and(Hash::check($password, $staff->password))->toBeTrue();
    $this->assertAuthenticatedAs($admin);
    $this->assertDatabaseHas('activity_logs', [
        'event' => 'staff_account_created',
        'user_id' => $admin->id,
        'subject_id' => $staff->id,
        'subject_type' => User::class,
    ]);
    expect(ActivityLog::where('event', 'staff_account_created')->firstOrFail()->after_values)
        ->toBe(['staff_role' => 'front_desk']);

    $this->post(route('logout'));
    $this->post(route('login.submit'), [
        'email' => $staff->email,
        'password' => $password,
    ])->assertRedirect(route('admin.frontdesk'));
    $this->assertAuthenticatedAs($staff);
});

test('creating staff is restricted to organization admins and requires a unique email and staff role', function () {
    $existing = User::factory()->create(['email' => 'existing@example.test']);
    $payload = [
        'name' => 'Another Member',
        'email' => 'new@example.test',
        'staff_role' => 'housekeeping',
        'password' => 'New team password 41',
        'password_confirmation' => 'New team password 41',
    ];
    $this->actingAsStaff(User::factory()->create(['staff_role' => 'front_desk']))
        ->get(route('admin.staff'))->assertForbidden();
    $this->post(route('admin.staff.store'), $payload)->assertForbidden();

    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $this->post(route('admin.staff.store'), array_replace($payload, ['email' => strtoupper($existing->email)]))
        ->assertSessionHasErrors('email');
    foreach (['organization_admin', 'guest', 'viewer', 'repair'] as $role) {
        $this->post(route('admin.staff.store'), array_replace($payload, ['staff_role' => $role]))
            ->assertSessionHasErrors('staff_role');
    }

    $this->assertDatabaseMissing('users', ['email' => $payload['email']]);
    expect($existing->fresh()->hasStaffAccess())->toBeFalse();
});

test('only organization admins can queue password reset links for active staff', function () {
    \Illuminate\Support\Facades\Notification::fake();
    $admin = User::factory()->create(['is_admin' => true]);
    $cleaner = User::factory()->create(['staff_role' => 'housekeeping']);
    $guest = User::factory()->create(['staff_role' => 'guest']);
    $url = route('admin.staff.password-reset', $cleaner);

    $this->actingAsStaff($cleaner)->post($url)->assertForbidden();
    $this->actingAsStaff($admin)->post(route('admin.staff.password-reset', $guest))->assertForbidden();
    $this->post(route('admin.staff.password-reset', $admin))->assertForbidden();
    \Illuminate\Support\Facades\Notification::assertNothingSent();

    $this->get(route('admin.staff'))->assertOk()->assertSee($url, false);
    $this->post($url)->assertRedirect()->assertSessionHasNoErrors();
    \Illuminate\Support\Facades\Notification::assertSentToTimes($cleaner, \App\Notifications\QueuedResetPassword::class, 1);
    expect($cleaner->fresh()->password)->toBe($cleaner->password);
});

test('the staff page shows employees and limits role changes to employee roles', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $cleaner = User::factory()->create(['staff_role' => 'housekeeping']);
    $guest = User::factory()->create(['staff_role' => 'guest']);
    $viewer = User::factory()->create(['staff_role' => 'viewer']);

    $this->actingAsStaff($admin)->get(route('admin.staff'))->assertOk()
        ->assertSee($cleaner->email)
        ->assertSee('>Cleaner<', false)
        ->assertDontSee('value="repair"', false)
        ->assertDontSee($guest->email)
        ->assertDontSee($viewer->email)
        ->assertDontSee('value="guest"', false)
        ->assertDontSee('value="viewer"', false);

    foreach (['guest', 'viewer'] as $role) {
        $this->patch(route('admin.staff.role', $cleaner), ['staff_role' => $role])
            ->assertSessionHasErrors('staff_role');
    }

    $this->patch(route('admin.staff.role', $guest), ['staff_role' => 'repair'])->assertForbidden();
    $this->patch(route('admin.staff.role', $cleaner), ['staff_role' => 'repair'])
        ->assertSessionHasErrors('staff_role');

    $this->actingAsStaff($cleaner->fresh())->get(route('admin.room-operations'))->assertOk();
    $this->get(route('admin.bookings'))->assertForbidden();
    $this->get(route('admin.staff'))->assertForbidden();
});
