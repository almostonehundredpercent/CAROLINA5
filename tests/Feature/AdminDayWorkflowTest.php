<?php

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\User;
use App\Support\PropertyTime;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

test('inline room count moves only the difference and rejects stale counts', function () {
    $room = adminDayRoom('inline-inventory');
    $db = \Illuminate\Support\Facades\DB::connection();
    $item = $db->table('inventory_items')->insertGetId(['name' => 'Test towel', 'category' => 'amenities', 'unit' => 'Piece', 'stock' => 8, 'minimum' => 0]);
    $db->table('room_inventory')->insert(['room_id' => $room->id, 'inventory_item_id' => $item, 'quantity' => 2]);
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $url = route('admin.rooms.checklist.assign', $room);
    $this->postJson($url, ['item_id' => $item, 'previous_quantity' => 2, 'target_quantity' => 5])->assertOk()->assertJsonPath('quantity', 5);
    $this->postJson($url, ['item_id' => $item, 'previous_quantity' => 2, 'target_quantity' => 1])->assertUnprocessable();
    $this->postJson($url, ['item_id' => $item, 'previous_quantity' => 5, 'target_quantity' => 99])->assertUnprocessable();
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 5]);
    $this->postJson($url, ['item_id' => $item, 'previous_quantity' => 5, 'target_quantity' => 1])->assertOk();
    $this->assertDatabaseHas('room_inventory', ['inventory_item_id' => $item, 'quantity' => 1]);
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 9]);
    $this->assertDatabaseCount('inventory_movements', 2);
});

test('room condition inspection accepts the updated checklist items', function () {
    $room = adminDayRoom('updated-condition-checklist');
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.rooms.checklist.condition', $room), [
            'checks' => ['walls_surfaces' => 'ok', 'odor_ventilation' => 'ok',
                'cooling' => 'ok', 'furniture' => 'ok', 'windows_curtains' => 'ok'],
        ])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_condition_inspections', ['room_id' => $room->id]);
});

test('staff assign cleaning tools once and sync only returns temporary loans', function () {
    $room = adminDayRoom('cleaning-tool-room');
    $block = $room->blocks()->create(['status' => 'cleaning', 'starts_at' => PropertyTime::now()->subMinute(), 'ends_at' => PropertyTime::now()->addHour()]);
    $db = \Illuminate\Support\Facades\DB::connection();
    $tool = $db->table('inventory_items')->insertGetId(['name' => 'Test broom', 'category' => 'cleaning', 'unit' => 'Piece', 'stock' => 2, 'minimum' => 0]);
    $db->table('inventory_items')->insert(['name' => 'Unavailable mop', 'category' => 'cleaning', 'unit' => 'Piece', 'stock' => 0, 'minimum' => 0]);
    $db->table('room_inventory')->insert(['room_id' => $room->id, 'inventory_item_id' => $tool, 'quantity' => 1]);
    $loans = app(\App\Services\CleaningStockLoans::class);
    $loans->sync();
    $this->assertDatabaseCount('cleaning_stock_loans', 0);
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $url = route('admin.frontdesk.cleaning-tools', $block);
    $request = ['tool_ids' => [$tool], 'tool_quantities' => [$tool => 2]];
    $this->post($url, $request)->assertRedirect()->assertSessionHasNoErrors();
    $this->post($url, $request)->assertRedirect()->assertSessionHasNoErrors();
    $loans->sync();
    $this->assertDatabaseCount('cleaning_stock_loans', 1);
    $this->assertDatabaseHas('inventory_items', ['id' => $tool, 'stock' => 0]);
    $this->assertDatabaseHas('cleaning_stock_loans', ['inventory_item_id' => $tool, 'quantity' => 2]);
    $block->update(['completed_at' => now()]);
    $loans->sync();
    $loans->sync();
    $this->assertDatabaseCount('cleaning_stock_loans', 0);
    $this->assertDatabaseHas('inventory_items', ['id' => $tool, 'stock' => 2]);
    $this->assertDatabaseHas('room_inventory', ['room_id' => $room->id, 'inventory_item_id' => $tool, 'quantity' => 1]);
    $this->assertDatabaseCount('inventory_movements', 2);
});

test('reclassified cleaning consumables release stale loans even while cleaning is active', function () {
    $room = adminDayRoom('stale-cleaning-loan-room');
    $room->update(['operational_status' => 'cleaning']);
    $db = \Illuminate\Support\Facades\DB::connection();
    $item = $db->table('inventory_items')->insertGetId([
        'name' => 'Previously loaned cleaner', 'category' => 'cleaning', 'unit' => 'Milliliter', 'stock' => 100, 'minimum' => 0,
    ]);
    $loans = app(\App\Services\CleaningStockLoans::class);
    $block = $room->blocks()->create(['status' => 'cleaning', 'starts_at' => PropertyTime::now()->subMinute(), 'ends_at' => PropertyTime::now()->addHour()]);
    $loans->assign($block, [$item], User::factory()->create()->id);
    $this->assertDatabaseHas('cleaning_stock_loans', ['inventory_item_id' => $item, 'room_id' => $room->id]);
    $db->table('inventory_items')->where('id', $item)->update(['category' => 'cleaning_consumables']);
    $loans->sync();
    $loans->sync();
    $this->assertDatabaseMissing('cleaning_stock_loans', ['inventory_item_id' => $item, 'room_id' => $room->id]);
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 100]);
});

test('expired cleaning releases tools once despite stale work and room status', function () {
    $room = adminDayRoom('expired-tools');
    $room->update(['operational_status' => 'cleaning']);
    $db = \Illuminate\Support\Facades\DB::connection();
    $block = $room->blocks()->create(['status' => 'cleaning', 'starts_at' => PropertyTime::now()->subMinute(), 'ends_at' => PropertyTime::now()->addHour()]);
    $db->table('room_work_orders')->insert(['room_id' => $room->id, 'room_block_id' => $block->id,
        'kind' => 'cleaning', 'status' => 'in_progress', 'notes' => 'Cleaning', 'ends_at' => $block->ends_at]);
    $tool = $db->table('inventory_items')->insertGetId(['name' => 'Test mop', 'category' => 'cleaning', 'unit' => 'Piece', 'stock' => 2, 'minimum' => 0]);
    $loans = app(\App\Services\CleaningStockLoans::class);
    $loans->assign($block, [$tool], User::factory()->create()->id);
    $this->travel(61)->minutes();
    $loans->sync();
    $loans->sync();
    $this->assertDatabaseHas('inventory_items', ['id' => $tool, 'stock' => 2]);
    $this->assertDatabaseCount('inventory_movements', 2);
});

test('ending cleaning returns temporary tools without removing room assignments', function () {
    $room = adminDayRoom('end-cleaning-tool-room');
    $db = \Illuminate\Support\Facades\DB::connection();
    $tool = $db->table('inventory_items')->insertGetId(['name' => 'Loan broom', 'category' => 'cleaning', 'unit' => 'Piece', 'stock' => 2, 'minimum' => 0]);
    $db->table('room_inventory')->insert(['room_id' => $room->id, 'inventory_item_id' => $tool, 'quantity' => 1]);
    $block = $room->blocks()->create(['status' => 'cleaning', 'starts_at' => PropertyTime::now()->subMinute(), 'ends_at' => PropertyTime::now()->addHour()]);
    $job = $db->table('room_work_orders')->insertGetId(['room_id' => $room->id, 'room_block_id' => $block->id, 'kind' => 'cleaning', 'status' => 'in_progress', 'notes' => 'Clean room']);
    app(\App\Services\CleaningStockLoans::class)->assign($block, [$tool], User::factory()->create()->id);
    $this->assertDatabaseHas('inventory_items', ['id' => $tool, 'stock' => 1]);
    $this->actingAsStaff(User::factory()->create(['staff_role' => 'housekeeping']))
        ->patch(route('admin.room-operations.update', $job), ['status' => 'complete'])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('cleaning_stock_loans', ['room_id' => $room->id, 'inventory_item_id' => $tool]);
    expect($block->fresh()->completed_at)->not->toBeNull();
    $this->assertDatabaseHas('inventory_items', ['id' => $tool, 'stock' => 2]);
    $this->assertDatabaseHas('room_inventory', ['room_id' => $room->id, 'inventory_item_id' => $tool, 'quantity' => 1]);
});

