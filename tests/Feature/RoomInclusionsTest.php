<?php

use App\Models\Room;
use App\Models\User;

test('admin room inclusion checklist saves guest listing without changing room capacity', function () {
    $room = Room::create(['name' => 'Checklist room', 'slug' => 'checklist-room', 'room_type' => 'Standard', 'description' => 'Test room', 'price_per_night' => 350, 'amenities' => ['TV'], 'guests' => 2, 'beds' => 1, 'is_active' => true]);
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAsStaff($admin)->patch(route('admin.rooms.inclusions', $room), ['inclusions' => ['Electric fan', 'Towel']])->assertRedirect();
    $room->refresh();
    expect($room->amenities)->toBe(['Electric fan', 'Towel']);
    expect((bool) $room->listing_checklist_set)->toBeTrue();
    expect($room->guests)->toBe(2);
    $this->patch(route('admin.rooms.inclusions', $room), [])->assertRedirect();
    expect($room->fresh()->amenities)->toBe([]);
});
