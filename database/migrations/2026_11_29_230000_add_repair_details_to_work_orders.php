<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('room_work_orders', function (Blueprint $table) {
            $table->text('problem')->nullable();
            $table->string('priority', 16)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('room_work_orders', fn (Blueprint $table) => $table->dropColumn(['problem', 'priority']));
    }
};
