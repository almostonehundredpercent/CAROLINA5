<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Room;
use App\Support\RoomAvailability;
use App\Support\StayPricing;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class RoomReadinessBackupFinder
{
    /** @return Collection<int, array{name: string, guest_limit: int, cooling_label: ?string}> */
    public function find(
        Booking $arrival, Carbon $startsAt, Carbon $endsAt, Collection $rooms, Collection $unreadyRoomIds, Collection $workByRoom,
    ): Collection {
        $original = $arrival->room;
        $guests = (int) $arrival->guests;
        if (! $original || $guests < 1 || $endsAt->lte($startsAt)) {
            return collect();
        }

        $originalProfile = $this->profile($original);
        $bookedCooling = trim((string) $arrival->cooling_type);
        if ($bookedCooling === '') {
            $bookedCooling = trim((string) ($arrival->add_ons['cooling_type'] ?? ''));
        }
        $requiredCooling = $bookedCooling === ''
            ? $originalProfile['cooling']
            : $this->coolingOptions($bookedCooling);
        if ($requiredCooling === [] || ($bookedCooling !== '' && count($requiredCooling) !== 1)) {
            return collect();
        }

        $cooling = count($requiredCooling) === 1 ? $requiredCooling[0] : null;
        $packageHours = $bookedCooling === '' ? null : $this->packageHours($arrival, $original, $cooling);
        $unready = $unreadyRoomIds->flip();
        $candidates = $rooms->filter(function (Room $room) use ($original, $guests, $unready, $originalProfile, $requiredCooling, $packageHours, $cooling): bool {
            if (! $room->is_active || $room->is($original) || $unready->has($room->getKey())
                || $room->booking_guest_limit < $guests || (int) $room->beds < (int) $original->beds
                || ($packageHours !== null && ! StayPricing::isOffered($packageHours, $cooling, $room))) {
                return false;
            }

            $profile = $this->profile($room);

            return array_diff($requiredCooling, $profile['cooling']) === []
                && array_diff($originalProfile['amenities'], $profile['amenities']) === [];
        });

        if ($candidates->isEmpty()) {
            return collect();
        }

        // Timed legacy bookings with only a checkout date fall outside the timed overlap scope.
        $legacyBooked = Booking::whereIn('room_id', $candidates->pluck('id'))->blocking()->whereNull('check_out_at')
            ->where('check_in_at', '<', $endsAt->copy()->addHours(Booking::CLEANING_HOURS))
            ->where('check_out', '>', $startsAt->copy()->subHours(Booking::CLEANING_HOURS)->toDateString())
            ->pluck('room_id')->flip();

        // Availability annotates its input models. Keep the shared room collection untouched.
        $available = RoomAvailability::annotate($candidates->map(fn (Room $room) => clone $room), $startsAt, $endsAt)
            ->filter(function (Room $room) use ($legacyBooked, $workByRoom, $startsAt, $endsAt): bool {
                if ($room->availability_reason !== null || $legacyBooked->has($room->id)) {
                    return false;
                }

                return ! $workByRoom->get($room->id, collect())->contains(fn (array $work) => $work['starts_at']->lt($endsAt) && (! $work['ends_at'] || $work['ends_at']->gt($startsAt))
                );
            });

        $originalType = $this->normalize((string) $original->room_type);

        return $available->sortBy(fn (Room $room) => [
            $this->normalize((string) $room->room_type) !== $originalType,
            (int) $room->beds,
            abs($room->booking_guest_limit - $original->booking_guest_limit),
            $room->getKey(),
        ])->values()->map(fn (Room $room) => [
            'name' => $room->name,
            'guest_limit' => $room->booking_guest_limit,
            'cooling_label' => match ($cooling) {
                'aircon' => 'Air-conditioned',
                'fan' => 'Fan',
                default => null,
            },
        ]);
    }

    private function packageHours(Booking $arrival, Room $original, string $cooling): ?int
    {
        if ($arrival->booking_type !== 'hourly' || $arrival->hours < 1) {
            return null;
        }

        // Added hours change the stay window but leave the original package in place.
        $paidAdjustmentHours = $arrival->exists
            ? (int) $arrival->timeAdjustments()->where('status', 'applied')->sum('hours')
            : 0;
        $hours = $arrival->hours - (int) ($arrival->add_ons['extra_hours'] ?? 0) - $paidAdjustmentHours;

        return StayPricing::isOffered($hours, $cooling, $original) ? $hours : null;
    }

    /** @return array{amenities: list<string>, cooling: list<string>} */
    private function profile(Room $room): array
    {
        $amenities = [];
        $cooling = $this->coolingOptions((string) $room->room_type);

        foreach ($room->listingInclusions() as $inclusion) {
            $label = $this->normalize($inclusion);
            $options = $this->coolingOptions($label);
            if ($options !== []) {
                $cooling = array_merge($cooling, $options);

                continue;
            }

            if ($label === 'large refrigerator') {
                $amenities[] = 'refrigerator';
            }

            $amenities[] = match ($label) {
                'common bathroom', 'shared bathroom', 'shared cr' => 'common cr',
                'private bathroom', 'with cr', 'en-suite bathroom', 'ensuite bathroom' => 'private cr',
                'fridge', 'ref' => 'refrigerator',
                'towel' => 'towels',
                'tv in room' => 'tv',
                default => $label,
            };
        }

        return ['amenities' => $amenities, 'cooling' => array_values(array_unique($cooling))];
    }

    /** @return list<string> */
    private function coolingOptions(string $value): array
    {
        $label = str_replace('a/c', 'ac', $this->normalize($value));
        $label = preg_replace('~\s*/\s*~', '/', $label);

        return match ($label) {
            'fan', 'fan room', 'ceiling fan', 'electric fan' => ['fan'],
            'ac', 'ac room', 'aircon', 'aircon room', 'air con', 'air conditioning', 'air-conditioning',
            'air conditioned', 'air-conditioned', 'air conditioned room', 'air-conditioned room' => ['aircon'],
            'ac/fan', 'fan/ac', 'aircon/fan', 'fan/aircon', 'ac and fan', 'ac & fan' => ['aircon', 'fan'],
            default => [],
        };
    }

    private function normalize(string $value): string
    {
        return Str::lower(Str::squish($value));
    }
}
