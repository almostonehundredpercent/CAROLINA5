<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('room_work_orders', function (Blueprint $table) {
            $table->timestamp('completed_at')->nullable()->index();
            $table->decimal('repair_cost', 12, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('room_work_orders', function (Blueprint $table) {
            $table->dropIndex(['completed_at']);
            $table->dropColumn(['completed_at', 'repair_cost']);
        });
    }
};
