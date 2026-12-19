<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\AdminPermissions;
use App\Support\PropertyTime;
use Brick\Math\BigDecimal;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryDamage
{
    private const LOCATION = ['source', 'inventory_item_id', 'room_id', 'assignment_id', 'generation', 'room_block_id'];

    private function check(bool $ok, string $message = 'This quantity is unavailable. Refresh and select the current source.'): void
    {
        if (! $ok) {
            throw ValidationException::withMessages(['quantity' => $message]);
        }
    }

    private function location(array $data): array
    {
        $rules = [
            'source' => 'required|in:room,stockroom,cleaning',
            'inventory_item_id' => 'required|integer|min:1',
            'room_id' => 'required_unless:source,stockroom|prohibited_if:source,stockroom|nullable|integer',
            'assignment_id' => 'required_if:source,room|prohibited_unless:source,room|nullable|integer',
            'generation' => 'required_if:source,cleaning|prohibited_unless:source,cleaning|nullable|uuid',
            'room_block_id' => 'required_if:source,cleaning|prohibited_unless:source,cleaning|nullable|integer',
        ];

        return validator($data, $rules)->validate() + array_fill_keys(self::LOCATION, null);
    }

    public function file(User $actor, array $data): int
    {
        abort_unless(AdminPermissions::allows($actor, 'room_operations'), 403);
        $loc = $this->location($data);
        $fields = validator($data, [
            'request_key' => 'required|string|max:80',
            'quantity' => 'required|integer|min:1|max:1000000',
            'damage_type' => 'required|in:minor,major,destroyed',
            'description' => 'required|string|max:2000',
            'action_required' => 'required|in:repair,replacement,inspection',
            'reported_on' => 'required|date_format:Y-m-d|before_or_equal:'.PropertyTime::today(),
            'estimated_cost' => 'nullable|numeric|decimal:0,2|min:0|max:99999999.99',
        ])->validate() + Arr::only($data, ['photo_type', 'photo_data']);

        return DB::transaction(function () use ($actor, $fields, $loc) {
            $item = DB::table('inventory_items')->lockForUpdate()->find($loc['inventory_item_id']);
            $this->check((bool) $item);
            $prior = DB::table('property_damage_reports')->where('request_key', $fields['request_key'])->first();
            if ($prior) {
                $this->check($prior->reported_by == $actor->id && ! array_diff_assoc($loc + Arr::except($fields, 'estimated_cost'), (array) $prior)
                    && ($prior->estimated_cost === null
                        ? ! isset($fields['estimated_cost'])
                        : isset($fields['estimated_cost']) && BigDecimal::of((string) $prior->estimated_cost)->isEqualTo((string) $fields['estimated_cost'])), 'Request already used.');

                return $prior->id;
            }

            $n = (int) $fields['quantity'];
            $minor = $fields['damage_type'] === 'minor';
            $this->check(! $minor || in_array($item->category, ['equipment', 'furniture', 'cleaning'], true),
                'Minor damage tracking is only available for reusable items.');
            $this->take($item, $loc, $n, $minor);
            $id = DB::table('property_damage_reports')->insertGetId($fields + $loc + [
                'workflow_version' => 2, 'reported_by' => $actor->id, 'item' => $item->name,
                'isolated_quantity' => $minor ? 0 : $n, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table($minor ? 'inventory_damage_flags' : 'inventory_damage_holds')->insert($loc + ['report_id' => $id, 'quantity' => $n]);
            $this->record($id, $actor->id, $loc, $minor ? 'minor' : 'isolate', $n, $minor ? 0 : -$n, 'file:'.$fields['request_key']);

            return $id;
        }, 3);
    }

    private function take(object $item, array $loc, int $n, bool $minor = false, ?int $escalating = null): void
    {
        $key = Arr::only($loc, ['room_id', 'inventory_item_id']);
        $flags = DB::table('inventory_damage_flags')->where($loc);
        if ($escalating) {
            $this->consume((clone $flags)->where('report_id', $escalating), $n);
        }
        $required = $n + $flags->sum('quantity');
        if ($loc['source'] === 'stockroom') {
            $reserved = DB::table('booking_supplies')->where('inventory_item_id', $item->id)->whereNull('deducted')->sum('quantity');
            $this->check($item->stock >= $required + $reserved);
            if (! $minor) {
                DB::table('inventory_items')->where('id', $item->id)->decrement('stock', $n);
            }

            return;
        }
        $this->check(DB::table('rooms')->where('id', $loc['room_id'])->where('is_active', true)->exists());
        if ($loc['source'] === 'room') {
            $query = DB::table('room_inventory')->where($key)->where('id', $loc['assignment_id']);
            $row = $query->lockForUpdate()->first();
            $this->check($row && min($row->quantity, $row->observed ?? $row->quantity) >= $required + $row->under_repair + $row->damaged);
            if (! $minor) {
                $query->decrement('quantity', $n, ['observed' => $row->observed === null ? null : $row->observed - $n]);
            }

            return;
        }
        $query = DB::table('cleaning_stock_loans')->where($key)->where(Arr::only($loc, ['generation', 'room_block_id']));
        $loan = $query->lockForUpdate()->first();
        $this->check($loan && $loan->quantity >= $required && $item->category === 'cleaning'
            && CleaningStockLoans::active()->where('room_id', $loc['room_id'])->where('id', $loc['room_block_id'])->exists(),
            'Cleaning assignment changed. Refresh and reselect the current source, including stockroom after return.');
        if (! $minor) {
            $loan->quantity == $n ? $query->delete() : $query->decrement('quantity', $n);
        }
    }

    private function consume($query, int $n): void
    {
        foreach ($query->orderBy('id')->get() as $row) {
            $used = min($n, $row->quantity);
            $this->subtract($query->from, $row, $used);
            $n -= $used;
            if (! $n) {
                return;
            }
        }
        $this->check(false);
    }

    private function subtract(string $table, object $row, int $n): void
    {
        $q = DB::table($table)->where('id', $row->id);
        $n == $row->quantity ? $q->delete() : $q->decrement('quantity', $n);
    }

    public function resolve(User $actor, int $report, array $data): void
    {
        abort_unless(AdminPermissions::allows($actor, 'inventory'), 403);
        validator($data, [
            'action' => 'required|in:repair,release,dispose,replace,approve_disposed,escalate',
            'quantity' => 'required|integer|min:1|max:1000000',
            'operation_id' => 'required|string|max:80',
        ])->validate();
        DB::transaction(function () use ($actor, $report, $data) {
            $query = DB::table('property_damage_reports')->where('workflow_version', 2)->where('id', $report);
            $item = DB::table('inventory_items')->lockForUpdate()->find($query->value('inventory_item_id'));
            $row = $query->lockForUpdate()->first();
            abort_unless($item && $row, 404);
            $op = 'resolve:'.$data['operation_id'];
            $this->check(! DB::table('inventory_damage_outcomes')->where('operation_id', $op)->exists(), 'Already processed.');
            $action = $data['action'];
            $n = (int) $data['quantity'];
            $loc = Arr::only((array) $row, self::LOCATION);
            $delta = 0;
            if ($action === 'escalate') {
                $loc = $this->location(['inventory_item_id' => $item->id] + $data);
                $this->take($item, $loc, $n, false, $report);
                DB::table('inventory_damage_holds')->insert($loc + ['report_id' => $report, 'quantity' => $n]);
                $row->isolated_quantity += $n;
                $delta = -$n;
            } elseif ($action === 'approve_disposed') {
                $balance = "SUM(CASE WHEN action = 'dispose' THEN quantity ELSE -quantity END)";
                $disposals = DB::table('inventory_damage_outcomes')->where('report_id', $report)
                    ->whereIn('action', ['dispose', 'approve_disposed'])
                    ->select(self::LOCATION)->selectRaw("$balance as remaining")
                    ->groupBy(self::LOCATION)->havingRaw("$balance > 0");
                $site = $this->decisionSite($disposals, $data, $item->id);
                $this->check($site->remaining >= $n);
                $loc = Arr::only((array) $site, self::LOCATION);
                $row->replacement_needed += $n;
                $row->replacement_approved += $n;
            } else {
                $this->check($row->isolated_quantity >= $n);
                $holds = DB::table('inventory_damage_holds')->where('report_id', $report);
                $site = $this->decisionSite((clone $holds)->select(self::LOCATION)->distinct(), $data, $item->id);
                $loc = Arr::only((array) $site, self::LOCATION);
                $this->consume($holds->where($loc), $n);
                $row->isolated_quantity -= $n;
                if (in_array($action, ['repair', 'release'], true)) {
                    if ($loc['source'] === 'room') {
                        $room = DB::table('room_inventory')->where('id', $loc['assignment_id'])->where(Arr::only($loc, ['room_id', 'inventory_item_id']));
                        $record = $room->lockForUpdate()->first();
                        $this->check($record && $record->quantity + $n <= 1000000);
                        $room->increment('quantity', $n, ['observed' => $record->observed === null ? null : $record->observed + $n]);
                    } else {
                        $this->check($item->stock + $n <= 1000000);
                        DB::table('inventory_items')->where('id', $item->id)->increment('stock', $n);
                        $loc['source'] = 'stockroom';
                    }
                    $delta = $n;
                } else {
                    $row->disposed_quantity += $n;
                    if ($action === 'replace') {
                        $row->replacement_approved += $n;
                        $row->replacement_needed += $n;
                    }
                }
            }
            $pending = $row->isolated_quantity || $row->replacement_needed || DB::table('inventory_damage_flags')->where('report_id', $report)->exists();
            $query->update(Arr::only((array) $row, ['isolated_quantity', 'disposed_quantity', 'replacement_needed', 'replacement_approved']) + [
                'updated_at' => now(), 'resolved_at' => $pending ? null : now(),
                'status' => $pending ? 'pending' : ($row->disposed_quantity ? 'disposed' : ($action === 'release' ? 'released' : 'repaired')),
            ]);
            $cost = in_array($action, ['dispose', 'replace'], true) ? $item->average_cost : null;
            $this->record($report, $actor->id, $loc + ['unit_cost' => $cost], $action, $n, $delta, $op);
        }, 3);
    }

    public function fulfill(User $actor, int $report, int $quantity, ?int $movement, string $key, array $location = []): void
    {
        abort_unless(AdminPermissions::allows($actor, 'inventory'), 403);
        $this->check($quantity > 0 && trim($key) !== '' && strlen($key) <= 80);
        DB::transaction(function () use ($actor, $report, $quantity, $movement, $key, $location) {
            $query = DB::table('property_damage_reports')->where('workflow_version', 2)->where('id', $report);
            $item = DB::table('inventory_items')->lockForUpdate()->find($query->value('inventory_item_id'));
            $row = $query->lockForUpdate()->first();
            $this->check($item && $row && $row->replacement_needed >= $quantity);
            $op = 'fulfill:'.$key;
            $events = DB::table('inventory_damage_outcomes');
            $this->check(! (clone $events)->where('operation_id', $op)->exists(), 'Already processed.');
            $balance = "SUM(CASE WHEN action = 'fulfill' THEN -quantity ELSE quantity END)";
            $needs = (clone $events)->where('report_id', $report)->whereIn('action', ['replace', 'approve_disposed', 'fulfill'])
                ->select(self::LOCATION)->selectRaw("$balance as remaining")->groupBy(self::LOCATION)->havingRaw("$balance > 0");
            $site = $this->decisionSite($needs, $location, $item->id);
            $this->check($site->remaining >= $quantity);
            if ($movement !== null) {
                $receipt = DB::table('inventory_movements')->lockForUpdate()->find($movement);
                $this->check($receipt && $receipt->inventory_item_id == $item->id && $receipt->stock_delta == $quantity
                    && $receipt->receipt_key === $key && $receipt->damage_report_id == $report && $receipt->unit_price !== null
                    && ! (clone $events)->where('movement_id', $movement)->exists());
            } else {
                $this->check($site->source === 'room');
            }
            $transfer = $site->source === 'room' ? $quantity : 0;
            if ($transfer) {
                $this->take($item, ['source' => 'stockroom', 'inventory_item_id' => $item->id], $quantity);
                $room = DB::table('room_inventory')->where(['id' => $site->assignment_id, 'inventory_item_id' => $item->id, 'room_id' => $site->room_id]);
                $record = $room->lockForUpdate()->first();
                $this->check($record && $record->quantity + $quantity <= 1000000 && DB::table('rooms')->where('id', $site->room_id)->where('is_active', true)->exists());
                $room->increment('quantity', $quantity, ['observed' => $record->observed === null ? null : $record->observed + $quantity]);
                DB::table('inventory_movements')->insert(['inventory_item_id' => $item->id, 'user_id' => $actor->id, 'room_id' => $site->room_id,
                    'stock_delta' => -$quantity, 'reason' => 'Room replacement for damage #'.$report, 'movement_date' => PropertyTime::today(), 'created_at' => now()]);
            }
            $remaining = $row->replacement_needed - $quantity;
            $pending = $remaining || $row->isolated_quantity || DB::table('inventory_damage_flags')->where('report_id', $report)->exists();
            $query->update(['replacement_needed' => $remaining, 'updated_at' => now(), 'resolved_at' => $pending ? null : now(), 'status' => $pending ? 'pending' : 'disposed']);
            $loc = Arr::only((array) $site, self::LOCATION);
            $this->record($report, $actor->id, $loc + ['movement_id' => $movement, 'stock_delta' => -$transfer], 'fulfill', $quantity, $transfer, $op);
        }, 3);
    }

    private function decisionSite($query, array $data, int $item): object
    {
        if (Arr::hasAny($data, ['source', 'room_id', 'assignment_id', 'generation', 'room_block_id'])) {
            $query->where($this->location(['inventory_item_id' => $item] + $data));
        }
        $sites = $query->limit(2)->get();
        $this->check($sites->count() === 1, 'Select a single eligible damage location.');

        return $sites->first();
    }

    // Call under the inventory item lock, with the usable count before movement.
    public function transfer(int $item, array $from, array $to, int $available, int $amount, ?int $actor, bool $minorFirst = false): void
    {
        $from['inventory_item_id'] = $item;
        $to['inventory_item_id'] = $item;
        $flags = DB::table('inventory_damage_flags')->where($from)->orderBy('id')->get();
        $count = $flags->sum('quantity');
        $this->check($available >= $count);
        $carry = $minorFirst ? min($amount, $count) : max(0, $amount - ($available - $count));
        foreach ($flags as $flag) {
            if (! $carry) {
                break;
            }
            $n = min($carry, $flag->quantity);
            $this->subtract('inventory_damage_flags', $flag, $n);
            DB::table('inventory_damage_flags')->insert($to + ['report_id' => $flag->report_id, 'quantity' => $n]);
            $key = (string) Str::uuid();
            $this->record($flag->report_id, $actor, $from, 'minor_out', $n, -$n, $key.':out');
            $this->record($flag->report_id, $actor, $to, 'minor_in', $n, $n, $key.':in');
            $carry -= $n;
        }
    }

    public function stockEvent(int $id, ?int $actor, int $delta, ?int $report = null): void
    {
        $item = DB::table('inventory_items')->find($id);
        $this->notify('inventory_adjusted', $actor, $report, $id, $item->name.' · '.($delta > 0 ? '+' : '').$delta);
        if ($item->stock <= $item->minimum && $item->stock - $delta > $item->minimum) {
            $this->notify('inventory_low_stock', $actor, $report, $id, $item->name.' · '.$item->stock.' left');
        }
    }

    private function notify(string $event, ?int $actor, ?int $report, int $item, string $description): void
    {
        ActivityLog::create(['user_id' => $actor, 'subject_id' => $report ?? $item,
            'subject_type' => $report ? 'damage_report' : 'inventory_item', 'event' => $event, 'description' => $description]);
    }

    private function record(int $id, ?int $actor, array $loc, string $action, int $n, int $delta, string $key): void
    {
        if (! in_array($action, ['minor_in', 'minor_out'], true)) {
            $item = DB::table('inventory_items')->find($loc['inventory_item_id']);
            $event = match ($action) {
                'replace','approve_disposed' => 'replacement_needed',
                'fulfill' => 'replacement_fulfilled',
                'minor','isolate','escalate' => 'inventory_damage',
                default => 'damage_decision',
            };
            $this->notify($event, $actor, $id, $item->id, '#'.$id.' · '.$item->name.' × '.$n.' · '.$action);
            $stockDelta = $loc['stock_delta'] ?? ($loc['source'] === 'stockroom' ? $delta : 0);
            if ($stockDelta) {
                $this->stockEvent($item->id, $actor, $stockDelta, $id);
            }
        }
        DB::table('inventory_damage_outcomes')->insert($loc + [
            'report_id' => $id, 'actor_id' => $actor, 'action' => $action, 'operation_id' => $key,
            'quantity' => $n, 'stock_delta' => $loc['source'] === 'stockroom' ? $delta : 0,
            'location_delta' => $loc['source'] === 'stockroom' ? 0 : $delta, 'created_at' => now(),
        ]);
    }
}
