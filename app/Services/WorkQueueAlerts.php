<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Support\PropertyTime;
use Illuminate\Support\Facades\DB;

final class WorkQueueAlerts
{
    public function sync(): void
    {
        $now = PropertyTime::now();
        DB::transaction(function () use ($now) {
            $orders = DB::table('room_work_orders')
                ->whereNull('archived_at')->whereNull('completed_at')
                ->whereIn('status', ['pending', 'in_progress'])
                ->where(fn ($q) => $q->where('ends_at', '<=', $now)
                    ->orWhere(fn ($q) => $q->where('status', 'pending')->where('starts_at', '<=', $now)))
                ->orderBy('id')->lockForUpdate()->get(['id', 'status', 'starts_at', 'ends_at']);

            if ($orders->isEmpty()) return;

            // Read after locking the jobs so concurrent scheduler runs see the first run's alerts.
            $seen = ActivityLog::whereIn('subject_id', $orders->pluck('id'))
                ->whereIn('event', ['work_order_due', 'work_order_overdue'])
                ->pluck('description')->flip();
            foreach ($orders as $order) {
                $expired = $order->ends_at && $order->ends_at <= $now->toDateTimeString();
                $message = 'Work #'.$order->id.($expired ? ' overdue' : ' due to start')
                    .' · '.$order->starts_at.' – '.$order->ends_at;
                if ($seen->has($message)) continue;
                ActivityLog::create([
                    'event' => $expired ? 'work_order_overdue' : 'work_order_due',
                    'subject_id' => $order->id,
                    'description' => $message,
                ]);
            }
        }, 3);
    }
}
