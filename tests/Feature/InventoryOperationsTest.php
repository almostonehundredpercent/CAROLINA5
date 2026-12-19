<?php

use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\User;
use App\Support\PropertyTime;
use Illuminate\Support\Facades\DB;

test('staff can archive expired pending work without marking it completed', function () {
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $room = Room::create(['name' => 'Archive test room', 'slug' => 'archive-test-room', 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450, 'is_active' => true]);
    $clock = PropertyTime::now();
    $block = RoomBlock::create(['room_id' => $room->id, 'status' => 'cleaning',
        'starts_at' => $clock->copy()->subHours(3), 'ends_at' => $clock->copy()->subHour()]);
    $data = ['room_id' => $room->id, 'kind' => 'cleaning', 'status' => 'pending', 'notes' => 'Room cleaning', 'created_at' => now()];
    $expired = DB::table('room_work_orders')->insertGetId($data + [
        'room_block_id' => $block->id, 'starts_at' => $block->starts_at, 'ends_at' => $block->ends_at,
    ]);
    $future = DB::table('room_work_orders')->insertGetId($data + [
        'starts_at' => $clock->copy()->addHour(), 'ends_at' => $clock->copy()->addHours(2),
    ]);

    $this->get(route('admin.room-operations'))->assertOk()
        ->assertSee('Archive work order '.$expired)->assertDontSee('Archive work order '.$future);
    $this->patch(route('admin.room-operations.archive', $future))->assertConflict();
    $this->patch(route('admin.room-operations.archive', $expired))
        ->assertRedirect(route('admin.room-operations').'#work-table-archived');
    $this->assertDatabaseHas('room_work_orders', ['id' => $expired, 'status' => 'pending', 'completed_at' => null]);
    expect(DB::table('room_work_orders')->where('id', $expired)->value('archived_at'))->not->toBeNull();
    expect($block->fresh()->completed_at)->toBeNull();
    $this->patch(route('admin.room-operations.update', $expired), ['status' => 'in_progress'])->assertConflict();

    $queues = $this->get(route('admin.room-operations'))->assertOk()->viewData('jobsByStatus');
    expect($queues['pending']['jobs']->pluck('id')->all())->toBe([$future])
        ->and($queues['archived']['jobs']->pluck('id')->all())->toBe([$expired]);
});

test('inventory accepts the current Manila date before midnight UTC', function () {
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-13 17:00:00', 'UTC'));
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $item = DB::table('inventory_items')->insertGetId([
        'name' => 'Date test stock', 'category' => 'equipment', 'unit' => 'Piece', 'stock' => 0, 'minimum' => 0,
    ]);
    $url = route('admin.inventory.move', $item);
    $data = ['action' => 'receive', 'amount' => 2];

    $this->post($url, $data + ['movement_date' => '2026-12-14'])->assertSessionHasNoErrors();
    $this->post($url, $data + ['movement_date' => '2026-12-15'])->assertSessionHasErrors('movement_date');
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 2]);
    $this->assertDatabaseHas('inventory_movements', ['inventory_item_id' => $item, 'movement_date' => '2026-12-14']);
});

test('movement history separates manual usage from booking supply returns', function () {
    $staff = User::factory()->create(['is_admin' => true]);
    $this->actingAsStaff($staff);
    $item = DB::table('inventory_items')->insertGetId([
        'name' => 'Movement classification item', 'category' => 'cleaning_consumables', 'stock' => 3, 'minimum' => 0,
    ]);
    $this->post(route('admin.inventory.move', $item), ['action' => 'use', 'amount' => 1])
        ->assertSessionHasNoErrors();
    $reason = 'Stock used outside a booking';
    $bookingReturn = 'Unopened supplies returned after checkout';
    DB::table('inventory_movements')->insert([
        'inventory_item_id' => $item, 'user_id' => $staff->id, 'stock_delta' => 1,
        'reason' => $bookingReturn.' · QA123', 'created_at' => now(),
    ]);
    DB::table('inventory_items')->insert(array_map(fn ($number) => [
        'name' => 'Pagination test '.$number, 'category' => 'amenities', 'stock' => 0, 'minimum' => 0,
    ], range(1, 100)));

    $this->get(route('admin.inventory', ['movement_type' => 'other']))->assertOk()
        ->assertSee($reason)->assertDontSee($bookingReturn)
        ->assertSee(route('admin.inventory', ['movement_type' => 'other', 'page' => 2]));
    $this->get(route('admin.inventory', ['movement_type' => 'booking']))->assertOk()
        ->assertSee($bookingReturn)->assertDontSee($reason);
    $this->get(route('admin.inventory', ['movement_type' => ['other']]))->assertOk()
        ->assertSee($reason)->assertSee($bookingReturn);
});

