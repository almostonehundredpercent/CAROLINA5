<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carol_action_reviews', function (Blueprint $table) {
            $table->id();
            $table->char('action_key', 64)->unique();
            $table->string('source', 40);
            $table->string('title', 200);
            $table->text('evidence');
            $table->text('recommendation');
            $table->string('decision', 20);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acted_at');
            $table->timestamps();
            $table->index(['decision', 'acted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carol_action_reviews');
    }
};
