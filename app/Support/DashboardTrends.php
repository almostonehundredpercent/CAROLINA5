<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class DashboardTrends
{
    public static function comparison(float $current, float $previous): string
    {
        if ($previous == 0) {
            return $current == 0 ? 'No change vs last month' : 'No prior-month baseline';
        }
        $change = ($current - $previous) / abs($previous) * 100;
        return ($change > 0 ? '↑ ' : ($change < 0 ? '↓ ' : '')) . number_format(abs($change), 1) . '% vs last month (same dates)';
    }

    public static function paymentEntries($from, $to)
    {
        return Payment::whereIn('status', ['paid', 'refunded'])
            ->whereRaw('COALESCE(paid_at, created_at) >= ?', [$from->copy()->utc()])
            ->whereRaw('COALESCE(paid_at, created_at) < ?', [$to->copy()->utc()]);
    }

    public static function stockExpenses($from, $to): float
    {
        return (float) self::stockExpenseEntries($from, $to)
            ->selectRaw('COALESCE(SUM(COALESCE(total_cost, unit_price * stock_delta)), 0) AS expenses')
            ->value('expenses');
    }

    public static function stockExpenseEntries($from, $to)
    {
        return DB::table('inventory_movements')->where('purchase_source', 'Business Funds')
            ->where('stock_delta', '>', 0)
            ->where(function ($query) use ($from, $to) {
                $query->whereBetween('movement_date', [$from->toDateString(), $to->copy()->subMicrosecond()->toDateString()])
                    ->orWhere(fn ($legacy) => $legacy->whereNull('movement_date')
                        ->where('created_at', '>=', $from->copy()->utc())
                        ->where('created_at', '<', $to->copy()->utc()));
            });
    }

    public static function build($now = null): array
    {
        $now ??= now('Asia/Manila');
        $start = $now->copy()->startOfMonth();
        $prior = $start->copy()->subMonthNoOverflow();
        $priorEnd = $now->copy()->subMonthNoOverflow();
        $net = function ($from, $to) {
            if ($to->lessThanOrEqualTo($from)) {
                return 0.0;
            }

            $payments = self::paymentEntries($from, $to)->get();
            $amount = $payments->sum(fn ($payment) => (float) $payment->amount * ($payment->status === 'refunded' ? -1 : 1));
            return $amount - self::stockExpenses($from, $to);
        };
        $count = fn ($from, $to, $confirmed) => Booking::where('created_at', '>=', $from->copy()->utc())
            ->where('created_at', '<', $to->copy()->utc())->when($confirmed, fn ($q) => $q->where('status', 'confirmed'))->count();
        $result = [];
        foreach (['payments', 'bookings', 'confirmed'] as $kind) {
            $measure = fn ($from, $to) => $kind === 'payments' ? $net($from, $to) : $count($from, $to, $kind === 'confirmed');
            $series = collect(range(1, $now->day))->map(function ($dayNumber) use ($start, $now, $measure) {
                $day = $start->copy()->addDays($dayNumber - 1);
                $end = $day->copy()->addDay();
                return $measure($day, $end->lessThan($now) ? $end : $now);
            })->all();
            $current = $measure($start, $now);
            $previous = $measure($prior, $priorEnd);
            $result[] = ['values' => $series, 'value' => $current, 'previous' => $previous,
                'title' => ['payments' => 'Net payments this month', 'bookings' => 'Bookings this month', 'confirmed' => 'Confirmed bookings this month'][$kind],
                'detail' => $kind === 'payments' ? 'After refunds and Business Funds purchases' : ($kind === 'confirmed' ? 'Created this month · currently confirmed' : 'All reservations created this month'),
                'period' => $start->format('M j') . '–' . $now->format('j, Y'),
                'comparison' => self::comparison($current, $previous),
                'label' => $kind === 'confirmed' ? 'Currently confirmed bookings created daily · month to date' : ($kind === 'payments' ? 'Daily net payments after refunds and stock purchases · month to date' : 'Bookings created daily · month to date')];
        }
        $result[] = ['values' => null, 'comparison' => 'Live availability · historical snapshots unavailable', 'label' => 'Current availability'];
        return $result;
    }
}
