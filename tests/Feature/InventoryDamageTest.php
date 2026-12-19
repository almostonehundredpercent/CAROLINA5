<?php

use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\User;
use App\Services\CleaningStockLoans;
use App\Services\InventoryDamage;
use App\Services\InventoryValue;
use App\Support\PropertyTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

describe('Isolation', function () {
    it('returns released loans to stock and records replacement disposal only once', function () {
        $damage = app(InventoryDamage::class);
        $id = $damage->file($this->actor, ($this->issue)());
        $damage->resolve($this->actor, $id, ['action' => 'release', 'quantity' => 1, 'operation_id' => 'release']);
        $this->assertDatabaseHas('inventory_items', ['id' => $this->item, 'stock' => 5]);
        $this->assertDatabaseMissing('cleaning_stock_loans', ['inventory_item_id' => $this->item]);
        $next = $damage->file($this->actor, ['request_key' => 'next'] + $this->data);
        $damage->resolve($this->actor, $next, ['action' => 'replace', 'quantity' => 1, 'operation_id' => 'replacement']);
        $this->assertDatabaseHas('property_damage_reports', ['id' => $next, 'replacement_needed' => 1, 'disposed_quantity' => 1]);
        $this->assertDatabaseHas('inventory_damage_outcomes', ['report_id' => $next, 'action' => 'replace', 'stock_delta' => 0, 'location_delta' => 0]);
        $this->actingAsStaff($this->actor);
        $this->get(route('admin.room-operations.damage'))->assertOk();
    });

    beforeEach(function () {
        $this->actor = User::factory()->create(['is_admin' => true]);
        $this->room = Room::create(['name' => 'Test', 'slug' => 'damage-test', 'room_type' => 'Fan room', 'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450, 'is_active' => true]);
        $this->item = DB::table('inventory_items')->insertGetId(['name' => 'Test broom', 'category' => 'cleaning', 'unit' => 'Piece', 'stock' => 5, 'minimum' => 0]);
        $this->block = RoomBlock::create(['room_id' => $this->room->id, 'status' => 'cleaning', 'starts_at' => PropertyTime::now()->subHour(), 'ends_at' => PropertyTime::now()->addHour()]);
        $this->data = ['inventory_item_id' => $this->item, 'source' => 'stockroom', 'quantity' => 1, 'damage_type' => 'destroyed', 'description' => 'Broken', 'action_required' => 'replacement', 'reported_on' => PropertyTime::today(), 'request_key' => 'test'];
        $this->loans = app(CleaningStockLoans::class);
        $this->issue = function () {
            $this->loans->assign($this->block, [$this->item], $this->actor->id);

            return ['source' => 'cleaning', 'room_id' => $this->room->id, 'room_block_id' => $this->block->id, 'generation' => DB::table('cleaning_stock_loans')->where('inventory_item_id', $this->item)->value('generation')] + $this->data;
        };
    });

    it('Visibility links staff screens and protects costs and replacement alerts', function () {
        $this->actingAsStaff($this->actor);
        DB::table('inventory_items')->where('id', $this->item)->update(['minimum' => 4, 'average_cost' => 150]);
        $this->get(route('admin.inventory'))->assertOk()->assertSee('pick=stockroom');
        $this->get(route('admin.room-operations'))->assertOk()->assertSee('Report damage');
        $this->get(route('admin.room-operations.damage'))->assertOk()->assertSee('5 eligible');
        $service = app(InventoryDamage::class);
        $id = $service->file($this->actor, ['estimated_cost' => '1234.00'] + $this->data);
        expect(fn () => $service->file($this->actor, ['estimated_cost' => '1234.01'] + $this->data))->toThrow(ValidationException::class);
        $service->file($this->actor, ['estimated_cost' => '1234.0'] + $this->data);
        $service->resolve($this->actor, $id, ['action' => 'replace', 'operation_id' => 'approve', 'quantity' => 1]);
        expect(DB::table('activity_logs')->where('event', 'inventory_low_stock')->count())->toBe(1);
        foreach (['notifications', 'notifications.preview', 'notifications.recent'] as $page) {
            $this->get(route('admin.'.$page, ['after' => 0]))->assertOk()->assertSee('Replacement needed');
        }
        foreach (['inventory', 'reports'] as $page) {
            $this->get(route('admin.'.$page, ['valuation' => $this->item]))->assertOk()->assertSee('₱600.00')->assertSee('₱150.00')->assertSee('1 outstanding');
        }
        $this->get(route('admin.decision-support'))->assertOk()->assertSee('Scheduled demand');
        $this->actingAsStaff(User::factory()->create(['staff_role' => 'housekeeping']));
        $this->get(route('admin.room-operations.damage'))->assertOk()->assertDontSee('1,234.00')->assertDontSee('Restock replacement');
        $this->get(route('admin.notifications'))->assertDontSee('Replacement needed');
        $this->post(route('admin.inventory.fulfill', $id))->assertForbidden();
    });

    it('Visibility links active tools and permanent room assignments', function () {
        $this->actingAsStaff($this->actor);
        $loan = ($this->issue)();
        $this->get(route('admin.frontdesk'))->assertOk()->assertSee($loan['generation']);
        $this->get(route('admin.room-operations.damage', ['pick'=>'cleaning-'.$loan['generation']]))
            ->assertOk()->assertSee('name="generation" value="'.$loan['generation'].'"', false)->assertSee('1 eligible');
        $id = DB::table('room_inventory')->insertGetId(['inventory_item_id' => $this->item, 'room_id' => $this->room->id, 'quantity' => 1]);
        $this->get(route('admin.room-operations', ['view' => 'checklists', 'room_id' => $this->room->id]))->assertOk()->assertSee('pick=room-'.$id);
    });

    it('Purchase freezes broom loss and records one receipt on retry', function () {
        $this->actingAsStaff($this->actor);
        DB::table('inventory_items')->where('id', $this->item)->update(['stock' => 0]);
        $url = route('admin.inventory.move', $this->item);
        $base = ['action' => 'receive', 'purchase_source' => 'Personal Funds'];
        $this->post($url, $base + ['amount' => 5, 'unit_price' => '150'])->assertSessionHasNoErrors();
        $damage = app(InventoryDamage::class);
        $id = $damage->file($this->actor, ($this->issue)());
        $damage->resolve($this->actor, $id, ['action' => 'replace', 'quantity' => 1, 'operation_id' => 'r']);
        $receipt = $base + ['amount' => 1, 'unit_price' => '175', 'damage_report_id' => $id, 'request_key' => 'receipt'];
        $this->post($url, $receipt)->assertSessionHasNoErrors();
        $this->post($url, $receipt);
        expect(DB::table('inventory_items')->find($this->item)->stock)->toBe(5);
        expect(app(InventoryValue::class)->snapshot($this->item))->toMatchArray(['usable_centavos' => 77500, 'loss_centavos' => 15000, 'purchase_centavos' => 92500, 'replacement_centavos' => 17500]);
        DB::table('property_damage_reports')->where('id', $id)->update(['actual_cost' => 175]);
        $this->get(route('admin.reports.equipment'))->assertViewHas('repairExpenses', fn ($expenses) => $expenses->isEmpty());
    });

    it('Purchase rejects prior-period replacements without changing stock, expenses or need', function () {
        $this->actingAsStaff($this->actor);
        $url = route('admin.inventory.move', $this->item);
        $damage = app(InventoryDamage::class);
        $id = $damage->file($this->actor, $this->data);
        $damage->resolve($this->actor, $id, ['action' => 'replace', 'quantity' => 1, 'operation_id' => 'replace']);
        $receipt = ['action' => 'receive', 'amount' => 1, 'unit_price' => '175', 'purchase_source' => 'Business Funds'];
        $past = ['movement_date' => PropertyTime::now()->subYear()->toDateString()];
        $linked = ['damage_report_id' => $id, 'request_key' => 'current'] + $receipt;
        $this->post($url, $past + $linked)->assertSessionHasErrors('movement_date');
        $this->assertDatabaseHas('inventory_items', ['id' => $this->item, 'stock' => 4]);
        $this->assertDatabaseHas('property_damage_reports', ['id' => $id, 'replacement_needed' => 1]);
        expect(app(InventoryValue::class)->snapshot($this->item)['purchase_centavos'])->toBe(0);
        $this->post($url, $linked)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventory_movements', ['damage_report_id' => $id, 'movement_date' => PropertyTime::today()]);
        $this->post($url, $past + $receipt)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventory_movements', $past + ['inventory_item_id' => $this->item, 'damage_report_id' => null]);
    });

    it('Purchase keeps unknown opening until verified', function () {
        $value = app(InventoryValue::class);
        expect($value->snapshot($this->item)['usable_centavos'])->toBeNull();
        $this->actingAsStaff($this->actor);
        $this->post(route('admin.inventory.opening', $this->item), ['unit_cost' => '12.34', 'owned' => 5])->assertSessionHasNoErrors();
        expect($value->snapshot($this->item)['usable_centavos'])->toBe(6170);
    });

    it('Purchase rejects wrong items, overfill and insufficient stock then allows split room receipts', function () {
        $this->actingAsStaff($this->actor);
        $url = route('admin.inventory.move', $this->item);
        $this->post($url, ['action' => 'assign', 'amount' => 5, 'room_id' => $this->room->id])->assertSessionHasNoErrors();
        $damage = app(InventoryDamage::class);
        $id = $damage->file($this->actor, ['source' => 'room', 'room_id' => $this->room->id, 'assignment_id' => DB::table('room_inventory')->where('inventory_item_id', $this->item)->value('id'), 'quantity' => 2] + $this->data);
        $damage->resolve($this->actor, $id, ['action' => 'replace', 'quantity' => 2, 'operation_id' => 'r']);
        expect(fn () => $damage->fulfill($this->actor, $id, 1, null, 'stock'))->toThrow(ValidationException::class);
        $receipt = ['action' => 'receive', 'purchase_source' => 'Personal Funds', 'unit_price' => 10, 'damage_report_id' => $id, 'request_key' => 'first', 'amount' => 1];
        $other = DB::table('inventory_items')->insertGetId(['name' => 'Other broom', 'category' => 'cleaning', 'unit' => 'Piece', 'stock' => 0, 'minimum' => 0]);
        $this->post(route('admin.inventory.move', $other), $receipt)->assertSessionHasErrors();
        $this->post($url, ['amount' => 3] + $receipt)->assertSessionHasErrors();
        $this->post($url, $receipt)->assertSessionHasNoErrors();
        $this->post($url, ['request_key' => 'second'] + $receipt)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('room_inventory', ['inventory_item_id' => $this->item, 'quantity' => 5]);
        $this->assertDatabaseHas('inventory_items', ['id' => $this->item, 'stock' => 0]);
        $this->assertDatabaseHas('property_damage_reports', ['id' => $id, 'replacement_needed' => 0]);
        expect(app(InventoryValue::class)->snapshot($this->item)['usable_centavos'])->toBeNull();
    });

    it('never returns a destroyed loan or deducts a replay twice', function () {
        $data = ($this->issue)();
        $damage = app(InventoryDamage::class);
        $id = $damage->file($this->actor, $data);
        expect($damage->file($this->actor, $data))->toBe($id);
        $this->block->update(['completed_at' => now()]);
        $this->loans->sync();
        $this->loans->sync();
        expect(DB::table('inventory_items')->find($this->item)->stock)->toBe(4);
        expect(DB::table('property_damage_reports')->find($id)->isolated_quantity)->toBe(1);
    });

    it('rejects returned and reissued loans', function () {
        $data = ($this->issue)();
        $this->block->update(['completed_at' => now()]);
        $this->loans->sync();
        $file = fn () => app(InventoryDamage::class)->file($this->actor, $data);
        expect($file)->toThrow(ValidationException::class);
        $this->block->update(['completed_at' => null]);
        ($this->issue)();
        expect($file)->toThrow(ValidationException::class);
    });

    it('excludes reserved quantities', function () {
        $this->block->delete();
        $booking = Booking::create(['user_id' => $this->actor->id, 'room_id' => $this->room->id, 'guest_name' => 'Test', 'guest_email' => 'test@example.com', 'guest_phone' => '09171234567', 'check_in' => today(), 'check_out' => today()->addDay(), 'guests' => 1, 'nights' => 1, 'total_amount' => 1000, 'payment_method' => 'cash', 'status' => 'pending']);
        DB::table('booking_supplies')->insert(['booking_id' => $booking->id, 'inventory_item_id' => $this->item, 'quantity' => 5]);
        expect(fn () => app(InventoryDamage::class)->file($this->actor, $this->data))->toThrow(ValidationException::class);
    });

    it('preserves legacy rows and restricts decisions including status shortcuts', function () {
        $legacy = DB::table('property_damage_reports')->insertGetId(['room_id' => $this->room->id, 'item' => 'Test broom', 'reported_on' => today(), 'description' => 'Test', 'action_required' => 'repair', 'damage_type' => 'major']);
        $damage = app(InventoryDamage::class);
        $id = $damage->file($this->actor, $this->data);
        $staff = User::factory()->create(['staff_role' => 'housekeeping']);
        $this->actingAsStaff($staff);
        foreach ([$legacy, $id] as $report) {
            $this->patch(route('admin.room-operations.damage.update', $report), ['status' => 'replaced'])->assertForbidden();
        }
        $this->assertDatabaseHas('property_damage_reports', ['id' => $legacy, 'quantity' => 1, 'isolated_quantity' => 0, 'status' => 'pending']);
        expect(fn () => $damage->resolve($staff, $id, ['action' => 'dispose', 'quantity' => 1, 'operation_id' => 'deny']))->toThrow(HttpException::class);
    });

    it('repairs partially, disposes once and only opens approved needs', function () {
        $damage = app(InventoryDamage::class);
        $id = $damage->file($this->actor, ['quantity' => 3, 'damage_type' => 'major'] + $this->data);
        $decide = fn ($action, $quantity = 1) => $damage->resolve($this->actor, $id, ['action' => $action, 'quantity' => $quantity, 'operation_id' => $action]);
        $report = fn () => DB::table('property_damage_reports')->find($id);
        $decide('repair', 2);
        expect($report()->isolated_quantity)->toBe(1);
        $decide('dispose');
        expect($report()->replacement_needed)->toBe(0);
        expect(fn () => $decide('release'))->toThrow(ValidationException::class);
        $decide('approve_disposed');
        expect($report()->replacement_needed)->toBe(1);
        expect(fn () => $decide('approve_disposed'))->toThrow(ValidationException::class);
        expect(DB::table('inventory_items')->find($this->item)->stock)->toBe(4);
    });

    it('requires a single location for mixed holds and records approval at the disposal site', function () {
        $this->actingAsStaff($this->actor);
        $service = app(InventoryDamage::class);
        $id = $service->file($this->actor, ['quantity' => 2, 'damage_type' => 'minor'] + $this->data);
        $this->post(route('admin.inventory.move', $this->item), ['action' => 'assign', 'room_id' => $this->room->id, 'amount' => 1, 'minor_first' => true])->assertSessionHasNoErrors();
        $room = ['source' => 'room', 'room_id' => $this->room->id, 'assignment_id' => DB::table('room_inventory')->where('inventory_item_id', $this->item)->value('id')];
        $resolve = fn ($action, $key, $location = []) => $service->resolve($this->actor, $id, ['action' => $action, 'operation_id' => $key, 'quantity' => 1] + $location);
        $resolve('escalate', 'first', $room);
        $resolve('escalate', 'second', ['source' => 'stockroom']);
        expect(fn () => $resolve('release', 'ambiguous'))->toThrow(ValidationException::class);
        expect(fn () => $resolve('dispose', 'ambiguous'))->toThrow(ValidationException::class);
        $resolve('dispose', 'room', $room);
        $resolve('dispose', 'stock', ['source' => 'stockroom']);
        expect(fn () => $resolve('approve_disposed', 'ambiguous'))->toThrow(ValidationException::class);
        $resolve('approve_disposed', 'room-approval', $room);
        $this->assertDatabaseHas('inventory_damage_outcomes', ['report_id' => $id, 'action' => 'approve_disposed'] + $room);
        expect(fn () => $resolve('approve_disposed', 'duplicate', $room))->toThrow(ValidationException::class);
    });

    it('never disposes held units to cover an excessive approval', function () {
        $service = app(InventoryDamage::class);
        $id = $service->file($this->actor, ['quantity' => 3] + $this->data);
        $resolve = fn ($action, $n) => $service->resolve($this->actor, $id, ['action' => $action, 'quantity' => $n, 'operation_id' => $action]);
        $resolve('dispose', 1);
        expect(fn () => $resolve('approve_disposed', 2))->toThrow(ValidationException::class);
        $resolve('approve_disposed', 1);
        $this->assertDatabaseHas('property_damage_reports', ['id' => $id, 'disposed_quantity' => 1, 'replacement_needed' => 1, 'isolated_quantity' => 2]);
        $resolve('replace', 2);
        $this->assertDatabaseHas('property_damage_reports', ['id' => $id, 'disposed_quantity' => 3, 'replacement_needed' => 3, 'isolated_quantity' => 0]);
    });

    it('isolates destroyed consumables without allowing minor flags', function () {
        DB::table('inventory_items')->where('id', $this->item)->update(['category' => 'amenities']);
        $service = app(InventoryDamage::class);
        expect(fn () => $service->file($this->actor, ['damage_type' => 'minor'] + $this->data))->toThrow(ValidationException::class);
        $service->file($this->actor, $this->data);
        $this->assertDatabaseHas('inventory_items', ['id' => $this->item, 'stock' => 4]);
    });

    it('blocks use below flagged stock', function () {
        $this->actingAsStaff($this->actor);
        app(InventoryDamage::class)->file($this->actor, ['damage_type' => 'minor'] + $this->data);
        $this->post(route('admin.inventory.move', $this->item), ['action' => 'use', 'amount' => 5])->assertSessionHasErrors();
        $this->assertDatabaseHas('inventory_items', ['id' => $this->item, 'stock' => 5]);
    });

    it('does not adopt a legacy cleaning loan on increase', function () {
        ($this->issue)();
        DB::table('cleaning_stock_loans')->where('inventory_item_id', $this->item)->update(['room_block_id' => null, 'generation' => null]);
        expect(fn () => $this->loans->assign($this->block, [$this->item], $this->actor->id, [$this->item => 2]))->toThrow(ValidationException::class);
        $this->assertDatabaseHas('cleaning_stock_loans', ['inventory_item_id' => $this->item, 'quantity' => 1, 'generation' => null]);
    });

    it('moves intact first and escalates only the minor units returned', function () {
        $damage = app(InventoryDamage::class);
        $id = $damage->file($this->actor, ['quantity' => 2, 'damage_type' => 'minor'] + $this->data);
        $this->loans->assign($this->block, [$this->item], $this->actor->id, [$this->item => 4]);
        $this->assertDatabaseHas('inventory_damage_flags', ['report_id' => $id, 'source' => 'cleaning', 'quantity' => 1]);
        $this->block->update(['completed_at' => now()]);
        $this->loans->sync();
        $damage->resolve($this->actor, $id, ['action' => 'escalate', 'source' => 'stockroom', 'quantity' => 2, 'operation_id' => 'escalate']);
        $this->assertDatabaseCount('inventory_damage_flags', 0);
        $this->assertDatabaseHas('inventory_items', ['id' => $this->item, 'stock' => 3]);
    });

    it('releases only to the original room once', function () {
        $assignment = DB::table('room_inventory')->insertGetId(['room_id' => $this->room->id, 'inventory_item_id' => $this->item, 'quantity' => 1]);
        $damage = app(InventoryDamage::class);
        $id = $damage->file($this->actor, ['room_id' => $this->room->id, 'source' => 'room', 'assignment_id' => $assignment] + $this->data);
        $this->assertDatabaseHas('room_inventory', ['id' => $assignment, 'quantity' => 0]);
        $release = fn () => $damage->resolve($this->actor, $id, ['action' => 'release', 'quantity' => 1, 'operation_id' => 'once']);
        $release();
        expect($release)->toThrow(ValidationException::class);
        $this->assertDatabaseHas('room_inventory', ['id' => $assignment, 'quantity' => 1]);
    });

    it('moves marked units through permanent assignments and rejects a status-only bypass', function () {
        $this->actingAsStaff($this->actor);
        $this->post(route('admin.room-operations.damage.store'), ['damage_type' => 'minor', 'quantity' => 2] + $this->data)->assertSessionHasNoErrors();
        $id = DB::table('property_damage_reports')->where('request_key', 'test')->value('id');
        $this->patch(route('admin.room-operations.damage.update', $id), ['status' => 'replaced'])->assertSessionHasErrors();
        $url = route('admin.inventory.move', $this->item);
        $this->post($url, ['action' => 'assign', 'room_id' => $this->room->id, 'amount' => 4])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventory_damage_flags', ['report_id' => $id, 'source' => 'room', 'quantity' => 1]);
        $this->post($url, ['action' => 'return', 'room_id' => $this->room->id, 'minor_first' => true, 'amount' => 1])->assertSessionHasNoErrors();
        expect(DB::table('inventory_damage_flags')->where('source', 'stockroom')->sum('quantity'))->toBe(2);
    });
});
