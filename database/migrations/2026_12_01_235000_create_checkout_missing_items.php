<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('checkout_missing_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkup_id')->constrained('checkout_room_checkups')->cascadeOnDelete();
            $table->string('item_key');
            $table->unsignedTinyInteger('missing_quantity');
            $table->text('notes')->nullable();
            $table->unique(['checkup_id', 'item_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_missing_items');
    }
};
