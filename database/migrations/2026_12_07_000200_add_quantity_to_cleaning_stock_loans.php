<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cleaning_stock_loans', fn (Blueprint $table) => $table->unsignedInteger('quantity')->default(1));
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('cleaning_stock_loans')->where('quantity', '>', 1)->exists()) {
            throw new \RuntimeException('Return multi-unit cleaning loans before rolling back.');
        }
        Schema::table('cleaning_stock_loans', fn (Blueprint $table) => $table->dropColumn('quantity'));
    }
};
