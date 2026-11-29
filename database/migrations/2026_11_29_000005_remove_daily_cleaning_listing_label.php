<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('rooms')->select('id', 'amenities')->cursor() as $room) {
            $amenities = json_decode($room->amenities ?? '[]', true);
            if (! is_array($amenities)) {
                continue;
            }
            $filtered = array_values(array_filter($amenities, fn ($amenity) => ! is_string($amenity)
                || strcasecmp(trim($amenity), 'Daily cleaning') !== 0));
            if (count($filtered) !== count($amenities)) {
                DB::table('rooms')->where('id', $room->id)->update(['amenities' => json_encode($filtered, JSON_THROW_ON_ERROR)]);
            }
        }
    }

    public function down(): void
    {
        // Do not restore an unverified public amenity claim.
    }
};
