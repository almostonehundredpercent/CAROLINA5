<?php

use App\Models\Room;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Only add equipment clearly visible in the numbered room photo sets.
        $verified = [
            1 => ['Electric fan'],
            2 => ['Air conditioner', 'TV'],
            3 => ['Refrigerator'],
            4 => ['Air conditioner'],
            5 => ['TV'],
            6 => ['Air conditioner'],
            9 => ['Electric fan'],
            11 => ['TV'],
            12 => ['Air conditioner'],
            13 => ['Air conditioner', 'TV'],
        ];

        foreach ($verified as $number => $equipment) {
            foreach (Room::where('name', 'Room '.$number)->where('is_active', true)->get() as $room) {
                if (! preg_match('~(?:^|/)room-'.$number.'-angle-~i', (string) $room->image_url)) {
                    continue;
                }

                $amenities = collect($room->amenities ?? []);
                $known = $amenities->map(fn ($item) => mb_strtolower(trim($item)));
                foreach ($equipment as $item) {
                    if (! $known->contains(mb_strtolower($item))) {
                        $amenities->push($item);
                    }
                }
                $room->amenities = $amenities->values()->all();
                if ($room->isDirty('amenities')) {
                    $room->save();
                }
            }
        }
    }

    public function down(): void
    {
        // Preserve room listing edits; an added item may have since been confirmed by staff.
    }
};
