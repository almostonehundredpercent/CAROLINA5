<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;

class InventoryValue
{
    // Called before the stock increment under the item lock. Unknown basis
    // stays unknown while any units from the mixed pool are still owned.
    public function receive(object $item, int $quantity, ?string $price): void
    {
        $owned = $this->counts($item)['owned'];
        $average = null;
        if ($price !== null && (! $owned || $item->average_cost !== null)) {
            $average = (string) BigDecimal::of($price)->multipliedBy($quantity)
                ->plus(BigDecimal::of((string) ($item->average_cost ?? 0))->multipliedBy($owned))
                ->dividedBy($owned + $quantity, 8, RoundingMode::HalfUp);
        }
        DB::table('inventory_items')->where('id', $item->id)->update(['average_cost' => $average]);
    }

    public function counts(object $item): array
    {
        $rows = fn (string $table) => DB::table($table)->where('inventory_item_id', $item->id);
        $rooms = $rows('room_inventory')->selectRaw('SUM(quantity) as total, SUM(under_repair + damaged) as unavailable')->first();
        $held = (int) $rows('inventory_damage_holds')->sum('quantity');
        $owned = $item->stock + $rooms->total + $held + (int) $rows('cleaning_stock_loans')->sum('quantity');

        return ['owned' => $owned, 'usable' => $owned - $held - $rooms->unavailable];
    }

    public function snapshot(int $item): array
    {
        $row = DB::table('inventory_items')->find($item);
        abort_unless($row, 404);
        $counts = $this->counts($row);
        $money = fn (BigDecimal $value) => $value->multipliedBy(100)->toScale(0, RoundingMode::HalfUp)->toInt();
        $loss = BigDecimal::zero();
        foreach (DB::table('inventory_damage_outcomes')->where('inventory_item_id', $item)->whereIn('action', ['dispose', 'replace'])->get() as $event) {
            if ($event->unit_cost === null) {
                $loss = null;
                break;
            }
            $loss = $loss->plus(BigDecimal::of((string) $event->unit_cost)->multipliedBy($event->quantity));
        }
        $receipts = DB::table('inventory_movements')->where('inventory_item_id', $item)->where('stock_delta', '>', 0)->whereNotNull('total_cost');
        $last = (clone $receipts)->latest('id')->value('unit_price');
        $average = $counts['owned'] ? $row->average_cost : null;

        return $counts + [
            'unit_cost' => $average,
            'usable_centavos' => ! $counts['usable'] ? 0 : ($average === null ? null : $money(BigDecimal::of((string) $average)->multipliedBy($counts['usable']))),
            'loss_centavos' => $loss === null ? null : $money($loss),
            'last_price_centavos' => $last === null ? null : $money(BigDecimal::of((string) $last)),
            'purchase_centavos' => $money(BigDecimal::of((string) (clone $receipts)->sum('total_cost'))),
            'replacement_centavos' => $money(BigDecimal::of((string) $receipts->whereNotNull('damage_report_id')->sum('total_cost'))),
        ];
    }
}