test('a batch room transfer rolls back if any selected item lacks stock', function () {
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $room = Room::create(['name' => 'Batch Room', 'slug' => 'batch-room', 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450, 'is_active' => true]);
    $stock = ['category' => 'cleaning', 'unit' => 'piece', 'stock' => 3, 'minimum' => 0];
    $first = DB::table('inventory_items')->insertGetId(['name' => 'Batch broom'] + $stock);
    $second = DB::table('inventory_items')->insertGetId(['name' => 'Batch mop'] + $stock);
    $url = route('admin.inventory.move-batch');
    $data = ['room_id' => $room->id, 'item_ids' => [$first, $second]];
    $this->post($url, $data + ['quantities' => [$first => 2, $second => 4]])->assertSessionHasErrors('amount');
    $this->assertDatabaseHas('inventory_items', ['id' => $first, 'stock' => 3]);
    $this->assertDatabaseMissing('room_inventory', ['inventory_item_id' => $first, 'room_id' => $room->id]);
    $this->post($url, $data + ['quantities' => [$first => 2, $second => 1]])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_inventory', ['inventory_item_id' => $first, 'room_id' => $room->id, 'quantity' => 2]);
    $this->assertDatabaseHas('room_inventory', ['inventory_item_id' => $second, 'room_id' => $room->id, 'quantity' => 1]);
});

test('moving amenities to two rooms updates their assigned counts and checklists', function () {
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $rooms = collect([1, 2])->map(fn ($number) => Room::create([
        'name' => 'Amenity transfer '.$number, 'slug' => 'amenity-transfer-'.$number, 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450, 'is_active' => true,
    ]));
    $item = DB::table('inventory_items')->insertGetId([
        'name' => 'Transfer test amenity', 'category' => 'amenities', 'unit' => 'Piece', 'stock' => 5, 'minimum' => 0,
    ]);

    $this->from(route('admin.inventory'))->post(route('admin.inventory.move-batch'), [
        'action' => 'assign', 'item_ids' => [$item], 'room_ids' => $rooms->pluck('id')->all(), 'quantities' => [$item => 2],
    ])->assertRedirect(route('admin.inventory'))->assertSessionHasNoErrors();

    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 1]);
    foreach ($rooms as $room) {
        $this->assertDatabaseHas('room_inventory', [
            'inventory_item_id' => $item, 'room_id' => $room->id, 'quantity' => 2, 'observed' => null,
        ]);
        $this->get(route('admin.rooms.checklist', $room))->assertOk()
            ->assertSee('Transfer test amenity')->assertSee('Expected: 2');
    }
    $this->get(route('admin.rooms'))->assertOk()->assertSee('Amenities assigned: 2');
});

test('closing an unscheduled repair leaves the separate maintenance block intact', function () {
    $staff = User::factory()->create(['is_admin' => true]);
    $room = Room::create(['name' => 'Repair closeout room', 'slug' => 'repair-closeout-room',
        'room_type' => 'Fan room', 'description' => 'Test', 'beds' => 1, 'guests' => 2,
        'price_per_night' => 450, 'is_active' => true]);
    $block = RoomBlock::create([
        'room_id' => $room->id, 'status' => 'maintenance', 'starts_at' => PropertyTime::now()->addHour(),
        'ends_at' => PropertyTime::now()->addHours(3), 'created_by' => $staff->id,
    ]);
    $job = DB::table('room_work_orders')->insertGetId([
        'room_id' => $room->id, 'kind' => 'repair', 'status' => 'in_progress', 'problem' => 'Loose remote battery',
        'notes' => 'Guest report',
    ]);

    $this->actingAsStaff($staff)->post(route('admin.room-operations.closeout', $job), [
        'verified_cause' => 'Loose battery', 'repair_performed' => 'Reseated battery',
        'actual_cost' => 0, 'purchase_source' => 'Business Funds',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseHas('room_work_orders', ['id' => $job, 'status' => 'complete']);
    expect($block->fresh()->completed_at)->toBeNull();
});

test('admin can assign cleaning equipment from the rooms page without changing guest inclusions', function () {
    $room = Room::create(['name' => 'Room 2', 'slug' => 'room-2', 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450,
        'is_active' => true, 'amenities' => ['Free Wi-Fi']]);
    $item = DB::table('inventory_items')->insertGetId(['name' => 'Cleaning mop', 'category' => 'cleaning', 'unit' => 'piece', 'stock' => 3, 'minimum' => 0]);
    $url = route('admin.rooms');
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]))->get($url)
        ->assertOk()->assertSee('Assign cleaning equipment')->assertSeeText('Cleaning mop · 3 in stock')
        ->assertSee('type="checkbox" name="item_ids[]" value="'.$item.'"', false);
    $second = DB::table('inventory_items')->insertGetId(['name' => 'Cleaning broom', 'category' => 'cleaning', 'unit' => 'piece', 'stock' => 1, 'minimum' => 0]);
    $this->from($url)->post(route('admin.rooms.checklist.assign', $room), ['item_ids' => [$item, $second], 'amounts' => [$item => 2, $second => 2]])
        ->assertRedirect($url)->assertSessionHasErrors('amount');
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 3]);
    DB::table('inventory_items')->where('id', $second)->update(['stock' => 3]);
    $this->from($url)->post(route('admin.rooms.checklist.assign', $room), ['item_ids' => [$item, $second], 'amounts' => [$item => 2, $second => 1]])
        ->assertRedirect($url)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 1]);
    $this->assertDatabaseHas('room_inventory', ['room_id' => $room->id, 'inventory_item_id' => $item, 'quantity' => 2]);
    $this->assertDatabaseHas('room_inventory', ['room_id' => $room->id, 'inventory_item_id' => $second, 'quantity' => 1]);
    expect($room->fresh()->amenities)->toBe(['Free Wi-Fi']);
});

