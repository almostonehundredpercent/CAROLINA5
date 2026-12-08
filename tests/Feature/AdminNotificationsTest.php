<?php

use App\Models\ActivityLog;
use App\Models\User;

test('admin notifications appear in the staff sidebar and are read independently', function () {
    $first = User::factory()->create(['is_admin' => true]);
    $second = User::factory()->create(['is_admin' => true]);
    $guest = User::factory()->create();
    $event = ActivityLog::create(['event' => 'work_order_updated', 'description' => 'Work started']);

    $this->actingAsStaff($first)->get(route('admin.notifications'))
        ->assertOk()->assertSee('Notifications')->assertSee('Work Order Updated')->assertSee('1 unread');
    $this->post(route('admin.notifications.read', $event->id))->assertRedirect();
    $this->get(route('admin.notifications'))->assertOk()->assertDontSee('1 unread');

    $this->actingAsStaff($second)->get(route('admin.notifications'))->assertOk()->assertSee('1 unread');
    $this->actingAs($guest)->get(route('admin.notifications'))->assertForbidden();
});

test('view-only staff cannot read restricted work notifications', function () {
    $viewer = User::factory()->create(['staff_role' => 'viewer']);
    $event = ActivityLog::create(['event' => 'work_order_updated', 'description' => 'Work started']);

    $this->actingAsStaff($viewer)->get(route('admin.notifications'))->assertOk()
        ->assertSee('No notifications yet.')->assertDontSee('Work Order Updated');
    $this->post(route('admin.notifications.read', $event->id))->assertNotFound();
});
