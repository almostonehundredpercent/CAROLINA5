<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cleaning_stock_loans', function (Blueprint $t) {
            $t->uuid('generation')->nullable();
            $t->unsignedBigInteger('room_block_id')->nullable();
        });
        Schema::table('property_damage_reports', function (Blueprint $t) {
            $t->unsignedBigInteger('room_id')->nullable()->change();
            $t->unsignedInteger('workflow_version')->default(1);
            $t->string('request_key', 80)->nullable()->unique();
            $t->unsignedInteger('quantity')->default(1);
            foreach (['isolated_quantity', 'disposed_quantity', 'replacement_needed', 'replacement_approved'] as $field) {
                $t->unsignedInteger($field)->default(0);
            }
            $this->location($t);
        });
        foreach (['inventory_damage_flags', 'inventory_damage_outcomes', 'inventory_damage_holds'] as $name) {
            Schema::create($name, function (Blueprint $t) use ($name) {
                $t->id();
                $t->foreignId('report_id')->constrained('property_damage_reports');
                $t->foreignId('inventory_item_id')->constrained();
                $t->index(['inventory_item_id', 'source', 'room_id']);
                $t->unsignedBigInteger('room_id')->nullable();
                $this->location($t);
                $t->unsignedInteger('quantity');
                if ($name === 'inventory_damage_outcomes') {
                    $t->string('operation_id', 100)->unique();
                    $t->string('action', 32);
                    $t->unsignedBigInteger('actor_id')->nullable();
                    $t->integer('stock_delta')->default(0);
                    $t->integer('location_delta')->default(0);
                    $t->decimal('unit_cost', 20, 8)->nullable();
                    $t->timestamp('created_at');
                }
            });
        }
    }

    private function location(Blueprint $t): void
    {
        $t->string('source', 16)->nullable();
        $t->unsignedBigInteger('assignment_id')->nullable();
        $t->unsignedBigInteger('room_block_id')->nullable();
        $t->uuid('generation')->nullable();
    }

    public function down(): void
    {
        if (DB::table('property_damage_reports')->where('workflow_version', 2)->exists()) {
            throw new RuntimeException('Cannot drop inventory damage history.');
        }
        foreach (['inventory_damage_flags', 'inventory_damage_outcomes', 'inventory_damage_holds'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('property_damage_reports', function (Blueprint $t) {
            $t->dropUnique(['request_key']);
            $t->dropColumn(['request_key', 'workflow_version', 'quantity', 'isolated_quantity', 'disposed_quantity', 'replacement_needed', 'replacement_approved', 'source', 'assignment_id', 'room_block_id', 'generation']);
            $t->unsignedBigInteger('room_id')->nullable(false)->change();
        });
        Schema::table('cleaning_stock_loans', fn (Blueprint $t) => $t->dropColumn(['generation', 'room_block_id']));
    }
};