test('stockroom shows room assignment details in every category', function () {
    $staff = User::factory()->create(['is_admin' => true]);
    $this->actingAsStaff($staff);
    $room = Room::create(['name' => 'Assignment test room', 'slug' => 'assignment-test-room',
        'room_type' => 'Fan room', 'description' => 'Test', 'beds' => 1, 'guests' => 2,
        'price_per_night' => 350, 'is_active' => true]);
    $ids = [];
    foreach (['amenities', 'equipment', 'furniture', 'cleaning'] as $category) {
        $id = DB::table('inventory_items')->insertGetId(['name' => 'Test '.$category, 'category' => $category,
            'unit' => 'Piece', 'stock' => 5, 'minimum' => 0]);
        DB::table('room_inventory')->insert(['room_id' => $room->id, 'inventory_item_id' => $id, 'quantity' => 3]);
        $ids[] = $id;
    }
    foreach ([
        ['Moved to room', -2, '2026-12-01 01:30:00'],
        ['Opening room count (2)', 0, '2026-12-01 02:30:00'],
        ['Returned to stockroom', 1, '2026-12-01 03:30:00'],
    ] as [$reason, $delta, $time]) {
        DB::table('inventory_movements')->insert(['inventory_item_id' => $ids[0], 'room_id' => $room->id,
            'user_id' => $staff->id, 'reason' => $reason, 'stock_delta' => $delta, 'created_at' => $time]);
    }
    $response = $this->get(route('admin.inventory'))->assertOk()
        ->assertSee('inventory-page-header', false)->assertSee('data-stockroom-search', false)
        ->assertSee('data-stock-action="assign"', false)->assertSee('Fund balances')
        ->assertSee('data-stockroom-table="10"', false)
        ->assertSee('<th scope="col">Reserved</th>', false)
        ->assertDontSee('inventory-movement-preview', false)->assertSee('Recent Stock Movements');
    foreach ($ids as $id) {
        $response->assertSee('data-assignment-details="inventory-assigned-'.$id.'"', false);
    }
    $response->assertSee('</td><td>3</td><td>Dec 1, 2026 · 10:30 AM</td>', false)
        ->assertSee('</td><td>3</td><td>Not recorded</td>', false);
    DB::table('room_inventory')->where('room_id', $room->id)->where('inventory_item_id', $ids[0])
        ->update(['observed' => 2, 'inspected_at' => '2026-12-01 04:00:00']);
    DB::table('room_missing_reports')->insert(['room_id' => $room->id, 'item_name' => 'Test amenities',
        'missing_quantity' => 1, 'created_at' => '2026-12-01 05:00:00']);
    $this->get(route('admin.inventory'))->assertOk()
        ->assertSee('</td><td>2<small>1 missing</small></td>', false);
    DB::table('room_inventory')->where('room_id', $room->id)->where('inventory_item_id', $ids[0])
        ->update(['observed' => 1, 'inspected_at' => '2026-12-01 06:00:00']);
    $this->get(route('admin.inventory'))->assertOk()
        ->assertSee('</td><td>1<small>2 missing</small></td>', false);
    $this->assertDatabaseHas('room_inventory', ['room_id' => $room->id, 'inventory_item_id' => $ids[0], 'quantity' => 3]);
});

