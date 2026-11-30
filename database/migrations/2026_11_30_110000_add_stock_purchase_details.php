<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('inventory_movements', function(Blueprint $table) {
        $table->decimal('unit_price',12,2)->nullable();
        $table->decimal('total_cost',14,2)->nullable();
        $table->string('purchase_source',80)->nullable();
        $table->string('supplier',160)->nullable();
        $table->string('receipt_number',100)->nullable();
    }); }
    public function down(): void { Schema::table('inventory_movements', fn(Blueprint $table) => $table->dropColumn(['unit_price','total_cost','purchase_source','supplier','receipt_number'])); }
};
