<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('inventory_items')
            ->whereIn('category', ['cleaning', 'amenities', 'cleaning_consumables'])
            ->whereIn(DB::raw('LOWER(TRIM(name))'), [
                'disinfectant', 'floor cleaner', 'glass cleaner',
                'trash bags', 'trash bag', 'cleaning cloth', 'toilet cleaner',
            ])
            ->where('category', '!=', 'cleaning_consumables')
            ->update(['category' => 'cleaning_consumables', 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Preserve the corrected classification and linked usage history.
    }
};