test('staff can inspect an unstocked room and see the saved condition history', function () {
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $room = Room::create(['name' => 'Condition test room', 'slug' => 'condition-test-room',
        'room_type' => 'Fan room', 'description' => 'Test', 'beds' => 1, 'guests' => 2,
        'price_per_night' => 450, 'is_active' => true, 'amenities' => ['Electric fan', 'Towel']]);
    $towel = DB::table('inventory_items')->where('name', 'Towel')->value('id');
    DB::table('inventory_items')->where('id', $towel)->update(['stock' => 5]);
    $page = route('admin.room-operations', ['view' => 'checklists', 'room_id' => $room->id]);
    $this->get($page)->assertOk()->assertSee('Room condition checks')->assertSee('Electric fan')
        ->assertSee('No items assigned to this room.')
        ->assertDontSee('Items and quantities')->assertSee('Recent inspection history')->assertDontSee('Supplies to replenish')->assertSee('ops-detail-table', false)
        ->assertSee('name="check_notes[door_lock]"', false)
        ->assertSee('Report Missing Items')->assertSee('No, none found')->assertSee('Yes, report items')
        ->assertSee('Save Report')->assertSee('name="items[0][name]"', false)
        ->assertDontSee('<select name="checks[door_lock]"', false);
    $this->from($page)->post(url("/admin/rooms/{$room->id}/checklist/condition"), [
        'checks' => ['door_lock' => 'broken'], 'check_notes' => ['door_lock' => 'Latch broken'],
        'replenish' => [$towel => 2],
    ])->assertRedirect()->assertSessionHasNoErrors();
    $this->get($page)->assertOk()->assertSee('Latch broken')->assertSee('1 condition issue')
        ->assertSee('Towel <strong>× 2</strong>', false)
        ->assertSee('name="checks[door_lock]" value="broken"', false)
        ->assertDontSee('Missing or broken items')
        ->assertSee('class="missing-log-status">Broken</strong>', false);
    $this->assertDatabaseHas('room_inventory', ['room_id' => $room->id, 'inventory_item_id' => $towel, 'quantity' => 2]);
    $this->assertDatabaseHas('inventory_items', ['id' => $towel, 'stock' => 3]);
    $report = route('admin.rooms.checklist.missing-report', $room);
    $this->get($page)->assertOk()->assertSee('<option value="Towel">Towel</option>', false)
        ->assertDontSee('<option value="Hygiene kit">Hygiene kit</option>', false);
    $this->from($page)->post($report, ['items' => [['name' => 'Hygiene kit', 'quantity' => 1]]])
        ->assertSessionHasErrors('items.0.name');
    $this->from($page)->post($report, ['items' => [['name' => 'Unlisted item', 'quantity' => 1]]])
        ->assertSessionHasErrors('items.0.name');
    $this->from($page)->post($report, [
        'items' => [['name' => 'Towel', 'quantity' => 2]], 'notes' => 'Missing after inspection',
    ])->assertRedirect()->assertSessionHasNoErrors();
    $this->get(route('admin.room-operations', ['view' => 'missing-items', 'room_id' => $room->id]))
        ->assertOk()->assertSee('Missing after inspection');
    $this->assertDatabaseHas('room_missing_reports', ['room_id' => $room->id, 'item_name' => 'Towel', 'missing_quantity' => 2]);
    $missing = DB::table('room_missing_reports')->where('room_id', $room->id)->where('item_name', 'Towel')->first();
    $log = route('admin.room-operations', ['view' => 'missing-items', 'room_id' => $room->id]);
    $this->get($log)->assertOk()->assertSee('Returned / Recovered');
    $this->from($log)->post(route('admin.room-operations.missing-items.resolve'), [
        'source' => 'report', 'room_id' => $room->id, 'record_id' => $missing->id,
        'inspected_at' => $missing->created_at, 'status' => 'recovered', 'resolution_notes' => 'Returned to room',
    ])->assertRedirect($log)->assertSessionHasNoErrors();
    $this->get($log)->assertOk()->assertViewHas('resolvedMissingRecords', 1)->assertSee('Returned to room');
    $this->get($page)->assertOk()->assertSee('Recent missing items')
        ->assertSeeInOrder(['Towel × 2', '>Resolved</strong>'], false);
    $this->from($page)->post($report, ['items' => [['name' => '__other__', 'quantity' => 1]]])
        ->assertSessionHasErrors('items.0.other');
    $hygieneKit = DB::table('inventory_items')->where('name', 'Hygiene kit')->value('id');
    DB::table('room_supply_rules')->insert(['room_id' => $room->id, 'inventory_item_id' => $hygieneKit, 'per_guest' => 1]);
    $this->get($page)->assertOk()->assertSee('<option value="Hygiene kit">Hygiene kit</option>', false);
    $this->from($page)->post($report, ['items' => [
        ['name' => '__other__', 'other' => 'Remote cover', 'quantity' => 1],
        ['name' => 'Hygiene kit', 'quantity' => 1],
        ['name' => '__other__', 'other' => 'Coat hanger', 'quantity' => 2],
    ]])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_missing_reports', ['room_id' => $room->id, 'item_name' => 'Remote cover', 'missing_quantity' => 1]);
    $remote = DB::table('room_missing_reports')->where('room_id', $room->id)->where('item_name', 'Remote cover')->first();
    $this->from($log)->post(route('admin.room-operations.missing-items.resolve'), [
        'source' => 'report', 'room_id' => $room->id, 'record_id' => $remote->id,
        'inspected_at' => $remote->created_at, 'status' => 'lost',
    ])->assertRedirect($log)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('missing_item_resolutions', ['source' => 'report', 'record_id' => $remote->id, 'outcome' => 'lost']);
    $this->get($log)->assertOk()->assertSee('is-lost', false)->assertSee('panel missing-log-lost', false)
        ->assertViewHas('lostMissingRecords', 1)->assertViewHas('resolvedMissingRecords', 1);
    $this->assertDatabaseHas('room_missing_reports', ['room_id' => $room->id, 'item_name' => 'Coat hanger', 'missing_quantity' => 2]);
    $this->assertDatabaseHas('room_missing_reports', ['room_id' => $room->id, 'item_name' => 'Hygiene kit', 'missing_quantity' => 1]);
    $this->assertDatabaseHas('inventory_items', ['id' => $towel, 'stock' => 3]);
});

