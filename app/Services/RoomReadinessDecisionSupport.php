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
        $today = $now->copy()->startOfDay();
        $rooms ??= Room::where('is_active', true)->orderBy('id')->get();
        $roomIds = $rooms->pluck('id')->all();
        $arrivals = Booking::whereIn('room_id', $roomIds)->where('status', 'confirmed')
            ->whereNull('checked_in_at')->whereNull('checked_out_at')
            ->where('check_in_at', '>=', $now->copy()->subDay())
            ->where('check_in_at', '<', $today->copy()->addDay())
            ->where(fn ($end) => $end->where('check_out_at', '>', $now)
                ->orWhere(fn ($legacy) => $legacy->whereNull('check_out_at')->where('check_in_at', '>=', $today)))
            ->where(fn ($cancellation) => $cancellation->whereNull('cancellation_request_status')
                ->orWhere('cancellation_request_status', '!=', 'requested'))
            ->orderBy('check_in_at')->orderBy('id')->get()->unique('room_id');

        if ($arrivals->isEmpty()) {
            return collect();
        }

        $roomsById = $rooms->keyBy('id');
        $occupied = Booking::whereIn('room_id', $roomIds)->whereNotNull('checked_in_at')
            ->whereNull('checked_out_at')->orderByDesc('checked_in_at')->get()
            ->unique('room_id')->keyBy('room_id');
        $checkups = $this->latestCheckups($roomIds);
        $blocks = RoomBlock::whereIn('room_id', $roomIds)->whereNull('completed_at')
            ->where(fn ($active) => $active->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', now()))
            ->whereIn('status', ['cleaning', 'maintenance'])->where('ends_at', '>', $now)
            ->orderBy('starts_at')->get();
        $blocksByRoom = $blocks->groupBy('room_id');
        $openScheduledWork = DB::table('room_work_orders')->whereIn('room_id', $roomIds)
            ->whereIn('kind', ['repair', 'maintenance', 'cleaning'])->where('starts_at', '<=', $now)
            ->where(fn ($open) => $open->where('status', 'in_progress')
                ->orWhere(fn ($missed) => $missed->where('status', 'pending')->where('ends_at', '<=', $now)))
            ->get(['room_id', 'kind', 'status', 'ends_at']);
        $overdueByRoom = $openScheduledWork->filter(fn ($job) => ! $job->ends_at
            || Carbon::parse($job->ends_at, 'UTC')->lte($now))->groupBy('room_id');
        $unreadyRoomIds = $occupied->keys()
            ->merge($checkups->filter(fn (CheckoutRoomCheckup $checkup) => ! $checkup->completed_at)->keys())
            ->merge($blocks->filter(fn (RoomBlock $block) => $block->starts_at->lte($now))->pluck('room_id'))
            ->merge($openScheduledWork->pluck('room_id'))->unique();

        return $arrivals->map(function (Booking $arrival) use (
            $now, $rooms, $roomsById, $occupied, $checkups, $blocksByRoom, $overdueByRoom, $unreadyRoomIds
        ) {
            $room = $roomsById->get($arrival->room_id);
            $arrival->setRelation('room', $room);
            $neededAt = $arrival->check_in_at->greaterThan($now) ? $arrival->check_in_at : $now;
            $risk = $this->assess(
                $arrival, $room, $neededAt, $now, $occupied->get($room->id), $checkups->get($room->id),
                $blocksByRoom->get($room->id, collect()), $overdueByRoom->get($room->id, collect()),
            );

            if ($risk === null) {
                return null;
            }

            $stayUntil = $arrival->check_out_at;

            return $risk + [
                'room' => $room->name,
                'booking_id' => $arrival->id,
                'reference' => $arrival->reference,
                'arrival_at' => $arrival->check_in_at,
                'stay_from' => $stayUntil ? $neededAt : null,
                'stay_until' => $stayUntil,
                'backup_rooms' => $stayUntil && $stayUntil->gt($neededAt)
                    ? $this->backups->find($arrival, $neededAt, $stayUntil, $rooms, $unreadyRoomIds)
                    : collect(),
            ];
        })->filter()->values();
    }

    private function latestCheckups(array $roomIds): Collection
    {
        return CheckoutRoomCheckup::whereIn('checkout_room_checkups.id', CheckoutRoomCheckup::query()
            ->selectRaw('MAX(id)')->whereIn('room_id', $roomIds)->groupBy('room_id'))
            ->join('bookings as departure', 'departure.id', '=', 'checkout_room_checkups.booking_id')
            ->whereNotNull('departure.checked_out_at')
            ->whereNotExists(fn ($newStay) => $newStay->selectRaw('1')->from('bookings as later_stay')
                ->whereColumn('later_stay.room_id', 'checkout_room_checkups.room_id')
                ->whereColumn('later_stay.checked_in_at', '>', 'departure.checked_out_at'))
            ->get(['checkout_room_checkups.*', 'departure.checked_out_at as actual_checkout_at',
                'departure.check_out_at as scheduled_checkout_at'])
            ->keyBy('room_id');
    }

    private function assess(
        Booking $arrival, Room $room, Carbon $neededAt, Carbon $now, ?Booking $occupant,
        ?CheckoutRoomCheckup $checkup, Collection $blocks, Collection $overdueWork,
    ): ?array {
        $readyAt = $neededAt;
        $checkoutAt = null;
        $blockers = [];
        $unknownReadyTime = false;

        if ($occupant) {
            $departure = $occupant->check_out_at ?? $occupant->check_out?->copy()->startOfDay();
            $earliestDeparture = $departure?->gt($now) ? $departure : $now;
            $prepEnds = $earliestDeparture->copy()->addHours(Booking::CLEANING_HOURS);
            if ($prepEnds->gt($readyAt)) {
                $readyAt = $prepEnds;
                $blockers[] = $departure?->lte($now)
                    ? 'The previous guest is still checked in past checkout. Room prep starts after they leave.'
                    : 'The room is still occupied and needs preparation after checkout.';
            }
        }

        if (! $occupant && $checkup && ! $checkup->completed_at) {
            if (! $checkup->due_at || $checkup->due_at->lte($now)) {
                $unknownReadyTime = true;
                $blockers[] = 'The checkout room checkup is still incomplete. Confirm when preparation will finish.';
                $checkoutAt = Carbon::parse($checkup->actual_checkout_at, 'UTC');
            } elseif ($checkup->due_at->gt($neededAt)) {
                $readyAt = $checkup->due_at;
                $checkoutAt = Carbon::parse($checkup->actual_checkout_at, 'UTC');
                $scheduledCheckout = $checkup->scheduled_checkout_at
                    ? Carbon::parse($checkup->scheduled_checkout_at, 'UTC') : null;
                $blockers[] = $scheduledCheckout && $checkoutAt->gt($scheduledCheckout)
                    ? 'The previous guest checked out late. Room prep takes '.Booking::CLEANING_HOURS.' hours.'
                    : 'The room preparation window after checkout extends past the next check-in.';
            }
        }

        if ($overdueWork->isNotEmpty()) {
            $unknownReadyTime = true;
            if ($overdueWork->contains('status', 'pending')) {
                $blockers[] = 'Scheduled room work is overdue and has not been marked started.';
            }
            $running = $overdueWork->where('status', 'in_progress');
            if ($running->contains(fn ($job) => ! $job->ends_at)) {
                $blockers[] = 'Room work is still in progress and has no scheduled finish.';
            } elseif ($running->isNotEmpty()) {
                $blockers[] = $running->contains(fn ($job) => $job->kind !== 'cleaning')
                    ? 'Maintenance or repair work is still in progress past its scheduled finish.'
                    : 'Cleaning is still in progress past its scheduled finish.';
            }
        }

        if (in_array($room->operational_status, ['cleaning', 'maintenance'], true)) {
            if (! $room->operational_until) {
                $unknownReadyTime = true;
                $blockers[] = 'The room is marked unavailable with no reopening time.';
            } elseif ($room->operational_until->gt($readyAt)) {
                $readyAt = $room->operational_until;
                $blockers[] = 'The room is marked unavailable past the next check-in.';
            }
        }

        if ($arrival->readiness === 'preparing') {
            $estimate = $arrival->ready_estimate ? Carbon::parse($arrival->ready_estimate, 'UTC') : null;
            if ($estimate?->gt($readyAt)) {
                $readyAt = $estimate;
                $blockers[] = 'The front desk’s current preparation estimate is after check-in.';
            } elseif (($estimate === null || $estimate->lte($now)) && $arrival->check_in_at->lte($now)) {
                $unknownReadyTime = true;
                $blockers[] = $estimate
                    ? 'The front desk’s earlier estimate has passed and the room is still marked preparing.'
                    : 'Check-in is due and the room is still marked preparing. No ready time has been entered.';
            }
        }

        foreach ($blocks as $block) {
            if ($block->starts_at->gt($readyAt)) {
                break;
            }
            if ($block->ends_at->lte($readyAt)) {
                continue;
            }
            $readyAt = $block->ends_at;
            $blockers[] = $block->status === 'cleaning'
                ? 'A cleaning block overlaps the time the room is needed.'
                : 'A maintenance block overlaps the time the room is needed.';
            if (! $occupant && $checkup && (int) $checkup->room_block_id === (int) $block->id) {
                $checkoutAt = Carbon::parse($checkup->actual_checkout_at, 'UTC');
            }
        }

        if ($blockers === []) {
            return null;
        }

        return [
            'checkout_at' => $checkoutAt,
            'ready_at' => $unknownReadyTime ? null : $readyAt,
            'delay_minutes' => $unknownReadyTime ? null : (int) ceil($arrival->check_in_at->diffInMinutes($readyAt, false)),
            'blockers' => array_values(array_unique($blockers)),
        ];
    }
}
