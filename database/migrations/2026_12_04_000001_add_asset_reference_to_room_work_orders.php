<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('room_work_orders', function (Blueprint $table) {
            $table->string('asset_reference', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('room_work_orders', function (Blueprint $table) {
            $table->dropColumn('asset_reference');
        });
    }
};
