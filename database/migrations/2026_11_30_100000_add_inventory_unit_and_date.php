<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('inventory_items', fn(Blueprint $table) => $table->string('unit', 30)->default('Piece'));
        Schema::table('inventory_movements', fn(Blueprint $table) => $table->date('movement_date')->nullable());
    }
    public function down(): void {
        Schema::table('inventory_items', fn(Blueprint $table) => $table->dropColumn('unit'));
        Schema::table('inventory_movements', fn(Blueprint $table) => $table->dropColumn('movement_date'));
    }
};
