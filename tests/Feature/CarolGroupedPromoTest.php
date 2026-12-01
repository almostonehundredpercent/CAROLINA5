<?php

use App\Models\PromoCode;
use App\Models\Room;
use App\Models\User;
use App\Services\OperationalDecisionSupport;

function carolPromoRoom(string $name): Room
{
    return Room::create([
        'name' => $name,
        'slug' => strtolower(str_replace(' ', '-', $name)),
        'room_type' => 'Test room',
        'description' => 'Test room',
        'beds' => 1,
        'guests' => 2,
        'price_per_night' => 1000,
        'is_active' => true,
        'operational_status' => 'available',
    ]);
}

function carolPromoOpportunity(Room $room, $start, $end): array
{
    return ['room' => $room, 'starts_at' => $start, 'ends_at' => $end, 'utilization' => 0, 'available_hours' => 168];
}

test('CAROL groups matching room offers while keeping weekday and weekend eligibility separate', function () {
    $this->travelTo(now()->setDate(2026, 12, 1)->startOfDay());
    $first = carolPromoRoom('Room 1');
    $second = carolPromoRoom('Room 2');
    $third = carolPromoRoom('Room 3');
    $start = now()->setDate(2026, 12, 7);
    $end = now()->setDate(2026, 12, 13);
    $service = app(OperationalDecisionSupport::class);
    $opportunities = collect([
        carolPromoOpportunity($first, $start, $end),
        carolPromoOpportunity($second, $start, $end),
        carolPromoOpportunity($third, $start->copy()->addWeek(), $end->copy()->addWeek()),
    ]);

    expect($service->generatePromoDrafts($opportunities, collect(), 40))->toBe(4)
        ->and($service->generatePromoDrafts($opportunities, collect(), 40))->toBe(0);

    $offers = PromoCode::with('rooms')->whereDate('stay_start_date', '<=', $end)->get()->keyBy('carol_category');

    expect($offers->keys()->sort()->values()->all())->toBe(['weekday', 'weekend'])
        ->and($offers['weekday']->rooms->modelKeys())->toEqualCanonicalizing([$first->id, $second->id])
        ->and($offers['weekend']->rooms->modelKeys())->toEqualCanonicalizing([$first->id, $second->id]);
});

test('staff can edit a shared CAROL draft before approval and removed rooms stay removed', function () {
    $this->travelTo(now()->setDate(2026, 12, 1)->startOfDay());
    $first = carolPromoRoom('Room 1');
    $second = carolPromoRoom('Room 2');
    $admin = User::factory()->create(['is_admin' => true]);
    $start = now()->setDate(2026, 12, 7);
    $end = now()->setDate(2026, 12, 11);
    $opportunities = collect([
        carolPromoOpportunity($first, $start, $end),
        carolPromoOpportunity($second, $start, $end),
    ]);
    $service = app(OperationalDecisionSupport::class);
    $service->generatePromoDrafts($opportunities, collect(), 40);
    $draft = PromoCode::where('carol_generation_key', 'rooms:weekday:2026-12-07:2026-12-11')->sole();

    $changes = [
        'carol_draft_edit' => '1',
        'name' => 'Edited offer',
        'code' => 'ROOM2-15',
        'discount_type' => 'percentage',
        'discount_value' => 15,
        'stay_start_date' => $start->toDateString(),
        'stay_end_date' => $end->toDateString(),
        'stay_day_type' => 'weekday',
        'room_ids' => [$second->id],
    ];
    $this->actingAsStaff($admin)
        ->from(route('admin.decision-support'))
        ->patch(route('admin.promos.update', $draft), $changes)
        ->assertRedirect(route('admin.decision-support'))->assertSessionHasNoErrors();

    $service->generatePromoDrafts($opportunities, collect(), 40);
    $draft->refresh();

    expect($draft->is_active)->toBeFalse()
        ->and($draft->review_status)->toBe('pending')
        ->and($draft->discount_value)->toBe('15.00')
        ->and($draft->rooms()->pluck('rooms.id')->all())->toBe([$second->id]);

    $this->get(route('admin.decision-support'))->assertOk()
        ->assertSeeText('Edit draft')->assertSeeText('15% off')->assertSeeText('Room details');

    $this->postJson(route('admin.decision-support.promo-drafts.review', ['promo' => $draft, 'decision' => 'approve']))->assertOk();
    $this->patchJson(route('admin.promos.update', $draft), [...$changes, 'discount_value' => 25])->assertConflict();

    expect($draft->fresh()->is_active)->toBeTrue()
        ->and($draft->fresh()->discount_value)->toBe('15.00');
});

test('CAROL consolidates matching legacy drafts and preserves drafts staff have changed', function () {
    $this->travelTo(now()->setDate(2026, 12, 1)->startOfDay());
    $start = now()->setDate(2026, 12, 8);
    $end = now()->setDate(2026, 12, 14);
    $rooms = collect(['Room 1', 'Room 2', 'Room 3', 'Room 4'])->map(fn (string $name) => carolPromoRoom($name));
    $legacy = $rooms->map(function (Room $room) use ($start, $end) {
        $draft = PromoCode::create([
            'code' => "CAROL-SE-R{$room->id}-261208-261214",
            'name' => 'CAROL Seasonal offer — '.$room->name,
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'is_active' => false,
            'review_status' => 'pending',
            'carol_generation_key' => "room:{$room->id}:seasonal:2026-12-08:2026-12-14",
            'carol_category' => 'seasonal',
            'stay_start_date' => $start->toDateString(),
            'stay_end_date' => $end->toDateString(),
            'ends_at' => $end->copy()->endOfDay(),
        ]);
        $draft->rooms()->attach($room);

        return $draft;
    });
    $legacy[2]->update(['discount_value' => 20]);
    $rooms[3]->update(['is_active' => false]);

    $service = app(OperationalDecisionSupport::class);
    expect($service->generatePromoDrafts(collect(), collect(), 40))->toBe(1);
    $shared = PromoCode::where('carol_generation_key', 'rooms:seasonal:2026-12-08:2026-12-14')->sole();

    expect($shared->rooms()->pluck('rooms.id')->all())->toEqualCanonicalizing($rooms->take(2)->pluck('id')->all())
        ->and($legacy[0]->fresh()->review_status)->toBe('superseded')
        ->and($legacy[1]->fresh()->review_status)->toBe('superseded')
        ->and($legacy[2]->fresh()->review_status)->toBe('pending')
        ->and($legacy[2]->fresh()->discount_value)->toBe('20.00');

    $shared->carol_draft_edited_at = now();
    $shared->save();
    $rooms[3]->update(['is_active' => true]);
    $service->generatePromoDrafts(collect(), collect(), 40);

    expect($legacy[3]->fresh()->review_status)->toBe('pending')
        ->and($shared->rooms()->pluck('rooms.id')->all())->toEqualCanonicalizing($rooms->take(2)->pluck('id')->all());
});
