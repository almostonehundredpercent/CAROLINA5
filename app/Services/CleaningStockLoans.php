<?php

namespace App\Services;

use App\Models\RoomBlock;
use App\Support\PropertyTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CleaningStockLoans
{
    public function assign(RoomBlock $block, array $itemIds, int $userId, array $quantities = []): void
    {
        DB::transaction(function () use ($block, $itemIds, $userId, $quantities) {
            $block = RoomBlock::query()->lockForUpdate()->findOrFail($block->id);
            $now = PropertyTime::now();
            abort_unless($block->status === 'cleaning' && !$block->completed_at
                && $block->starts_at->lte($now) && $block->ends_at->gt($now)
                && (!$block->hold_expires_at || $block->hold_expires_at->gt(now()))
                && !DB::table('room_work_orders')->where('room_block_id', $block->id)->where('status', 'complete')->exists(), 409, 'Cleaning is no longer active.');
            sort($itemIds, SORT_NUMERIC);
            foreach ($itemIds as $id) {
                $item = DB::table('inventory_items')->where('category', 'cleaning')->lockForUpdate()->find($id);
                if (!$item) {
                    throw ValidationException::withMessages(['tool_ids' => 'Select reusable cleaning tools from inventory.']);
                }
                $key = ['room_id' => $block->room_id, 'inventory_item_id' => $id];
                $current = (int) DB::table('cleaning_stock_loans')->where($key)->value('quantity');
                $target = (int) ($quantities[$id] ?? 1);
                $amount = $target - $current;
                if ($amount <= 0) {
                    continue;
                }
                $reserved = DB::table('booking_supplies')->where('inventory_item_id', $id)->whereNull('deducted')->sum('quantity');
                if ($item->stock - $reserved < $amount) {
                    throw ValidationException::withMessages(['tool_ids' => 'No unreserved stock is available for '.$item->name.'.']);
                }
                DB::table('cleaning_stock_loans')->updateOrInsert($key, ['assigned_at' => now(), 'quantity' => $target]);
                DB::table('inventory_items')->where('id', $id)->decrement('stock', $amount);
                $this->record((int) $id, $block->room_id, -$amount, 'Cleaning tool loaned', $userId);
            }
        }, 3);
    }

    public function sync(): void
    {
        $now = PropertyTime::now();
        DB::transaction(function () use ($now) {
            $items = DB::table('inventory_items')
                ->whereIn('id', DB::table('cleaning_stock_loans')->select('inventory_item_id'))
                ->orderBy('id')->lockForUpdate()->get();
            $active = DB::table('room_blocks')->where('status', 'cleaning')->whereNull('completed_at')
                ->where('starts_at', '<=', $now)->where('ends_at', '>', $now)
                ->where(fn ($blocks) => $blocks->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', now()))
                ->whereNotIn('id', DB::table('room_work_orders')->where('status', 'complete')->whereNotNull('room_block_id')->select('room_block_id'))
                ->pluck('room_id')
                ->merge(DB::table('room_work_orders')->where('kind', 'cleaning')->where('status', 'in_progress')->pluck('room_id'))
                ->merge(DB::table('rooms')->where('is_active', true)->where('operational_status', 'cleaning')
                    ->where(fn ($rooms) => $rooms->whereNull('operational_until')->orWhere('operational_until', '>', $now))->pluck('id'))
                ->unique()->sort()->values();
            $loans = DB::table('cleaning_stock_loans')->get()->groupBy('inventory_item_id');
            foreach ($items as $item) {
                $roomLoans = $loans->get($item->id, collect())->keyBy('room_id');
                $borrowers = $roomLoans->keys();
                $stock = (int) $item->stock;
                $closedLoans = $item->category === 'cleaning' ? $borrowers->diff($active) : $borrowers;
                foreach ($closedLoans as $room) {
                    DB::table('cleaning_stock_loans')->where('room_id', $room)->where('inventory_item_id', $item->id)->delete();
                    $amount = (int) $roomLoans[$room]->quantity;
                    $this->record($item->id, $room, $amount, $item->category === 'cleaning' ? 'Cleaning tool returned' : 'Incorrect cleaning loan reversed');
                    $stock += $amount;
                }
                if ($stock !== (int) $item->stock) {
                    DB::table('inventory_items')->where('id', $item->id)->update(['stock' => $stock]);
                }
            }
        }, 3);
    }

    private function record(int $item, int $room, int $delta, string $reason, ?int $userId = null): void
    {
        DB::table('inventory_movements')->insert([
            'inventory_item_id' => $item, 'room_id' => $room, 'stock_delta' => $delta, 'user_id' => $userId,
            'reason' => $reason, 'created_at' => now(), 'movement_date' => PropertyTime::today(),
        ]);
    }
}