test('cleaning materials deduct stock once and record a room movement', function () {
    $room = adminDayRoom('cleaning-materials-room');
    $block = $room->blocks()->create(['status' => 'cleaning', 'starts_at' => PropertyTime::now()->subMinute(), 'ends_at' => PropertyTime::now()->addHour()]);
    $db = \Illuminate\Support\Facades\DB::connection();
    $material = $db->table('inventory_items')->insertGetId(['name' => 'Test disinfectant', 'category' => 'cleaning_consumables', 'unit' => 'Milliliter', 'stock' => 500, 'minimum' => 0]);
    $tool = $db->table('inventory_items')->insertGetId(['name' => 'Test reusable mop', 'category' => 'cleaning', 'unit' => 'Piece', 'stock' => 3, 'minimum' => 0]);
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $url = route('admin.frontdesk.cleaning-materials', $block);
    $both = ['submission' => (string) \Illuminate\Support\Str::uuid(), 'tool_ids' => [$tool], 'tool_quantities' => [$tool => 2]];
    $this->post($url, $both + ['quantities' => [$material => 501]])->assertSessionHasErrors('quantities');
    $this->assertDatabaseMissing('cleaning_stock_loans', ['inventory_item_id' => $tool, 'room_id' => $room->id]);
    $this->post($url, $both + ['quantities' => [$material => 10]])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('cleaning_stock_loans', ['inventory_item_id' => $tool, 'room_id' => $room->id, 'quantity' => 2]);
    $data = ['submission' => (string) \Illuminate\Support\Str::uuid(), 'quantities' => [$material => 100, $tool => 0]];
    $this->post($url, $data)->assertRedirect()->assertSessionHasNoErrors();
    $this->post($url, $data)->assertRedirect()->assertSessionHasNoErrors();
    $this->post($url, ['submission' => (string) \Illuminate\Support\Str::uuid(), 'quantities' => [$material => 50, $tool => 1]])->assertSessionHasErrors('quantities');
    $this->assertDatabaseHas('inventory_items', ['id' => $material, 'stock' => 390]);
    $this->assertDatabaseHas('inventory_items', ['id' => $tool, 'stock' => 1]);
    $this->assertDatabaseHas('inventory_movements', ['inventory_item_id' => $material, 'room_id' => $room->id, 'stock_delta' => -100]);
});

test('scheduled cleaning materials affect inventory only when work starts', function () {
    $room = adminDayRoom('scheduled-cleaning-stock');
    $db = \Illuminate\Support\Facades\DB::connection();
    $tool = $db->table('inventory_items')->insertGetId(['name' => 'Scheduled broom', 'category' => 'cleaning', 'unit' => 'Piece', 'stock' => 3, 'minimum' => 0]);
    $material = $db->table('inventory_items')->insertGetId(['name' => 'Scheduled cleaner', 'category' => 'cleaning_consumables', 'unit' => 'Milliliter', 'stock' => 100, 'minimum' => 0]);
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $payload = ['room_id' => $room->id, 'kind' => 'cleaning',
        'starts_at' => PropertyTime::now()->format('Y-m-d\TH:i'), 'cleaning_plan' => [$tool => 2, $material => 20],
    ];
    $this->post(route('admin.room-operations.store'), $payload)->assertSessionHasErrors('cleaning_review_room');
    $this->post(route('admin.room-operations.store'), $payload + ['cleaning_review_room' => $room->id + 1])
        ->assertSessionHasErrors('cleaning_review_room');
    $this->post(route('admin.room-operations.store'), $payload + ['cleaning_review_room' => $room->id])
        ->assertRedirect()->assertSessionHasNoErrors();
    $job = $db->table('room_work_orders')->where('room_id', $room->id)->value('id');
    $this->assertDatabaseHas('inventory_items', ['id' => $tool, 'stock' => 3]);
    $this->assertDatabaseHas('inventory_items', ['id' => $material, 'stock' => 100]);
    $this->patch(route('admin.room-operations.update', $job), ['status' => 'in_progress'])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('cleaning_stock_loans', ['inventory_item_id' => $tool, 'room_id' => $room->id, 'quantity' => 2]);
    $this->assertDatabaseHas('inventory_items', ['id' => $material, 'stock' => 80]);
    $this->patch(route('admin.room-operations.update', $job), ['status' => 'complete'])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('inventory_items', ['id' => $tool, 'stock' => 3]);
    $this->assertDatabaseHas('inventory_items', ['id' => $material, 'stock' => 80]);
});

test('work queue cleaning accepts thirty-minute intervals up to twelve hours', function () {
    $this->travelTo(Carbon::parse('2026-12-14 08:00', 'Asia/Manila'));
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $room = adminDayRoom('flexible-cleaning-duration');
    $payload = [
        'room_id' => $room->id, 'cleaning_review_room' => $room->id, 'kind' => 'cleaning',
        'starts_at' => '2026-12-14T09:00', 'duration_unit' => 'hours',
    ];
    foreach ([0.25, 1.25, 12.5] as $duration) {
        $this->post(route('admin.room-operations.store'), $payload + ['duration' => $duration])
            ->assertSessionHasErrors('duration');
    }
    $this->post(route('admin.room-operations.store'), array_replace($payload, [
        'starts_at' => '2026-12-14T08:30', 'duration' => 0.5,
    ]))->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_work_orders', [
        'room_id' => $room->id, 'kind' => 'cleaning', 'ends_at' => '2026-12-14 09:00:00',
    ]);
    $this->post(route('admin.room-operations.store'), $payload + ['duration' => 12])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_blocks', [
        'room_id' => $room->id, 'status' => 'cleaning', 'ends_at' => '2026-12-14 21:00:00',
    ]);
    $this->assertDatabaseHas('room_work_orders', [
        'room_id' => $room->id, 'kind' => 'cleaning', 'ends_at' => '2026-12-14 21:00:00',
    ]);
});

test('maintenance and repair save the location and reserve their work windows', function () {
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $room = adminDayRoom('work-order-location');
    $start = PropertyTime::now()->addDays(2)->setTime(10, 30);
    $payload = [
        'room_id' => $room->id,
        'kind' => 'maintenance',
        'starts_at' => $start->format('Y-m-d\TH:i'),
        'duration_unit' => 'hours',
        'duration' => 2,
        'asset_reference' => 'Window hinge',
        'notes' => 'Tighten the loose fitting',
    ];
    $this->post(route('admin.room-operations.store'), $payload)
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_work_orders', [
        'room_id' => $room->id, 'kind' => 'maintenance', 'asset_reference' => 'Window hinge',
        'notes' => 'Tighten the loose fitting', 'status' => 'pending',
    ]);
    $this->assertDatabaseHas('room_blocks', [
        'room_id' => $room->id, 'status' => 'maintenance',
        'starts_at' => $start->toDateTimeString(), 'ends_at' => $start->copy()->addHours(2)->toDateTimeString(),
    ]);
    $this->get(route('admin.room-operations', ['status' => 'pending']))
        ->assertOk()->assertSee('Window hinge')->assertSee('10:30 AM');
    $this->post(route('admin.room-operations.store'), $payload)->assertSessionHasErrors('starts_at');

    $repair = array_replace($payload, [
        'kind' => 'repair',
        'starts_at' => $start->copy()->addHours(3)->format('Y-m-d\TH:i'),
        'asset_reference' => 'Door latch',
    ]);
    $this->post(route('admin.room-operations.store'), $repair)->assertSessionHasErrors(['problem', 'priority']);
    $this->post(route('admin.room-operations.store'), $repair + ['problem' => 'Latch will not close', 'priority' => 'high'])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_work_orders', [
        'room_id' => $room->id, 'kind' => 'repair', 'asset_reference' => 'Door latch',
        'problem' => 'Latch will not close', 'priority' => 'high',
    ]);
});

test('guest message polling skips old details without dropping unread counts', function () {
    $db = \Illuminate\Support\Facades\DB::connection();
    $room = adminDayRoom('polling-room');
    $booking = adminDayBooking($room, User::factory()->create());
    $thread = $db->table('guest_issue_threads')->insertGetId(['room_id' => $room->id, 'booking_id' => $booking->id]);
    $send = fn ($message) => $db->table('guest_issue_messages')->insertGetId([
        'thread_id' => $thread, 'sender_type' => 'guest', 'message' => $message,
    ]);
    $first = $send('First message');
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $url = route('admin.today.guest-issues.summary');
    $this->getJson($url)->assertOk()->assertJsonPath('latest.id', $first);

    $db->enableQueryLog();
    try {
        $db->flushQueryLog();
        $this->getJson($url.'?after_id='.$first)->assertOk()
            ->assertJsonPath('unread_count', 1)->assertJsonPath('open_count', 1)->assertJsonPath('latest', null);
        expect(collect($db->getQueryLog())->filter(fn ($entry) => str_contains($entry['query'], 'from "guest_issue_threads"')))->toHaveCount(1);
        expect(collect($db->getQueryLog())->pluck('query')->implode(' '))->not->toContain('from "bookings"', 'from "rooms"');
    } finally {
        $db->disableQueryLog();
        $db->flushQueryLog();
    }

    $second = $send('New message');
    $this->getJson($url.'?after_id='.$first)->assertOk()
        ->assertJsonPath('unread_count', 1)->assertJsonPath('latest.id', $second)
        ->assertJsonPath('latest.message', 'New message');
});

test('admin response timing is numeric and limited to successful staff pages', function () {
    $url = route('admin.calendar');
    $this->get($url)->assertRedirect()->assertHeaderMissing('Server-Timing');
    $response = $this->actingAsStaff(User::factory()->create(['is_admin' => true]))
        ->get($url)->assertOk();
    expect($response->headers->get('Server-Timing'))->toMatch('/^admin;dur=\d+\.\d{2}, db;dur=\d+\.\d{2}$/');
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    expect($this->get('/health')->assertOk()->headers->get('Server-Timing'))->not->toContain('admin;');
});

