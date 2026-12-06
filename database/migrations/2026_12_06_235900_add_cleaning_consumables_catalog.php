<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'Disinfectant' => 'Milliliter',
            'Floor Cleaner' => 'Milliliter',
            'Glass Cleaner' => 'Milliliter',
            'Trash Bags' => 'Piece',
            'Cleaning Cloth' => 'Piece',
            'Toilet Cleaner' => 'Milliliter',
        ] as $name => $unit) {
            if (DB::table('inventory_items')->whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
                continue;
            }
            DB::table('inventory_items')->insertOrIgnore([
                'name' => $name,
                'category' => 'cleaning_consumables',
                'unit' => $unit,
                'stock' => 0,
                'minimum' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Keep inventory records and their stock movement history.
    }
};
