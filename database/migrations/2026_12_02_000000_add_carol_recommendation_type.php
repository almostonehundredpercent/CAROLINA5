<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('carol_maintenance_recommendations', function (Blueprint $table) {
            $table->string('recommendation_type', 40)->default('maintenance')->after('issue_key');
            $table->index(['recommendation_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('carol_maintenance_recommendations', function (Blueprint $table) {
            $table->dropIndex(['recommendation_type', 'status']);
            $table->dropColumn('recommendation_type');
        });
    }
};