test('guest directory filters whole profiles by linked account after search', function () {
    $linked = User::factory()->create(['name' => 'Directory linked']);
    $bookingOnly = User::factory()->create(['name' => 'Directory booking only']);
    adminDayBooking(adminDayRoom('directory-linked'), $linked);
    adminDayBooking(adminDayRoom('directory-linked-later'), $linked, [
        'user_id' => null,
    ])->forceFill(['created_at' => now()->addMinute()])->save();
    adminDayBooking(adminDayRoom('directory-booking-only'), $bookingOnly, [
        'user_id' => null,
        'guest_email' => 'booking-only@example.test',
    ]);
    adminDayBooking(adminDayRoom('directory-unrelated'), User::factory()->create(['name' => 'Unrelated guest']));

    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));

    foreach (['with' => $linked, 'without' => $bookingOnly] as $filter => $expected) {
        $response = $this->get(route('admin.guests', ['search' => 'Directory', 'account' => $filter]))->assertOk();
        expect($response->viewData('accountCounts'))->toBe(['all' => 2, 'with' => 1, 'without' => 1]);
        $guests = $response->viewData('guests');
        expect($guests->total())->toBe(1)
            ->and($guests->items()[0]->name)->toBe($expected->name)
            ->and($guests->items()[0]->bookings)->toBe($filter === 'with' ? 2 : 1);
    }
});

test('guest detail loads room and payment records only for matching bookings', function () {
    $guest = User::factory()->create(['email' => 'history@example.test']);
    $stay = adminDayBooking(adminDayRoom('guest-history'), $guest, ['guest_email' => null]);
    $other = adminDayBooking(adminDayRoom('other-history'), User::factory()->create());
    $key = rtrim(strtr(base64_encode('email:history@example.test'), '+/', '-_'), '=');
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    \Illuminate\Support\Facades\DB::enableQueryLog();
    try {
        $response = $this->get(route('admin.guests.show', $key))->assertOk();
        $bookings = $response->viewData('bookings');
        expect($bookings->modelKeys())->toBe([$stay->id]);
        expect($bookings->first()->relationLoaded('room'))->toBeTrue();
        $paymentQueries = collect(\Illuminate\Support\Facades\DB::getQueryLog())
            ->filter(fn ($entry) => str_contains($entry['query'], 'from "payments"'));
        expect($paymentQueries)->toHaveCount(1);
        expect($paymentQueries->first()['query'])->not->toContain($stay->id.', '.$other->id)->not->toContain($other->id.', '.$stay->id);
    } finally {
        \Illuminate\Support\Facades\DB::disableQueryLog();
    }
});

test('today payments counts only paid entries within the Manila day and requires reports access', function () {
    $booking = adminDayBooking(adminDayRoom('today-paid-room'), User::factory()->create());
    $start = now('Asia/Manila')->startOfDay()->utc();
    foreach ([
        ['paid', 120, $start->copy()->subSecond()],
        ['paid', 350, $start->copy()],
        ['pending', 600, $start->copy()],
        ['refunded', 150, $start->copy()],
        ['paid', 200, $start->copy()->addDay()],
    ] as [$status, $amount, $paidAt]) {
        \App\Models\Payment::create(['booking_id' => $booking->id, 'amount' => $amount,
            'method' => 'cash', 'status' => $status, 'paid_at' => $paidAt]);
    }
    $route = route('admin.frontdesk.payments-total');
    $this->actingAsStaff(User::factory()->create(['staff_role' => 'front_desk']))->getJson($route)->assertForbidden();
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $connection = \Illuminate\Support\Facades\DB::connection();
    $connection->enableQueryLog();
    try {
        $connection->flushQueryLog();
        $full = $this->getJson($route)
            ->assertOk()->assertJsonPath('total', '₱350.00')->assertJsonCount(1, 'payments');
        $fullQueries = count($connection->getQueryLog());
        $connection->flushQueryLog();
        $summary = $this->getJson(route('admin.frontdesk.payments-total', ['summary_only' => 1]))
            ->assertOk()->assertJsonMissingPath('payments');
        expect($summary->json())->toBe(\Illuminate\Support\Arr::except($full->json(), ['payments']));
        expect(count($connection->getQueryLog()))->toBeLessThanOrEqual($fullQueries - 3);
    } finally {
        $connection->disableQueryLog();
        $connection->flushQueryLog();
    }
    $this->get(route('admin.frontdesk'))->assertOk()->assertSee('Payments collected today')->assertSee('₱350.00');
});

test('dashboard ledger only includes payments recorded today in Manila', function () {
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-08 12:00:00', 'Asia/Manila'));
    $admin = User::factory()->create(['is_admin' => true]);
    $booking = adminDayBooking(adminDayRoom('daily-ledger-room'), User::factory()->create());
    foreach ([['2026-12-07 15:59:59', 900, 'paid'], ['2026-12-07 16:00:00', 500, 'paid'], ['2026-12-08 01:00:00', 100, 'refunded']] as [$time, $amount, $status]) {
        \App\Models\Payment::create(['booking_id' => $booking->id, 'amount' => $amount, 'method' => 'cash', 'status' => $status, 'paid_at' => $time]);
    }
    $response = $this->actingAsStaff($admin)->get(route('admin.dashboard'))->assertOk();
    expect($response->viewData('paymentDetails')->pluck('amount')->all())->toBe(['100.00', '500.00']);
    expect($response->viewData('paymentModalTotals')['net_collected'])->toBe(400.0);
    $booking->payments()->create([
        'amount' => '25.50', 'method' => 'cash', 'status' => 'paid',
        'paid_at' => '2026-12-08 02:00:00',
        'notes' => \App\Models\Payment::CHECKOUT_EXTRA_NOTE_PREFIX.'Extra towel',
    ]);
    $updated = $this->get(route('admin.dashboard'))->assertOk()
        ->assertSee('Extra checkout payment')->assertSee('Extra towel')->assertSee('₱25.50');
    expect($updated->viewData('paymentModalTotals')['net_collected'])->toBe(425.50);
});

