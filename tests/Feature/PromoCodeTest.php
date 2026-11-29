<?php

use App\Models\Booking;
use App\Models\PromoCode;
use App\Models\Room;
use App\Models\User;
use App\Support\PromoPricing;
use App\Support\PropertyTime;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

function promoRoom(string $suffix = ''): Room
{
    return Room::create([
        'name' => 'Promo room '.$suffix.uniqid(),
        'slug' => 'promo-room-'.$suffix.uniqid(),
        'room_type' => 'Fan room',
        'description' => 'Promo test room.',
        'beds' => 1,
        'guests' => 2,
        'price_per_night' => 450,
        'rate_label' => 'per 22-hour stay',
        'rental_hours' => 22,
        'is_active' => true,
    ]);
}

test('promo editor groups setup into clear steps and summarizes each offer room scope', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $firstRoom = promoRoom('first');
    $secondRoom = promoRoom('second');
    $promo = PromoCode::create([
        'code' => 'CAROLATEST',
        'name' => 'Carolina test offer',
        'discount_type' => 'percentage',
        'discount_value' => 10,
        'is_active' => true,
    ]);
    $promo->rooms()->sync([$firstRoom->id, $secondRoom->id]);

    $this->actingAsStaff($admin)
        ->get(route('admin.promos'))
        ->assertOk()
        ->assertSee('Offer details')
        ->assertSee('Discount rules')
        ->assertSee('Schedule &amp; usage', false)
        ->assertSee('Select the rooms where this offer can be used.')
        ->assertSee('View eligible rooms')
        ->assertSee($firstRoom->name)
        ->assertSee($secondRoom->name);
});

test('monthly promo sets a selected room thirty-day stay to six thousand pesos', function () {
    $room = promoRoom('eligible');
    $promo = PromoCode::create([
        'code' => 'TESTMONTH6000',
        'name' => 'One month for ₱6,000',
        'discount_type' => 'fixed_total',
        'discount_value' => 6000,
        'minimum_hours' => 720,
        'maximum_hours' => 720,
        'is_active' => true,
    ]);
    $promo->rooms()->attach($room);

    $quote = PromoPricing::quote('testmonth6000', $room, 720, 13500);

    expect($quote['total'])->toBe(6000.0)
        ->and($quote['discount'])->toBe(7500.0)
        ->and($quote['promo']->is($promo))->toBeTrue();
});

test('monthly promo rejects shorter stays and rooms outside the offer', function () {
    $eligibleRoom = promoRoom('eligible');
    $otherRoom = promoRoom('other');
    $promo = PromoCode::create([
        'code' => 'LIMITEDMONTH',
        'name' => 'Limited monthly offer',
        'discount_type' => 'fixed_total',
        'discount_value' => 6000,
        'minimum_hours' => 720,
        'maximum_hours' => 720,
        'is_active' => true,
    ]);
    $promo->rooms()->attach($eligibleRoom);

    expect(fn () => PromoPricing::quote('LIMITEDMONTH', $eligibleRoom, 168, 3150))->toThrow(ValidationException::class)
        ->and(fn () => PromoPricing::quote('LIMITEDMONTH', $otherRoom, 720, 13500))->toThrow(ValidationException::class);
});

test('percentage promo reduces the stay total by ten percent', function () {
    $room = promoRoom('percentage');
    $promo = PromoCode::create([
        'code' => 'CAROLINA-TEST',
        'name' => 'Carolina 10% Off',
        'discount_type' => 'percentage',
        'discount_value' => 10,
        'is_active' => true,
    ]);
    $promo->rooms()->attach($room);

    $quote = PromoPricing::quote('carolina-test', $room, 22, 450);

    expect($quote['discount'])->toBe(45.0)
        ->and($quote['total'])->toBe(405.0);
});

test('front desk staff can preview and redeem the same promo for a walk-in', function () {
    $this->travelTo(Carbon::parse('2026-11-29 04:00:00', 'UTC'));
    $staff = User::factory()->create(['staff_role' => 'front_desk']);
    $room = promoRoom('walk-in');
    $promo = PromoCode::create([
        'code' => 'WALKIN10',
        'name' => '10% off',
        'discount_type' => 'percentage',
        'discount_value' => 10,
        'usage_limit' => 1,
        'is_active' => true,
    ]);
    $promo->rooms()->attach($room);
    $stay = [
        'room_id' => $room->id,
        'booking_type' => 'hourly',
        'hours' => 3,
        'cooling_type' => 'aircon',
        'guests' => 2,
        'check_in' => PropertyTime::today(),
        'check_in_time' => '15:00',
        'promo_code' => 'walkin10',
    ];
    $formUrl = route('admin.walk-ins.create');
    $quoteUrl = route('rooms.promos.quote', ['room' => $room->slug]);

    $this->actingAsStaff($staff);
    $this->get($formUrl)->assertOk()->assertSee('name="promo_code"', false)->assertSee($quoteUrl);
    $this->postJson($quoteUrl, $stay)->assertOk()->assertJsonPath('total', 315);
    expect($promo->fresh()->times_used)->toBe(0);

    $this->post(route('admin.walk-ins.store'), $stay)->assertRedirect(route('admin.bookings'));
    $this->assertDatabaseHas('bookings', [
        'room_id' => $room->id,
        'status' => 'confirmed',
        'promo_code_id' => $promo->id,
        'promo_code' => 'WALKIN10',
        'original_amount' => 350,
        'discount_amount' => 35,
        'total_amount' => 315,
    ]);
    expect($promo->fresh()->times_used)->toBe(1);

    $nextStay = array_replace($stay, ['check_in_time' => '21:00']);
    $this->from($formUrl)->post(route('admin.walk-ins.store'), $nextStay)
        ->assertRedirect($formUrl)->assertSessionHasErrors('promo_code');
    expect(Booking::where('room_id', $room->id)->count())->toBe(1)
        ->and($promo->fresh()->times_used)->toBe(1);

    unset($nextStay['promo_code']);
    $this->post(route('admin.walk-ins.store'), $nextStay)->assertRedirect(route('admin.bookings'));
    $this->assertDatabaseHas('bookings', [
        'room_id' => $room->id,
        'promo_code_id' => null,
        'original_amount' => 350,
        'discount_amount' => 0,
        'total_amount' => 350,
    ]);
});

test('walk-in date follows the property day and rejects future dates', function () {
    $staff = User::factory()->create(['staff_role' => 'front_desk']);
    $room = promoRoom('today-only');
    $this->actingAsStaff($staff);

    foreach (['2026-11-29', '2026-11-30'] as $date) {
        $this->travelTo(Carbon::parse($date.' 04:00:00', 'UTC'));
        $this->get(route('admin.walk-ins.create'))
            ->assertOk()
            ->assertSee('name="check_in" id="walkin-check-in" value="'.$date.'"', false)
            ->assertDontSee('id="walkin-calendar"', false);
    }

    $stay = [
        'room_id' => $room->id,
        'booking_type' => 'hourly',
        'hours' => 3,
        'cooling_type' => 'aircon',
        'guests' => 2,
        'check_in' => '2026-12-01',
        'check_in_time' => '15:00',
    ];
    $this->post(route('admin.walk-ins.store'), $stay)->assertSessionHasErrors('check_in');
    expect(Booking::where('room_id', $room->id)->count())->toBe(0);

    $stay['check_in'] = PropertyTime::today();
    $this->post(route('admin.walk-ins.store'), $stay)->assertRedirect(route('admin.bookings'));
    expect(Booking::where('room_id', $room->id)->first()->check_in->toDateString())->toBe('2026-11-30');
});
