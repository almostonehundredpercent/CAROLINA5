<?php

use App\Models\Room;
use App\Models\User;
use App\Support\PropertyTime;
use Illuminate\Support\Facades\DB;

function repairReviewRoom(string $slug = 'repair-review-room'): int
{
    return Room::create([
        'name' => 'Test repair room', 'slug' => $slug, 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 350, 'is_active' => true,
    ])->id;
}

test('repair review uses only completed 30 day records for the same named asset', function () {
    $this->travelTo(now()->setDate(2026, 12, 4)->setTime(3, 0));
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $room = repairReviewRoom();
    $otherRoom = repairReviewRoom('other-repair-review-room');
    $defaults = [
        'room_id' => $room,
        'kind' => 'repair',
        'status' => 'complete',
        'problem' => 'Shower drain leaking',
        'notes' => '',
        'asset_reference' => 'Bathroom drain #1',
        'completed_at' => now()->subDay(),
    ];
    $wanted = DB::table('room_work_orders')->insertGetId($defaults + ['verified_cause' => 'Drain seal worn', 'actual_cost' => 500]);
    DB::table('room_work_orders')->insert($defaults + ['repair_cost' => 0]);
    DB::table('room_work_orders')->insert($defaults);
    DB::table('room_work_orders')->insert(array_replace($defaults, ['problem' => 'Drain slow', 'actual_cost' => 900]));
    foreach ([
        ['asset_reference' => 'Bathroom drain #2'],
        ['asset_reference' => null],
        ['room_id' => $otherRoom],
        ['status' => 'in_progress'],
        ['kind' => 'maintenance'],
        ['completed_at' => now()->subDays(30)->subSecond()],
    ] as $changes) {
        DB::table('room_work_orders')->insert(array_replace($defaults, ['actual_cost' => 10000], $changes));
    }

    $response = $this->postJson('/admin/room-operations/repair-review', [
        'room_id' => $room, 'problem' => 'Shower DRAIN leaking', 'asset_reference' => 'Bathroom   DRAIN #1',
    ])->assertOk()
        ->assertJsonPath('category.key', 'drainage')
        ->assertJsonPath('history.match_basis', 'asset')
        ->assertJsonPath('history.count', 4)
        ->assertJsonPath('history.priced_count', 3)
        ->assertJsonPath('history.comparable_count', 2)
        ->assertJsonPath('history.total', 1400)
        ->assertJsonPath('history.average', 250)
        ->assertJsonStructure(['materials', 'suppliers' => [['name', 'location', 'url', 'type']]]);

    $record = collect($response->json('history.rows'))->firstWhere('id', $wanted);
    expect($record)->toMatchArray([
        'cause' => 'Drain seal worn',
        'completed_at' => '2026-12-03T11:00:00+08:00',
        'cost' => 500,
    ]);
});

test('untagged repair history matches the normalized issue and preserves the unknown cost state', function () {
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $room = repairReviewRoom();
    $defaults = [
        'room_id' => $room,
        'kind' => 'repair',
        'status' => 'complete',
        'problem' => 'Outlet   loose',
        'notes' => '',
        'completed_at' => now()->subDay(),
    ];
    DB::table('room_work_orders')->insert($defaults);
    DB::table('room_work_orders')->insert($defaults + ['asset_reference' => 'Desk outlet', 'actual_cost' => 1000]);
    DB::table('room_work_orders')->insert(array_replace($defaults, ['problem' => 'Outlet hot', 'actual_cost' => 900]));

    $this->postJson('/admin/room-operations/repair-review', ['room_id' => $room, 'problem' => 'OUTLET loose'])
        ->assertOk()
        ->assertJsonPath('category.key', 'electrical')
        ->assertJsonPath('history.match_basis', 'exact_problem')
        ->assertJsonPath('history.count', 1)
        ->assertJsonPath('history.priced_count', 0)
        ->assertJsonPath('history.total', null)
        ->assertJsonPath('history.average', null);

    $this->postJson('/admin/room-operations/repair-review', ['room_id' => $room, 'problem' => 'Needs inspection'])
        ->assertOk()->assertJsonPath('category', null)->assertJsonPath('history.count', 0);
});

test('creating a repair saves the optional asset reference', function () {
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $room = repairReviewRoom();
    $this->post(route('admin.room-operations.store'), [
        'room_id' => $room, 'kind' => 'repair', 'problem' => 'Shower drain leaking', 'priority' => 'normal',
        'asset_reference' => 'Bathroom drain #1', 'duration_unit' => 'hours', 'duration' => 1,
        'starts_at' => PropertyTime::now()->addDays(3)->format('Y-m-d\TH:i'),
    ])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_work_orders', ['room_id' => $room, 'asset_reference' => 'Bathroom drain #1']);
});

test('repair review requires room operations permission and validates its input', function () {
    $room = repairReviewRoom();
    $payload = ['room_id' => $room, 'problem' => 'Shower drain leaking'];
    $url = '/admin/room-operations/repair-review';
    $this->postJson($url, $payload)->assertUnauthorized();
    $this->actingAsStaff(User::factory()->create(['staff_role' => 'viewer']))
        ->postJson($url, $payload)->assertForbidden();
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]))
        ->postJson($url, $payload + ['asset_reference' => str_repeat('x', 121)])->assertUnprocessable()
        ->assertJsonValidationErrors('asset_reference');
});