test('room checklist picker renders each active room and only opens the selected one', function () {
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $rooms = collect(['First checklist room', 'Second checklist room'])->map(fn ($name) => Room::create([
        'name' => $name, 'slug' => str_replace(' ', '-', strtolower($name)), 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450,
        'rate_label' => 'per stay', 'is_active' => true,
    ]));
    [$first, $second] = $rooms->all();
    $url = route('admin.room-operations', ['view' => 'checklists', 'room_id' => $second->id]);
    $item = DB::table('inventory_items')->insertGetId(['name' => 'Checkup test towel', 'category' => 'amenities', 'unit' => 'Piece', 'stock' => 4, 'minimum' => 0]);
    $response = $this->get($url)
        ->assertOk()->assertSee('room-checklist-picker.js');
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//section[@id="room-inspection-'.$first->id.'" and @hidden]')->length)->toBe(1);
    expect($xpath->query('//section[@id="room-inspection-'.$second->id.'" and not(@hidden)]')->length)->toBe(1);
    expect($xpath->query('//a[@aria-controls="room-inspection-'.$second->id.'" and @aria-current="true"]')->length)->toBe(1);
    expect($xpath->query('//button[@aria-controls="room-assign-'.$second->id.'"]')->length)->toBe(1);
    $this->from($url)->post(route('admin.rooms.checklist.assign', $second), ['item_id' => $item, 'amount' => 2])
        ->assertRedirect($url)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 2]);
    $this->assertDatabaseHas('room_inventory', ['room_id' => $second->id, 'inventory_item_id' => $item, 'quantity' => 2]);
    $this->get($url)->assertOk()->assertSee('Checkup test towel <strong>× 2</strong>', false);

    $return = route('admin.rooms.checklist.return', $second);
    $this->get($url)->assertOk()->assertSee($return);
    $this->from($url)->post($return, ['item_id' => $item, 'amount' => 3])
        ->assertRedirect($url)->assertSessionHasErrors('amount');
    $this->from($url)->post($return, ['item_id' => $item, 'amount' => 1])
        ->assertRedirect($url)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 3]);
    $this->assertDatabaseHas('room_inventory', ['room_id' => $second->id, 'inventory_item_id' => $item, 'quantity' => 1]);
    $this->get($url)->assertOk()->assertSee('Checkup test towel <strong>× 1</strong>', false);

    $cleaningItem = DB::table('inventory_items')->insertGetId(['name' => 'Existing room broom', 'category' => 'cleaning', 'unit' => 'Piece', 'stock' => 0, 'minimum' => 0]);
    DB::table('room_inventory')->insert(['room_id' => $second->id, 'inventory_item_id' => $cleaningItem, 'quantity' => 3]);
    $roomsPage = $this->get(route('admin.rooms'))->assertOk();
    expect($roomsPage->viewData('cleaningStockAssignments')->get($second->id)->firstWhere('name', 'Existing room broom')->quantity)->toEqual(3);

    $document = new DOMDocument;
    @$document->loadHTML($this->get($url)->assertOk()->getContent());
    $xpath = new DOMXPath($document);
    expect($xpath->query('//section[@id="room-inspection-'.$second->id.'"]//div[contains(@class,"room-assignment-prompt")]//li[contains(.,"Existing room broom") and contains(.,"× 3")]')->length)->toBe(1)
        ->and($xpath->query('//section[@id="room-inspection-'.$first->id.'"]//div[contains(@class,"room-assignment-prompt")]//li[contains(.,"Existing room broom")]')->length)->toBe(0);
});

test('restock history opens recorded purchase details and preserves missing legacy prices', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAsStaff($admin);
    $this->post(route('admin.inventory.store'), [
        'name' => 'Purchase detail test item', 'category' => 'amenities', 'unit' => 'Piece',
        'stock' => 0, 'minimum' => 0,
    ])->assertRedirect();
    $item = DB::table('inventory_items')->where('name', 'Purchase detail test item')->value('id');

    $delivery = [
        'action' => 'receive', 'item_id' => $item, 'amount' => 2, 'movement_date' => PropertyTime::today(),
        'purchase_source' => 'Business Funds',
        'supplier' => 'Local market', 'receipt_number' => 'RCPT-42',
    ];
    $this->from(route('admin.inventory'))->post(route('admin.inventory.move', $item), $delivery)
        ->assertRedirect(route('admin.inventory'))->assertSessionHasErrors('unit_price')
        ->assertSessionHasInput('item_id', $item);
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 0]);
    $this->get(route('admin.inventory'))->assertOk()->assertSee('id="restock-price-error"', false);

    $this->post(route('admin.inventory.move', $item), $delivery + ['unit_price' => '12.50'])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 2]);
    DB::table('inventory_movements')->insert([
        'inventory_item_id' => $item, 'user_id' => $admin->id, 'stock_delta' => 1,
        'reason' => 'Delivery received', 'created_at' => now(),
    ]);

    $restockPage = $this->get(route('admin.inventory', ['movement_type' => 'restock']))->assertOk()
        ->assertDontSee('View details')
        ->assertSee('₱12.50')
        ->assertSee('₱25.00')
        ->assertSee('Local market')
        ->assertSee('RCPT-42')
        ->assertSee('Not recorded');
    $document = new DOMDocument;
    @$document->loadHTML($restockPage->getContent());
    $xpath = new DOMXPath($document);
    $itemButtons = $xpath->query('//button[@data-restock-details and normalize-space(.)="Purchase detail test item"]');
    expect($itemButtons->length)->toBe(2);
    foreach ($itemButtons as $button) {
        expect($xpath->query('//dialog[@id="'.$button->getAttribute('aria-controls').'"]')->length)->toBe(1);
    }

    $this->get(route('admin.inventory', ['movement_type' => 'opening']))->assertOk()
        ->assertDontSee('View details');
});

