<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('room_inventory', function (Blueprint $table) {
            $table->unsignedInteger('under_repair')->default(0);
        });
        Schema::table('property_damage_reports', function (Blueprint $table) {
            $table->foreignId('inventory_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('inventory_condition', 16)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('property_damage_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('inventory_item_id');
            $table->dropColumn('inventory_condition');
        });
        Schema::table('room_inventory', fn (Blueprint $table) => $table->dropColumn('under_repair'));
    }
};
