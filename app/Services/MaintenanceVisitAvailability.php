<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Support\PropertyTime;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MaintenanceVisitAvailability
{
    /**
     * @param  Collection<int, Room>  $rooms
     * @return array<string, array{starts_at: int, ends_at: int, rooms: array<int, list<array{int, int}>>}>
     */
    public function forRooms(Collection $rooms, Carbon $firstDay, Carbon $lastDay, string $availableFrom, string $availableUntil): array
    {
        $now = PropertyTime::now();
        $horizonStart = max($now, $firstDay->copy()->setTimeFromTimeString($availableFrom));
        $horizonEnd = $lastDay->copy()->setTimeFromTimeString($availableUntil);
        $roomIds = $rooms->pluck('id')->all();
        $blocked = array_fill_keys($roomIds, []);

        if ($roomIds !== [] && $horizonStart->lt($horizonEnd)) {
            $blocked = $this->blockedIntervals($rooms, $roomIds, $horizonStart, $horizonEnd, $now);
        }

        $days = [];
        for ($day = $firstDay->copy(); $day->lte($lastDay); $day->addDay()) {
            $end = $day->copy()->setTimeFromTimeString($availableUntil)->getTimestamp();
            $start = min($end, max($now->getTimestamp(), $day->copy()->setTimeFromTimeString($availableFrom)->getTimestamp()));
            $freeByRoom = [];
            foreach ($blocked as $roomId => $intervals) {
                $freeByRoom[$roomId] = $this->freeIntervals($start, $end, $intervals);
            }

            $days[$day->toDateString()] = ['starts_at' => $start, 'ends_at' => $end, 'rooms' => $freeByRoom];
        }

        return $days;
    }

    private function blockedIntervals(Collection $rooms, array $roomIds, Carbon $start, Carbon $end, Carbon $now): array
    {
        $blocked = array_fill_keys($roomIds, []);
        $earliestCheckout = $start->copy()->subHours(Booking::CLEANING_HOURS);
        $earliestLegacyCheckout = $earliestCheckout->toDateString();

        $bookings = Booking::query()->blocking()->whereIn('room_id', $roomIds)
            ->where(fn ($arrival) => $arrival->where('check_in_at', '<', $end)
                ->orWhere('checked_in_at', '<', $end)
                ->orWhere(fn ($legacy) => $legacy->whereNull('check_in_at')->where('check_in', '<=', $end->toDateString())))
            ->where(fn ($departure) => $departure->whereNotNull('checked_in_at')
                ->orWhere('check_out_at', '>', $earliestCheckout)
                ->orWhere(fn ($legacy) => $legacy->whereNull('check_out_at')->where('check_out', '>=', $earliestLegacyCheckout)))
            ->get(['room_id', 'check_in', 'check_out', 'check_in_at', 'check_out_at', 'checked_in_at']);

        foreach ($bookings as $booking) {
            $blocked[$booking->room_id][] = $this->bookingInterval($booking, $now, $end);
        }

        $checkouts = Booking::query()->whereIn('room_id', $roomIds)->whereIn('status', ['pending', 'confirmed'])
            ->where('checked_out_at', '>', $earliestCheckout)->where('checked_out_at', '<', $end)
            ->get(['room_id', 'checked_out_at']);

        foreach ($checkouts as $checkout) {
            $departed = $checkout->checked_out_at;
            $blocked[$checkout->room_id][] = [$departed->getTimestamp(), $departed->copy()->addHours(Booking::CLEANING_HOURS)->getTimestamp()];
        }

        $blocks = RoomBlock::query()->whereIn('room_id', $roomIds)->overlapping($start, $end)
            ->get(['room_id', 'starts_at', 'ends_at']);

        foreach ($blocks as $block) {
            $blocked[$block->room_id][] = [$block->starts_at->getTimestamp(), $block->ends_at->getTimestamp()];
        }

        foreach ($rooms as $room) {
            if (in_array($room->operational_status, ['cleaning', 'maintenance'], true)
                && ($room->operational_until === null || $room->operational_until->gt($now))) {
                $blocked[$room->id][] = [$now->getTimestamp(), ($room->operational_until ?? $end)->getTimestamp()];
            }
        }

        // A room block can end before the associated repair is closed out.
        $unfinishedRooms = DB::table('room_work_orders')->whereIn('room_id', $roomIds)
            ->whereIn('kind', ['maintenance', 'repair'])->where('status', 'in_progress')
            ->where(fn ($started) => $started->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($finish) => $finish->whereNull('ends_at')->orWhere('ends_at', '<=', $now))
            ->distinct()->pluck('room_id');

        foreach ($unfinishedRooms as $roomId) {
            $blocked[$roomId][] = [$now->getTimestamp(), $end->getTimestamp()];
        }

        foreach ($blocked as $roomId => $intervals) {
            usort($intervals, fn (array $left, array $right): int => $left[0] <=> $right[0]);
            $blocked[$roomId] = $intervals;
        }

        return $blocked;
    }

    /** @return array{int, int} */
    private function bookingInterval(Booking $booking, Carbon $now, Carbon $horizonEnd): array
    {
        $starts = $booking->check_in_at ?? $booking->check_in->copy()->startOfDay();
        if ($booking->checked_in_at) {
            $starts = min($starts, $booking->checked_in_at);
        }

        $checkoutDate = $booking->check_out->copy()->startOfDay();
        $due = $booking->check_out_at ?? $checkoutDate;
        if ($booking->checked_in_at && $due->lte($now)) {
            return [$starts->getTimestamp(), $horizonEnd->getTimestamp()];
        }

        // Date-only records have no verified departure time on their checkout date.
        $scheduledEnd = $due;
        if (! $booking->check_out_at && $scheduledEnd->lte($starts)) {
            $scheduledEnd = $checkoutDate->copy()->addDay();
        }
        $ends = $scheduledEnd->lte($starts) ? $horizonEnd : $scheduledEnd->copy()->addHours(Booking::CLEANING_HOURS);

        return [$starts->getTimestamp(), $ends->getTimestamp()];
    }

    /**
     * @param  list<array{int, int}>  $blocked
     * @return list<array{int, int}>
     */
    private function freeIntervals(int $start, int $end, array $blocked): array
    {
        $free = [];
        $cursor = $start;

        foreach ($blocked as [$blockStart, $blockEnd]) {
            if ($blockStart >= $end || $cursor >= $end) {
                break;
            }
            if ($blockEnd <= $cursor) {
                continue;
            }
            if ($cursor < $blockStart) {
                $free[] = [$cursor, $blockStart];
            }
            $cursor = $blockEnd;
        }

        if ($cursor < $end) {
            $free[] = [$cursor, $end];
        }

        return $free;
    }
}