test('dashboard booking breakdown counts bookings created this Manila month', function () {
    $this->travelTo(Carbon::parse('2026-12-01 12:00:00', 'Asia/Manila'));
    $room = adminDayRoom('monthly-booking-breakdown');
    $guest = User::factory()->create();
    $older = adminDayBooking($room, $guest, ['status' => 'confirmed']);
    $older->forceFill(['created_at' => '2026-11-30 15:59:59'])->save();
    $current = adminDayBooking($room, $guest, ['status' => 'cancelled']);
    $current->forceFill(['created_at' => '2026-11-30 16:00:00'])->save();
    $response = $this->actingAsStaff(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.dashboard'))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    $popup = $xpath->query('//dialog[@id="dashboard-bookings-dialog"]')->item(0)->textContent;
    expect($popup)->toContain('Bookings this month · 1', $current->reference, 'Cancelled1')
        ->not->toContain($older->reference);
});

test('confirmed popup only shows currently confirmed bookings created this Manila month', function () {
    $this->travelTo(Carbon::parse('2026-12-01 12:00:00', 'Asia/Manila'));
    $room = adminDayRoom('monthly-confirmed-breakdown');
    $guest = User::factory()->create();
    $older = adminDayBooking($room, $guest, ['status' => 'confirmed']);
    $older->forceFill(['created_at' => '2026-11-30 15:59:59'])->save();
    $current = adminDayBooking(adminDayRoom('monthly-confirmed-current'), $guest, ['status' => 'confirmed']);
    $current->forceFill(['created_at' => '2026-11-30 16:00:00'])->save();
    $cancelled = adminDayBooking($room, $guest, ['status' => 'cancelled']);
    $cancelled->forceFill(['created_at' => '2026-11-30 16:01:00'])->save();
    $response = $this->actingAsStaff(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.dashboard'))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $popup = (new DOMXPath($document))->query('//dialog[@id="dashboard-confirmed-dialog"]')->item(0)->textContent;
    expect($popup)->toContain('Confirmed this month · 1', $current->reference)
        ->not->toContain($older->reference, $cancelled->reference);
});

function adminDayRoom(string $slug, int $capacity = 2): Room
{
    return Room::create([
        'name' => ucfirst(str_replace('-', ' ', $slug)),
        'slug' => $slug,
        'room_type' => 'Standard',
        'description' => 'Operational test room.',
        'beds' => 1,
        'guests' => $capacity,
        'price_per_night' => 1000,
        'is_active' => true,
        'operational_status' => 'available',
    ]);
}

function adminDayBooking(Room $room, User $guest, array $attributes = []): Booking
{
    $start = now()->subHour();

    return Booking::create(array_merge([
        'user_id' => $guest->id,
        'room_id' => $room->id,
        'guest_name' => $guest->name,
        'guest_email' => $guest->email,
        'guest_phone' => '09171234567',
        'check_in' => $start->toDateString(),
        'check_out' => $start->copy()->addDay()->toDateString(),
        'check_in_at' => $start,
        'check_out_at' => $start->copy()->addDay(),
        'guests' => 1,
        'nights' => 1,
        'total_amount' => 1000,
        'payment_method' => 'cash',
        'status' => 'pending',
    ], $attributes));
}

test('check-in confirmation is rendered in the admin interface on front desk and bookings pages', function () {
    Carbon::setTestNow('2026-10-23 12:00:00');

    try {
        $admin = User::factory()->create(['is_admin' => true]);
        $guest = User::factory()->create(['name' => 'Jordan Lee']);
        $room = adminDayRoom('check-in-confirmation-room');
        adminDayBooking($room, $guest, ['status' => 'confirmed']);
        $departureRoom = adminDayRoom('checkout-confirmation-room');
        adminDayBooking($departureRoom, $guest, [
            'check_in' => today()->subDay()->toDateString(),
            'check_out' => today()->toDateString(),
            'check_in_at' => today()->subDay()->setTime(12, 0),
            'check_out_at' => today()->setTime(12, 0),
            'checked_in_at' => today()->subDay()->setTime(12, 0),
            'status' => 'confirmed',
        ]);

        $this->actingAsStaff($admin);

        $this->get(route('admin.bookings'))
            ->assertOk()
            ->assertSee('id="bk-action-dialog"', false)
            ->assertSee('data-bk-action="check_in"', false);

        $this->get(route('admin.frontdesk'))
            ->assertOk()
            ->assertSee('id="admin-confirm-dialog"', false)
            ->assertSee('Check in Jordan Lee now?', false);

        $this->get(route('admin.frontdesk'))
            ->assertOk()
            ->assertSee('data-confirm-kicker="GUEST DEPARTURE"', false)
            ->assertSee('data-confirm-title="Check out this guest?"', false)
            ->assertSee('data-confirm-message="Check out Jordan Lee now? This records the departure and marks the room for cleaning."', false)
            ->assertSee('data-confirm-action="Check out guest"', false)
            ->assertDontSee("onsubmit=\"return confirm('Check this guest out and start cleaning?')\"", false);
    } finally {
        Carbon::setTestNow();
    }
});

test('dashboard shift alerts and live inventory count the same current operational state', function () {
    Carbon::setTestNow('2026-10-23 12:00:00');

    try {
        $admin = User::factory()->create(['is_admin' => true]);
        $guest = User::factory()->create(['name' => 'Dashboard guest']);

        $scheduledRoom = adminDayRoom('dashboard-scheduled-room');
        adminDayBooking($scheduledRoom, $guest, ['status' => 'confirmed']);

        $legacyArrivalRoom = adminDayRoom('dashboard-legacy-arrival-room');
        adminDayBooking($legacyArrivalRoom, $guest, [
            'status' => 'confirmed',
            'check_in' => '2026-10-23',
            'check_out' => '2026-10-24',
            'check_in_at' => null,
            'check_out_at' => null,
        ]);

        $staleLegacyArrivalRoom = adminDayRoom('dashboard-stale-legacy-arrival-room');
        adminDayBooking($staleLegacyArrivalRoom, $guest, [
            'status' => 'confirmed',
            'check_in' => '2026-10-21',
            'check_out' => '2026-10-22',
            'check_in_at' => null,
            'check_out_at' => null,
        ]);

        $maintenanceRoom = adminDayRoom('dashboard-legacy-maintenance-room');
        $maintenanceRoom->update([
            'operational_status' => 'maintenance',
            'operational_until' => now()->addHours(9),
        ]);
        RoomBlock::create([
            'room_id' => $maintenanceRoom->id,
            'status' => 'cleaning',
            'starts_at' => PropertyTime::now()->subHour(),
            'ends_at' => PropertyTime::now()->addMinutes(20),
        ]);

        $completedBlockRoom = adminDayRoom('dashboard-completed-block-room');
        RoomBlock::create([
            'room_id' => $completedBlockRoom->id,
            'status' => 'maintenance',
            'starts_at' => PropertyTime::now()->subHour(),
            'ends_at' => PropertyTime::now()->addHour(),
            'completed_at' => PropertyTime::now()->subMinutes(5),
        ]);

        $inactiveBlockRoom = adminDayRoom('dashboard-inactive-block-room');
        $inactiveBlockRoom->update(['is_active' => false]);
        RoomBlock::create([
            'room_id' => $inactiveBlockRoom->id,
            'status' => 'cleaning',
            'starts_at' => PropertyTime::now()->subHour(),
            'ends_at' => PropertyTime::now()->addHour(),
        ]);

        $departureRoom = adminDayRoom('dashboard-legacy-departure-room');
        adminDayBooking($departureRoom, $guest, [
            'status' => 'confirmed',
            'check_in' => '2026-10-22',
            'check_out' => '2026-10-23',
            'check_in_at' => now()->subDay(),
            'check_out_at' => null,
            'checked_in_at' => now()->subDay(),
        ]);

        $checkedOutTodayRoom = adminDayRoom('dashboard-checked-out-today-room');
        adminDayBooking($checkedOutTodayRoom, $guest, [
            'status' => 'confirmed',
            'check_in' => '2026-10-22',
            'check_out' => '2026-10-23',
            'check_in_at' => now()->subDay(),
            'check_out_at' => now()->subHour(),
            'checked_in_at' => now()->subDay(),
            'checked_out_at' => now()->subHour(),
        ]);

        $checkedOutEarlierRoom = adminDayRoom('dashboard-checked-out-earlier-room');
        adminDayBooking($checkedOutEarlierRoom, $guest, [
            'status' => 'confirmed',
            'check_in' => '2026-10-21',
            'check_out' => '2026-10-22',
            'check_in_at' => now()->subDays(2),
            'check_out_at' => now()->subDay(),
            'checked_in_at' => now()->subDays(2),
            'checked_out_at' => now()->subDay(),
        ]);

        $activeRequestRoom = adminDayRoom('dashboard-active-request-room');
        $activeRequest = adminDayBooking($activeRequestRoom, $guest, [
            'status' => 'pending',
            'hold_expires_at' => now()->addMinutes(20),
        ]);

        $expiredRequestRoom = adminDayRoom('dashboard-expired-request-room');
        adminDayBooking($expiredRequestRoom, $guest, [
            'status' => 'pending',
            'hold_expires_at' => now()->subMinute(),
        ]);

        $response = $this->actingAsStaff($admin)->get(route('admin.dashboard'))->assertOk();
        $response->assertSee('Booked or held right now')
            ->assertSee('Guests checked in')
            ->assertSee('Guests checked out today')
            ->assertSee('Future reservations are not counted as in-house until their stay begins')
            ->assertSee('dashboard-summary-panel')
            ->assertSee('data-popup="dashboard-available-dialog"', false)
            ->assertSee('data-popup="dashboard-pending-dialog"', false)
            ->assertSee('Requests awaiting review · 1');
        expect($response->viewData('alerts'))->toMatchArray([
            'arrivals' => 2,
            'departures' => 1,
            'pending' => 1,
            'roomBlocks' => 1,
        ])->and($response->viewData('roomsByStatus'))->toMatchArray([
            'occupied' => 3,
            'maintenance' => 1,
        ])->and($response->viewData('checkedInCount'))->toBe(1)
            ->and($response->viewData('checkedOutCount'))->toBe(1)
            ->and($response->viewData('pendingBookingDetails')->modelKeys())->toBe([$activeRequest->id]);
    } finally {
        Carbon::setTestNow();
    }
});

test('deployment health checks reach the database without setting a session cookie', function () {
    $response = $this->get('/health')->assertOk()->assertExactJson(['status' => 'ok'])
        ->assertCookieMissing(config('session.cookie'));
    expect($response->headers->get('Server-Timing'))->toMatch('/^db_connect;dur=\d+\.\d{2}, db_probe;dur=\d+\.\d{2}$/');
});

test('admin calendar includes timed checkout days and counts overlapping stays only once', function () {
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $guest = User::factory()->create();
    $stay = adminDayBooking(adminDayRoom('calendar-overnight'), $guest, [
        'status' => 'confirmed', 'check_in' => '2026-11-30', 'check_out' => '2026-12-02',
        'check_in_at' => '2026-11-30 20:00:00', 'check_out_at' => '2026-12-02 06:00:00',
    ]);
    adminDayBooking(adminDayRoom('calendar-midnight'), $guest, [
        'status' => 'confirmed', 'check_in' => '2026-12-01', 'check_out' => '2026-12-02',
        'check_in_at' => '2026-12-01 20:00:00', 'check_out_at' => '2026-12-02 00:00:00',
    ]);
    $this->get(route('admin.calendar', ['date' => '2026-12-02', 'view' => 'day']))->assertOk()
        ->assertViewHas('selectedBookings', fn ($bookings) => $bookings->pluck('id')->all() === [$stay->id]);
    $this->get(route('admin.calendar', ['date' => '2026-12-02', 'view' => 'month']))->assertOk()
        ->assertViewHas('bookingSummary', ['confirmed' => 2, 'pending' => 0, 'cancelled' => 0]);
});

test('admin calendar stops showing checked-out stays and expired unpaid holds on later days', function () {
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $guest = User::factory()->create();
    $stay = adminDayBooking(adminDayRoom('calendar-early-checkout'), $guest, [
        'status' => 'confirmed', 'check_in' => '2026-12-01', 'check_out' => '2026-12-31',
        'check_in_at' => '2026-12-01 20:00:00', 'check_out_at' => '2026-12-31 06:00:00',
        'checked_out_at' => '2026-12-02 09:00:00',
    ]);
    adminDayBooking(adminDayRoom('calendar-expired-hold'), $guest, [
        'check_in' => '2026-12-03', 'check_out' => '2026-12-04',
        'check_in_at' => '2026-12-03 20:00:00', 'check_out_at' => '2026-12-04 06:00:00',
        'hold_expires_at' => now()->subMinute(),
    ]);
    $this->get(route('admin.calendar', ['date' => '2026-12-03', 'view' => 'day']))->assertOk()
        ->assertViewHas('selectedBookings', fn ($bookings) => $bookings->isEmpty());
    $this->get(route('admin.calendar', ['date' => '2026-12-02', 'view' => 'day']))->assertOk()
        ->assertViewHas('selectedBookings', fn ($bookings) => $bookings->pluck('id')->all() === [$stay->id])
        ->assertSee('9:00 AM (checked out)');
});

test('admin calendar reflects database changes across filtered markers, agenda and totals', function () {
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $guest = User::factory()->create();
    $room = adminDayRoom('calendar-filtered');
    $dates = [
        'status' => 'confirmed', 'check_in' => '2026-12-03', 'check_out' => '2026-12-04',
        'check_in_at' => '2026-12-03 20:00:00', 'check_out_at' => '2026-12-04 08:00:00',
    ];
    $booking = adminDayBooking($room, $guest, $dates);
    adminDayBooking(adminDayRoom('calendar-other'), $guest, $dates);
    $url = route('admin.calendar', ['date' => '2026-12-04', 'view' => 'month', 'room_id' => $room->id]);

    $this->get($url)->assertOk()
        ->assertViewHas('eventsByDate', fn ($events) => collect($events['2026-12-04'])->pluck('id')->all() === [$booking->id])
        ->assertViewHas('selectedBookings', fn ($items) => $items->pluck('id')->all() === [$booking->id])
        ->assertViewHas('bookingSummary', ['confirmed' => 1, 'pending' => 0, 'cancelled' => 0])
        ->assertSee('<table aria-labelledby="booking-calendar-day-title">', false)
        ->assertSee('<th scope="col">Guest &amp; stay</th>', false)
        ->assertDontSee('data-completed-work-scroll="10"', false);

    $booking->update(['status' => 'cancelled']);

    $response = $this->get($url)->assertOk()
        ->assertViewHas('eventsByDate', fn ($events) => ! isset($events['2026-12-04']) && $events['2026-12-03'][0]->status === 'cancelled')
        ->assertViewHas('selectedBookings', fn ($items) => $items->isEmpty())
        ->assertViewHas('bookingSummary', ['confirmed' => 0, 'pending' => 0, 'cancelled' => 1]);
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
});

test('admin calendar preserves period navigation and booking details across its views', function () {
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));

    foreach (['day', 'week', 'month', 'year'] as $view) {
        $response = $this->get(route('admin.calendar', ['view' => $view, 'date' => '2026-12-02', 'month' => '2026-12']))
            ->assertOk()->assertSee('Previous '.$view)->assertSee('Next '.$view)
            ->assertSee('Booking Summary')->assertSee('Booking status')->assertSee('All Rooms');
        if ($view !== 'day') {
            $response->assertSeeInOrder(['Bookings on Dec 2, 2026', 'Booking Summary', 'Booking status']);
        }
    }
});

