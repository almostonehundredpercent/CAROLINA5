<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('inventory_items')->whereIn('name', ['Fan', 'fanm'])->where('category', 'amenities')
            ->update(['category' => 'equipment', 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Do not reclassify equipment as an amenity.
    }
};
