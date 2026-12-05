<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('property_damage_reports', function (Blueprint $table) {
            $table->decimal('actual_cost', 10, 2)->nullable();
            $table->timestamp('resolved_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('property_damage_reports', function (Blueprint $table) {
            $table->dropIndex(['resolved_at']);
            $table->dropColumn(['actual_cost', 'resolved_at']);
        });
    }
};
