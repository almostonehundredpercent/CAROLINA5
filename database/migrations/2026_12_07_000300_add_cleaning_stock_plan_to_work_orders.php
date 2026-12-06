<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('room_work_orders', fn (Blueprint $table) => $table->json('cleaning_stock_plan')->nullable());
    }

    public function down(): void
    {
        Schema::table('room_work_orders', fn (Blueprint $table) => $table->dropColumn('cleaning_stock_plan'));
    }
};
