<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $items = [
            'Air conditioner' => 'equipment',
            'Electric fan' => 'equipment',
            'TV' => 'equipment',
            'Refrigerator' => 'equipment',
            'Towel' => 'amenities',
            'Hygiene kit' => 'amenities',
            'Bottled mineral water' => 'amenities',
        ];

        foreach ($items as $name => $category) {
            DB::table('inventory_items')->insertOrIgnore([
                'name' => $name,
                'category' => $category,
                'stock' => 0,
                'minimum' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Preserve catalog entries because staff may already have recorded movements.
    }
};
