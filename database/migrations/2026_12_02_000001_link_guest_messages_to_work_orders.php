<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('room_work_orders', function (Blueprint $table) {
            $table->foreignId('guest_issue_message_id')->nullable()->unique()
                ->constrained('guest_issue_messages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('room_work_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('guest_issue_message_id');
        });
    }
};
