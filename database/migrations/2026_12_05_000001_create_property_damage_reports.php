<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('property_damage_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('reported_on')->index();
            $table->string('item', 120);
            $table->string('damage_type', 24);
            $table->text('description');
            $table->string('action_required', 24);
            $table->decimal('estimated_cost', 10, 2)->nullable();
            $table->string('status', 16)->default('pending')->index();
            $table->string('photo_type', 32)->nullable();
            $table->longText('photo_data')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_damage_reports');
    }
};
