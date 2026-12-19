<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', fn (Blueprint $t) => $t->decimal('average_cost', 20, 8)->nullable());
        Schema::table('inventory_movements', function (Blueprint $t) {
            $t->string('receipt_key', 80)->nullable()->unique();
            $t->foreignId('damage_report_id')->nullable()->constrained('property_damage_reports');
        });
        Schema::table('inventory_damage_outcomes', fn (Blueprint $t) => $t->foreignId('movement_id')->nullable()->unique()->constrained('inventory_movements'));
    }

    public function down(): void
    {
        Schema::table('inventory_damage_outcomes', function (Blueprint $t) {
            $t->dropUnique(['movement_id']);
            $t->dropConstrainedForeignId('movement_id');
        });
        Schema::table('inventory_movements', function (Blueprint $t) {
            $t->dropUnique(['receipt_key']);
            $t->dropColumn('receipt_key');
            $t->dropConstrainedForeignId('damage_report_id');
        });
        Schema::table('inventory_items', fn (Blueprint $t) => $t->dropColumn('average_cost'));
    }
};