test('confirmed bookings reserve supplies, cancellations release them and check-in deducts once', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $guest = User::factory()->create();
    $room = Room::create(['name' => 'Supply room', 'slug' => 'supply-room-test', 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450, 'rate_label' => 'per stay', 'is_active' => true]);
    $item = DB::table('inventory_items')->where('name', 'Hygiene kit')->value('id');
    DB::table('inventory_items')->where('id', $item)->update(['stock' => 5, 'minimum' => 3]);
    $this->actingAsStaff($admin)->post(route('admin.inventory.supply-rules'), [
        'room_id' => $room->id, 'item_id' => $item, 'per_guest' => 1,
    ])->assertRedirect()->assertSessionHasNoErrors();
    $attributes = ['user_id' => $guest->id, 'room_id' => $room->id, 'guest_name' => $guest->name,
        'guest_email' => $guest->email, 'guest_phone' => '09171234567', 'check_in' => today()->toDateString(),
        'check_out' => today()->addDay()->toDateString(), 'guests' => 2, 'nights' => 1,
        'total_amount' => 450, 'status' => 'pending'];
    $booking = \App\Models\Booking::create($attributes);
    $this->assertDatabaseCount('booking_supplies', 0);
    $booking->update(['status' => 'confirmed']);
    $this->assertDatabaseHas('booking_supplies', ['booking_id' => $booking->id, 'quantity' => 2, 'deducted' => null]);
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 5]);
    $this->post(route('admin.inventory.move', $item), ['action' => 'use', 'amount' => 4])->assertSessionHasErrors('amount');
    $booking->update(['status' => 'cancelled']);
    $this->assertDatabaseCount('booking_supplies', 0);
    $next = \App\Models\Booking::create(array_replace($attributes, ['status' => 'confirmed']));
    $next->update(['checked_in_at' => now()]);
    $next->update(['checked_in_at' => now()->addMinute()]);
    $this->assertDatabaseHas('booking_supplies', ['booking_id' => $next->id, 'quantity' => 2, 'deducted' => 2]);
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 3]);
    $this->assertDatabaseCount('inventory_movements', 1);
    expect(DB::table('activity_logs')->where([
        'event' => 'inventory_low_stock', 'subject_type' => 'inventory_item', 'subject_id' => $item,
    ])->count())->toBe(1);
    $return = route('admin.room-operations.supplies.return', [$next, $item]);
    $this->post($return, ['amount' => 1])->assertUnprocessable();
    $this->get(route('admin.room-operations'))->assertOk()->assertDontSee('Checkout supply returns');
    $next->update(['checked_out_at' => now()]);
    $this->get(route('admin.room-operations'))->assertOk()->assertSee('2 eligible to return');
    $this->post($return, ['amount' => 1])->assertSessionHasNoErrors();
    $this->post($return, ['amount' => 2])->assertSessionHasErrors('amount');
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 4]);
    $this->assertDatabaseHas('booking_supplies', ['booking_id' => $next->id, 'returned' => 1]);
    $this->assertDatabaseCount('inventory_movements', 2);
});

test('work queue counts follow the room filter and expired cleaning stays in progress', function () {
    $staff = User::factory()->create(['is_admin' => true]);
    $rooms = collect(['North', 'South'])->map(fn ($name) => Room::create([
        'name' => $name, 'slug' => strtolower($name).'-queue-test', 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450, 'is_active' => true,
    ]));
    foreach ($rooms as $room) {
        DB::table('room_work_orders')->insert(['room_id' => $room->id, 'kind' => 'cleaning', 'status' => 'in_progress',
            'notes' => 'Turnover',
            'starts_at' => \App\Support\PropertyTime::now()->subHours(2),
            'ends_at' => \App\Support\PropertyTime::now()->subHour(),
            'updated_by' => $staff->id, 'created_at' => now(), 'updated_at' => now()]);
    }
    $this->actingAsStaff($staff)->get(route('admin.room-operations', ['queue_room' => $rooms->first()->id]))->assertOk()
        ->assertViewHas('jobsByStatus', fn ($groups) => $groups['in_progress']['jobs']->total() === 1
            && $groups['complete']['jobs']->total() === 0 && $groups['all']['jobs']->total() === 1)
        ->assertSee('Work window ended')->assertSee('End Work');
    $this->assertDatabaseHas('room_work_orders', ['room_id' => $rooms->first()->id, 'status' => 'in_progress']);
});

