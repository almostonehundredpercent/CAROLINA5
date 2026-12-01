<?php

namespace App\Services;

use App\Models\FundAccount;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FundBalanceService
{
    public const SOURCES = ['Business Funds', 'Personal Funds', 'Donation', 'Other'];

    public function overview(): array
    {
        $accounts = FundAccount::orderBy('id')->get();
        $inventory = DB::table('inventory_movements')
            ->join('inventory_items', 'inventory_items.id', '=', 'inventory_movements.inventory_item_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'inventory_movements.room_id')
            ->leftJoin('users', 'users.id', '=', 'inventory_movements.user_id')
            ->whereIn('inventory_movements.purchase_source', self::SOURCES)
            ->where('inventory_movements.stock_delta', '>', 0)
            ->orderByDesc('inventory_movements.movement_date')->orderByDesc('inventory_movements.created_at')
            ->get([
                'inventory_movements.id', 'inventory_movements.purchase_source AS source',
                'inventory_movements.movement_date', 'inventory_movements.created_at',
                'inventory_movements.stock_delta', 'inventory_movements.unit_price', 'inventory_movements.total_cost',
                'inventory_movements.supplier', 'inventory_movements.receipt_number', 'inventory_movements.reason',
                'inventory_items.name AS item_name', 'rooms.name AS room_name', 'users.name AS staff_name',
            ]);

        $repairs = DB::table('fund_transactions')
            ->leftJoin('rooms', 'rooms.id', '=', 'fund_transactions.room_id')
            ->leftJoin('room_work_orders', 'room_work_orders.id', '=', 'fund_transactions.work_order_id')
            ->leftJoin('carol_maintenance_recommendations', 'carol_maintenance_recommendations.id', '=', 'fund_transactions.recommendation_id')
            ->leftJoin('users', 'users.id', '=', 'fund_transactions.user_id')
            ->orderByDesc('fund_transactions.occurred_on')->orderByDesc('fund_transactions.id')
            ->get([
                'fund_transactions.*', 'rooms.name AS room_name', 'room_work_orders.kind AS work_kind',
                'carol_maintenance_recommendations.title AS recommendation_title', 'users.name AS staff_name',
            ]);

        $history = collect();
        foreach ($inventory as $movement) {
            $amount = $movement->total_cost !== null
                ? (float) $movement->total_cost
                : ($movement->unit_price !== null ? (float) $movement->unit_price * (int) $movement->stock_delta : null);
            $date = $movement->movement_date
                ? Carbon::parse($movement->movement_date)->toDateString()
                : Carbon::parse($movement->created_at, 'UTC')->setTimezone('Asia/Manila')->toDateString();
            $history->push([
                'source' => $movement->source,
                'type' => 'Inventory purchase',
                'date' => $date,
                'amount' => $amount,
                'description' => $movement->item_name.' · '.abs((int) $movement->stock_delta).' received',
                'room' => $movement->room_name,
                'work_order_id' => null,
                'recommendation' => null,
                'staff' => $movement->staff_name,
                'supplier' => $movement->supplier,
                'receipt_number' => $movement->receipt_number,
                'included_in_opening' => false,
            ]);
        }
        foreach ($repairs as $transaction) {
            $history->push([
                'source' => $transaction->source,
                'type' => 'Repair expense',
                'date' => Carbon::parse($transaction->occurred_on)->toDateString(),
                'amount' => (float) $transaction->amount,
                'description' => $transaction->description ?: ucfirst($transaction->work_kind ?: 'maintenance').' work',
                'room' => $transaction->room_name,
                'work_order_id' => $transaction->work_order_id,
                'recommendation' => $transaction->recommendation_title,
                'staff' => $transaction->staff_name,
                'supplier' => $transaction->supplier,
                'receipt_number' => $transaction->receipt_number,
                'included_in_opening' => false,
            ]);
        }

        $history = $history->sortByDesc(fn (array $row) => $row['date'].'|'.($row['work_order_id'] ?? 0))->values();
        $accounts = $accounts->map(function (FundAccount $account) use ($history) {
            if ($account->opening_balance === null || $account->opening_date === null) {
                $account->current_balance = null;

                return $account;
            }

            $openingDate = $account->opening_date->toDateString();
            $expenses = $history->where('source', $account->source)->filter(fn (array $row) => $row['date'] >= $openingDate && $row['amount'] !== null);
            $account->current_balance = round((float) $account->opening_balance - $expenses->sum('amount'), 2);

            return $account;
        });

        $history = $history->map(function (array $row) use ($accounts) {
            $account = $accounts->firstWhere('source', $row['source']);
            $row['included_in_opening'] = $account?->opening_date
                ? $row['date'] < $account->opening_date->toDateString()
                : false;

            return $row;
        });

        return ['accounts' => $accounts, 'transactions' => $history];
    }
}
