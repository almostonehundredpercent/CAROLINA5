<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('missing_item_resolutions', function (Blueprint $table) {
            $table->id();
            $table->string('source', 12);
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('record_id');
            $table->timestamp('inspected_at');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('resolved_at');
            $table->unique(['source', 'room_id', 'record_id', 'inspected_at'], 'missing_resolution_record_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('missing_item_resolutions');
    }
};
