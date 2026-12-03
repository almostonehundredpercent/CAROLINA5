<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CheckoutRoomCheckup;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Support\PropertyTime;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RoomReadinessDecisionSupport
{
    public function __construct(private readonly RoomReadinessBackupFinder $backups) {}

    public function forToday(?Collection $rooms = null): Collection
    {
        $now = PropertyTime::now();
        $tomorrow = $now->copy()->startOfDay()->addDay();
        $rooms ??= Room::where('is_active', true)->orderBy('id')->get();
        $rooms = $rooms->where('is_active', true)->keyBy('id');
        $roomIds = $rooms->keys();

        $arrivals = Booking::whereIn('room_id', $roomIds)->where('status', 'confirmed')
            ->whereNull('checked_in_at')->whereNull('checked_out_at')
            ->where(fn ($start) => $start->where('check_in_at', '<', $tomorrow)
                ->orWhere(fn ($legacy) => $legacy->whereNull('check_in_at')->where('check_in', '<', $tomorrow->toDateString())))
            ->where(fn ($end) => $end->where('check_out_at', '>', $now)
                ->orWhere(fn ($legacy) => $legacy->whereNull('check_out_at')->where('check_out', '>', $now->toDateString())))
            ->where(fn ($cancellation) => $cancellation->whereNull('cancellation_request_status')
                ->orWhere('cancellation_request_status', '!=', 'requested'))
            ->orderBy('id')->get()
            ->sortBy(fn (Booking $arrival) => ($arrival->check_in_at ?? $arrival->check_in)->timestamp)
            ->unique('room_id');

        if ($arrivals->isEmpty()) {
            return collect();
        }

        $occupied = Booking::whereIn('room_id', $roomIds)->whereNotNull('checked_in_at')
            ->whereNull('checked_out_at')->orderByDesc('checked_in_at')->orderByDesc('id')->get()
            ->unique('room_id')->keyBy('room_id');
        $departures = $this->latestDepartures($roomIds);
        $checkups = CheckoutRoomCheckup::whereIn('booking_id', $departures->pluck('id'))->get()->keyBy('room_id');
        $blocks = RoomBlock::whereIn('room_id', $roomIds)->whereNull('completed_at')
            ->where(fn ($active) => $active->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', now()))
            ->whereIn('status', ['cleaning', 'maintenance'])->where('ends_at', '>', $now)->get();
        $blocksByRoom = $blocks->groupBy('room_id');
        $workByRoom = $this->workWindows($roomIds, $now);
        $unreadyRoomIds = $occupied->keys()
            ->merge($checkups->whereNull('completed_at')->keys())
            ->merge($blocks->filter(fn (RoomBlock $block) => $block->starts_at->lte($now))->pluck('room_id'))
            ->merge($workByRoom->filter(fn (Collection $work) => $work->contains('in_progress', true))->keys())
            ->unique();

        return $arrivals->map(function (Booking $arrival) use (
            $now, $rooms, $occupied, $departures, $checkups, $blocksByRoom, $workByRoom, $unreadyRoomIds
        ) {
            $room = $rooms->get($arrival->room_id);
            $arrival->setRelation('room', $room);
            $arrivalAt = $arrival->check_in_at ?? $arrival->check_in;
            $neededAt = $arrivalAt->gt($now) ? $arrivalAt : $now;
            $risk = $this->assess(
                $arrival, $arrivalAt, $neededAt, $now, $occupied->get($room->id), $departures->get($room->id),
                $checkups->get($room->id), $blocksByRoom->get($room->id, collect()), $workByRoom->get($room->id, collect()),
            );

            if ($risk === null) {
                return null;
            }

            $stayUntil = $arrival->check_out_at ?? $arrival->check_out;

            return $risk + [
                'room' => $room->name,
                'booking_id' => $arrival->id,
                'reference' => $arrival->reference,
                'arrival_at' => $arrivalAt,
                'stay_from' => $neededAt,
                'stay_until' => $stayUntil,
                'backup_rooms' => $this->backups->find($arrival, $neededAt, $stayUntil, $rooms, $unreadyRoomIds, $workByRoom),
            ];
        })->filter()->values();
    }

    private function latestDepartures(Collection $roomIds): Collection
    {
        return Booking::whereIn('room_id', $roomIds)->whereNotNull('checked_out_at')
            ->whereNotExists(fn ($newer) => $newer->selectRaw('1')->from('bookings as later_booking')
                ->whereColumn('later_booking.room_id', 'bookings.room_id')
                ->where(fn ($later) => $later->whereColumn('later_booking.checked_out_at', '>', 'bookings.checked_out_at')
                    ->orWhere(fn ($sameTime) => $sameTime->whereColumn('later_booking.checked_out_at', 'bookings.checked_out_at')
                        ->whereColumn('later_booking.id', '>', 'bookings.id'))))
            ->get(['id', 'room_id', 'checked_out_at', 'check_out_at', 'check_out'])->keyBy('room_id');
    }

    private function workWindows(Collection $roomIds, Carbon $now): Collection
    {
        return DB::table('room_work_orders')->whereIn('room_id', $roomIds)
            ->whereIn('kind', ['repair', 'maintenance', 'cleaning'])
            ->whereIn('status', ['pending', 'in_progress'])->whereNull('completed_at')
            ->where(fn ($scheduled) => $scheduled->whereNotNull('starts_at')->orWhere('status', 'in_progress'))
            ->get(['room_id', 'kind', 'status', 'starts_at', 'ends_at'])
            ->map(function (object $work) use ($now): array {
                $inProgress = $work->status === 'in_progress';
                $startsAt = $work->starts_at ? Carbon::parse($work->starts_at, 'UTC') : $now;
                $endsAt = $work->ends_at ? Carbon::parse($work->ends_at, 'UTC') : null;

                // A previously scheduled end cannot predict when unfinished work will clear.
                if ($endsAt?->lte($now)) {
                    $reason = $inProgress
                        ? 'Room work is still in progress past its scheduled finish.'
                        : 'Scheduled room work is overdue and has not been marked started.';
                    $endsAt = null;
                } elseif (! $endsAt || $endsAt->lte($startsAt)) {
                    $reason = 'Room work has no confirmed finish time.';
                    $endsAt = null;
                } else {
                    $reason = $this->overlapReason($work->kind);
                }

                return [
                    'room_id' => $work->room_id,
                    'in_progress' => $inProgress,
                    'starts_at' => $inProgress && $startsAt->gt($now) ? $now : $startsAt,
                    'ends_at' => $endsAt,
                    'reason' => $reason,
                ];
            })->groupBy('room_id');
    }

    private function assess(
        Booking $arrival, Carbon $arrivalAt, Carbon $neededAt, Carbon $now, ?Booking $occupant,
        ?Booking $departure, ?CheckoutRoomCheckup $checkup, Collection $blocks, Collection $work,
    ): ?array {
        $readyAt = $neededAt;
        $blockers = [];
        $unknownReadyTime = false;
        $overdueOccupant = null;
        $checkoutAt = $occupant ? null : $departure?->checked_out_at;
        $activeCheckup = $occupant || $checkup?->completed_at ? null : $checkup;

        if ($occupant) {
            $scheduledDeparture = $occupant->check_out_at ?? $occupant->check_out;
            if (! $scheduledDeparture || $scheduledDeparture->lte($now)) {
                $unknownReadyTime = true;
                if ($scheduledDeparture) {
                    $overdueOccupant = ['id' => $occupant->id, 'reference' => $occupant->reference];
                }
                $blockers[] = $scheduledDeparture
                    ? 'The previous guest is still checked in past checkout. Room prep starts after they leave.'
                    : 'The previous guest is still checked in and has no confirmed checkout time.';
            } else {
                $prepEnds = $scheduledDeparture->copy()->addHours(Booking::CLEANING_HOURS);
                if ($prepEnds->gt($readyAt)) {
                    $readyAt = $prepEnds;
                    $blockers[] = 'The room is still occupied and needs preparation after checkout.';
                }
            }
        }

        if ($activeCheckup) {
            if (! $activeCheckup->due_at || $activeCheckup->due_at->lte($now)) {
                $unknownReadyTime = true;
                $blockers[] = 'The checkout room checkup is still incomplete. Confirm when preparation will finish.';
            } elseif ($activeCheckup->due_at->gt($readyAt)) {
                $readyAt = $activeCheckup->due_at;
                $scheduledCheckout = $departure->check_out_at ?? $departure->check_out;
                $blockers[] = $scheduledCheckout && $checkoutAt->gt($scheduledCheckout)
                    ? 'The previous guest checked out late. Room prep is still in progress.'
                    : 'Room preparation after checkout extends past the next check-in.';
            }
        }

        $room = $arrival->room;
        if (in_array($room->operational_status, ['cleaning', 'maintenance'], true)) {
            if (! $room->operational_until) {
                $unknownReadyTime = true;
                $blockers[] = 'The room is marked unavailable with no reopening time.';
            } elseif ($room->operational_until->gt($neededAt)) {
                $readyAt = $room->operational_until->max($readyAt);
                $blockers[] = 'The room is marked unavailable past the next check-in.';
            }
        }

        if ($arrival->readiness === 'preparing') {
            $estimate = $arrival->ready_estimate ? Carbon::parse($arrival->ready_estimate, 'UTC') : null;
            if ($estimate?->gt($neededAt)) {
                $readyAt = $estimate->max($readyAt);
                $blockers[] = 'The front desk’s current preparation estimate is after check-in.';
            } elseif ((! $estimate || $estimate->lte($now)) && $arrivalAt->lte($now)) {
                $unknownReadyTime = true;
                $blockers[] = $estimate
                    ? 'The front desk’s earlier estimate has passed and the room is still marked preparing.'
                    : 'Check-in is due and the room is still marked preparing. No ready time has been entered.';
            }
        }

        $windows = $blocks->map(fn (RoomBlock $block) => [
            'starts_at' => $block->starts_at,
            'ends_at' => $block->ends_at,
            'reason' => $this->overlapReason($block->status),
        ])->concat($work)->sortBy('starts_at');

        foreach ($windows as $window) {
            if ($window['starts_at']->gt($readyAt)) {
                break;
            }
            if ($window['ends_at']?->lte($neededAt)
                || ($window['starts_at']->gt($neededAt) && $window['ends_at']?->lte($readyAt))) {
                continue;
            }
            $blockers[] = $window['reason'];
            if ($window['ends_at']) {
                $readyAt = $window['ends_at']->max($readyAt);
            } else {
                $unknownReadyTime = true;
            }
        }

        if ($blockers === []) {
            return null;
        }

        $checkoutBlock = ! $occupant && $checkup && $blocks->contains(fn (RoomBlock $block) => $block->id === $checkup->room_block_id && $block->starts_at->lte($readyAt) && $block->ends_at->gt($neededAt)
        );
        $recentCheckout = $checkoutAt?->isSameDay($neededAt);

        return [
            'overdue_occupant' => $overdueOccupant,
            'checkout_at' => ($activeCheckup || $checkoutBlock || $recentCheckout) ? $checkoutAt : null,
            'checkup_id' => ($activeCheckup || $checkoutBlock) ? $checkup->id : null,
            'ready_at' => $unknownReadyTime ? null : $readyAt,
            'delay_minutes' => $unknownReadyTime ? null : max(1, (int) round($arrivalAt->diffInMinutes($readyAt, false))),
            'blockers' => array_values(array_unique($blockers)),
        ];
    }

    private function overlapReason(string $kind): string
    {
        return $kind === 'cleaning'
            ? 'A cleaning window overlaps the time the room is needed.'
            : 'A maintenance or repair window overlaps the time the room is needed.';
    }
}
