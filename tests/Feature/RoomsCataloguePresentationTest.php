<?php

use App\Models\Room;
use Database\Seeders\RoomSeeder;

test('the room catalogue keeps its six-room groups and original detail links with the shared voucher', function () {
    $this->seed(RoomSeeder::class);
    $room = Room::where('name', 'Room 1')->firstOrFail();

    $this->get(route('rooms.index', ['sort' => 'price_asc']))
        ->assertOk()
        ->assertSee('lobby-voucher lobby-voucher--compact', false)
        ->assertSee('id="rooms-page-summary" aria-live="polite"', false)
        ->assertSee('data-room-page="1" aria-label="Rooms 1 to 6"', false)
        ->assertSee('data-room-page="2" aria-label="Rooms 7 to 12"', false)
        ->assertSee('data-room-page="3" aria-label="Rooms 13 to 13"', false)
        ->assertSee('href="'.route('rooms.show', ['room' => $room, 'sort' => 'price_asc']).'"', false)
        ->assertSee('View room details');
});