test('admin calendar year view avoids expanding stays into unused day cells', function () {
    $guest = User::factory()->create(['name' => 'Year view guest']);
    adminDayBooking(adminDayRoom('year-view-room'), $guest, [
        'status' => 'confirmed',
        'check_in' => '2026-01-01',
        'check_out' => '2027-01-01',
    ]);

    $this->actingAsStaff(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.calendar', ['view' => 'year', 'date' => '2026-12-02']))
        ->assertOk()->assertSee('Year view guest')
        ->assertViewHas('bookingSummary', ['confirmed' => 1, 'pending' => 0, 'cancelled' => 0])
        ->assertViewHas('calendarDays', [])
        ->assertViewHas('eventsByDate', []);
});

test('front desk overview uses live room and booking counts in the redesigned summary', function () {
    Carbon::setTestNow('2026-10-23 12:00:00');

    try {
        $admin = User::factory()->create(['is_admin' => true]);
        $guest = User::factory()->create(['name' => 'Today guest']);
        adminDayRoom('today-ready-room');
        $reservedRoom = adminDayRoom('today-reserved-later');
        adminDayBooking($reservedRoom, $guest, [
            'status' => 'confirmed',
            'check_in_at' => \App\Support\PropertyTime::now()->addHours(2),
            'check_out_at' => \App\Support\PropertyTime::now()->addHours(5),
        ]);
        $occupiedRoom = adminDayRoom('today-occupied-room');
        adminDayBooking($occupiedRoom, $guest, [
            'status' => 'confirmed',
            'checked_in_at' => now()->subMinutes(30),
        ]);
        $pendingRoom = adminDayRoom('today-request-room');
        adminDayBooking($pendingRoom, $guest, [
            'status' => 'pending',
            'hold_expires_at' => now()->addMinutes(20),
        ]);

        $response = $this->actingAsStaff($admin)->get(route('admin.frontdesk'))->assertOk();
        $response->assertViewHas('pendingRequests', 1)
            ->assertViewHas('roomStatusCounts', fn ($counts) => $counts['available'] === 2 && $counts['reserved'] === 1 && $counts['occupied'] === 2)
            ->assertViewHas('readyRooms', fn ($rooms) => $rooms->count() === 2 && $rooms->contains('id', $reservedRoom->id))
            ->assertSee('data-frontdesk-metric-panel="ready-rooms"', false)
            ->assertSee('Needs attention')
            ->assertSee('Bookings waiting for confirmation')
            ->assertSee('Room status')
            ->assertSee('Shift details')
            ->assertSeeInOrder(['data-frontdesk-metric-panel="ready-rooms"', '<h2>Needs attention</h2>',
                '<h2>Room status</h2>', '<h2>Recommendation</h2>', '<h2>Recent activity</h2>'], false);
    } finally {
        Carbon::setTestNow();
    }
});

test('front desk role keeps quick navigation without admin-only activity or CAROL', function () {
    $staff = User::factory()->create(['is_admin' => false, 'staff_role' => 'front_desk']);

    $this->actingAsStaff($staff)->get(route('admin.frontdesk'))
        ->assertOk()
        ->assertSee('aria-label="Quick staff navigation"', false)
        ->assertSee('Review bookings')
        ->assertDontSee('<h2>Recent activity</h2>', false)
        ->assertDontSee('CAROL · DECISION SUPPORT');
});

test('Manila check-in time enables and accepts check-in even while UTC is earlier', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-30 13:00:00', 'UTC'));

    try {
        Mail::fake();
        $admin = User::factory()->create(['is_admin' => true]);
        $guest = User::factory()->create(['name' => 'Jordan Lee']);
        $room = adminDayRoom('manila-evening-check-in-room');
        $booking = adminDayBooking($room, $guest, [
            'check_in' => '2026-10-30',
            'check_out' => '2026-10-30',
            'check_in_at' => Carbon::parse('2026-10-30 16:00:00', 'UTC'),
            'check_out_at' => Carbon::parse('2026-10-30 22:00:00', 'UTC'),
            'status' => 'confirmed',
            'payment_status' => 'paid',
        ]);

        expect(PropertyTime::now()->format('Y-m-d H:i:s'))->toBe('2026-10-30 21:00:00');

        $this->actingAsStaff($admin)
            ->get(route('admin.frontdesk'))
            ->assertOk()
            ->assertSee('Check-in time passed · confirm arrival')
            ->assertSee('Check in');

        $this->get(route('admin.bookings'))
            ->assertOk()
            ->assertSee('Check in');

        $this->post(route('admin.bookings.check-in', $booking), ['action' => 'check_in'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Guest checked in and notified.');

        expect($booking->fresh()->checked_in_at->format('Y-m-d H:i:s'))->toBe('2026-10-30 21:00:00');
    } finally {
        Carbon::setTestNow();
    }
});

test('checkout starts one two-hour cleaning timer and cannot be repeated', function () {
    Carbon::setTestNow('2026-10-24 12:00:00');

    try {
        Mail::fake();
        $admin = User::factory()->create(['is_admin' => true]);
        $guest = User::factory()->create(['name' => 'Jordan Lee']);
        $room = adminDayRoom('twenty-minute-checkout-room');
        $booking = adminDayBooking($room, $guest, [
            'checked_in_at' => now()->subHours(2),
            'status' => 'confirmed',
        ]);
        \App\Models\Payment::create(['booking_id' => $booking->id, 'amount' => $booking->total_amount,
            'method' => 'cash', 'status' => 'paid', 'paid_at' => now()]);

        $this->actingAsStaff($admin)
            ->post(route('admin.bookings.check-out', $booking), ['action' => 'check_out'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Guest checked out. A 2-hour cleaning timer is now active.');

        $block = RoomBlock::where('room_id', $room->id)->where('status', 'cleaning')->firstOrFail();

        expect(RoomBlock::where('room_id', $room->id)->where('status', 'cleaning')->count())->toBe(1)
            ->and($block->starts_at->equalTo(PropertyTime::now()))->toBeTrue()
            ->and($block->ends_at->equalTo(PropertyTime::now()->addHours(2)))->toBeTrue()
            ->and($block->completed_at)->toBeNull();

        $checkup = $block->checkoutCheckup()->firstOrFail();
        expect($checkup->booking_id)->toBe($booking->id);
        $url = route('admin.room-operations.checkups.show', $checkup);
        $save = route('admin.room-operations.checkups.update', $checkup);
        $this->get($url)->assertOk()->assertSee('Checkout checkup');
        $this->patch($save, ['mode' => 'complete'])->assertSessionHasErrors('mode');
        $this->patch($save, ['mode' => 'save', 'cleaned' => 1, 'resupply' => 'Water'])->assertSessionHasNoErrors();
        expect($checkup->fresh()->resupply)->toBe('Water');
        $this->patch($save, ['mode' => 'complete', 'cleaned' => 1, 'items_checked' => 1, 'supplies_checked' => 1,
            'findings' => 'Lamp not working', 'resupply' => 'Water'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('checkout_room_checkups', ['id' => $checkup->id, 'completed_by' => $admin->id]);
        $this->assertDatabaseMissing('room_work_orders', ['room_id' => $room->id, 'kind' => 'repair']);
        $repairUrl = route('admin.room-operations', ['kind' => 'repair', 'room_id' => $room->id, 'notes' => 'Lamp not working']).'#new-work-order';
        $this->get($url)->assertOk()->assertSee('Schedule repair')->assertSee($repairUrl);
        $this->get(route('admin.room-operations', ['kind' => 'repair', 'room_id' => $room->id, 'notes' => 'Lamp not working']))
            ->assertOk()->assertSee('value="Lamp not working"', false);
        expect($block->fresh()->completed_at)->toBeNull();

        $this->actingAsStaff($admin)
            ->post(route('admin.bookings.check-out', $booking), ['action' => 'check_out'])
            ->assertUnprocessable();

        expect(RoomBlock::where('room_id', $room->id)->where('status', 'cleaning')->count())->toBe(1);
    } finally {
        Carbon::setTestNow();
    }
});

test('checkout records optional cash once and requires an amount and reason together', function () {
    Mail::fake();
    $staff = User::factory()->create(['staff_role' => 'front_desk']);
    $guest = User::factory()->create();
    $booking = adminDayBooking(adminDayRoom('checkout-cash-room'), $guest, [
        'checked_in_at' => now()->subHour(), 'status' => 'confirmed',
    ]);
    $booking->payments()->create(['amount' => $booking->total_amount, 'method' => 'cash', 'status' => 'paid', 'paid_at' => now()]);
    $url = route('admin.bookings.check-out', $booking);
    $this->actingAsStaff($staff);
    $input = ['action' => 'check_out', 'checkout_payment_amount' => '125.50'];
    $this->post($url, $input)->assertSessionHasErrors('checkout_payment_reason');
    $this->assertNull($booking->fresh()->checked_out_at);
    $input['checkout_payment_reason'] = 'Extra towel';
    $this->post($url, $input)->assertRedirect()->assertSessionHasNoErrors();
    $this->post($url, $input)->assertUnprocessable();
    $this->assertDatabaseHas('payments', ['booking_id' => $booking->id, 'amount' => '125.50', 'status' => 'paid',
        'method' => 'cash', 'notes' => 'Additional checkout payment: Extra towel', 'recorded_by' => $staff->id]);
    expect($booking->payments()->count())->toBe(2);
    expect($booking->fresh()->total_amount)->toEqual($booking->total_amount);
    $this->get(route('admin.bookings.show', $booking))->assertOk()
        ->assertSee('Extra payments at checkout (included above)')
        ->assertSee('₱125.50')->assertSee('Additional checkout payment: Extra towel');
});

test('room views show a live cleaning countdown based on the server time', function () {
    Carbon::setTestNow('2026-10-24 12:00:00');

    try {
        $room = adminDayRoom('countdown-visible-room');
        $propertyNow = PropertyTime::now();
        RoomBlock::create([
            'room_id' => $room->id,
            'status' => 'cleaning',
            'starts_at' => $propertyNow->copy()->subMinutes(14)->subSeconds(37),
            'ends_at' => $propertyNow->copy()->addMinutes(5)->addSeconds(23),
        ]);
        $admin = User::factory()->create(['is_admin' => true]);
        $housekeeping = User::factory()->create(['staff_role' => 'housekeeping', 'is_admin' => false]);

        $adminView = $this->actingAsStaff($admin)
            ->get(route('admin.rooms'))
            ->assertOk()
            ->assertSee('data-cleaning-countdown', false)
            ->assertSee('data-remaining-seconds="323"', false)
            ->assertSee('data-countdown-value', false)
            ->assertSee('05:23')
            ->assertSee('js/cleaning-countdown.js', false);

        expect($adminView->getContent())->toContain('Cleaning');

        $this->actingAsStaff($housekeeping)
            ->get(route('admin.rooms'))
            ->assertOk()
            ->assertSee('data-cleaning-countdown', false)
            ->assertSee('data-remaining-seconds="323"', false)
            ->assertSee('data-countdown-value', false)
            ->assertSee('05:23')
            ->assertSee('js/cleaning-countdown.js', false);
    } finally {
        Carbon::setTestNow();
    }
});

test('checkout completion logs unassigned shortages exactly once without changing stock', function () {
    $room = adminDayRoom('checkout-shortage-room');
    $booking = adminDayBooking($room, User::factory()->create(), ['status' => 'cancelled']);
    $now = PropertyTime::now();
    $block = RoomBlock::create(['room_id' => $room->id, 'status' => 'cleaning', 'starts_at' => $now->copy()->subHour(), 'ends_at' => $now->copy()->addHour()]);
    \App\Models\CheckoutRoomCheckup::start($booking, $block);
    $checkup = $block->checkoutCheckup()->firstOrFail();
    $url = route('admin.room-operations.checkups.update', $checkup);
    $details = collect(\App\Models\CheckoutRoomCheckup::CHECKS)->collapse()->map(fn () => ['status' => 'checked'])->all();
    $details['towels'] = ['status' => 'missing', 'notes' => 'Short after checkout'];
    $details['tissue'] = ['status' => 'missing'];
    $payload = ['mode' => 'complete', 'details' => $details];
    $stockBefore = \Illuminate\Support\Facades\DB::table('inventory_items')->orderBy('id')->pluck('stock', 'id')->all();
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $this->get(route('admin.room-operations.checkups.show', $checkup))
        ->assertOk()->assertSee('Confirm missing items')->assertSee('missing_quantities[towels]', false);
    $this->patch($url, $payload + ['missing_quantities' => ['towels' => 3, 'tissue' => 1]])->assertSessionHasErrors();
    $this->patch($url, $payload + ['missing_quantities' => ['towels' => 2]])->assertSessionHasErrors();
    $this->patch($url, $payload + ['missing_quantities' => ['towels' => 2, 'tissue' => 1]])->assertRedirect()->assertSessionHasNoErrors();
    $this->patch($url, $payload + ['missing_quantities' => ['towels' => 2, 'tissue' => 1]])->assertUnprocessable();
    $this->assertDatabaseCount('checkout_missing_items', 2);
    $this->assertDatabaseHas('checkout_missing_items', ['checkup_id' => $checkup->id, 'item_key' => 'towels', 'missing_quantity' => 2]);
    $this->assertDatabaseMissing('room_inventory', ['room_id' => $room->id]);
    expect(\Illuminate\Support\Facades\DB::table('inventory_items')->orderBy('id')->pluck('stock', 'id')->all())->toBe($stockBefore);
    $this->get(route('admin.room-operations', ['view' => 'missing-items', 'room_id' => $room->id]))
        ->assertOk()->assertSee('Short after checkout')->assertSee('Towels')->assertSee('Tissue');
    $this->get(route('admin.room-operations', ['view' => 'missing-items', 'item_id' => 'checkout:towels']))
        ->assertOk()->assertViewHas('missingItems', fn ($items) => $items->total() === 1);
});

test('rooms show checkout checkups without the redundant inspection checklist card', function () {
    $room = adminDayRoom('checkup-priority-room');
    $booking = adminDayBooking($room, User::factory()->create(), ['status' => 'cancelled']);
    $now = PropertyTime::now();
    $block = RoomBlock::create(['room_id' => $room->id, 'status' => 'cleaning', 'starts_at' => $now->copy()->subHours(3), 'ends_at' => $now->copy()->subHour()]);
    \App\Models\CheckoutRoomCheckup::start($booking, $block);
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]))->get(route('admin.rooms'))->assertOk()
        ->assertSeeInOrder(['aria-label="Checkout room checkups"', 'Overdue since', 'Open checkout checkup'], false)
        ->assertSee('data-room-filter="reserved"', false)->assertSee('Close room details')
        ->assertSee('Equipment & amenities')->assertDontSee('Open inspection checklist');
});

test('scheduled cleaning and maintenance blocks do not show a live cleaning countdown', function () {
    Carbon::setTestNow('2026-10-24 12:00:00');

    try {
        $propertyNow = PropertyTime::now();
        $futureCleaningRoom = adminDayRoom('future-cleaning-room');
        RoomBlock::create([
            'room_id' => $futureCleaningRoom->id,
            'status' => 'cleaning',
            'starts_at' => $propertyNow->copy()->addMinutes(10),
            'ends_at' => $propertyNow->copy()->addMinutes(30),
        ]);
        $maintenanceRoom = adminDayRoom('maintenance-room');
        RoomBlock::create([
            'room_id' => $maintenanceRoom->id,
            'status' => 'maintenance',
            'starts_at' => $propertyNow->copy()->subMinutes(5),
            'ends_at' => $propertyNow->copy()->addMinutes(30),
        ]);
        $housekeeping = User::factory()->create(['staff_role' => 'housekeeping', 'is_admin' => false]);

        $this->actingAsStaff($housekeeping)
            ->get(route('admin.rooms'))
            ->assertOk()
            ->assertDontSee('data-cleaning-countdown', false)
            ->assertSee('Cleaning scheduled')
            ->assertSee('Maintenance scheduled');
    } finally {
        Carbon::setTestNow();
    }
});

test('front desk room operations shows a live countdown for active cleaning blocks', function () {
    Carbon::setTestNow('2026-10-24 12:00:00');

    try {
        $propertyNow = PropertyTime::now();
        $room = adminDayRoom('frontdesk-cleaning-countdown-room');
        RoomBlock::create([
            'room_id' => $room->id,
            'status' => 'cleaning',
            'starts_at' => $propertyNow->copy()->subHours(1)->subMinutes(54)->subSeconds(37),
            'ends_at' => $propertyNow->copy()->addMinutes(5)->addSeconds(23),
            'notes' => 'Automatic 2-hour cleaning period after check-out.',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAsStaff($admin)
            ->get(route('admin.frontdesk'))
            ->assertOk()
            ->assertSee('data-cleaning-countdown', false)
            ->assertSee('data-remaining-seconds="323"', false)
            ->assertSee('05:23')
            ->assertSee('js/cleaning-countdown.js', false);
    } finally {
        Carbon::setTestNow();
    }
});

test('booking cancellation uses the in-page confirmation and explains refunds are separate', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $guest = User::factory()->create(['name' => 'Jordan Lee']);
    $room = adminDayRoom('cancel-confirmation-room');
    $booking = adminDayBooking($room, $guest, ['status' => 'confirmed']);

    $this->actingAsStaff($admin)
        ->get(route('admin.bookings'))
        ->assertOk()
        ->assertSee('id="bk-action-dialog"', false)
        ->assertSee('data-bk-action="cancelled"', false)
        ->assertSee('data-bk-warning', false)
        ->assertSee($booking->reference)
        ->assertDontSee('onsubmit="return confirm(\'Cancel this booking?\')"', false);
});

test('bookings page navigation reaches every record with the default page size', function () {
    Carbon::setTestNow('2026-10-23 12:00:00');

    try {
        $admin = User::factory()->create(['is_admin' => true]);
        $guest = User::factory()->create(['name' => 'Reservation guest']);

        for ($index = 1; $index <= 29; $index++) {
            $room = adminDayRoom('booking-list-room-'.$index);
            $timestamp = now()->addSeconds($index);
            adminDayBooking($room, $guest, [
                'guest_name' => 'Reservation '.$index,
                'guest_email' => 'reservation'.$index.'@example.test',
                'check_in' => now()->addDays(30 - $index)->toDateString(),
                'check_out' => now()->addDays(31 - $index)->toDateString(),
                'check_in_at' => now()->addDays(30 - $index),
                'check_out_at' => now()->addDays(31 - $index),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }

        $firstPage = $this->actingAsStaff($admin)
            ->get(route('admin.bookings'))
            ->assertOk()
            ->assertSee('Showing 1–25 of 29')
            ->assertSee('booking_page=2', false)
            ->assertSee('Next')
            ->assertSee('Rows per page');
        preg_match_all('/reservation\d+@example\.test/', $firstPage->getContent(), $firstPageEmails);
        expect($firstPageEmails[0])->toHaveCount(25);
        expect($firstPageEmails[0][0])->toBe('reservation29@example.test');
        $firstPage->assertSee('Newest booked first');

        $byStay = $this->get(route('admin.bookings', ['sort' => 'stay', 'direction' => 'desc']))->assertOk();
        expect($byStay->viewData('individualBookings')->first()->guest_email)->toBe('reservation1@example.test');

        $secondPage = $this->actingAsStaff($admin)
            ->get(route('admin.bookings', ['booking_page' => 2]))
            ->assertOk()
            ->assertSee('Showing 26–29 of 29')
            ->assertSee('Previous');
        preg_match_all('/reservation\d+@example\.test/', $secondPage->getContent(), $secondPageEmails);
        expect($secondPageEmails[0])->toHaveCount(4);
        expect(array_unique(array_merge($firstPageEmails[0], $secondPageEmails[0])))->toHaveCount(29);
    } finally {
        Carbon::setTestNow();
    }
});

test('bookings page keeps a chosen page size while navigating and can show all records', function () {
    Carbon::setTestNow('2026-10-23 12:00:00');

    try {
        $admin = User::factory()->create(['is_admin' => true]);
        $guest = User::factory()->create(['name' => 'Reservation guest']);

        for ($index = 1; $index <= 16; $index++) {
            $room = adminDayRoom('booking-page-size-room-'.$index);
            $timestamp = now()->addSeconds($index);
            adminDayBooking($room, $guest, [
                'guest_name' => 'Reservation '.$index,
                'guest_email' => 'reservation'.$index.'@example.test',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }

        $firstPage = $this->actingAsStaff($admin)
            ->get(route('admin.bookings', ['per_page' => 15]))
            ->assertOk()
            ->assertSee('Showing 1–15 of 16')
            ->assertSee('booking_page=2', false);
        preg_match('/href="([^"]*booking_page=2[^"]*)"/', $firstPage->getContent(), $nextPageLink);
        parse_str(parse_url(html_entity_decode($nextPageLink[1]), PHP_URL_QUERY), $nextPageQuery);
        expect($nextPageQuery)->toMatchArray(['per_page' => '15', 'booking_page' => '2']);
        preg_match_all('/reservation\d+@example\.test/', $firstPage->getContent(), $firstPageEmails);
        expect($firstPageEmails[0])->toHaveCount(15);

        $secondPage = $this->actingAsStaff($admin)
            ->get(route('admin.bookings', ['per_page' => 15, 'booking_page' => 2]))
            ->assertOk()
            ->assertSee('Showing 16–16 of 16');
        preg_match_all('/reservation\d+@example\.test/', $secondPage->getContent(), $secondPageEmails);
        expect($secondPageEmails[0])->toHaveCount(1);
        expect(array_diff($secondPageEmails[0], $firstPageEmails[0]))->toBe($secondPageEmails[0]);

        $allOnOnePage = $this->actingAsStaff($admin)
            ->get(route('admin.bookings', ['per_page' => 50]))
            ->assertOk()
            ->assertSee('Showing 1–16 of 16');
        preg_match_all('/reservation\d+@example\.test/', $allOnOnePage->getContent(), $allPageEmails);
        expect($allPageEmails[0])->toHaveCount(16);
    } finally {
        Carbon::setTestNow();
    }
});

test('payment status changes show a clear in-page confirmation for paid and unpaid records', function () {
    Carbon::setTestNow('2026-10-23 12:00:00');

    try {
        $admin = User::factory()->create(['is_admin' => true]);
        $guest = User::factory()->create(['name' => 'Jordan Lee']);
        $unpaidRoom = adminDayRoom('manual-payment-room');
        $paidRoom = adminDayRoom('recorded-payment-room');
        adminDayBooking($unpaidRoom, $guest, ['status' => 'confirmed', 'payment_status' => 'pending']);
        adminDayBooking($paidRoom, $guest, ['status' => 'confirmed', 'payment_status' => 'paid']);

        $this->actingAsStaff($admin)
            ->get(route('admin.bookings'))
            ->assertOk()
            ->assertSee('data-confirm-title="Update payment record?"', false)
            ->assertSee('data-confirm-message="Mark this payment as paid? This records the payment manually and does not process a charge."', false)
            ->assertSee('data-confirm-action="Mark paid"', false)
            ->assertSee('data-confirm-message="Mark this payment as unpaid? This changes only the payment record; it does not issue a refund."', false)
            ->assertSee('data-confirm-action="Mark unpaid"', false)
            ->assertDontSee('Update this payment record?', false);
    } finally {
        Carbon::setTestNow();
    }
});

test('staff can complete a busy-day booking workflow without creating conflicts', function () {
    Mail::fake();
    $admin = User::factory()->create(['is_admin' => true]);
    $guest = User::factory()->create();
    $activeRoom = adminDayRoom('busy-active-room');
    $freeRoom = adminDayRoom('busy-free-room', 3);
    $arrival = adminDayBooking($activeRoom, $guest, ['status' => 'confirmed']);
    $request = adminDayBooking($freeRoom, $guest, [
        'check_in_at' => now()->addDays(2)->startOfHour(),
        'check_out_at' => now()->addDays(3)->startOfHour(),
        'check_in' => now()->addDays(2)->toDateString(),
        'check_out' => now()->addDays(3)->toDateString(),
    ]);
    $review = Review::create([
        'booking_id' => $request->id,
        'room_id' => $freeRoom->id,
        'user_id' => $guest->id,
        'guest_name' => $guest->name,
        'rating' => 5,
        'comment' => 'Great stay.',
        'status' => 'pending',
    ]);

    $this->actingAsStaff($admin);
    $this->get(route('admin.dashboard'))->assertOk();
    $this->get(route('admin.bookings'))->assertOk()->assertDontSee('@if');
    $this->get(route('admin.rooms'))->assertOk();
    $this->get(route('admin.walk-ins.create'))->assertOk();
    $this->get(route('admin.reports', ['period' => 'daily', 'metric' => 'earnings']))->assertOk();

    $this->patch(route('admin.bookings.update', $request), ['status' => 'confirmed'])
        ->assertRedirect();
    expect($request->fresh()->status)->toBe('confirmed');

    $this->post(route('admin.bookings.check-in', $arrival), ['action' => 'check_in'])
        ->assertRedirect();
    expect($arrival->fresh()->checked_in_at)->not->toBeNull();

    $this->patch(route('admin.bookings.update', $arrival), ['status' => 'cancelled'])
        ->assertStatus(422);
    expect($arrival->fresh()->status)->toBe('confirmed');

    $this->post(route('admin.bookings.check-out', $arrival), ['action' => 'check_out'])
        ->assertRedirect();
    expect($arrival->fresh()->checked_out_at)->not->toBeNull();
    expect(RoomBlock::where('room_id', $activeRoom->id)->where('status', 'cleaning')->exists())->toBeTrue();

    $this->patch(route('admin.rooms.status', $freeRoom), [
        'operational_status' => 'maintenance',
        'operational_starts_at' => now()->addDays(2)->startOfHour()->toDateTimeString(),
        'operational_until' => now()->addDays(2)->addHour()->startOfHour()->toDateTimeString(),
    ])->assertSessionHasErrors('operational_until');

    $this->patch(route('admin.rooms.status', $freeRoom), [
        'operational_status' => 'maintenance',
        'operational_starts_at' => now()->addDays(5)->startOfHour()->toDateTimeString(),
        'operational_until' => now()->addDays(5)->addHours(2)->startOfHour()->toDateTimeString(),
        'notes' => 'Aircon service',
    ])->assertRedirect();
    expect(RoomBlock::where('room_id', $freeRoom->id)->where('status', 'maintenance')->exists())->toBeTrue();

    $this->patch(route('admin.rooms.status', $freeRoom), [
        'operational_status' => 'cleaning',
        'operational_date' => now()->addDays(7)->toDateString(),
        'operational_start_time' => '08:00',
        'operational_end_time' => '17:00',
    ])->assertRedirect();
    expect(RoomBlock::where('room_id', $freeRoom->id)->where('status', 'cleaning')->exists())->toBeTrue();

    $this->patch(route('admin.reviews.update', $review), [
        'status' => 'approved',
        'guest_name' => $review->guest_name,
        'comment' => $review->comment,
        'privacy_checked' => '1',
    ])
        ->assertRedirect();
    expect($review->fresh()->status)->toBe('approved');

    $this->post(route('admin.walk-ins.store'), [
        'room_id' => $activeRoom->id,
        'guest_name' => 'Walk-in Guest',
        'guest_email' => $guest->email,
        'guest_phone' => '09170000000',
        'guests' => 1,
        'check_in' => now()->toDateString(),
        'check_out' => now()->addDay()->toDateString(),
        'check_in_time' => now()->format('H:i'),
        'check_out_time' => now()->addHour()->format('H:i'),
    ])->assertSessionHasErrors('room_id');

    expect(ActivityLog::whereIn('event', ['booking_confirmed', 'checked_in', 'checked_out', 'review_approved'])->count())->toBe(4);
});

test('staff can redact or remove sensitive review comments before publishing the rating', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $guest = User::factory()->create(['name' => 'Sam Guest']);
    $room = adminDayRoom('review-redaction-room');
    $redactedBooking = adminDayBooking($room, $guest);
    $sensitiveComment = 'Lovely room. Please call me at 09171234567 or email sam.private@example.test.';
    $redactedReview = Review::create([
        'booking_id' => $redactedBooking->id,
        'room_id' => $room->id,
        'user_id' => $guest->id,
        'guest_name' => $guest->name,
        'rating' => 5,
        'comment' => $sensitiveComment,
        'status' => 'pending',
    ]);

    $this->actingAsStaff($admin)
        ->get(route('admin.bookings'))
        ->assertOk()
        ->assertSee('Name guests will see')
        ->assertSee('Public comment guests will see')
        ->assertSee('Clear this field to publish the rating only')
        ->assertSee('I checked that the name and comment are safe to publish')
        ->assertSee($sensitiveComment);

    $this->patch(route('admin.reviews.update', $redactedReview), [
        'status' => 'approved',
        'guest_name' => 'Verified guest',
        'comment' => 'Lovely room. Contact details removed.',
    ])->assertSessionHasErrors('privacy_checked');

    expect($redactedReview->fresh()->status)->toBe('pending')
        ->and($redactedReview->fresh()->comment)->toBe($sensitiveComment);

    $this->patch(route('admin.reviews.update', $redactedReview), [
        'status' => 'approved',
        'guest_name' => 'Verified guest',
        'comment' => 'Lovely room. Contact details removed.',
        'privacy_checked' => '1',
    ])->assertRedirect();

    $blankRoom = adminDayRoom('review-rating-only-room');
    $blankBooking = adminDayBooking($blankRoom, $guest);
    $blankReview = Review::create([
        'booking_id' => $blankBooking->id,
        'room_id' => $blankRoom->id,
        'user_id' => $guest->id,
        'guest_name' => $guest->name,
        'rating' => 4,
        'comment' => 'Please do not publish my personal details.',
        'status' => 'pending',
    ]);

    $this->patch(route('admin.reviews.update', $blankReview), [
        'status' => 'approved',
        'guest_name' => 'Verified guest',
        'comment' => '',
        'privacy_checked' => '1',
    ])->assertRedirect();

    expect($redactedReview->fresh()->comment)->toBe('Lovely room. Contact details removed.')
        ->and($redactedReview->fresh()->guest_name)->toBe('Verified guest')
        ->and($blankReview->fresh()->comment)->toBeNull();

    $this->get(route('rooms.show', $room))
        ->assertOk()
        ->assertSee('Verified guest')
        ->assertSee('Lovely room. Contact details removed.')
        ->assertDontSee('Sam Guest')
        ->assertDontSee('09171234567')
        ->assertDontSee('sam.private@example.test')
        ->assertSee('★★★★★');
});

test('review moderation publishes every review and rejects hide actions', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $guest = User::factory()->create(['name' => 'Taylor Guest']);
    $room = adminDayRoom('transparent-reviews-room');
    $booking = adminDayBooking($room, $guest);
    $review = Review::create([
        'booking_id' => $booking->id,
        'room_id' => $room->id,
        'user_id' => $guest->id,
        'guest_name' => $guest->name,
        'rating' => 4,
        'comment' => 'The room was comfortable.',
        'status' => 'hidden',
    ]);

    $this->actingAsStaff($admin)
        ->get(route('admin.bookings'))
        ->assertOk()
        ->assertSee('1 to publish')
        ->assertSee('The room was comfortable.')
        ->assertDontSee('Hide review');

    $this->patch(route('admin.reviews.update', $review), ['status' => 'hidden'])
        ->assertSessionHasErrors('status');

    expect($review->fresh()->status)->toBe('hidden');

    $this->patch(route('admin.reviews.update', $review), [
        'status' => 'approved',
        'guest_name' => 'Verified guest',
        'comment' => 'The room was comfortable.',
        'privacy_checked' => '1',
    ])->assertRedirect();

    expect($review->fresh()->status)->toBe('approved');
});

test('dashboard status popup saves through the booking workflow and returns validation errors', function () {
    Mail::fake();
    $room = adminDayRoom('overview-status-popup');
    $booking = adminDayBooking($room, User::factory()->create(), [
        'status' => 'pending',
        'deposit_amount' => 150,
        'deposit_status' => 'awaiting_payment',
    ]);
    $this->actingAsStaff(User::factory()->create(['is_admin' => true]));
    $url = route('admin.bookings.update', $booking);

    $this->patchJson($url, ['status' => 'confirmed'])
        ->assertUnprocessable()->assertJsonValidationErrors('status');
    $this->patchJson($url, ['status' => 'cancelled', 'staff_note' => 'Guest requested cancellation'])
        ->assertOk()->assertJsonPath('status', 'cancelled');
    $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled']);
    expect($booking->fresh()->staff_notes)->toContain('Guest requested cancellation');
});

test('bookings filters by phone and payment and serves the drawer through the details route', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $guest = User::factory()->create();
    $room = adminDayRoom('bookings-filter-drawer');
    $match = adminDayBooking($room, $guest, [
        'status' => 'cancelled', 'guest_phone' => '09170001234', 'payment_status' => 'partial',
    ]);
    adminDayBooking($room, $guest, [
        'status' => 'cancelled', 'guest_phone' => '09170001234', 'payment_status' => 'refunded',
    ]);

    $this->actingAsStaff($admin)->get(route('admin.bookings', ['search' => '0001234', 'payment' => 'partial']))
        ->assertOk()->assertSee('Showing 1–1 of 1')->assertSee($match->reference);
    $this->get(route('admin.bookings.show', [$match, 'drawer' => 1]))
        ->assertOk()->assertSee('class="bk-record"', false)->assertSee('09170001234')
        ->assertDontSee('class="cs-shell', false);
});
