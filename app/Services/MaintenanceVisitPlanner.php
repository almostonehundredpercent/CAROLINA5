<?php

namespace App\Services;

final class MaintenanceVisitPlanner
{
    public const SLOT_MINUTES = 30;

    /**
     * @param  array<string, array{starts_at: int, ends_at: int, rooms: array<int, list<array{int, int}>>}>  $availabilityByDate
     * @return array{date: string, starts_at: int, ends_at: int, jobs: list<array{room_id: int, starts_at: int, ends_at: int, available_from: int, available_until: int}>}|null
     */
    public function find(array $availabilityByDate, int $durationMinutes): ?array
    {
        if ($durationMinutes < self::SLOT_MINUTES || $durationMinutes % self::SLOT_MINUTES !== 0) {
            return null;
        }

        foreach ($availabilityByDate as $date => $day) {
            $rooms = $day['rooms'];
            $roomCount = count($rooms);
            $firstStart = $this->roundUpToSlot($day['starts_at']);
            if ($roomCount === 0 || $durationMinutes > intdiv($day['ends_at'] - $firstStart, 60 * $roomCount)) {
                continue;
            }

            $duration = $durationMinutes * 60;
            $lastStart = $day['ends_at'] - $roomCount * $duration;
            ksort($rooms, SORT_NUMERIC);

            foreach ($this->candidateStarts($rooms, $duration, $firstStart, $lastStart) as $startsAt) {
                $jobs = $this->matchJobs($rooms, $duration, $startsAt);
                if ($jobs !== null) {
                    return [
                        'date' => $date,
                        'starts_at' => $startsAt,
                        'ends_at' => $startsAt + $roomCount * $duration,
                        'jobs' => $jobs,
                    ];
                }
            }
        }

        return null;
    }

    private function candidateStarts(array $rooms, int $duration, int $firstStart, int $lastStart): array
    {
        $starts = [$firstStart => true];
        $roomCount = count($rooms);
        foreach ($rooms as $intervals) {
            $hasLongEnoughInterval = false;
            foreach ($intervals as [$availableFrom, $availableUntil]) {
                $firstJobStart = $this->roundUpToSlot($availableFrom);
                if ($firstJobStart + $duration > $availableUntil) {
                    continue;
                }

                $hasLongEnoughInterval = true;
                // Later starts can only gain a room for a slot when its job reaches a free interval.
                for ($slot = 0; $slot < $roomCount; $slot++) {
                    $startsAt = $firstJobStart - $slot * $duration;
                    if ($startsAt >= $firstStart && $startsAt <= $lastStart) {
                        $starts[$startsAt] = true;
                    }
                }
            }

            if (! $hasLongEnoughInterval) {
                return [];
            }
        }

        ksort($starts, SORT_NUMERIC);

        return array_keys($starts);
    }

    private function matchJobs(array $rooms, int $duration, int $startsAt): ?array
    {
        $roomCount = count($rooms);
        $availabilityBySlot = [];
        for ($slot = 0; $slot < $roomCount; $slot++) {
            $jobStart = $startsAt + $slot * $duration;
            $jobEnd = $jobStart + $duration;
            $availableRooms = [];
            foreach ($rooms as $roomId => $intervals) {
                foreach ($intervals as [$availableFrom, $availableUntil]) {
                    if ($availableFrom > $jobStart) {
                        break;
                    }

                    if ($availableUntil >= $jobEnd) {
                        $availableRooms[$roomId] = [$availableFrom, $availableUntil];
                        break;
                    }
                }
            }

            if ($availableRooms === []) {
                return null;
            }

            $availabilityBySlot[] = $availableRooms;
        }

        $slotByRoom = [];
        for ($slot = $roomCount - 1; $slot >= 0; $slot--) {
            $visitedRooms = [];
            if (! $this->assignRoom($slot, $availabilityBySlot, $slotByRoom, $visitedRooms)) {
                return null;
            }
        }

        $roomBySlot = array_flip($slotByRoom);
        $jobs = [];
        foreach ($availabilityBySlot as $slot => $availableRooms) {
            $roomId = $roomBySlot[$slot];
            [$availableFrom, $availableUntil] = $availableRooms[$roomId];
            $jobStart = $startsAt + $slot * $duration;
            $jobs[] = [
                'room_id' => $roomId,
                'starts_at' => $jobStart,
                'ends_at' => $jobStart + $duration,
                'available_from' => $availableFrom,
                'available_until' => $availableUntil,
            ];
        }

        return $jobs;
    }

    private function assignRoom(int $slot, array $availabilityBySlot, array &$slotByRoom, array &$visitedRooms): bool
    {
        foreach (array_keys($availabilityBySlot[$slot]) as $roomId) {
            if (isset($visitedRooms[$roomId])) {
                continue;
            }

            $visitedRooms[$roomId] = true;
            // An occupied room can be reassigned if its current slot can still be filled.
            if (! isset($slotByRoom[$roomId])
                || $this->assignRoom($slotByRoom[$roomId], $availabilityBySlot, $slotByRoom, $visitedRooms)
            ) {
                $slotByRoom[$roomId] = $slot;

                return true;
            }
        }

        return false;
    }

    private function roundUpToSlot(int $timestamp): int
    {
        $slot = self::SLOT_MINUTES * 60;

        return $timestamp + ($slot - $timestamp % $slot) % $slot;
    }
}
