<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cleaning_stock_loans', function (Blueprint $table) {
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $table->timestamp('assigned_at');
            $table->primary(['room_id', 'inventory_item_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('cleaning_stock_loans')->exists()) {
            throw new \RuntimeException('Return active cleaning loans before rolling back.');
        }
        Schema::dropIfExists('cleaning_stock_loans');
    }
};
