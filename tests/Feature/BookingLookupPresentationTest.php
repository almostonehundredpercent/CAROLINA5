<?php

use App\Models\Booking;
use App\Models\Room;
use Database\Seeders\RoomSeeder;

test('clean lookup preserves the POST form, CSRF field and prefilled reference', function () {
    $this->get(route('bookings.lookup', ['reference' => 'CAR-EXAMPLE1']))
        ->assertOk()
        ->assertSee('method="POST" action="'.route('bookings.lookup.submit').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('placeholder="CAR-XXXXXXXX" value="CAR-EXAMPLE1"', false)
        ->assertDontSee('id="lookup-error"', false)
        ->assertDontSee('aria-describedby="lookup-error"', false);
});

test('lookup accessibility marks only the field tied to the existing error', function () {
    $this->from(route('bookings.lookup'))->post(route('bookings.lookup.submit'), [
        'email' => 'lookup@example.test', 'reference' => 'CAR-NOMATCH1',
    ])->assertRedirect(route('bookings.lookup'))->assertSessionHasErrors('reference');
    $this->get(route('bookings.lookup'))
        ->assertOk()
        ->assertSee('id="lookup-error" role="alert"', false)
        ->assertSee('No booking matches that email and reference code.')
        ->assertSee('aria-invalid="true" aria-describedby="lookup-error"', false)
        ->assertSee('type="email" name="email" required>', false);
});

test('a matching lookup still redirects to the existing guest booking result', function () {
    $this->seed(RoomSeeder::class);
    $booking = Booking::create([
        'room_id' => Room::firstOrFail()->id,
        'guest_name' => 'Lookup Test', 'guest_email' => 'lookup@example.test',
        'guest_phone' => '09000000000', 'check_in' => '2026-12-20', 'check_out' => '2026-12-21',
        'nights' => 1, 'guests' => 1, 'total_amount' => 450, 'status' => 'confirmed',
        'payment_status' => 'paid', 'payment_method' => 'cash',
    ]);
    $this->post(route('bookings.lookup.submit'), [
        'email' => $booking->guest_email, 'reference' => $booking->reference,
    ])->assertRedirect(route('bookings.lookup.show', $booking));
    $this->get(route('bookings.lookup.show', $booking))->assertOk()->assertSee($booking->reference);
});

test('a generic lookup error marks both fields without duplicating the message', function () {
    $errors = (new Illuminate\Support\ViewErrorBag)->put(
        'default', new Illuminate\Support\MessageBag(['notice' => ['Please try again.']])
    );
    $response = $this->withSession(['errors' => $errors])->get(route('bookings.lookup'))->assertOk();
    expect(substr_count($response->getContent(), 'aria-describedby="lookup-error"'))->toBe(2)
        ->and(substr_count($response->getContent(), 'id="lookup-error"'))->toBe(1);
});
