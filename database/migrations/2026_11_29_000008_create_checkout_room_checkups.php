<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('checkout_room_checkups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_block_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamp('due_at');
            $table->boolean('cleaned')->default(false);
            $table->boolean('items_checked')->default(false);
            $table->boolean('supplies_checked')->default(false);
            $table->text('findings')->nullable();
            $table->text('resupply')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_room_checkups');
    }
};
