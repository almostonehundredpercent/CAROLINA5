<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\GuestIssueThread;
use App\Support\PropertyTime;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CarolNextActions
{
    private const STAFF_MARKED_URGENT = 0;

    private const ARRIVAL_AT_RISK_NOW = 1;

    private const GUEST_OR_TIME_SENSITIVE = 2;

    private const BOOKING_REVIEW = 3;

    public function forToday(Collection $readinessAlerts): Collection
    {
        $now = PropertyTime::now();
        $arrivalsAtRisk = $readinessAlerts
            ->filter(fn (array $alert) => $alert['arrival_at']->lte($now->copy()->addHours(Booking::CLEANING_HOURS)));
        $linkedDepartures = $arrivalsAtRisk->pluck('overdue_occupant.id')->filter();
        $ranked = $this->urgentRepairs($now)
            ->concat($arrivalsAtRisk->map(fn (array $alert) => $this->arrivalRisk($alert, $now)));

        return $ranked->concat($this->guestReplies($now))
            ->concat($this->dueBookings($now, $arrivalsAtRisk->pluck('booking_id'), $linkedDepartures))
            ->concat($this->bookingReviews($now))
            ->sortBy([['priority', 'asc'], ['time', 'asc'], ['key', 'asc']])
            ->take(3)->values();
    }

    private function arrivalRisk(array $alert, Carbon $now): array
    {
        $previousStay = $alert['overdue_occupant'] ?? null;

        return $this->item(
            'arrival:'.$alert['booking_id'],
            $alert['room'].' may miss check-in',
            'Check-in is scheduled for '.$this->showTime($alert['arrival_at'], $now).'. '.$alert['blockers'][0],
            $previousStay ? 'Review previous checkout' : 'Review room readiness',
            $alert['arrival_at']->lte($now) ? self::ARRIVAL_AT_RISK_NOW : self::GUEST_OR_TIME_SENSITIVE,
            $alert['arrival_at'],
            $previousStay
                ? route('admin.bookings', ['search' => $previousStay['reference']], false)
                : '#carol-readiness-title-'.$alert['booking_id'],
        );
    }

    private function urgentRepairs(Carbon $now): Collection
    {
        return DB::table('room_work_orders as work')->join('rooms', 'rooms.id', '=', 'work.room_id')
            ->where('rooms.is_active', true)
            ->where('work.kind', 'repair')->where('work.priority', 'urgent')
            ->whereIn('work.status', ['pending', 'in_progress'])->whereNull('work.completed_at')->whereNull('work.archived_at')
            ->where(fn ($available) => $available->where('work.status', 'in_progress')
                ->orWhereNull('work.starts_at')->orWhere('work.starts_at', '<=', $now))
            ->get(['work.id', 'work.room_id', 'work.status', 'work.ends_at', 'work.created_at', 'rooms.name'])
            ->map(function (object $work) use ($now): array {
                $scheduledFinish = $work->ends_at ? Carbon::parse($work->ends_at, 'UTC') : null;
                $opened = $work->created_at ? PropertyTime::wallClock(Carbon::parse($work->created_at, 'UTC')) : $now;
                $reason = $work->status === 'in_progress'
                    ? 'Staff marked this repair urgent. Work is in progress.'
                    : 'Staff marked this repair urgent. Work has not started.';

                if ($scheduledFinish) {
                    $reason .= ' The scheduled finish is '.$this->showTime($scheduledFinish, $now).'.';
                }

                return $this->item(
                    'repair:'.$work->id, 'Urgent repair in '.$work->name, $reason, 'Review work order',
                    self::STAFF_MARKED_URGENT, $scheduledFinish ?? $opened,
                    route('admin.room-operations', ['queue_room' => $work->room_id, 'queue_work' => $work->id], false).'#work-table-'.$work->status,
                );
            });
    }

    private function guestReplies(Carbon $now): Collection
    {
        return GuestIssueThread::frontdeskQueue()
            ->whereHas('booking', fn (Builder $booking) => $booking->where('status', 'confirmed')
                ->whereNotNull('checked_in_at')->whereNull('checked_out_at'))
            ->with([
                'room:id,name',
                'latestMessage' => fn ($message) => $message->select([
                    'guest_issue_messages.id', 'guest_issue_messages.thread_id',
                    'guest_issue_messages.sender_type', 'guest_issue_messages.created_at',
                ]),
            ])
            ->get()->filter(fn (GuestIssueThread $thread) => $thread->latestMessage?->sender_type === 'guest')
            ->map(function (GuestIssueThread $thread) use ($now): array {
                $messageTime = $thread->latestMessage->created_at;
                $receivedAt = $messageTime ? PropertyTime::wallClock($messageTime) : null;

                return $this->item(
                    'guest-reply:'.$thread->id,
                    $thread->room ? 'Guest reply needed in '.$thread->room->name : 'Guest reply needed',
                    $receivedAt
                        ? 'The guest’s message from '.$this->showTime($receivedAt, $now).' has no staff reply.'
                        : 'The latest guest message has no staff reply.',
                    'Reply to guest', self::GUEST_OR_TIME_SENSITIVE, $receivedAt ?? $now,
                    threadId: $thread->id,
                );
            });
    }

    private function dueBookings(Carbon $now, Collection $riskIds, Collection $linkedDepartures): Collection
    {
        $today = $now->toDateString();

        return Booking::where('status', 'confirmed')->whereNull('checked_out_at')
            ->with('room:id,name')
            ->where(function (Builder $due) use ($now, $today, $riskIds, $linkedDepartures): void {
                $due->where(fn (Builder $arrival) => $arrival->whereNull('checked_in_at')
                    ->whereHas('room', fn (Builder $room) => $room->where('is_active', true))
                    ->whereNotIn('id', $riskIds)
                    ->where(fn (Builder $noCancellation) => $noCancellation->whereNull('cancellation_request_status')
                        ->orWhere('cancellation_request_status', '!=', 'requested'))
                    ->where(fn (Builder $starts) => $starts->where('check_in_at', '<=', $now)
                        ->orWhere(fn (Builder $legacy) => $legacy->whereNull('check_in_at')->where('check_in', '<=', $today)))
                    ->where(fn (Builder $ends) => $ends->where('check_out_at', '>', $now)
                        ->orWhere(fn (Builder $legacy) => $legacy->whereNull('check_out_at')->where('check_out', '>', $today))))
                    ->orWhere(fn (Builder $departure) => $departure->whereNotNull('checked_in_at')
                        ->whereNotIn('id', $linkedDepartures)
                        ->where(fn (Builder $ends) => $ends->where('check_out_at', '<=', $now)
                            ->orWhere(fn (Builder $legacy) => $legacy->whereNull('check_out_at')->where('check_out', '<=', $today))));
            })
            ->get()
            ->map(function (Booking $booking) use ($now): array {
                $departure = $booking->checked_in_at !== null;
                $phase = $departure ? 'Checkout' : 'Check-in';
                $scheduled = $departure ? $booking->check_out_at : $booking->check_in_at;
                $date = $departure ? $booking->check_out : $booking->check_in;
                $reason = $scheduled
                    ? $phase.' was scheduled for '.$this->showTime($scheduled, $now).' and has not been recorded.'
                    : $phase.' is still open for '.$date->format('M j').'. No scheduled time is on record.';

                return $this->item(
                    ($departure ? 'departure:' : 'arrival:').$booking->id,
                    ($departure ? 'Review checkout for ' : 'Review arrival for ').($booking->room?->name ?? 'booking '.$booking->reference),
                    $reason, 'Open booking', self::GUEST_OR_TIME_SENSITIVE, $scheduled ?? $now,
                    route('admin.bookings', ['search' => $booking->reference], false),
                );
            });
    }

    private function bookingReviews(Carbon $now): Collection
    {
        return Booking::blocking()->where('status', 'pending')->whereNull('checked_in_at')
            ->where(fn (Builder $noCancellation) => $noCancellation->whereNull('cancellation_request_status')
                ->orWhere('cancellation_request_status', '!=', 'requested'))
            ->whereHas('room', fn (Builder $room) => $room->where('is_active', true))
            ->where(fn (Builder $ends) => $ends->where('check_out_at', '>', $now)
                ->orWhere(fn (Builder $legacy) => $legacy->whereNull('check_out_at')->where('check_out', '>=', $now->toDateString())))
            ->where(fn (Builder $evidence) => $evidence->whereNull('deposit_amount')->orWhere('deposit_amount', '<=', 0)
                ->orWhereNotNull('paid_at')->orWhereNotNull('deposit_verified_at')
                ->orWhereNotNull('deposit_submitted_at')->orWhere('deposit_status', 'verified')->orWhere('payment_status', 'paid')
                ->orWhereHas('payments', fn (Builder $payments) => $payments->where('status', 'paid')))
            ->with('room:id,name')->get()->map(fn (Booking $booking) => $this->item(
                'booking-review:'.$booking->id,
                'Review booking for '.$booking->room->name,
                (float) $booking->deposit_amount <= 0
                    ? 'The booking is still pending and has no required deposit.'
                    : 'A payment or deposit record is available. The booking is still pending.',
                'Review booking', self::BOOKING_REVIEW, $booking->check_in_at ?? $booking->check_in,
                route('admin.bookings', ['search' => $booking->reference], false),
            ));
    }

    private function showTime(Carbon $time, Carbon $now): string
    {
        return $time->format($time->isSameDay($now) ? 'g:i A' : 'M j, g:i A');
    }

    private function item(
        string $key, string $title, string $reason, string $actionLabel, int $priority, Carbon $time,
        ?string $actionUrl = null, ?int $threadId = null,
    ): array {
        return [
            'key' => $key,
            'title' => $title,
            'reason' => $reason,
            'action_label' => $actionLabel,
            'action_url' => $actionUrl,
            'thread_id' => $threadId,
            'priority' => $priority,
            'time' => $time->timestamp,
        ];
    }
}
