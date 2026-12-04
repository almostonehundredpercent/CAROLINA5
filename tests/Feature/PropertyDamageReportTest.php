<?php

use App\Models\Room;
use App\Models\User;
use App\Support\PropertyTime;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

test('staff can file a room damage report, filter it and update its status', function () {
    $staff = User::factory()->create(['is_admin' => true]);
    $this->actingAsStaff($staff);
    $room = Room::create([
        'name' => 'Damage Test Room', 'slug' => 'damage-test-room', 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450,
        'is_active' => true, 'amenities' => ['Electric Fan'],
    ]);
    $url = route('admin.room-operations.damage');
    $this->get($url)->assertOk()->assertSee('No damage reports yet.')->assertSee('Electric Fan');

    $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jB/oAAAAASUVORK5CYII=');
    $this->from($url)->post(route('admin.room-operations.damage.store'), [
        'room_id' => $room->id, 'reported_on' => PropertyTime::today(), 'item' => 'Electric Fan',
        'damage_type' => 'destroyed', 'description' => 'Casing damaged', 'action_required' => 'replacement',
        'estimated_cost' => '1500.00', 'photo' => UploadedFile::fake()->createWithContent('damage.png', $image),
    ])->assertRedirect($url)->assertSessionHasNoErrors();
    $report = DB::table('property_damage_reports')->first();
    expect($report->reported_by)->toEqual($staff->id);

    $this->get(route('admin.room-operations.damage', ['status' => 'pending', 'q' => 'electric']))
        ->assertOk()->assertSee('Completely Destroyed')->assertSee('Pending (1)');
    $this->get(route('admin.room-operations.damage', ['q' => 'unmatched']))
        ->assertOk()->assertSee('No matching reports.');
    $photo = route('admin.room-operations.damage.photo', $report->id);
    $this->get($photo)->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent($image);

    foreach (['pending' => 'Pending', 'repair' => 'For Repair', 'repaired' => 'Repaired', 'replaced' => 'Replaced', 'unresolved' => 'Unresolved'] as $status => $label) {
        $this->from($url)->patch(route('admin.room-operations.damage.update', $report->id), ['status' => $status])
            ->assertRedirect($url)->assertSessionHasNoErrors();
        $this->get(route('admin.room-operations.damage', ['status' => $status]))
            ->assertOk()->assertSee($label.' (1)')->assertSee('is-'.$status, false);
    }
    $this->app['auth']->logout();
    $this->flushSession();
    $this->get($photo)->assertRedirect();
});
