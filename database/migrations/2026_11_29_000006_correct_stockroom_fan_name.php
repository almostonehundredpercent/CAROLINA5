<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('inventory_items')->whereRaw('LOWER(name) = ?', ['fan'])->exists()) {
            DB::table('inventory_items')->where('name', 'fanm')->update(['name' => 'Fan', 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Do not restore the typo or alter later edits to the item.
    }
};
