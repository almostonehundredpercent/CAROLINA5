<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('room_supply_rules', function (Blueprint $table) {
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('per_guest');
            $table->primary(['room_id', 'inventory_item_id']);
        });
        Schema::create('booking_supplies', function (Blueprint $table) {
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('deducted')->nullable();
            $table->primary(['booking_id', 'inventory_item_id']);
        });
        foreach ([
            'Hygiene kit' => ['carolina-room-7', 'carolina-room-8', 'carolina-room-11', 'carolina-room-12'],
            'Bottled mineral water' => ['whole-house-panal-20-guests', 'carolina-room-9', 'carolina-room-10', 'carolina-room-13'],
        ] as $name => $slugs) {
            $item = DB::table('inventory_items')->where('name', $name)->where('category', 'amenities')->value('id');
            if (! $item) {
                continue;
            }
            foreach (DB::table('rooms')->where('is_active', true)->whereIn('slug', $slugs)->pluck('id') as $room) {
                DB::table('room_supply_rules')->insert(['room_id' => $room, 'inventory_item_id' => $item, 'per_guest' => 1]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_supplies');
        Schema::dropIfExists('room_supply_rules');
    }
};
