<?php

use App\Models\ActivityLog;
use App\Models\User;

test('inspection issues reach the staff bell without requiring replenishment', function () {
    $room = \App\Models\Room::create(['name'=>'Room 8', 'slug'=>'flag-test', 'room_type'=>'Fan',
        'beds'=>1, 'guests'=>2, 'description'=>'Test', 'price_per_night'=>450, 'is_active'=>true]);
    $this->actingAsStaff(User::factory()->create(['is_admin'=>true]));
    foreach (['ok', 'broken'] as $status) {
        $this->post(url("/admin/rooms/{$room->id}/checklist/condition"), [
            'checks' => ['door_lock'=>$status],
        ])->assertRedirect()->assertSessionHasNoErrors();
    }
    $this->getJson(route('admin.notifications.preview'))->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.label', 'Room 8 · Room Inspection Flagged');
    $this->get(route('admin.notifications'))->assertSee('view=checklists')->assertSee('room_id='.$room->id);
});

test('work alerts follow the room and window without duplicate or closed reminders', function () {
    $room = \App\Models\Room::create(['name'=>'Room 12', 'slug'=>'alert-test', 'room_type'=>'Fan',
        'beds'=>1, 'guests'=>2, 'description'=>'Test', 'price_per_night'=>450, 'is_active'=>true]);
    $now = \App\Support\PropertyTime::now();
    $orders = DB::table('room_work_orders');
    $job = $orders->insertGetId(['kind'=>'repair', 'room_id'=>$room->id, 'notes'=>'Repair',
        'starts_at'=>$now->copy()->subMinute(), 'ends_at'=>$now->copy()->addMinutes(10), 'status'=>'pending']);
    $run = fn () => app(\App\Services\WorkQueueAlerts::class)->sync();
    $run();
    $run();
    $this->actingAsStaff(User::factory()->create(['staff_role'=>'repair']));
    $url = route('admin.notifications.recent', ['after'=>0]);
    $this->getJson($url)->assertJsonCount(1, 'events')->assertJsonPath('events.0.room', 'Room 12');
    $orders->where('id',$job)->update(['status'=>'in_progress']);
    $this->travel(11)->minutes();
    $run();
    $run();
    $this->getJson($url)->assertJsonCount(2, 'events')->assertJsonPath('unread', 2);
    $this->get(route('admin.notifications'))->assertSee('Room 12')->assertSee('queue_room='.$room->id);
    $orders->update(['status'=>'complete']);
    $run();
    $this->assertDatabaseCount('activity_logs', 2);
    $this->actingAsStaff(User::factory()->create(['staff_role'=>'viewer']))->getJson($url)->assertJsonCount(0,'events');
});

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

test('rescheduled work reaches operations staff but not viewers', function () {
    $log = ActivityLog::create(['event' => 'work_order_rescheduled', 'description' => 'Moved work']);
    $url = route('admin.notifications.recent', ['after' => 0]);
    $this->actingAsStaff(User::factory()->create(['staff_role' => 'housekeeping']))
        ->getJson($url)->assertOk()->assertJsonPath('events.0.id', $log->id);
    $this->actingAsStaff(User::factory()->create(['staff_role' => 'viewer']))
        ->getJson($url)->assertOk()->assertJsonCount(0, 'events');
});

test('view-only staff cannot read restricted work notifications', function () {
    $viewer = User::factory()->create(['staff_role' => 'viewer']);
    $event = ActivityLog::create(['event' => 'work_order_updated', 'description' => 'Work started']);

    $this->actingAsStaff($viewer)->get(route('admin.notifications'))->assertOk()
        ->assertSee('No notifications yet.')->assertDontSee('Work Order Updated');
    $this->post(route('admin.notifications.read', $event->id))->assertNotFound();
});