test('room operations shows side-by-side checkup and work queue cards with the unfinished count', function () {
    $staff = User::factory()->create(['staff_role' => 'housekeeping']);
    $room = Room::create(['name' => 'Work count room', 'slug' => 'work-count-room-test', 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450, 'rate_label' => 'per stay', 'is_active' => true]);
    foreach (['pending', 'in_progress', 'complete'] as $status) {
        DB::table('room_work_orders')->insert(['room_id' => $room->id, 'kind' => 'repair', 'status' => $status,
            'notes' => 'Test '.$status, 'updated_by' => $staff->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    $this->actingAsStaff($staff)->get(route('admin.room-operations'))->assertOk()
        ->assertSee('class="ops-checkup-work-grid"', false)
        ->assertSee('ops-work-queue-summary', false)
        ->assertSee('<strong class="ops-work-queue-value">2</strong>', false)
        ->assertSee('open work orders to do')
        ->assertSee('View work queue');
});

test('room operations keeps its two summary cards side by side at tablet widths', function () {
    $styles = file_get_contents(public_path('css/admin-inventory.css'));

    expect($styles)->toContain('@media (max-width: 640px)')
        ->not->toContain('@media (max-width: 760px)');
});

test('repair and maintenance expenses open in the report details dialog', function () {
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $this->get(route('admin.reports.equipment'))->assertOk()
        ->assertSee('data-equipment-detail-open="repair-expenses"', false)
        ->assertSee('data-equipment-detail-panel="repair-expenses" hidden', false)
        ->assertSee('No repair or maintenance costs recorded in this period.');
});

test('stock moves atomically and inspection issues appear in reports', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $room = Room::create(['name' => 'Inventory test room', 'slug' => 'inventory-test-room', 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450, 'rate_label' => 'per stay', 'is_active' => true]);
    $this->actingAsStaff($admin)->get(route('admin.inventory'))->assertOk();
    $this->post(route('admin.inventory.store'), ['name' => 'Towels', 'category' => 'amenities', 'stock' => 5, 'minimum' => 2])->assertRedirect();
    $item = DB::table('inventory_items')->where('name', 'Towels')->value('id');
    $move = ['action' => 'assign', 'room_id' => $room->id, 'amount' => 3, 'reason' => 'Restock room'];
    $this->post(route('admin.inventory.move', $item), $move)->assertRedirect();
    $this->post(route('admin.inventory.move', $item), $move)->assertSessionHasErrors('amount');
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 2]);
    $this->assertDatabaseHas('room_inventory', ['room_id' => $room->id, 'quantity' => 3, 'observed' => null]);
    $this->get(route('admin.rooms.checklist', $room))->assertOk()->assertSee('Not counted');
    $this->patch(route('admin.rooms.inspect', [$room, $item]), ['observed' => 2, 'broken' => 3])->assertSessionHasErrors('broken');
    $this->patch(route('admin.rooms.inspect', [$room, $item]), ['observed' => 2, 'broken' => 1, 'notes' => 'One stained'])->assertRedirect();
    $this->get(route('admin.reports.equipment'))->assertOk()->assertSee('1 missing')->assertSee('1 broken');
    $this->get(route('rooms.show', $room->slug))->assertOk()
        ->assertSee('Towels · 1')->assertDontSee('One stained');
    $this->post(route('admin.inventory.move', $item), array_replace($move, ['action' => 'return', 'amount' => 1]))->assertRedirect();
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 3]);
    $this->assertDatabaseHas('room_inventory', ['room_id' => $room->id, 'quantity' => 2, 'observed' => null]);
    $this->post(route('admin.inventory.store'), ['name' => 'Spare chairs', 'category' => 'furniture', 'stock' => 1, 'minimum' => 0])->assertRedirect();
    $chairs = DB::table('inventory_items')->where('name', 'Spare chairs')->value('id');
    $this->post(route('admin.inventory.move', $chairs), array_replace($move, ['action' => 'register', 'amount' => 2]))->assertRedirect();
    $this->assertDatabaseHas('inventory_items', ['id' => $chairs, 'stock' => 1]);
    $this->assertDatabaseHas('room_inventory', ['inventory_item_id' => $chairs, 'quantity' => 2]);
});

