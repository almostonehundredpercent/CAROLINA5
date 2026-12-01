<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('guest_issue_threads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('open')->index();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('guest_issue_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->constrained('guest_issue_threads')->cascadeOnDelete();
            $table->string('sender_type', 16)->index();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('message');
            $table->timestamp('read_by_staff_at')->nullable()->index();
            $table->timestamp('read_by_guest_at')->nullable();
            $table->timestamps();
            $table->index(['thread_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_issue_messages');
        Schema::dropIfExists('guest_issue_threads');
    }
};
