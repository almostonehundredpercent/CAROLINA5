<?php

namespace App\Services;

use App\Support\PropertyTime;
use Illuminate\Support\Facades\DB;

class CleaningStockLoans
{
    public function sync(): void
    {
        $now = PropertyTime::now();
        DB::transaction(function () use ($now) {
            $items = DB::table('inventory_items')->where('category', 'cleaning')
                ->orWhereIn('id', DB::table('cleaning_stock_loans')->select('inventory_item_id'))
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
                $borrowers = $loans->get($item->id, collect())->pluck('room_id');
                $stock = (int) $item->stock;
                $closedLoans = $item->category === 'cleaning' ? $borrowers->diff($active) : $borrowers;
                foreach ($closedLoans as $room) {
                    DB::table('cleaning_stock_loans')->where('room_id', $room)->where('inventory_item_id', $item->id)->delete();
                    $this->record($item->id, $room, 1, $item->category === 'cleaning' ? 'Cleaning tool returned' : 'Incorrect cleaning loan reversed');
                    $stock++;
                }
                if ($item->category === 'cleaning' && $active->isNotEmpty()) {
                    $reserved = DB::table('booking_supplies')->where('inventory_item_id', $item->id)->whereNull('deducted')->sum('quantity');
                    foreach ($active->diff($borrowers) as $room) {
                        if ($stock <= $reserved) break;
                        DB::table('cleaning_stock_loans')->insert(['room_id' => $room, 'inventory_item_id' => $item->id, 'assigned_at' => now()]);
                        $this->record($item->id, $room, -1, 'Cleaning tool loaned');
                        $stock--;
                    }
                }
                if ($stock !== (int) $item->stock) {
                    DB::table('inventory_items')->where('id', $item->id)->update(['stock' => $stock]);
                }
            }
        }, 3);
    }

    private function record(int $item, int $room, int $delta, string $reason): void
    {
        DB::table('inventory_movements')->insert([
            'inventory_item_id' => $item, 'room_id' => $room, 'stock_delta' => $delta,
            'reason' => $reason, 'created_at' => now(), 'movement_date' => PropertyTime::today(),
        ]);
    }
}
