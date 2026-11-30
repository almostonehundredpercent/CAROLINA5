<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['Mop', 'Broom', 'Dustpan', 'Rag'] as $name) {
            DB::table('inventory_items')->insertOrIgnore([
                'name' => $name,
                'category' => 'cleaning',
                'stock' => 0,
                'minimum' => 0,
                'unit' => 'Piece',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Preserve catalog items because staff may already have recorded movements.
    }
};
