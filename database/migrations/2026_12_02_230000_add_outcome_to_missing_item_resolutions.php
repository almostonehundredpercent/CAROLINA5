<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('missing_item_resolutions', fn (Blueprint $table) => $table->string('outcome', 16)->default('recovered'));
    }

    public function down(): void
    {
        Schema::table('missing_item_resolutions', fn (Blueprint $table) => $table->dropColumn('outcome'));
    }
};
