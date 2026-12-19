<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\CheckoutRoomCheckup;
use App\Models\RoomBlock;
use App\Models\FundAccount;
use App\Services\CarolRepairBuyingOptions;
use App\Services\CarolRepairReviewService;
use App\Services\CleaningStockLoans;
use App\Services\InventoryDamage;
use App\Services\InventoryValue;
use Brick\Math\BigDecimal;
use App\Services\FundBalanceService;
use App\Support\PropertyTime;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryOperationsController extends Controller
{
    public function assignCleaningTools(Request $request, RoomBlock $block, CleaningStockLoans $loans)
    {
        $data = $request->validate([
            'tool_ids' => 'required|array|min:1|max:100',
            'tool_ids.*' => 'required|integer|min:1|distinct',
            'tool_quantities' => 'sometimes|array|max:100',
            'tool_quantities.*' => 'required|integer|min:0|max:1000000',
        ]);
        $loans->assign($block, $data['tool_ids'], $request->user()->id, $data['tool_quantities'] ?? []);

        return redirect(route('admin.frontdesk').'#shift-operations')->with('success', 'Cleaning tools assigned. They will return when cleaning ends.');
    }

    public function recordCleaningMaterials(Request $request, RoomBlock $block)
    {
        $data = $request->validate([
            'submission' => 'required|uuid',
            'quantities' => 'sometimes|array|max:100',
            'quantities.*' => 'required|integer|min:0|max:1000000',
            'tool_ids' => 'sometimes|array|max:100',
            'tool_ids.*' => 'required|integer|min:1|distinct',
            'tool_quantities' => 'sometimes|array|max:100',
            'tool_quantities.*' => 'required|integer|min:0|max:1000000',
            'notes' => 'nullable|string|max:140',
        ]);
        $data['quantities'] = array_filter($data['quantities'] ?? [], static fn ($amount) => (int) $amount > 0);
        if (!$data['quantities'] && empty($data['tool_ids'])) {
            throw ValidationException::withMessages(['quantities' => 'Choose a tool or enter a consumable quantity.']);
        }
        $reason = 'Cleaning materials #'.$block->id.' / '.$data['submission'];
        DB::transaction(function () use ($request, $block, $data, $reason) {
            $cleaning = RoomBlock::query()->lockForUpdate()->findOrFail($block->id);
            abort_unless($cleaning->status === 'cleaning' && $cleaning->starts_at->lte(PropertyTime::now()), 404);
            if (DB::table('inventory_movements')->where('room_id', $cleaning->room_id)->where('reason', 'like', $reason.'%')->exists()) {
                return;
            }
            if (!empty($data['tool_ids'])) {
                app(CleaningStockLoans::class)->assign($cleaning, $data['tool_ids'], $request->user()->id, $data['tool_quantities'] ?? []);
            }
            $quantities = $data['quantities'];
            ksort($quantities, SORT_NUMERIC);
            foreach ($quantities as $id => $amount) {
                $item = ctype_digit((string) $id)
                    ? DB::table('inventory_items')->where('category', 'cleaning_consumables')->lockForUpdate()->find($id)
                    : null;
                if (!$item) {
                    throw ValidationException::withMessages(['quantities' => 'Choose a cleaning consumable from inventory.']);
                }
                $reserved = DB::table('booking_supplies')->where('inventory_item_id', $id)->whereNull('deducted')->sum('quantity');
                if ($item->stock - $reserved < $amount) {
                    throw ValidationException::withMessages(['quantities' => 'Not enough unreserved stock for '.$item->name.'. No materials were deducted.']);
                }
                DB::table('inventory_items')->where('id', $id)->decrement('stock', $amount, ['updated_at' => now()]);
                $this->movement($request, (int) $id, $cleaning->room_id, -(int) $amount, $reason.(empty($data['notes']) ? '' : ': '.$data['notes']));
            }
        }, 3);

        return redirect(route('admin.frontdesk').'#shift-operations')->with('success', 'Cleaning assignments and usage saved.');
    }

    public function inventory(Request $request)
    {
        $movementType = $request->query('movement_type', 'all');
        $movementGroups = ['all' => 'All movements', 'restock' => 'Restocks', 'transfers' => 'Room transfers', 'booking' => 'Booking supplies', 'opening' => 'Opening counts', 'other' => 'Other usage'];
        if (!is_string($movementType) || !array_key_exists($movementType, $movementGroups)) $movementType = 'all';
        $movementQuery = DB::table('inventory_movements');
        $classify = "CASE
            WHEN reason LIKE 'Delivery received%' THEN 'restock'
            WHEN reason LIKE 'Moved to room%' OR reason LIKE 'Returned to stockroom%' THEN 'transfers'
            WHEN reason LIKE 'Opening %' THEN 'opening'
            WHEN reason LIKE 'Stock used outside a booking%' THEN 'other'
            WHEN reason LIKE 'Check-in %' OR reason LIKE 'Checkup %'
                OR reason LIKE 'Unopened supplies returned after checkout%' OR reason LIKE '%booking%' THEN 'booking'
            ELSE 'other' END";
        if ($movementType !== 'all') $movementQuery->whereRaw("($classify) = ?", [$movementType]);
        $items = DB::table('inventory_items')->orderBy('category')->orderBy('name')->paginate(100);
        if ($movementType !== 'all') $items->appends('movement_type', $movementType);
        $categoryCounts = DB::table('inventory_items')->selectRaw('category, COUNT(*) AS item_count')->groupBy('category')->pluck('item_count', 'category');
        $roomAssignments = DB::table('room_inventory')
            ->join('rooms', 'rooms.id', '=', 'room_inventory.room_id')
            ->whereIn('inventory_item_id', $items->pluck('id'))->where('quantity', '>', 0)
            ->select('room_inventory.inventory_item_id', 'room_inventory.room_id', 'rooms.name as room_name', 'room_inventory.quantity', 'room_inventory.under_repair', 'room_inventory.damaged')
            ->addSelect(['last_assigned_at' => DB::table('inventory_movements')
                ->selectRaw('MAX(created_at)')
                ->whereColumn('inventory_movements.inventory_item_id', 'room_inventory.inventory_item_id')
                ->whereColumn('inventory_movements.room_id', 'room_inventory.room_id')
                ->where(fn ($moves) => $moves->where('reason', 'like', 'Moved to room%')
                    ->orWhere('reason', 'like', 'Opening room count (%')
                    ->orWhere('reason', 'like', 'Checkup #%% replenishment'))])
            ->get()->sortBy('room_name', SORT_NATURAL | SORT_FLAG_CASE);
        $itemNames = $items->pluck('name', 'id');
        $disposedCounts = DB::table('property_damage_reports')
            ->whereIn('inventory_item_id', $itemNames->keys())
            ->whereIn('inventory_condition', ['dispose', 'replace'])
            ->groupBy('inventory_item_id')->selectRaw('inventory_item_id, COUNT(*) AS total')->pluck('total', 'inventory_item_id');
        $shortages = $roomAssignments->isEmpty() ? collect() : $this->missingRecords()
            ->leftJoin('missing_item_resolutions as resolutions', function ($join) {
                $join->on('resolutions.source', '=', 'records.source')->on('resolutions.room_id', '=', 'records.room_id')
                    ->on('resolutions.record_id', '=', 'records.record_id')->on('resolutions.inspected_at', '=', 'records.inspected_at');
            })
            ->whereIn('records.room_id', $roomAssignments->pluck('room_id')->unique()->values())
            ->orderByDesc('records.inspected_at')->orderByDesc('records.record_id')
            ->get(['records.*', 'resolutions.outcome', 'resolutions.resolved_at'])->groupBy('room_id');
        // Index the first (newest) record for each identity once per room.
        $latestShortages = $shortages->map(function ($records) {
            $byIdentity = [];
            foreach ($records->values() as $rank => $record) {
                $identity = $record->item_id !== null
                    ? 'id:'.(int) $record->item_id
                    : 'name:'.$this->assignmentItemKey($record->item_name, $record->checkup_id !== null);
                $byIdentity[$identity] ??= ['rank' => $rank, 'record' => $record];
            }

            return $byIdentity;
        });
        $roomAssignments = $roomAssignments->map(function ($assignment) use ($latestShortages, $itemNames) {
            $name = $this->assignmentItemKey($itemNames[$assignment->inventory_item_id]);
            $roomShortages = $latestShortages->get($assignment->room_id, []);
            $byId = $roomShortages['id:'.(int) $assignment->inventory_item_id] ?? null;
            $byName = $roomShortages['name:'.$name] ?? null;
            // Each report describes a shortage, not a new stock movement. Use the latest
            // observation so an inspection and a missing report cannot deduct the same units twice.
            $latest = (($byId['rank'] ?? PHP_INT_MAX) < ($byName['rank'] ?? PHP_INT_MAX)
                ? $byId : $byName)['record'] ?? null;
            $missing = $latest && (!$latest->resolved_at || $latest->outcome === 'lost')
                ? min((int) $assignment->quantity, (int) $latest->missing_quantity) : 0;
            $assignment->missing_quantity = $missing;
            $assignment->available_quantity = max(0, (int) $assignment->quantity - $missing - $assignment->under_repair);
            $assignment->damaged_quantity = min($assignment->available_quantity, (int) $assignment->damaged);

            return $assignment;
        })->groupBy('inventory_item_id');
        $cleaningLoans = DB::table('cleaning_stock_loans as loans')
            ->join('rooms', 'rooms.id', '=', 'loans.room_id')
            ->whereIn('loans.inventory_item_id', $items->pluck('id'))
            ->get(['loans.inventory_item_id', 'loans.quantity', 'rooms.name as room_name', 'loans.assigned_at as last_assigned_at']);
        foreach ($cleaningLoans as $loan) {
            $loan->available_quantity = $loan->quantity;
            $loan->missing_quantity = 0;
            $loan->is_cleaning_loan = true;
            $roomAssignments->put($loan->inventory_item_id, $roomAssignments->get($loan->inventory_item_id, collect())->push($loan));
        }
        $assigned = $roomAssignments->map(fn ($rooms) => $rooms->sum('available_quantity'));
        $conditions = $items->getCollection()->mapWithKeys(function ($item) use ($roomAssignments, $disposedCounts, $assigned) {
            $assignments = $roomAssignments->get($item->id, collect());
            $damaged = $assignments->sum('damaged_quantity');

            return [$item->id => [
                'Available' => (int) $item->stock + $assigned->get($item->id, 0) - $damaged,
                'Under Repair' => $assignments->sum('under_repair'),
                'Damaged' => $damaged,
                'Disposed' => (int) $disposedCounts->get($item->id, 0),
            ]];
        });

        $reserved = DB::table('booking_supplies')->whereNull('deducted')->groupBy('inventory_item_id')
            ->selectRaw('inventory_item_id, SUM(quantity) AS total')->pluck('total', 'inventory_item_id');
        $lowStockItems = DB::table('inventory_items')->whereColumn('stock', '<=', 'minimum')
            ->orderBy('name')->get(['name', 'stock', 'minimum']);
        return view('admin.inventory-operations', ['section' => 'inventory', 'items' => $items, 'assigned' => $assigned, 'roomAssignments' => $roomAssignments, 'conditions' => $conditions, 'reserved' => $reserved, 'categoryCounts' => $categoryCounts,
            'lowStockItems' => $lowStockItems,
            'rooms' => Room::where('is_active', true)->orderBy('name')->get(),
            'movementType' => $movementType, 'movementGroups' => $movementGroups,
            'movements' => $movementQuery->join('inventory_items', 'inventory_items.id', '=', 'inventory_movements.inventory_item_id')
                ->leftJoin('rooms', 'rooms.id', '=', 'inventory_movements.room_id')->orderByDesc('inventory_movements.id')
                ->leftJoin('users', 'users.id', '=', 'inventory_movements.user_id')
                ->limit(15)->get(['inventory_movements.*', 'inventory_items.name', 'rooms.name AS room_name', 'users.name AS handler'])]);
    }

    private function assignmentItemKey(string $name, bool $checkout = false): string
    {
        $key = strtolower(trim($name));

        return match ($key) {
            'towels' => 'towel',
            'hygiene kits', 'hygiene' => $key === 'hygiene' && !$checkout ? $key : 'hygiene kit',
            'bottled water', 'water' => $key === 'water' && !$checkout ? $key : 'bottled mineral water',
            default => $key,
        };
    }

    public function funds(FundBalanceService $funds)
    {
        return view('admin.funds', ['section' => 'funds'] + $funds->overview());
    }

    public function updateFundAccount(Request $request, int $account)
    {
        $data = $request->validate([
            'opening_balance' => 'required|numeric|min:0|max:999999999999.99',
            'opening_date' => 'required|date_format:Y-m-d',
        ]);
        if ($data['opening_date'] > PropertyTime::today()) {
            throw ValidationException::withMessages(['opening_date' => 'Choose today or an earlier date.']);
        }

        $fund = FundAccount::whereKey($account)->firstOrFail();
        $fund->update($data + ['updated_by' => $request->user()->id]);
        $this->audit($request, 'fund_opening_balance_updated', $fund->source.' opening balance set to ₱'.number_format((float) $fund->opening_balance, 2).' from '.$fund->opening_date->toDateString(), $fund->id);

        return back()->with('success', $fund->source.' opening balance saved.');
    }

    public function supplyRule(Request $request)
    {
        $data = $request->validate(['room_id' => 'required|exists:rooms,id', 'item_id' => 'required|exists:inventory_items,id',
            'per_guest' => 'required|integer|min:0|max:20']);
        abort_unless(DB::table('inventory_items')->where('id', $data['item_id'])->where('category', 'amenities')
            ->whereIn('name', \App\Services\BookingSupplies::ITEMS)->exists(), 422);
        $key = ['room_id' => $data['room_id'], 'inventory_item_id' => $data['item_id']];
        if ((int) $data['per_guest'] === 0) {
            DB::table('room_supply_rules')->where($key)->delete();
        } else {
            DB::table('room_supply_rules')->updateOrInsert($key, ['per_guest' => $data['per_guest']]);
        }

        return back()->with('success', 'Booking supply rule saved.');
    }

    public function createItem(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120|unique:inventory_items,name',
            'category' => 'required|in:amenities,equipment,furniture,cleaning,cleaning_consumables',
            'unit' => 'sometimes|required|in:Piece,Bottle,Set,Pack,Roll,Liter,Milliliter,Kilogram',
            'stock' => 'required|integer|min:0|max:1000000',
            'minimum' => 'required|integer|min:0|max:1000000',
        ]);
        DB::transaction(function () use ($request, $data) {
            $id = DB::table('inventory_items')->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
            $this->movement($request, $id, null, $data['stock'], 'Opening count');
        });

        return back()->with('success', 'Inventory item added.');
    }

    public function opening(Request $request, int $item, InventoryValue $value)
    {
        abort_unless(\App\Support\AdminPermissions::allows($request->user(), 'inventory'), 403);
        $data = $request->validate(['owned' => 'required|integer|min:1', 'unit_cost' => 'required|decimal:0,2|min:0|max:999999.99']);
        DB::transaction(function () use ($request, $item, $value, $data) {
            $row = DB::table('inventory_items')->lockForUpdate()->find($item);
            abort_unless($row, 404);
            if ($row->average_cost !== null || $value->counts($row)['owned'] != $data['owned']) {
                throw ValidationException::withMessages(['owned' => 'Refresh and verify the current inventory before setting its cost.']);
            }
            DB::table('inventory_items')->where('id', $item)->update(['average_cost' => $data['unit_cost']]);
            $this->audit($request, 'inventory_changed', "Verified opening: {$data['owned']} units at ₱{$data['unit_cost']}", $item);
        });

        return back()->with('success', 'Opening cost verified.');
    }

    public function fulfill(Request $request, int $report, InventoryDamage $damage)
    {
        $data = $request->validate(['quantity' => 'required|integer|min:1|max:1000000', 'request_key' => 'required|string|max:80', 'location' => 'sometimes|array']);
        $damage->fulfill($request->user(), $report, $data['quantity'], null, $data['request_key'], $data['location'] ?? []);

        return back()->with('success', 'Replacement assigned.');
    }

    public function move(Request $request, int $item)
    {
        $data = $request->validate([
            'action' => 'required|in:receive,use,assign,return,register',
            'minor_first' => 'sometimes|boolean',
            'room_id' => 'required_if:action,assign,return,register|nullable|exists:rooms,id',
            'amount' => 'required|integer|min:1|max:1000000',
            'reason' => 'nullable|string|max:240',
            'movement_date' => 'nullable|date_format:Y-m-d|'.($request->filled('damage_report_id') ? 'date_equals:' : 'before_or_equal:').PropertyTime::today(),
            'damage_report_id' => 'prohibited_unless:action,receive|nullable|integer|min:1',
            'request_key' => 'required_with:damage_report_id|nullable|string|max:80',
            'location' => 'sometimes|array',
            'unit_price' => 'required_with:damage_report_id|nullable|decimal:0,2|min:0|max:999999.99',
            'purchase_source' => 'required_with:damage_report_id|nullable|in:Business Funds,Personal Funds,Donation,Other',
            'supplier' => 'nullable|string|max:160',
            'receipt_number' => 'nullable|string|max:100',
        ]);
        DB::transaction(fn () => $this->applyStockMove($request, $item, $data));

        return back()->with('success', 'Stock updated.');
    }

    public function moveBatch(Request $request)
    {
        if (! $request->has('room_ids') && $request->filled('room_id')) {
            $request->merge(['room_ids' => [$request->input('room_id')]]);
        }
        $data = $request->validate([
            'room_ids' => 'required|array|min:1|max:30',
            'room_ids.*' => ['required', 'integer', 'distinct', \Illuminate\Validation\Rule::exists('rooms', 'id')->where('is_active', true)],
            'item_ids' => 'required|array|min:1|max:100',
            'item_ids.*' => 'required|integer|distinct|exists:inventory_items,id',
            'quantities' => 'required|array',
        ]);
        $items = collect($data['item_ids'])->map(fn ($id) => (int) $id)->sort()->values();
        $roomIds = collect($data['room_ids'])->map(fn ($id) => (int) $id)->sort()->values();
        $request->merge(['action' => 'assign', 'movement_date' => PropertyTime::today(), 'reason' => null]);
        DB::transaction(function () use ($request, $items, $data, $roomIds) {
            foreach ($items as $id) {
                $amount = filter_var($data['quantities'][$id] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
                if ($amount === false) {
                    throw ValidationException::withMessages(['quantities' => 'Enter a valid quantity for every selected item.']);
                }
                foreach ($roomIds as $roomId) {
                    $this->applyStockMove($request, $id, ['action' => 'assign', 'room_id' => $roomId, 'amount' => $amount]);
                }
            }
        }, 3);

        return back()->with('success', $roomIds->count() === 1 ? 'Selected items moved to the room.' : 'Selected items moved to the selected rooms.');
    }

    private function applyStockMove(Request $request, int $item, array $data): void
    {
        $amount = (int) $data['amount'];
        if ($data['action'] === 'receive' && ($data['purchase_source'] ?? null) === 'Business Funds' && !isset($data['unit_price'])) {
            throw ValidationException::withMessages(['unit_price' => 'Enter the unit price to record the Business Funds purchase cost.']);
        }
        $transfer = in_array($data['action'], ['assign', 'return', 'register'], true);
        $roomId = $transfer ? (int) $data['room_id'] : null;
        $stockDelta = match ($data['action']) { 'assign', 'use' => -$amount, 'register' => 0, default => $amount };
        {
            $stock = DB::table('inventory_items')->where('id', $item)->lockForUpdate()->first();
            abort_unless($stock, 404);
            if ($data['action'] === 'receive') {
                if (isset($data['request_key']) && DB::table('inventory_movements')->where('receipt_key', $data['request_key'])->exists()) {
                    throw ValidationException::withMessages(['request_key' => 'Receipt already processed.']);
                }
                if (isset($data['damage_report_id']) && ! DB::table('property_damage_reports')->where('inventory_item_id', $item)->where('id', $data['damage_report_id'])->exists()) {
                    throw ValidationException::withMessages(['damage_report_id' => 'Select a replacement for this item.']);
                }
                app(InventoryValue::class)->receive($stock, $amount, $data['unit_price'] ?? null);
            } elseif ($data['action'] === 'register') {
                app(InventoryValue::class)->receive($stock, $amount, null);
            }
            if ($stock->stock + $stockDelta < 0 || $stock->stock + $stockDelta > 1000000) {
                throw ValidationException::withMessages(['amount' => 'The resulting stockroom count is outside the allowed range.']);
            }
            if ($stockDelta < 0) {
                if ($data['action'] === 'use' && $stock->stock + $stockDelta < DB::table('inventory_damage_flags')
                    ->where('inventory_item_id', $item)->where('source', 'stockroom')->sum('quantity')) {
                    throw ValidationException::withMessages(['amount' => 'Resolve minor damage before using these units.']);
                }
                $reserved = DB::table('booking_supplies')->where('inventory_item_id', $item)->whereNull('deducted')->sum('quantity');
                if ($stock->stock + $stockDelta < $reserved) {
                    throw ValidationException::withMessages(['amount' => 'This stock is reserved for confirmed bookings.']);
                }
            }
            if ($roomId !== null) {
                $key = ['room_id' => $roomId, 'inventory_item_id' => $item];
                $assignment = DB::table('room_inventory')->where($key)->lockForUpdate()->first();
                if ($data['action'] === 'register' && ($assignment->quantity ?? 0) > 0) {
                    throw ValidationException::withMessages(['action' => 'This room already has an assignment for this item. Use a transfer to change its quantity.']);
                }
                $quantity = ($assignment->quantity ?? 0) + ($data['action'] === 'register' ? $amount : -$stockDelta);
                if ($quantity < (($assignment->under_repair ?? 0) + ($assignment->damaged ?? 0)) || $quantity > 1000000) {
                    throw ValidationException::withMessages(['amount' => 'The resulting room count is outside the allowed range.']);
                }
                DB::table('room_inventory')->updateOrInsert($key, [
                    'quantity' => $quantity, 'observed' => null, 'broken' => null, 'notes' => null,
                    'inspected_at' => null, 'inspected_by' => null,
                ]);
                if ($stockDelta) {
                    $this->transferFlags($request, $key, $stockDelta, $stock->stock, $assignment, $data['minor_first'] ?? false);
                }
            }
            DB::table('inventory_items')->where('id', $item)->update(['stock' => $stock->stock + $stockDelta, 'updated_at' => now()]);
            $reason = match ($data['action']) {
                'receive' => 'Delivery received',
                'use' => 'Stock used outside a booking',
                'assign' => 'Moved to room',
                'return' => 'Returned to stockroom',
                'register' => 'Opening room count ('.$amount.')',
            };
            $movement = $this->movement($request, $item, $roomId, $stockDelta, $reason.(!empty($data['reason']) ? ': '.$data['reason'] : ''), $data);
            if (isset($data['damage_report_id'])) {
                app(InventoryDamage::class)->fulfill($request->user(), $data['damage_report_id'], $amount, $movement, $data['request_key'], $data['location'] ?? []);
            }
        }
    }

    private function transferFlags(Request $request, array $key, int $delta, int $stock, ?object $assignment, bool $minorFirst = false): void
    {
        $room = $key + ['source' => 'room', 'assignment_id' => $assignment->id ?? DB::table('room_inventory')->where($key)->value('id')];
        $store = ['source' => 'stockroom'];
        $available = $delta < 0 ? $stock : $assignment->quantity - $assignment->under_repair - $assignment->damaged;
        app(InventoryDamage::class)->transfer($key['inventory_item_id'], $delta < 0 ? $store : $room,
            $delta < 0 ? $room : $store, $available, abs($delta), $request->user()->id, $minorFirst);
    }

    public function movement(Request $request, int $item, ?int $room, int $delta, string $reason, array $data = []): int
    {
        $receipt = ($data['action'] ?? null) === 'receive' ? $data : [];
        $cost = isset($receipt['unit_price']) ? (string) BigDecimal::of((string) $receipt['unit_price'])->multipliedBy($delta) : null;
        $id = DB::table('inventory_movements')->insertGetId(['inventory_item_id' => $item, 'room_id' => $room,
            'user_id' => $request->user()->id, 'stock_delta' => $delta, 'reason' => $reason,
            'movement_date' => isset($receipt['damage_report_id']) ? PropertyTime::today() : $request->input('movement_date', PropertyTime::today()),
            'unit_price' => $receipt['unit_price'] ?? null,
            'total_cost' => $cost,
            'purchase_source' => $receipt['purchase_source'] ?? null,
            'supplier' => $receipt['supplier'] ?? null,
            'receipt_number' => $receipt['receipt_number'] ?? null,
            'damage_report_id' => $receipt['damage_report_id'] ?? null,
            'receipt_key' => $receipt['request_key'] ?? null,
            'created_at' => now()]);
        $name = DB::table('inventory_items')->where('id', $item)->value('name');
        app(\App\Services\InventoryDamage::class)->stockEvent($item,$request->user()->id,$delta,$receipt['damage_report_id'] ?? null);
        $this->audit($request, 'inventory_changed', $reason.' · '.$name.' · stock change '.($delta > 0 ? '+' : '').$delta
            .($room ? ' · Room #'.$room : '')
            .($cost !== null ? ' · Cost ₱'.number_format((float) $cost, 2).' · '.($receipt['purchase_source'] ?? '') : ''), $item);

        return $id;
    }

    private function audit(Request $request, string $event, string $description, ?int $subject = null): void
    {
        \App\Models\ActivityLog::create(['user_id' => $request->user()->id, 'event' => $event,
            'subject_type' => null, 'subject_id' => $subject, 'description' => $description]);
    }

    public function checklist(Room $room, ?CheckoutRoomCheckup $checkup = null)
    {
        $rows = $this->inspectionRows([$room->id]);

        return view('admin.inventory-operations', ['section' => 'checklist', 'room' => $room, 'rows' => $rows, 'checkup' => $checkup]);
    }

    private function conditionChecks(): array
    {
        return [
            'bedding' => 'Bedding',
            'bathroom' => 'Bathroom cleanliness',
            'floors_bins' => 'Floors and bins',
            'walls_surfaces' => 'Walls and surfaces',
            'odor_ventilation' => 'Odor and ventilation',
            'lights_outlets' => 'Lights and outlets',
            'door_lock' => 'Door locks',
            'plumbing' => 'Plumbing fixtures',
            'cooling' => 'Electric fan / Air conditioner',
            'equipment_'.sha1('tv') => 'Television and remote',
            'furniture' => 'Furniture',
            'windows_curtains' => 'Windows and curtains',
        ];
    }

    public function saveConditionInspection(Request $request, Room $room)
    {
        abort_unless($room->is_active, 404);
        $labels = $this->conditionChecks();
        $data = $request->validate([
            'checks' => ['nullable', 'array:'.implode(',', array_keys($labels))],
            'checks.*' => 'nullable|in:ok,attention,na,missing,broken',
            'issues' => ['nullable', 'array:'.implode(',', array_keys($labels))],
            'issues.*' => 'nullable|in:missing,broken',
            'replenish' => 'nullable|array|max:100',
            'replenish.*' => 'required|integer|min:0|max:1000000',
            'check_notes' => ['nullable', 'array:'.implode(',', array_keys($labels))],
            'check_notes.*' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);
        $checks = array_replace(array_filter($data['checks'] ?? []), array_filter($data['issues'] ?? []));
        $replenish = array_filter($data['replenish'] ?? [], fn ($quantity) => (int) $quantity > 0);
        abort_if($replenish && !\App\Support\AdminPermissions::allows($request->user(), 'inventory'), 403);
        foreach (array_keys($replenish) as $id) {
            if (!is_int($id) || $id < 1) {
                throw ValidationException::withMessages(['replenish' => 'Choose a valid stockroom item.']);
            }
        }
        foreach (array_filter($data['check_notes'] ?? []) as $key => $note) {
            if (!isset($checks[$key])) {
                throw ValidationException::withMessages(['checks' => 'Select a status for '.$labels[$key].' before saving its note.']);
            }
        }
        if ($checks === [] && $replenish === []) {
            throw ValidationException::withMessages(['checks' => 'Mark at least one condition before saving.']);
        }
        DB::transaction(function () use ($request, $room, $checks, $labels, $data, $replenish) {
            $replenished = [];
            if ($replenish) {
                Room::whereKey($room->id)->lockForUpdate()->firstOrFail();
                $allowed = $this->conditionSupplies($room, DB::table('inventory_items')->where('category', 'amenities')->get(),
                    $this->inspectionRows([$room->id]))->keyBy('id');
                $stockRows = DB::table('inventory_items')->whereIn('id', array_keys($replenish))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                foreach ($replenish as $id => $quantity) {
                    $stock = $stockRows->get($id);
                    if (!$allowed->has($id) || !$stock) {
                        throw ValidationException::withMessages(['replenish' => 'Choose supplies listed or assigned to this room.']);
                    }
                    $reserved = DB::table('booking_supplies')->where('inventory_item_id', $id)->whereNull('deducted')->sum('quantity');
                    $key = ['room_id' => $room->id, 'inventory_item_id' => $id];
                    $assignment = DB::table('room_inventory')->where($key)->lockForUpdate()->first();
                    $newQuantity = ($assignment->quantity ?? 0) + (int) $quantity;
                    if ($stock->stock - $reserved < $quantity || $newQuantity > 1000000) {
                        throw ValidationException::withMessages(['replenish' => 'Cannot transfer the requested quantity of '.$stock->name.'.']);
                    }
                    DB::table('inventory_items')->where('id', $id)->decrement('stock', (int) $quantity, ['updated_at' => now()]);
                    $update = ['quantity' => $newQuantity];
                    if ($assignment && $assignment->observed !== null) {
                        $update['observed'] = $assignment->observed + (int) $quantity;
                    }
                    DB::table('room_inventory')->updateOrInsert($key, $update);
                    $this->transferFlags($request, $key, -(int) $quantity, $stock->stock, $assignment);
                    $this->movement($request, (int) $id, $room->id, -(int) $quantity, 'Moved to room: inspection replenishment');
                    $replenished[] = $stock->name.' × '.(int) $quantity;
                }
            }
            if (array_intersect($checks, ['attention', 'broken', 'missing'])) {
                $this->audit($request, 'room_inspection_flagged', $room->name, $room->id);
            }
            DB::table('room_condition_inspections')->insert([
            'room_id' => $room->id, 'user_id' => $request->user()->id,
            'checks' => json_encode(array_map(fn ($key) => [
                'label' => $labels[$key], 'status' => $checks[$key],
                'notes' => $data['check_notes'][$key] ?? null,
            ], array_keys($checks)), JSON_THROW_ON_ERROR),
            'notes' => implode("\n", array_filter([$data['notes'] ?? null, $replenished ? 'Replenished: '.implode(', ', $replenished) : null])) ?: null,
            'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Room inspection saved.');
    }

    private function conditionSupplies(Room $room, $catalog, $assignments)
    {
        $normalize = fn ($name) => match ($name = mb_strtolower(trim($name))) {
            'towels' => 'towel', 'hygiene kits' => 'hygiene kit',
            'bottled water', 'free mineral water' => 'bottled mineral water',
            default => $name,
        };
        $listed = array_map($normalize, $room->listingInclusions());
        $assigned = collect($assignments)->pluck('inventory_item_id')->all();

        return $catalog->filter(fn ($item) => in_array($normalize($item->name), $listed, true)
            || in_array($item->id, $assigned));
    }

    private function reportableRoomSupplies(array $roomIds)
    {
        return DB::table('room_supply_rules')
            ->join('inventory_items', 'inventory_items.id', '=', 'room_supply_rules.inventory_item_id')
            ->whereIn('room_supply_rules.room_id', $roomIds)
            ->where('room_supply_rules.per_guest', '>', 0)
            ->get(['room_supply_rules.room_id', 'inventory_items.name'])->groupBy('room_id');
    }

    private function missingReportItems(Room $room, $rows, $supplies)
    {
        return collect($room->listingInclusions())->reject(fn ($name) => in_array(strtolower($name), ['free wi-fi', 'common cr', 'private cr', 'netflix', 'parking'], true))
            ->merge(collect($rows)->pluck('name'))->merge(collect($supplies)->pluck('name'))
            ->unique(fn ($name) => mb_strtolower($name))->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    public function saveRoomMissingReport(Request $request, Room $room)
    {
        abort_unless($room->is_active, 404);
        $allowed = $this->missingReportItems($room, $this->inspectionRows([$room->id]),
            $this->reportableRoomSupplies([$room->id])->get($room->id, []));
        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.name' => ['required', 'string', \Illuminate\Validation\Rule::in($allowed->concat(['__other__'])->all())],
            'items.*.other' => 'nullable|required_if:items.*.name,__other__|string|max:255',
            'items.*.quantity' => 'required|integer|min:1|max:1000000',
            'notes' => 'nullable|string|max:1000',
        ]);
        $names = collect($data['items'])->map(fn ($item) => mb_strtolower($item['name'] === '__other__' ? $item['other'] : $item['name']));
        if ($names->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['items' => 'Choose different items, or combine their quantities.']);
        }
        DB::table('room_missing_reports')->insert(array_map(fn ($item) => [
            'room_id' => $room->id, 'user_id' => $request->user()->id, 'item_name' => $item['name'] === '__other__' ? $item['other'] : $item['name'],
            'missing_quantity' => $item['quantity'], 'notes' => $data['notes'] ?? null, 'created_at' => now(),
        ], $data['items']));

        return back()->with('success', 'Missing items report saved.');
    }

    private function missingRecords()
    {
        $inventoryShortages = DB::table('room_inventory')
                ->join('rooms', 'rooms.id', '=', 'room_inventory.room_id')
                ->join('inventory_items', 'inventory_items.id', '=', 'room_inventory.inventory_item_id')
                ->whereNotNull('room_inventory.inspected_at')
                ->whereColumn('room_inventory.observed', '<', 'room_inventory.quantity')
                ->selectRaw('rooms.id AS room_id, rooms.name AS room_name, inventory_items.id AS item_id, inventory_items.name AS item_name, room_inventory.quantity, room_inventory.quantity - room_inventory.observed AS missing_quantity, room_inventory.notes, room_inventory.inspected_at, NULL AS checkup_id, room_inventory.inventory_item_id AS record_id, \'inventory\' AS source');
        $checkoutShortages = DB::table('checkout_missing_items as shortages')
            ->join('checkout_room_checkups as checkups', 'checkups.id', '=', 'shortages.checkup_id')
            ->join('rooms', 'rooms.id', '=', 'checkups.room_id')
            ->selectRaw('rooms.id AS room_id, rooms.name AS room_name, NULL AS item_id, shortages.item_key AS item_name, NULL AS quantity, shortages.missing_quantity, shortages.notes, checkups.completed_at AS inspected_at, checkups.id AS checkup_id, shortages.id AS record_id, \'checkout\' AS source');
        $roomReports = DB::table('room_missing_reports as reports')
            ->join('rooms', 'rooms.id', '=', 'reports.room_id')
            ->selectRaw('rooms.id AS room_id, rooms.name AS room_name, NULL AS item_id, reports.item_name, NULL AS quantity, reports.missing_quantity, reports.notes, reports.created_at AS inspected_at, NULL AS checkup_id, reports.id AS record_id, \'report\' AS source');
        return DB::query()->fromSub($inventoryShortages->unionAll($checkoutShortages)->unionAll($roomReports), 'records');
    }

    private function missingRecordsWithResolution()
    {
        return $this->missingRecords()->leftJoin('missing_item_resolutions as resolutions', function ($join) {
            $join->on('resolutions.source', '=', 'records.source')->on('resolutions.room_id', '=', 'records.room_id')
                ->on('resolutions.record_id', '=', 'records.record_id')->on('resolutions.inspected_at', '=', 'records.inspected_at');
        })->select('records.*', 'resolutions.resolved_at', 'resolutions.outcome', 'resolutions.notes as resolution_notes');
    }

    public function resolveMissingItem(Request $request)
    {
        $data = $request->validate([
            'source' => 'required|in:inventory,checkout,report',
            'room_id' => 'required|integer|min:1',
            'record_id' => 'required|integer|min:1',
            'inspected_at' => 'required|string|max:80|date',
            'status' => 'required|in:recovered,lost',
            'resolution_notes' => 'nullable|string|max:1000',
        ]);
        $record = $this->missingRecords()->where('source', $data['source'])->where('room_id', $data['room_id'])
            ->where('record_id', $data['record_id'])->where('inspected_at', $data['inspected_at'])->first();
        abort_unless($record, 404);
        DB::table('missing_item_resolutions')->insertOrIgnore([
            'source' => $record->source, 'room_id' => $record->room_id, 'record_id' => $record->record_id,
            'inspected_at' => $record->inspected_at, 'notes' => $data['resolution_notes'] ?? null,
            'resolved_by' => $request->user()->id, 'resolved_at' => now(), 'outcome' => $data['status'],
        ]);

        return back()->with('success', $data['status'] === 'lost' ? 'Missing item marked as lost.' : 'Missing item marked as returned / recovered.');
    }

    private function inspectionRows(array $roomIds)
    {
        return DB::table('room_inventory')->join('inventory_items', 'inventory_items.id', '=', 'room_inventory.inventory_item_id')
            ->whereIn('room_id', $roomIds)->where('quantity', '>', 0)->orderBy('name')->get(['room_inventory.*', 'inventory_items.name', 'inventory_items.category']);
    }

    public function checkoutCheckup(CheckoutRoomCheckup $checkup)
    {
        return $this->checklist($checkup->room, $checkup);
    }

    public function saveCheckoutCheckup(Request $request, CheckoutRoomCheckup $checkup)
    {
        $supplies = CheckoutRoomCheckup::CHECKS['Supplies'];
        $data = $request->validate(['findings' => 'nullable|array|max:6', 'findings.*' => 'string|in:AC / fan,TV and remote,Lights and outlets,Door locks,Furniture,Plumbing',
            'resupply' => 'nullable|array|max:4', 'resupply.*' => 'string|in:Towels,Hygiene kits,Bottled water,Tissue',
            'resupply_quantities' => 'nullable|array:Towels,Hygiene kits,Bottled water,Tissue', 'resupply_quantities.*' => 'required|integer|min:0|max:'.(int) $checkup->room->guests,
            'cleaned' => 'nullable|boolean', 'items_checked' => 'nullable|boolean', 'supplies_checked' => 'nullable|boolean',
            'details' => 'required|array', 'details.*.status' => 'nullable|in:checked,attention,missing,broken',
            'details.*.notes' => 'nullable|string|max:500', 'mode' => 'required|in:save,complete',
            'missing_quantities' => ['nullable', 'array:'.implode(',', array_keys($supplies))],
            'missing_quantities.*' => 'required|integer|min:1|max:2']);
        $status = array_fill_keys(['cleaned', 'items_checked', 'supplies_checked'], false);
        foreach ($status as $key => $value) {
            $status[$key] = $request->boolean($key);
        }
        $complete = $data['mode'] === 'complete';
        $shortages = [];
        $unresolved = [];
        $data['findings'] = implode(', ', array_unique($data['findings'] ?? []));
        $data['resupply'] = implode(', ', array_unique($data['resupply'] ?? []));
        $quantities = $data['resupply_quantities'] ?? [];
        $data['details']['_resupply_quantities'] = $quantities;
        $resupplyLines = [];
        foreach ($quantities as $supply => $quantity) {
            if ((int) $quantity > 0) $resupplyLines[] = $supply.' × '.(int) $quantity;
        }
        if ($resupplyLines) $data['resupply'] = implode(', ', $resupplyLines);
        foreach (array_values(CheckoutRoomCheckup::CHECKS) as $index => $items) {
            $groupOk = true;
            foreach ($items as $key => $label) {
                $choice = $data['details'][$key]['status'] ?? null;
                if ($complete && $choice === 'missing' && isset($supplies[$key])) {
                    if (!isset($data['missing_quantities'][$key])) {
                        throw ValidationException::withMessages(['missing_quantities.'.$key => 'Choose how many '.$label.' are missing (1 or 2).']);
                    }
                    $shortages[] = ['checkup_id' => $checkup->id, 'item_key' => $key,
                        'missing_quantity' => (int) $data['missing_quantities'][$key],
                        'notes' => $data['details'][$key]['notes'] ?? null];
                    continue;
                }
                if ($choice !== 'checked') {
                    $groupOk = false;
                    $unresolved[] = $label.' ('.match ($choice) { 'attention' => 'needs attention', 'missing' => 'missing', 'broken' => 'broken', default => 'not checked' }.')';
                }
            }
            $status[array_keys($status)[$index]] = $groupOk;
        }
        if ($complete && in_array(false, $status, true)) {
            throw ValidationException::withMessages(['mode' => 'Resolve these items before completing: '.implode(', ', $unresolved).'.']);
        }
        DB::transaction(function () use ($request, $checkup, $data, $status, $complete, $shortages) {
            $locked = CheckoutRoomCheckup::whereKey($checkup->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->completed_at, 422, 'This checkup is already complete.');
            if ($complete) {
                $names = ['Towels' => 'Towel', 'Hygiene kits' => 'Hygiene kit', 'Bottled water' => 'Bottled mineral water', 'Tissue' => 'Tissue'];
                foreach ($names as $label => $name) {
                    if (!in_array($label, $request->input('resupply', []), true)) continue;
                    $amount = (int) ($data['details']['_resupply_quantities'][$label] ?? 0);
                    if ($amount < 1) throw ValidationException::withMessages(['resupply' => 'Choose a quantity for '.$label.'.']);
                    $item = DB::table('inventory_items')->whereIn('name', [$name, $label])->orderBy('id')->lockForUpdate()->first();
                    if (!$item) throw ValidationException::withMessages(['resupply' => $label.' is not registered in inventory.']);
                    $reserved = DB::table('booking_supplies')->where('inventory_item_id', $item->id)->whereNull('deducted')->sum('quantity');
                    if ($item->stock - $amount < $reserved) {
                        $available = max(0, $item->stock - $reserved);
                        throw ValidationException::withMessages(['resupply' => $label.': requested '.$amount.', available '.$available.', short by '.($amount - $available).'. Stockroom total: '.$item->stock.'; reserved for bookings: '.$reserved.'. Restock inventory or lower the replenishment quantity.']);
                    }
                    DB::table('inventory_items')->where('id', $item->id)->decrement('stock', $amount);
                    $key = ['room_id' => $locked->room_id, 'inventory_item_id' => $item->id];
                    $existing = DB::table('room_inventory')->where($key)->lockForUpdate()->first();
                    DB::table('room_inventory')->updateOrInsert($key, ['quantity' => ($existing->quantity ?? 0) + $amount]);
                    $this->transferFlags($request, $key, -$amount, $item->stock, $existing);
                    $this->movement($request, $item->id, $locked->room_id, -$amount, 'Checkup #'.$locked->id.' replenishment');
                }
            }
            $locked->update($status + ['details' => $data['details'], 'findings' => $data['findings'] ?? null, 'resupply' => $data['resupply'] ?? null]
                + ($complete ? ['completed_at' => now(), 'completed_by' => $request->user()->id] : []));
            if ($shortages !== []) {
                DB::table('checkout_missing_items')->insert($shortages);
            }
            $this->audit($request, $complete ? 'room_checkup_completed' : 'room_checkup_saved',
                $locked->room->name.' · Checkup #'.$locked->id.' · Findings: '.($data['findings'] ?: 'None').' · Replenishment: '.($data['resupply'] ?: 'None'), $locked->id);
        });
        return back()->with('success', $complete ? 'Room checkup completed.' : 'Room checkup saved.');
    }

    public function assignInspectionItem(Request $request, Room $room)
    {
        abort_unless($room->is_active, 404);
        if ($request->has('target_quantity')) {
            $data = $request->validate([
                'item_id' => 'required|integer|exists:inventory_items,id',
                'target_quantity' => 'required|integer|min:0|max:1000000',
                'previous_quantity' => 'required|integer|min:0|max:1000000',
            ]);
            $item = (int) $data['item_id'];
            $target = (int) $data['target_quantity'];
            DB::transaction(function () use ($request, $room, $data, $item, $target) {
                DB::table('inventory_items')->where('id', $item)->lockForUpdate()->firstOrFail();
                $assignment = DB::table('room_inventory')->where('room_id', $room->id)
                    ->where('inventory_item_id', $item)->lockForUpdate()->first();
                $current = (int) ($assignment->quantity ?? 0);
                if ($current !== (int) $data['previous_quantity'] || ! $assignment) {
                    throw ValidationException::withMessages(['target_quantity' => 'The assigned quantity changed. Reload before trying again.']);
                }
                $delta = $target - $current;
                if ($delta !== 0) {
                    $this->applyStockMove($request, $item, [
                        'action' => $delta > 0 ? 'assign' : 'return', 'room_id' => $room->id, 'amount' => abs($delta),
                    ]);
                }
            }, 3);

            return response()->json(['quantity' => $target]);
        }
        if ($request->has('item_ids') || ! $request->has('item_id')) {
            $data = $request->validate([
                'item_ids' => 'required|array|min:1|max:100',
                'item_ids.*' => ['required', 'integer', 'distinct', Rule::exists('inventory_items', 'id')->where('category', 'cleaning')],
                'amounts' => 'required|array',
                'amounts.*' => 'nullable|integer|min:1|max:1000000',
            ], ['item_ids.required' => 'Select at least one cleaning equipment item.']);

            foreach ($data['item_ids'] as $id) {
                if (! isset($data['amounts'][$id])) {
                    throw ValidationException::withMessages(['amounts' => 'Enter a quantity for each selected item.']);
                }
            }

            DB::transaction(function () use ($request, $room, $data) {
                $ids = $data['item_ids'];
                sort($ids, SORT_NUMERIC);
                foreach ($ids as $id) {
                    $transfer = $request->duplicate(null, ['action' => 'assign', 'room_id' => $room->id, 'amount' => $data['amounts'][$id]]);
                    $this->move($transfer, (int) $id);
                }
            }, 3);

            return back()->with('success', 'Cleaning equipment assigned.');
        }
        $data = $request->validate(['item_id' => 'required|integer|exists:inventory_items,id', 'amount' => 'required|integer|min:1|max:1000000']);
        $request->replace(['action' => 'assign', 'room_id' => $room->id, 'amount' => $data['amount']]);

        return $this->move($request, (int) $data['item_id']);
    }

    public function inspect(Request $request, Room $room, int $item)
    {
        $data = $request->validate(['observed' => 'required|integer|min:0|max:1000000',
            'broken' => 'required|integer|min:0|lte:observed', 'notes' => 'nullable|string|max:500']);
        if ($request->boolean('report_missing')) {
            $assigned = DB::table('room_inventory')->where('room_id', $room->id)->where('inventory_item_id', $item)->value('quantity');
            if ($assigned === null || (int) $data['observed'] >= $assigned) {
                throw ValidationException::withMessages(['observed' => 'To report missing items, enter a present count below the assigned quantity.']);
            }
        }
        $updated = DB::table('room_inventory')->where('room_id', $room->id)->where('inventory_item_id', $item)
            ->where('quantity', '>', 0)->update($data + ['inspected_by' => $request->user()->id, 'inspected_at' => now()]);
        abort_unless($updated, 404);
        $this->audit($request, 'room_item_inspected', $room->name.' · Item #'.$item.' · Present '.$data['observed'].' · Broken '.$data['broken'], $item);

        return back()->with('success', 'Inspection saved.');
    }

    public function returnInspectionItem(Request $request, Room $room)
    {
        abort_unless($room->is_active, 404);
        $data = $request->validate(['item_id' => 'required|integer|exists:inventory_items,id', 'amount' => 'required|integer|min:1|max:1000000']);
        $transfer = $request->duplicate(null, ['action' => 'return', 'room_id' => $room->id, 'amount' => $data['amount']]);

        return $this->move($transfer, (int) $data['item_id']);
    }

    public function operations(Request $request, AdminController $admin)
    {
        if ($request->query('view') === 'checklists') {
            $rooms = $admin->roomsWithDisplayStatus()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
            $roomId = $request->validate(['room_id' => 'nullable|integer'])['room_id'] ?? null;
            $room = $roomId === null ? null : $rooms->firstWhere('id', (int) $roomId);
            abort_if($roomId !== null && !$room, 404);
            $history = DB::table('room_condition_inspections as inspections')
                ->leftJoin('users', 'users.id', '=', 'inspections.user_id')
                ->whereIn('inspections.room_id', $rooms->pluck('id'))
                ->select('inspections.*', 'users.name as inspector')
                ->selectRaw('ROW_NUMBER() OVER (PARTITION BY inspections.room_id ORDER BY inspections.id DESC) as room_rank');
            $conditionHistory = DB::query()->fromSub($history, 'recent')->where('room_rank', '<=', 5)
                ->orderBy('room_rank')->get()->groupBy('room_id');
            $rowsByRoom = $this->inspectionRows($rooms->pluck('id')->all())->groupBy('room_id');
            $reportSupplies = $this->reportableRoomSupplies($rooms->modelKeys());
            $missingHistory = $this->missingRecordsWithResolution()->whereIn('records.room_id', $rooms->modelKeys())
                ->selectRaw('ROW_NUMBER() OVER (PARTITION BY records.room_id ORDER BY CASE WHEN resolutions.resolved_at IS NULL THEN 0 ELSE 1 END, records.inspected_at DESC, records.source, records.record_id DESC) AS room_rank');
            $stockCatalog = \App\Support\AdminPermissions::allows($request->user(), 'inventory')
                ? DB::table('inventory_items')
                    ->where(fn ($items) => $items->where('category', 'amenities')->orWhere('stock', '>', 0))
                    ->orderBy('name')->get()
                : collect();
            $supplyCatalog = $stockCatalog->where('category', 'amenities');
            return view('admin.inventory-operations', ['section' => 'checklists', 'rooms' => $rooms,
                'room' => $room,
                'conditionHistory' => $conditionHistory,
                'missingHistoryByRoom' => DB::query()->fromSub($missingHistory, 'recent_missing')
                    ->where('room_rank', '<=', 5)->orderBy('room_rank')->get()->groupBy('room_id'),
                'conditionLabels' => $rooms->mapWithKeys(fn ($room) => [$room->id => $this->conditionChecks()]),
                'rowsByRoom' => $rowsByRoom,
                'reportItemsByRoom' => $rooms->mapWithKeys(fn ($room) => [$room->id => $this->missingReportItems($room, $rowsByRoom->get($room->id, []), $reportSupplies->get($room->id, []))]),
                'suppliesByRoom' => $rooms->mapWithKeys(fn ($room) => [$room->id => $this->conditionSupplies($room, $supplyCatalog, $rowsByRoom->get($room->id, []))]),
                'stockChoices' => $stockCatalog->where('stock', '>', 0)->values()]);
        }
        if ($request->query('view') === 'missing-items') {
            $supplies = CheckoutRoomCheckup::CHECKS['Supplies'];
            $filters = $request->validate([
                'room_id' => 'nullable|integer',
                'item_id' => ['nullable', 'regex:/^(?:[0-9]+|checkout:(?:'.implode('|', array_keys($supplies)).'))$/D'],
                'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d',
            ]);
            $query = $this->missingRecordsWithResolution();
            $totalMissingRecords = (clone $query)->count();
            $resolvedMissingRecords = (clone $query)->whereNotNull('resolutions.resolved_at')->count();
            $lostMissingRecords = (clone $query)->whereNotNull('resolutions.resolved_at')->where('resolutions.outcome', 'lost')->count();
            $query->when($filters['room_id'] ?? null, fn ($q, $id) => $q->where('records.room_id', $id))
                ->when($filters['item_id'] ?? null, fn ($q, $id) => str_starts_with($id, 'checkout:')
                    ? $q->whereNotNull('checkup_id')->where('item_name', substr($id, 9)) : $q->where('item_id', $id))
                ->when($filters['from'] ?? null, fn ($q, $date) => $q->where('records.inspected_at', '>=', Carbon::parse($date, 'Asia/Manila')->startOfDay()->utc()))
                ->when($filters['to'] ?? null, fn ($q, $date) => $q->where('records.inspected_at', '<', Carbon::parse($date, 'Asia/Manila')->startOfDay()->addDay()->utc()));
            return view('admin.inventory-operations', [
                'section' => 'missing-items', 'filters' => $filters, 'totalMissingRecords' => $totalMissingRecords,
                'filterRooms' => Room::get(['id', 'name'])->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE),
                'filterItems' => DB::table('inventory_items')->orderBy('name')->get(['id', 'name']),
                'checkoutSupplies' => $supplies,
                'resolvedMissingRecords' => $resolvedMissingRecords - $lostMissingRecords,
                'lostMissingRecords' => $lostMissingRecords,
                'missingItems' => $query->orderByDesc('records.inspected_at')->orderBy('records.room_id')->orderBy('records.source')->orderBy('records.record_id')
                    ->paginate(5)->withQueryString(),
            ]);
        }
        $queueRoomId = $request->validate(['queue_room' => 'nullable|integer|exists:rooms,id'])['queue_room'] ?? null;
        return view('admin.inventory-operations', ['section' => 'operations',
            'cleaningSetupItems' => \App\Support\AdminPermissions::allows($request->user(), 'inventory')
                ? DB::table('inventory_items')->whereIn('category', ['cleaning', 'cleaning_consumables'])->orderBy('name')->get(['id', 'name', 'category', 'unit', 'stock'])
                : collect(),
            'returnableSupplies' => DB::table('booking_supplies')->join('bookings', 'bookings.id', '=', 'booking_supplies.booking_id')
                ->join('inventory_items', 'inventory_items.id', '=', 'booking_supplies.inventory_item_id')
                ->join('rooms', 'rooms.id', '=', 'bookings.room_id')
                ->whereNotNull('bookings.checked_out_at')->whereColumn('deducted', '>', 'returned')
                ->orderByDesc('bookings.checked_out_at')->orderByDesc('bookings.id')->orderBy('inventory_items.id')
                ->paginate(10, ['booking_supplies.*', 'bookings.reference', 'inventory_items.name', 'rooms.name AS room_name'], 'returns_page')->withQueryString(),
            'rooms' => $admin->roomsWithDisplayStatus()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE),
            'carolRecentRepairs' => DB::table('room_work_orders')->where('kind', 'repair')->where('status', 'complete')
                ->whereNotNull('completed_at')->where('completed_at', '>=', now()->subDays(30))
                ->orderByDesc('completed_at')->get(['room_id', 'problem', 'asset_reference']),
            'queueRoomId' => $queueRoomId,
            'jobsByStatus' => collect(['pending' => 'Pending', 'in_progress' => 'In progress', 'complete' => 'Complete', 'archived' => 'Archived', 'all' => 'All'])
                ->map(fn ($label, $status) => ['label' => $label, 'jobs' => DB::table('room_work_orders')
                    ->join('rooms', 'rooms.id', '=', 'room_work_orders.room_id')
                    ->when($queueRoomId, fn ($query) => $query->where('room_work_orders.room_id', $queueRoomId))
                    ->when($status !== 'all', fn ($query) => $query
                        ->when($status === 'archived', fn ($query) => $query->whereNotNull('archived_at'),
                            fn ($query) => $query->where('room_work_orders.status', $status)->whereNull('archived_at')))
                    ->select('room_work_orders.*', 'rooms.name AS room_name')
                    ->orderByDesc('room_work_orders.id')->paginate(15, ['*'], $status.'_work_page')->withQueryString()])]);
    }

    public function returnBookingSupply(Request $request, \App\Models\Booking $booking, int $item)
    {
        $data = $request->validate(['amount' => 'required|integer|min:1|max:1000000']);
        DB::transaction(function () use ($request, $booking, $item, $data) {
            $stay = \App\Models\Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless($stay->checked_out_at, 422, 'Return supplies after checkout.');
            $key = ['booking_id' => $stay->id, 'inventory_item_id' => $item];
            $supply = DB::table('booking_supplies')->where($key)->lockForUpdate()->first();
            abort_unless($supply && $supply->deducted !== null, 404);
            if ($data['amount'] > $supply->deducted - $supply->returned) {
                throw ValidationException::withMessages(['amount' => 'You can only return supplies that were deducted and not already returned.']);
            }
            $stock = DB::table('inventory_items')->where('id', $item)->lockForUpdate()->first();
            abort_unless($stock, 404);
            if ($stock->stock + $data['amount'] > 1000000) {
                throw ValidationException::withMessages(['amount' => 'The resulting stockroom count is outside the allowed range.']);
            }
            DB::table('inventory_items')->where('id', $item)->update(['stock' => $stock->stock + $data['amount'], 'updated_at' => now()]);
            DB::table('booking_supplies')->where($key)->increment('returned', $data['amount']);
            $this->movement($request, $item, $stay->room_id, $data['amount'], 'Unopened supplies returned after checkout · '.$stay->reference);
        });

        return back()->with('success', 'Unopened supplies returned to stock.');
    }

    public function repairReview(Request $request, CarolRepairReviewService $review)
    {
        $data = $request->validate([
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')->where('is_active', true)],
            'problem' => 'required|string|max:500',
            'asset_reference' => 'nullable|string|max:120',
        ]);

        return response()->json($review->review((int) $data['room_id'], $data['problem'], $data['asset_reference'] ?? null));
    }

    public function repairBuyingOptions(Request $request, CarolRepairBuyingOptions $buyingOptions)
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'min:4', 'max:80', 'regex:/[\pL\pN]/u'],
            'category' => ['nullable', 'string', Rule::in(array_keys(config('carol-repair-catalog.categories')))],
        ]);

        return response()->json($buyingOptions->search($data['query'], $data['category'] ?? null));
    }

    public function createJob(Request $request)
    {
        $cleaning = $request->input('kind') === 'cleaning';
        if ($cleaning && \App\Support\AdminPermissions::allows($request->user(), 'inventory')) {
            $request->validate([
                'cleaning_review_room' => ['required', 'integer', 'same:room_id'],
            ], [
                'cleaning_review_room.required' => 'Confirm cleaning materials before scheduling.',
                'cleaning_review_room.same' => 'Confirm cleaning materials for the selected room.',
            ]);
        }
        $plan = [];
        if ($cleaning && $request->has('cleaning_plan')) {
            abort_unless(\App\Support\AdminPermissions::allows($request->user(), 'inventory'), 403);
            $plan = array_filter($request->validate([
                'cleaning_plan' => 'array|max:100',
                'cleaning_plan.*' => 'nullable|integer|min:0|max:1000000',
            ])['cleaning_plan'], static fn ($quantity) => (int) $quantity > 0);
        }
        $days = ! $cleaning && $request->input('duration_unit') === 'days';
        $format = $days ? 'Y-m-d' : 'Y-m-d\TH:i';
        $data = $request->validate(['room_id' => ['required', \Illuminate\Validation\Rule::exists('rooms', 'id')->where('is_active', true)],
            'kind' => 'required|in:cleaning,maintenance,repair', 'notes' => 'nullable|string|max:500',
            'problem' => 'exclude_unless:kind,repair|required|string|max:500',
            'asset_reference' => 'exclude_unless:kind,maintenance,repair|nullable|string|max:120',
            'priority' => 'exclude_unless:kind,repair|required|in:low,normal,high,urgent']);
        $data['notes'] = $data['notes'] ?? match ($data['kind']) {
            'cleaning' => 'Room cleaning',
            'maintenance' => 'Scheduled maintenance',
            default => '',
        };
        if ($cleaning) {
            $request->mergeIfMissing(['duration_unit' => 'hours', 'duration' => \App\Models\Booking::CLEANING_HOURS]);
        }
        $schedule = $request->validate([
            'starts_at' => 'required|date_format:'.$format,
            'duration_unit' => $cleaning ? 'required|in:hours' : 'required|in:hours,days',
            'duration' => match (true) {
                $days => 'required|integer|min:1|max:30',
                default => 'required|numeric|min:0.5|max:12|multiple_of:0.5',
            },
        ]);

        DB::transaction(function () use ($request, $data, $schedule, $format, $days, $cleaning, $plan) {
                if ($plan && DB::table('inventory_items')->whereIn('id', array_filter(array_keys($plan), static fn ($id) => ctype_digit((string) $id)))
                    ->whereIn('category', ['cleaning', 'cleaning_consumables'])->count() !== count($plan)) {
                    throw ValidationException::withMessages(['cleaning_plan' => 'Choose cleaning items from inventory.']);
                }
                $room = Room::whereKey($data['room_id'])->where('is_active', true)->lockForUpdate()->firstOrFail();
                $start = Carbon::createFromFormat('!'.$format, $schedule['starts_at'], 'UTC');
                $end = $start->copy()->addMinutes((int) ($schedule['duration'] * ($schedule['duration_unit'] === 'days' ? 1440 : 60)));
                if ($cleaning && $start->toDateString() !== PropertyTime::today()) {
                    throw ValidationException::withMessages(['starts_at' => 'Choose a cleaning start time for today.']);
                }
                if ($start->lt(PropertyTime::now()->startOfMinute())) {
                    throw ValidationException::withMessages(['starts_at' => $days ? 'Choose a future date for a full-day block (Manila time).' : 'Choose a start time of now or later (Manila time).']);
                }
                if ($room->bookings()->blocking()->overlapping($start, $end, includeCleaning: false)->exists()) {
                    throw ValidationException::withMessages(['starts_at' => 'This work window overlaps a booking. Choose a time after checkout or another free window.']);
                }
                if ($room->blocks()->overlapping($start, $end)->exists()) {
                    throw ValidationException::withMessages(['starts_at' => 'This work window overlaps another room block. Choose a different time.']);
                }
                $block = RoomBlock::create(['room_id' => $room->id, 'status' => $data['kind'] === 'cleaning' ? 'cleaning' : 'maintenance',
                    'starts_at' => $start, 'ends_at' => $end, 'notes' => \Illuminate\Support\Str::limit($data['notes'], 255, ''),
                    'created_by' => $request->user()->id]);
            $job = DB::table('room_work_orders')->insertGetId($data + ['starts_at' => $start, 'ends_at' => $end, 'status' => 'pending', 'updated_by' => $request->user()->id,
                'room_block_id' => $block->id,
                'cleaning_stock_plan' => $plan ? json_encode($plan, JSON_THROW_ON_ERROR) : null,
                'created_at' => now(), 'updated_at' => now()]);
            $this->audit($request, 'work_order_created', $room->name.' · '.ucfirst($data['kind']).' · '.$start->format('M j, Y g:i A').' to '.$end->format('M j, Y g:i A').' · '.($data['problem'] ?? $data['notes']), $job);
        });

        return back()->with('success', 'Work order created and room block scheduled.');
    }

    private function applyCleaningPlan(Request $request, RoomBlock $block, array $plan): void
    {
        $block = RoomBlock::query()->lockForUpdate()->findOrFail($block->id);
        $now = PropertyTime::now();
        if ($block->status !== 'cleaning' || $block->completed_at || $block->starts_at->gt($now) || $block->ends_at->lte($now)) {
            throw ValidationException::withMessages(['cleaning_plan' => 'Choose an active cleaning window before using stock.']);
        }
        ksort($plan, SORT_NUMERIC);
        foreach ($plan as $id => $quantity) {
            $item = DB::table('inventory_items')->lockForUpdate()->find($id);
            if (!$item || !in_array($item->category, ['cleaning', 'cleaning_consumables'], true)) {
                throw ValidationException::withMessages(['cleaning_plan' => 'A selected cleaning item is no longer available.']);
            }
            if ($item->category === 'cleaning') {
                app(CleaningStockLoans::class)->assign($block, [$id], $request->user()->id, [$id => $quantity]);
                continue;
            }
            $reserved = DB::table('booking_supplies')->where('inventory_item_id', $id)->whereNull('deducted')->sum('quantity');
            if ($item->stock - $reserved < $quantity) {
                throw ValidationException::withMessages(['cleaning_plan' => 'Not enough unreserved stock for '.$item->name.'. No stock was changed.']);
            }
            DB::table('inventory_items')->where('id', $id)->decrement('stock', $quantity, ['updated_at' => now()]);
            $this->movement($request, (int) $id, $block->room_id, -(int) $quantity, 'Cleaning materials #'.$block->id.' · work order start');
        }
    }

    public function archiveJob(Request $request, int $job)
    {
        DB::transaction(function () use ($request, $job) {
            $archived = DB::table('room_work_orders')->where('id', $job)->whereNull('archived_at')
                ->where(fn ($query) => $query->where('status', 'complete')
                    ->orWhere(fn ($pending) => $pending->where('status', 'pending')->where('ends_at', '<=', PropertyTime::now())))
                ->update(['archived_at' => now()]);
            abort_unless($archived, 409, 'Only completed work or pending work whose scheduled window has ended can be archived.');
            $this->audit($request, 'work_order_archived', 'Archived work order #'.$job, $job);
        });

        return redirect(route('admin.room-operations').'#work-table-archived')->with('success', 'Work order archived.');
    }

    public function updateJob(Request $request, int $job)
    {
        $data = $request->validate(['status' => 'required|in:in_progress,complete']);
        DB::transaction(function () use ($job, $request, $data) {
            $query = DB::table('room_work_orders')->where('id', $job);
            $order = (clone $query)->lockForUpdate()->first();
            abort_unless($order, 404);
            abort_if($order->archived_at, 409, 'Archived work cannot be started or completed.');
            $next = ['pending' => 'in_progress', 'in_progress' => 'complete'][$order->status] ?? null;
            if ($data['status'] !== $next) {
                throw ValidationException::withMessages(['status' => 'Start the work order before completing it.']);
            }
            if ($data['status'] === 'complete' && in_array($order->kind, ['maintenance', 'repair'], true)) {
                throw ValidationException::withMessages(['status' => 'Record the repair result and actual cost before completing this work order.']);
            }
            if ($data['status'] === 'complete') {
                $data['completed_at'] = now();
                $data['completed_by'] = $request->user()->id;
            }
            if ($data['status'] === 'in_progress' && $order->starts_at && $order->ends_at) {
                $start = Carbon::parse($order->starts_at, 'UTC');
                $actualStart = PropertyTime::now();
                if ($actualStart->lt($start)) {
                    $room = Room::whereKey($order->room_id)->lockForUpdate()->firstOrFail();
                    $blockStatus = $order->kind === 'cleaning' ? 'cleaning' : 'maintenance';
                    $end = Carbon::parse($order->ends_at, 'UTC');
                    $block = $room->blocks()->where('status', $blockStatus)
                        ->where('starts_at', $start)->where('ends_at', $end)
                        ->whereNull('completed_at')->lockForUpdate()->first();

                    if ($room->bookings()->blocking()->overlapping($actualStart, $end, includeCleaning: false)->exists()
                        || $room->blocks()->overlapping($actualStart, $end)
                            ->when($block, fn ($blocks) => $blocks->where('id', '!=', $block->id))->exists()) {
                        throw ValidationException::withMessages(['status' => 'This room has a conflicting booking or work block. Clear the conflict before starting early.']);
                    }

                    if ($block) {
                        $block->update(['starts_at' => $actualStart]);
                    } else {
                        $room->blocks()->create(['status' => $blockStatus, 'starts_at' => $actualStart,
                            'ends_at' => $end, 'created_by' => $request->user()->id,
                            'notes' => \Illuminate\Support\Str::limit($order->notes ?? '', 255, '')]);
                    }
                    $data['starts_at'] = $actualStart;
                }
            }
            if ($data['status'] === 'in_progress' && $order->kind === 'cleaning' && $order->cleaning_stock_plan) {
                if (!$order->room_block_id) {
                    throw ValidationException::withMessages(['cleaning_plan' => 'This order has no linked cleaning window.']);
                }
                $this->applyCleaningPlan($request, RoomBlock::findOrFail($order->room_block_id), json_decode($order->cleaning_stock_plan, true, 512, JSON_THROW_ON_ERROR));
            }
            $query->update($data + ['updated_by' => $request->user()->id, 'updated_at' => now()]);
            if ($order->kind === 'cleaning' && $data['status'] === 'complete') {
                if ($order->room_block_id) {
                    RoomBlock::query()->whereKey($order->room_block_id)
                        ->where('room_id', $order->room_id)->where('status', 'cleaning')->whereNull('completed_at')
                        ->update(['completed_at' => $data['completed_at'], 'completed_by' => $data['completed_by']]);
                }
                app(CleaningStockLoans::class)->sync();
            }
            $this->audit($request, $data['status'] === 'complete' ? 'work_order_completed' : 'work_order_started',
                'Work #'.$job.' · '.$order->status.' → '.$data['status'], $job);
        });

        $statusSection = $data['status'] === 'in_progress' ? 'in_progress' : 'complete';
        $message = 'Work #'.$job.' marked as '.$data['status'].'.';

        if ($request->expectsJson()) {
            session()->flash('success', $message);

            return response()->json(['message' => $message, 'work_order_id' => $job, 'status' => $data['status']]);
        }

        return redirect(route('admin.room-operations').'#work-table-'.$statusSection)->with('success', 'Work order updated.');
    }

    public function rescheduleJob(Request $request, int $job)
    {
        $data = $request->validate([
            'starts_at' => 'required|date_format:Y-m-d\\TH:i',
            'ends_at' => 'required|date_format:Y-m-d\\TH:i',
        ]);
        $start = Carbon::createFromFormat('!Y-m-d\\TH:i', $data['starts_at'], 'UTC');
        $end = Carbon::createFromFormat('!Y-m-d\\TH:i', $data['ends_at'], 'UTC');

        if (!$end->gt($start)) {
            throw ValidationException::withMessages(['ends_at' => 'Choose an end time after the start time.']);
        }
        if ($start->lt(PropertyTime::now()->startOfMinute())) {
            throw ValidationException::withMessages(['starts_at' => 'Choose a start time of now or later (Manila time).']);
        }

        DB::transaction(function () use ($job, $request, $start, $end) {
            $order = DB::table('room_work_orders')->where('id', $job)->lockForUpdate()->first();
            abort_unless($order, 404);
            abort_unless($order->status === 'pending' && !$order->archived_at, 409, 'Only a pending, unarchived work order can be rescheduled.');
            abort_unless(in_array($order->kind, ['cleaning', 'maintenance', 'repair'], true), 422, 'This follow-up does not use a room work window.');

            if ($order->kind === 'cleaning' && $start->toDateString() !== PropertyTime::today()) {
                throw ValidationException::withMessages(['starts_at' => 'Cleaning can only be scheduled for today.']);
            }
            $maxDurationSeconds = $order->kind === 'cleaning' ? 12 * 60 * 60 : 30 * 24 * 60 * 60;
            if ($end->getTimestamp() - $start->getTimestamp() > $maxDurationSeconds) {
                throw ValidationException::withMessages(['ends_at' => 'Choose a work window within the allowed duration.']);
            }

            $room = Room::whereKey($order->room_id)->lockForUpdate()->firstOrFail();
            if ($room->bookings()->blocking()->overlapping($start, $end, includeCleaning: false)->exists()) {
                throw ValidationException::withMessages(['starts_at' => 'This work window overlaps a booking. Choose another free time.']);
            }

            $blockStatus = $order->kind === 'cleaning' ? 'cleaning' : 'maintenance';
            $blockQuery = $room->blocks()->where('status', $blockStatus)->whereNull('completed_at');
            $block = $order->room_block_id
                ? (clone $blockQuery)->whereKey($order->room_block_id)->lockForUpdate()->first()
                : null;
            if (!$block && $order->starts_at && $order->ends_at) {
                $block = (clone $blockQuery)->where('starts_at', $order->starts_at)
                    ->where('ends_at', $order->ends_at)->lockForUpdate()->first();
            }

            $conflict = $room->blocks()->overlapping($start, $end)
                ->when($block, fn ($query) => $query->where('id', '!=', $block->id))
                ->exists();
            if ($conflict) {
                throw ValidationException::withMessages(['starts_at' => 'This work window overlaps another room block. Choose a different time.']);
            }

            if ($block) {
                $block->update(['starts_at' => $start, 'ends_at' => $end]);
            } else {
                $block = $room->blocks()->create([
                    'status' => $blockStatus,
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'created_by' => $request->user()->id,
                    'notes' => \Illuminate\Support\Str::limit($order->notes ?? '', 255, ''),
                ]);
            }

            DB::table('room_work_orders')->where('id', $job)->update([
                'starts_at' => $start,
                'ends_at' => $end,
                'room_block_id' => $block->id,
                'updated_by' => $request->user()->id,
                'updated_at' => now(),
            ]);
            $this->audit($request, 'work_order_rescheduled', 'Work #'.$job.' rescheduled · '.$start->format('M j, Y g:i A').' to '.$end->format('M j, Y g:i A'), $job);
        });

        $message = 'Work order rescheduled. The room calendar was updated.';

        if ($request->expectsJson()) {
            session()->flash('success', $message);

            return response()->json(['message' => $message, 'work_order_id' => $job]);
        }

        return redirect(route('admin.frontdesk'))->with('success', $message);
    }

    public function closeoutJob(Request $request, int $job)
    {
        $data = $request->validate([
            'verified_cause' => 'required|string|max:2000',
            'repair_performed' => 'required|string|max:4000',
            'actual_cost' => 'required|numeric|min:0|max:999999999999.99',
            'purchase_source' => 'required|in:Business Funds,Personal Funds,Donation,Other',
            'supplier' => 'nullable|string|max:160',
            'receipt_number' => 'nullable|string|max:100',
        ]);

        DB::transaction(function () use ($request, $job, $data) {
            $order = DB::table('room_work_orders')->where('id', $job)->lockForUpdate()->first();
            abort_unless($order, 404);
            abort_unless(in_array($order->kind, ['maintenance', 'repair'], true), 422, 'Closeout details are only required for maintenance and repair work.');

            if ($order->status === 'complete') {
                $existing = DB::table('fund_transactions')->where('work_order_id', $job)->first();
                if ($existing && (float) $existing->amount === (float) $data['actual_cost'] && $existing->source === $data['purchase_source']) {
                    return;
                }
                abort(409, 'This work order is already complete. Its recorded cost cannot be posted twice.');
            }
            abort_unless($order->status === 'in_progress', 409, 'Start this work order before recording its repair result.');

            $account = FundAccount::where('source', $data['purchase_source'])->lockForUpdate()->firstOrFail();
            $occurredOn = PropertyTime::today();
            $cause = trim($data['verified_cause']);
            $performed = trim($data['repair_performed']);
            $amount = round((float) $data['actual_cost'], 2);
            $description = 'Repair completed · '.$cause;

            DB::table('room_work_orders')->where('id', $job)->update([
                'status' => 'complete',
                'verified_cause' => $cause,
                'repair_performed' => $performed,
                'actual_cost' => $amount,
                'repair_cost' => $amount,
                'purchase_source' => $data['purchase_source'],
                'supplier' => $data['supplier'] ?? null,
                'receipt_number' => $data['receipt_number'] ?? null,
                'completed_at' => now(),
                'completed_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
                'updated_at' => now(),
            ]);
            DB::table('fund_transactions')->insert([
                'source' => $data['purchase_source'],
                'transaction_type' => 'repair_expense',
                'amount' => $amount,
                'occurred_on' => $occurredOn,
                'room_id' => $order->room_id,
                'work_order_id' => $job,
                'recommendation_id' => $order->carol_maintenance_recommendation_id,
                'user_id' => $request->user()->id,
                'supplier' => $data['supplier'] ?? null,
                'receipt_number' => $data['receipt_number'] ?? null,
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($order->room_block_id) {
                RoomBlock::whereKey($order->room_block_id)->whereNull('completed_at')->update([
                    'completed_at' => now(), 'completed_by' => $request->user()->id,
                ]);
            } elseif ($order->starts_at && $order->ends_at) {
                // Match older scheduled orders by their exact window when no block ID was stored.
                $matchingBlock = RoomBlock::where('room_id', $order->room_id)->where('status', 'maintenance')
                    ->where('starts_at', $order->starts_at)
                    ->where('ends_at', $order->ends_at)
                    ->whereNull('completed_at')->latest('id')->first();
                $matchingBlock?->update(['completed_at' => now(), 'completed_by' => $request->user()->id]);
            }

            \App\Models\ActivityLog::create([
                'user_id' => $request->user()->id,
                'event' => 'repair_work_order_completed',
                'subject_type' => null,
                'subject_id' => $job,
                'description' => 'Work #'.$job.' completed · '.number_format($amount, 2).' from '.$account->source,
            ]);
        });

        $message = 'Repair result recorded and the selected fund was charged once.';

        if ($request->expectsJson()) {
            session()->flash('success', $message);

            return response()->json(['message' => $message, 'work_order_id' => $job, 'completed' => true]);
        }

        return redirect(route('admin.room-operations').'#work-table-complete')->with('success', $message);
    }

    public function equipment(Request $request)
    {
        $period = $request->query('period', 'monthly');
        if (!in_array($period, ['today', 'weekly', 'monthly', 'yearly', 'previous-day', 'previous-week', 'previous-month', 'previous-year'], true)) {
            $period = 'monthly';
        }

        $now = Carbon::now('Asia/Manila');
        $periodStart = match ($period) {
            'today' => $now->copy()->startOfDay(),
            'weekly' => $now->copy()->startOfWeek(),
            'yearly' => $now->copy()->startOfYear(),
            'previous-day' => $now->copy()->startOfDay()->subDay(),
            'previous-week' => $now->copy()->startOfWeek()->subWeek(),
            'previous-month' => $now->copy()->startOfMonth()->subMonth(),
            'previous-year' => $now->copy()->startOfYear()->subYear(),
            default => $now->copy()->startOfMonth(),
        };
        $periodEnd = match ($period) {
            'previous-day' => $periodStart->copy()->endOfDay(),
            'previous-week' => $periodStart->copy()->endOfWeek(),
            'previous-month' => $periodStart->copy()->endOfMonth(),
            'previous-year' => $periodStart->copy()->endOfYear(),
            default => $now,
        };
        $periodLabel = match ($period) {
            'previous-day' => 'Previous day · '.$periodStart->format('M j, Y'),
            'previous-week' => 'Previous week · '.$periodStart->format('M j, Y').'–'.$periodEnd->format('M j, Y'),
            'previous-month' => 'Previous month · '.$periodStart->format('M Y'),
            'previous-year' => 'Previous year · '.$periodStart->format('Y'),
            'today' => 'Today · '.$now->format('M j, Y'),
            'weekly' => 'This week · '.$periodStart->format('M j').'–'.$now->format('M j, Y'),
            'yearly' => 'This year · '.$now->format('Y'),
            default => 'This month · '.$now->format('M Y'),
        };
        $periodStartUtc = $periodStart->copy()->setTimezone('UTC');
        $periodEndUtc = $periodEnd->copy()->setTimezone('UTC');

        $periodMovements = DB::table('inventory_movements')
            ->join('inventory_items', 'inventory_items.id', '=', 'inventory_movements.inventory_item_id')
            ->leftJoin('users', 'users.id', '=', 'inventory_movements.user_id')
            ->where(function ($query) use ($periodStart, $periodEnd, $periodStartUtc, $periodEndUtc) {
                $query->whereBetween('inventory_movements.movement_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
                    ->orWhere(function ($legacyQuery) use ($periodStartUtc, $periodEndUtc) {
                        $legacyQuery->whereNull('inventory_movements.movement_date')
                            ->whereBetween('inventory_movements.created_at', [$periodStartUtc, $periodEndUtc]);
                    });
            });
        $inventoryExpenseDetails = (clone $periodMovements)
            ->where('inventory_movements.purchase_source', 'Business Funds')
            ->where('inventory_movements.stock_delta', '>', 0)
            ->orderByDesc('inventory_movements.movement_date')
            ->orderByDesc('inventory_movements.created_at')
            ->get([
                'inventory_movements.stock_delta',
                'inventory_movements.unit_price',
                'inventory_movements.total_cost',
                'inventory_movements.purchase_source',
                'inventory_movements.supplier',
                'inventory_movements.receipt_number',
                'inventory_movements.movement_date',
                'inventory_movements.created_at',
                'inventory_items.name AS item_name',
                'inventory_items.category',
                'users.name AS handler',
            ]);
        $inventoryExpenses = $inventoryExpenseDetails->sum(function ($movement) {
            if ($movement->total_cost !== null) {
                return (float) $movement->total_cost;
            }

            return $movement->unit_price !== null
                ? (float) $movement->unit_price * (int) $movement->stock_delta
                : 0;
        });

        $operationKinds = ['cleaning' => 'Cleaning', 'maintenance' => 'Maintenance', 'repair' => 'Repair', 'quote_review' => 'Quote follow-ups'];
        $operationsSummary = DB::table('room_work_orders')
            ->whereBetween('created_at', [$periodStartUtc, $periodEndUtc])
            ->select('kind')
            ->selectRaw('COUNT(*) AS total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS completed, SUM(CASE WHEN status != ? AND archived_at IS NULL THEN 1 ELSE 0 END) AS pending', ['complete', 'complete'])
            ->groupBy('kind')
            ->get()
            ->keyBy('kind');
        $operationDetails = DB::table('room_work_orders')
            ->join('rooms', 'rooms.id', '=', 'room_work_orders.room_id')
            ->whereBetween('room_work_orders.created_at', [$periodStartUtc, $periodEndUtc])
            ->orderByDesc('room_work_orders.created_at')
            ->orderByDesc('room_work_orders.id')
            ->get(['room_work_orders.id', 'room_work_orders.kind', 'room_work_orders.status', 'room_work_orders.archived_at', 'room_work_orders.notes', 'room_work_orders.problem', 'room_work_orders.priority', 'room_work_orders.starts_at', 'room_work_orders.ends_at', 'room_work_orders.created_at', 'rooms.name AS room_name'])
            ->groupBy('kind');
        $cleaningTasksQuery = DB::table('room_work_orders')->where('room_work_orders.kind', 'cleaning')
            ->whereBetween('room_work_orders.created_at', [$periodStartUtc, $periodEndUtc]);
        $cleaningTasks = (clone $cleaningTasksQuery)->count();
        $cleaningTaskDetails = $cleaningTasksQuery
            ->join('rooms', 'rooms.id', '=', 'room_work_orders.room_id')
            ->orderByDesc('room_work_orders.created_at')
            ->orderByDesc('room_work_orders.id')
            ->get(['room_work_orders.id', 'room_work_orders.status', 'room_work_orders.archived_at', 'room_work_orders.notes', 'room_work_orders.starts_at', 'room_work_orders.ends_at', 'room_work_orders.created_at', 'rooms.name AS room_name']);

        $openRepairsQuery = DB::table('room_work_orders')->where('room_work_orders.kind', 'repair')
            ->where('room_work_orders.status', '!=', 'complete')->whereNull('room_work_orders.archived_at');
        $openRepairs = (clone $openRepairsQuery)->count();
        $openRepairDetails = $openRepairsQuery
            ->join('rooms', 'rooms.id', '=', 'room_work_orders.room_id')
            ->orderByDesc('room_work_orders.created_at')
            ->orderByDesc('room_work_orders.id')
            ->get(['room_work_orders.id', 'room_work_orders.status', 'room_work_orders.archived_at', 'room_work_orders.notes', 'room_work_orders.problem', 'room_work_orders.priority', 'room_work_orders.starts_at', 'room_work_orders.ends_at', 'room_work_orders.created_at', 'rooms.name AS room_name']);

        $totalInventoryItems = DB::table('inventory_items')->count();
        $availableStock = (int) DB::table('inventory_items')->sum('stock');
        $assignedItems = (int) DB::table('room_inventory')->sum('quantity');
        $inventoryItemDetails = DB::table('inventory_items')->orderBy('name')->get(['name', 'category', 'stock', 'minimum']);
        $assignedItemDetails = DB::table('room_inventory')
            ->join('rooms', 'rooms.id', '=', 'room_inventory.room_id')
            ->join('inventory_items', 'inventory_items.id', '=', 'room_inventory.inventory_item_id')
            ->where('room_inventory.quantity', '>', 0)
            ->orderBy('rooms.name')
            ->orderBy('inventory_items.name')
            ->get(['rooms.name AS room_name', 'inventory_items.name AS item_name', 'inventory_items.category', 'room_inventory.quantity', 'room_inventory.observed', 'room_inventory.broken']);
        $lowStockQuery = DB::table('inventory_items')->whereColumn('stock', '<=', 'minimum');
        $lowStockItems = (clone $lowStockQuery)->count();
        $lowStockDetails = $lowStockQuery->orderBy('stock')->orderBy('name')->get(['name', 'category', 'stock', 'minimum']);

        $roomItemIssuesQuery = DB::table('room_inventory')
            ->join('rooms', 'rooms.id', '=', 'room_inventory.room_id')
            ->where('rooms.is_active', true)
            ->join('inventory_items', 'inventory_items.id', '=', 'room_inventory.inventory_item_id')
            ->where(fn ($query) => $query->where('room_inventory.broken', '>', 0)->orWhereColumn('room_inventory.observed', '<', 'room_inventory.quantity'));
        $roomItemIssues = (clone $roomItemIssuesQuery)->count();
        $roomItemIssueDetails = $roomItemIssuesQuery
            ->orderBy('rooms.name')
            ->orderBy('inventory_items.name')
            ->get(['rooms.name AS room_name', 'inventory_items.name AS item_name', 'inventory_items.category', 'room_inventory.quantity', 'room_inventory.observed', 'room_inventory.broken', 'room_inventory.notes', 'room_inventory.inspected_at']);

        $recentActivities = DB::table('room_work_orders')
            ->join('rooms', 'rooms.id', '=', 'room_work_orders.room_id')
            ->whereBetween('room_work_orders.created_at', [$periodStartUtc, $periodEndUtc])
            ->orderByDesc('room_work_orders.created_at')
            ->orderByDesc('room_work_orders.id')
            ->limit(12)
            ->get(['room_work_orders.id', 'room_work_orders.kind', 'room_work_orders.status', 'room_work_orders.archived_at', 'room_work_orders.notes', 'room_work_orders.problem', 'room_work_orders.created_at', 'rooms.name AS room_name']);

        $repairExpenses = DB::table('room_work_orders')
            ->join('rooms', 'rooms.id', '=', 'room_work_orders.room_id')
            ->whereIn('room_work_orders.kind', ['repair', 'maintenance'])->where('room_work_orders.status', 'complete')
            ->whereNotNull('repair_cost')->whereBetween('room_work_orders.completed_at', [$periodStartUtc, $periodEndUtc])
            ->orderByDesc('room_work_orders.completed_at')
            ->get(['rooms.name AS room_name', 'room_work_orders.kind', 'room_work_orders.problem', 'room_work_orders.notes', 'room_work_orders.completed_at', 'room_work_orders.repair_cost']);
        $repairExpenses = $repairExpenses->concat(DB::table('property_damage_reports as damage')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('inventory_movements')->whereColumn('damage_report_id', 'damage.id'))
            ->join('rooms', 'rooms.id', '=', 'damage.room_id')
            ->whereNotNull('damage.actual_cost')->whereBetween('damage.resolved_at', [$periodStartUtc, $periodEndUtc])
            ->selectRaw("rooms.name AS room_name, 'Property damage' AS kind, damage.item AS problem, damage.description AS notes, damage.resolved_at AS completed_at, damage.actual_cost AS repair_cost")
            ->get())->sortByDesc('completed_at')->values();
        if ($request->query('export') === 'csv') {
            $filename = 'carolina-equipment-operations-'.$period.'-'.PropertyTime::today().'.csv';

            return response()->streamDownload(function () use ($operationKinds, $operationsSummary, $periodLabel, $totalInventoryItems, $availableStock, $assignedItems, $lowStockItems, $inventoryExpenses, $inventoryExpenseDetails, $recentActivities, $repairExpenses) {
                $out = fopen('php://output', 'w');
                $csvValue = fn ($value) => preg_match('/^[=+\-@]/', (string) $value) ? "'".$value : (string) $value;
                fputcsv($out, ['Equipment & Operations Report', $periodLabel]);
                fputcsv($out, []);
                fputcsv($out, ['Operations Summary']);
                fputcsv($out, ['Operation', 'Completed', 'Pending']);
                foreach ($operationKinds as $kind => $label) {
                    $summary = $operationsSummary->get($kind);
                    fputcsv($out, [$label, (int) ($summary->completed ?? 0), (int) ($summary->pending ?? 0)]);
                }
                fputcsv($out, []);
                fputcsv($out, ['Inventory Summary']);
                fputcsv($out, ['Total items', $totalInventoryItems]);
                fputcsv($out, ['Available stock', $availableStock]);
                fputcsv($out, ['Assigned items', $assignedItems]);
                fputcsv($out, ['Low-stock items', $lowStockItems]);
                fputcsv($out, []);
                fputcsv($out, ['Inventory Expenses · Business Funds', number_format($inventoryExpenses, 2, '.', '')]);
                fputcsv($out, ['Purchase Date', 'Item', 'Category', 'Quantity', 'Unit Price', 'Supplier', 'Receipt Number', 'Total Cost', 'Handled By']);
                foreach ($inventoryExpenseDetails as $movement) {
                    $movementTotal = $movement->total_cost ?? ($movement->unit_price !== null ? (float) $movement->unit_price * (int) $movement->stock_delta : null);
                    fputcsv($out, array_map($csvValue, [
                        $movement->movement_date ?: Carbon::parse($movement->created_at, 'UTC')->setTimezone('Asia/Manila')->format('Y-m-d'),
                        $movement->item_name,
                        ucfirst($movement->category),
                        (int) $movement->stock_delta,
                        $movement->unit_price !== null ? number_format((float) $movement->unit_price, 2, '.', '') : 'Not recorded',
                        $movement->supplier ?: 'Not recorded',
                        $movement->receipt_number ?: 'Not recorded',
                        $movementTotal !== null ? number_format((float) $movementTotal, 2, '.', '') : 'Not recorded',
                        $movement->handler ?: '—',
                    ]));
                }
                fputcsv($out, []);
                fputcsv($out, ['Repair & maintenance expenses', number_format((float) $repairExpenses->sum('repair_cost'), 2, '.', '')]);
                fputcsv($out, ['Completed (Manila)', 'Room', 'Work type', 'Description', 'Cost']);
                foreach ($repairExpenses as $repair) {
                    fputcsv($out, array_map($csvValue, [
                        Carbon::parse($repair->completed_at, 'UTC')->setTimezone('Asia/Manila')->format('Y-m-d H:i'),
                        $repair->room_name, ucfirst($repair->kind), $repair->problem ?: $repair->notes, $repair->repair_cost,
                    ]));
                }
                fputcsv($out, []);
                fputcsv($out, ['Recent Operational Activities']);
                fputcsv($out, ['Date', 'Room', 'Activity', 'Status']);
                foreach ($recentActivities as $activity) {
                    $activityLabel = $activity->kind === 'repair' ? ($activity->problem ?: $activity->notes) : ($activity->notes ?: ucfirst(str_replace('_', ' ', $activity->kind)));
                    fputcsv($out, array_map($csvValue, [
                        Carbon::parse($activity->created_at, 'UTC')->setTimezone('Asia/Manila')->format('Y-m-d H:i'),
                        $activity->room_name,
                        $activityLabel,
                        $activity->status === 'complete' ? 'Completed' : ucfirst(str_replace('_', ' ', $activity->status)),
                    ]));
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('admin.inventory-operations', [
            'section' => 'equipment',
            'period' => $period,
            'periodLabel' => $periodLabel,
            'operationKinds' => $operationKinds,
            'operationsSummary' => $operationsSummary,
            'operationDetails' => $operationDetails,
            'cleaningTasks' => $cleaningTasks,
            'cleaningTaskDetails' => $cleaningTaskDetails,
            'openRepairs' => $openRepairs,
            'openRepairDetails' => $openRepairDetails,
            'roomItemIssues' => $roomItemIssues,
            'roomItemIssueDetails' => $roomItemIssueDetails,
            'totalInventoryItems' => $totalInventoryItems,
            'availableStock' => $availableStock,
            'assignedItems' => $assignedItems,
            'inventoryItemDetails' => $inventoryItemDetails,
            'assignedItemDetails' => $assignedItemDetails,
            'lowStockItems' => $lowStockItems,
            'lowStockDetails' => $lowStockDetails,
            'inventoryExpenses' => $inventoryExpenses,
            'repairExpenses' => $repairExpenses,
            'inventoryExpenseDetails' => $inventoryExpenseDetails,
            'reportMovements' => $periodMovements->leftJoin('rooms', 'rooms.id', '=', 'inventory_movements.room_id')
                ->orderByDesc('inventory_movements.id')
                ->paginate(25, ['inventory_movements.*', 'inventory_items.name AS item_name', 'rooms.name AS room_name', 'users.name AS handler'], 'stock_movements_page')
                ->withQueryString()->fragment('report-stock-movements'),
            'recentActivities' => $recentActivities,
        ]);
    }
}
