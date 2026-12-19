<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\DB;

class BookingSupplies
{
    public const ITEMS = ['Hygiene kit', 'Bottled mineral water'];

    public function sync(Booking $booking): void
    {
        if (! $booking->wasRecentlyCreated && ! $booking->wasChanged(['status', 'checked_in_at', 'room_id', 'guests'])) {
            return;
        }
        if ($booking->status !== 'confirmed' && ! $booking->wasChanged('status')) {
            return;
        }

        DB::transaction(function () use ($booking) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $allocations = DB::table('booking_supplies')->where('booking_id', $booking->id);
            if ($booking->status !== 'confirmed' || $booking->checked_out_at) {
                $allocations->whereNull('deducted')->delete();

                return;
            }
            $rules = DB::table('room_supply_rules')->where('room_id', $booking->room_id)
                ->orderBy('inventory_item_id')->get();
            $itemIds = $allocations->pluck('inventory_item_id')->merge($rules->pluck('inventory_item_id'))->unique();
            if ($itemIds->isEmpty()) {
                return;
            }
            DB::table('inventory_items')->whereIn('id', $itemIds)->orderBy('id')->lockForUpdate()->get(['id']);
            if (! $booking->checked_in_at || ! $allocations->exists()) {
                $allocations->whereNull('deducted')->delete();
                foreach ($rules as $rule) {
                    DB::table('booking_supplies')->insertOrIgnore([
                        'booking_id' => $booking->id, 'inventory_item_id' => $rule->inventory_item_id,
                        'quantity' => $rule->per_guest * max(1, (int) $booking->guests),
                    ]);
                }
            }
            if (! $booking->checked_in_at) {
                return;
            }
            foreach ($allocations->whereNull('deducted')->orderBy('inventory_item_id')->get() as $allocation) {
                $item = DB::table('inventory_items')->where('id', $allocation->inventory_item_id)->lockForUpdate()->first();
                $roomKey = ['room_id' => $booking->room_id, 'inventory_item_id' => $item->id];
                $roomStock = DB::table('room_inventory')->where($roomKey)->lockForUpdate()->first();
                $reused = min((int) ($roomStock->quantity ?? 0), $allocation->quantity);
                if ($reused) DB::table('room_inventory')->where($roomKey)->decrement('quantity', $reused);
                $deducted = min($item->stock, $allocation->quantity - $reused);
                DB::table('inventory_items')->where('id', $item->id)->update(['stock' => $item->stock - $deducted, 'updated_at' => now()]);
                DB::table('booking_supplies')->where('booking_id', $booking->id)->where('inventory_item_id', $item->id)
                    ->update(['deducted' => $deducted + $reused]);
                DB::table('inventory_movements')->insert([
                    'inventory_item_id' => $item->id, 'room_id' => $booking->room_id,
                    'user_id' => auth()->id(), 'stock_delta' => -$deducted, 'created_at' => now(),
                    'reason' => 'Check-in '.$booking->reference.' · '.$deducted.' of '.$allocation->quantity.' deducted',
                ]);
                if ($deducted > 0) {
                    app(InventoryDamage::class)->stockEvent($item->id, auth()->id(), -$deducted);
                }
            }
        });
    }
}
