<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class DamageWorkspace
{
    public function sources($rooms)
    {
        $items = DB::table('inventory_items')->orderBy('name')->get(['id', 'name', 'category', 'stock'])->keyBy('id');
        $reserved = DB::table('booking_supplies')->whereNull('deducted')->groupBy('inventory_item_id')
            ->selectRaw('inventory_item_id, SUM(quantity) as total')->pluck('total', 'inventory_item_id');
        $sites = [];
        foreach ($items as $item) {
            $sites['stockroom-'.$item->id] = ['source' => 'stockroom', 'inventory_item_id' => $item->id, 'available' => $item->stock - $reserved->get($item->id, 0)];
        }
        foreach (DB::table('room_inventory')->whereIn('room_id', $rooms->keys())->get() as $row) {
            $sites['room-'.$row->id] = ['source' => 'room', 'inventory_item_id' => $row->inventory_item_id, 'room_id' => $row->room_id, 'assignment_id' => $row->id,
                'available' => min($row->quantity, $row->observed ?? $row->quantity) - $row->under_repair - $row->damaged];
        }
        foreach (DB::table('cleaning_stock_loans')->whereNotNull('generation')->whereIn('room_id', $rooms->keys())
            ->whereIn('room_block_id', CleaningStockLoans::active()->select('id'))->get() as $row) {
            $sites['cleaning-'.$row->generation] = ['source' => 'cleaning', 'available' => $row->quantity]
                + Arr::only((array) $row, ['inventory_item_id', 'room_id', 'room_block_id', 'generation']);
        }
        foreach (DB::table('inventory_damage_flags')->get() as $flag) {
            $key = $flag->source.'-'.($flag->generation ?? $flag->assignment_id ?? $flag->inventory_item_id);
            if (isset($sites[$key])) {
                $sites[$key]['available'] -= $flag->quantity;
            }
        }

        return collect($sites)->filter(fn ($site) => $site['available'] > 0)->map(function ($site) use ($items, $rooms) {
            $item = $items[$site['inventory_item_id']];
            $place = isset($site['room_id']) ? $rooms[$site['room_id']].' · ' : '';

            return $site + ['label' => $place.ucfirst($site['source']).' · '.$item->name.' #'.$item->id.' · '.$site['available'].' eligible',
                'reusable' => in_array($item->category, ['cleaning', 'equipment', 'furniture'], true)];
        });
    }

    public function decisions($ids)
    {
        $fields = ['report_id', 'source', 'room_id', 'assignment_id', 'generation', 'room_block_id'];
        $rows = collect();
        foreach (['minor' => 'inventory_damage_flags', 'isolated' => 'inventory_damage_holds',
            'disposed' => ['dispose', 'approve_disposed'], 'needed' => ['replace', 'approve_disposed', 'fulfill']] as $state => $table) {
            $query = DB::table(is_array($table) ? 'inventory_damage_outcomes' : $table)->whereIn('report_id', $ids);
            $amount = 'SUM(quantity)';
            if (is_array($table)) {
                $query->whereIn('action', $table);
                $amount = "SUM(CASE WHEN action = '".end($table)."' THEN -quantity ELSE quantity END)";
            }
            foreach ($query->select($fields)->selectRaw("$amount as balance")->groupBy($fields)->havingRaw("$amount > 0")->get() as $row) {
                $rows->push(['state' => $state, 'quantity' => $row->balance, 'report' => $row->report_id,
                    'location' => array_filter(Arr::except((array) $row, ['balance', 'report_id']))]);
            }
        }

        return $rows->groupBy('report');
    }

    public function advice()
    {
        $needs = DB::table('property_damage_reports as d')->join('inventory_items as i', 'i.id', '=', 'd.inventory_item_id')
            ->where('replacement_needed', '>', 0)->get(['d.id', 'd.replacement_needed', 'i.id as item', 'i.name', 'i.stock', 'i.average_cost']);
        $demand = [];
        foreach (DB::table('room_work_orders')->whereNull('archived_at')->where('status', 'pending')->whereNotNull('cleaning_stock_plan')->pluck('cleaning_stock_plan') as $plan) {
            foreach (json_decode($plan, true) as $id => $qty) {
                $demand[$id] = ($demand[$id] ?? 0) + $qty;
            }
        }
        $damage = DB::table('property_damage_reports')->whereIn('inventory_item_id', $needs->pluck('item'))
            ->selectRaw('inventory_item_id, COUNT(*) as total')->groupBy('inventory_item_id')->pluck('total', 'inventory_item_id');
        $stock = $this->sources(collect());
        foreach ($needs as $need) {
            $need->available = $stock->get('stockroom-'.$need->item)['available'] ?? 0;
            $need->demand = $demand[$need->item] ?? 0;
            $need->other = $damage[$need->item] - 1;
        }

        return $needs;
    }
}
