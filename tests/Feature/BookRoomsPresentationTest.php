<?php

use Database\Seeders\RoomSeeder;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

test('book search is collapsed only on a fresh visit and keeps the existing controls', function () {
    $this->seed(RoomSeeder::class);

    $this->get(route('booking.start'))->assertOk()
        ->assertSee('class=page-book', false)
        ->assertSee('class="book-search-dock"', false)
        ->assertSee('aria-expanded="false" aria-controls="book-search-panel"', false)
        ->assertSee('class="filter-bar rooms-search" method="GET" action="'.route('booking.start').'"', false)
        ->assertSee('id="rooms-check-in" type="hidden" name="check_in"', false)
        ->assertSee('id="rooms-check-in-time" name="check_in_time" type="hidden"', false);

    $this->get(route('booking.start', ['sort' => 'price_asc']))->assertOk()
        ->assertSee('class="book-search-dock is-open"', false)
        ->assertSee('aria-expanded="true" aria-controls="book-search-panel"', false)
        ->assertSee('id="rooms-sort" type="hidden" name="sort" value="price_asc"', false);

    $this->withSession(['errors' => (new ViewErrorBag)->put('default', new MessageBag(['check_in' => ['Invalid date.']]))])
        ->get(route('booking.start'))->assertOk()->assertSee('class="book-search-dock is-open"', false);
});

test('rooms catalogue does not receive book-only presentation assets or controls', function () {
    $this->seed(RoomSeeder::class);
    $this->get(route('rooms.index'))->assertOk()
        ->assertDontSee('class=page-book', false)
        ->assertDontSee('book-rooms.css', false)
        ->assertDontSee('id="book-search-panel"', false)
        ->assertSee('data-room-page=', false);
});