test('housekeeping schedules work and room blocks without gaining inventory access', function () {
    $staff = User::factory()->create(['staff_role' => 'housekeeping']);
    $room = Room::create(['name' => 'Repair test room', 'slug' => 'repair-test-room', 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450, 'rate_label' => 'per stay', 'is_active' => true]);
    $this->actingAsStaff($staff)->get(route('admin.inventory'))->assertForbidden();
    $this->get(route('admin.room-operations'))->assertOk();
    $jobDate = \App\Support\PropertyTime::now()->addDays(3)->startOfDay();
    $this->post(route('admin.room-operations.store'), ['room_id' => $room->id, 'kind' => 'repair', 'problem' => 'Lamp stopped working', 'priority' => 'normal', 'notes' => 'Replace lamp',
        'starts_at' => $jobDate->toDateString(), 'duration_unit' => 'days', 'duration' => 2])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_blocks', ['room_id' => $room->id, 'starts_at' => $jobDate->toDateTimeString(),
        'ends_at' => $jobDate->copy()->addDays(2)->toDateTimeString()]);
    $job = DB::table('room_work_orders')->where('room_id', $room->id)->value('id');
    $this->patch(route('admin.room-operations.update', $job), ['status' => 'complete'])->assertSessionHasErrors('status');
    $this->assertDatabaseHas('room_work_orders', ['id' => $job, 'status' => 'pending']);
    $this->patch(route('admin.room-operations.update', $job), ['status' => 'in_progress'])->assertRedirect();
    $this->post(route('admin.room-operations.closeout', $job), [
        'verified_cause' => 'Failed lamp', 'repair_performed' => 'Replaced lamp',
        'actual_cost' => 0, 'purchase_source' => 'Business Funds',
    ])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_work_orders', ['id' => $job, 'status' => 'complete']);
    $start = \App\Support\PropertyTime::now()->addDay();
    $this->patch(route('admin.rooms.status', $room), ['operational_status' => 'cleaning',
        'operational_starts_at' => $start->format('Y-m-d H:i:s'), 'operational_until' => $start->copy()->addHour()->format('Y-m-d H:i:s')])->assertRedirect();
    $this->assertDatabaseHas('room_blocks', ['room_id' => $room->id, 'status' => 'cleaning']);
    $this->get(route('admin.room-operations'))->assertOk()->assertDontSee('Cleaning & maintenance blocks');

    $start = $start->copy()->addHours(2)->startOfMinute();
    $payload = ['room_id' => $room->id, 'kind' => 'repair', 'problem' => 'Heater needs servicing', 'priority' => 'normal', 'notes' => 'Service heater', 'block_room' => 1,
        'starts_at' => $start->format('Y-m-d\TH:i'), 'duration_unit' => 'hours', 'duration' => 1.5];
    $this->post(route('admin.room-operations.store'), $payload)->assertRedirect()->assertSessionHasNoErrors();
    $this->get(route('admin.room-operations'))->assertOk()->assertSee($start->format('M j · g:i A'))
        ->assertSee($start->copy()->addMinutes(90)->format('g:i A'))->assertSee('data-work-window', false);
    $this->assertDatabaseHas('room_blocks', ['room_id' => $room->id, 'status' => 'maintenance',
        'ends_at' => $start->copy()->addMinutes(90)->toDateTimeString()]);
    $this->post(route('admin.room-operations.store'), $payload)->assertSessionHasErrors('starts_at');
    $this->assertDatabaseCount('room_work_orders', 2);
});

test('maintenance and repairs cannot overlap an hourly stay but can start at checkout', function () {
    $staff = User::factory()->create(['staff_role' => 'housekeeping']);
    $guest = User::factory()->create();
    $room = Room::create(['name' => 'Hourly room', 'slug' => 'hourly-room-test', 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450, 'rate_label' => 'per stay', 'is_active' => true]);
    $start = \App\Support\PropertyTime::now()->subHour()->startOfMinute();
    $end = $start->copy()->addHours(3);
    \App\Models\Booking::create(['user_id' => $guest->id, 'room_id' => $room->id, 'guest_name' => $guest->name,
        'guest_email' => $guest->email, 'guest_phone' => '09171234567', 'check_in' => $start->toDateString(),
        'check_out' => $end->toDateString(), 'check_in_at' => $start, 'check_out_at' => $end,
        'guests' => 1, 'nights' => 1, 'total_amount' => 450, 'status' => 'confirmed']);
    $this->actingAsStaff($staff);
    $this->get(route('admin.room-operations'))->assertOk()
        ->assertSee('data-busy-windows=', false)
        ->assertSee($end->format('Y-m-d\TH:i:s'));
    $payload = ['room_id' => $room->id, 'kind' => 'maintenance', 'notes' => 'Service room',
        'starts_at' => $end->copy()->subMinutes(30)->format('Y-m-d\TH:i'), 'duration_unit' => 'hours', 'duration' => 1];
    foreach (['maintenance', 'repair'] as $kind) {
        $this->post(route('admin.room-operations.store'), array_replace($payload, ['kind' => $kind, 'problem' => 'Service room equipment', 'priority' => 'normal']))
            ->assertSessionHasErrors('starts_at');
    }
    $this->assertDatabaseCount('room_work_orders', 0);
    $this->assertDatabaseMissing('room_blocks', ['room_id' => $room->id]);
    $this->post(route('admin.room-operations.store'), array_replace($payload, ['starts_at' => $end->format('Y-m-d\TH:i')]))
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_blocks', ['room_id' => $room->id, 'starts_at' => $end->toDateTimeString()]);
});
