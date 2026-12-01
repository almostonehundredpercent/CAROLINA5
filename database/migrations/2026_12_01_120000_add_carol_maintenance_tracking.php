<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const SOURCES = ['Business Funds', 'Personal Funds', 'Donation', 'Other'];

    public function up(): void
    {
        Schema::create('carol_maintenance_recommendations', function (Blueprint $table) {
            $table->id();
            $table->string('issue_key', 80);
            $table->string('active_key', 80)->nullable()->unique();
            $table->char('signature', 64)->unique();
            $table->string('status', 24)->default('pending')->index();
            $table->string('title', 180);
            $table->string('possible_cause', 255);
            $table->string('confidence', 24);
            $table->text('inspection_step');
            $table->json('evidence');
            $table->json('affected_rooms');
            $table->json('source_work_order_ids');
            $table->json('work_order_ids')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['issue_key', 'status']);
        });

        Schema::create('fund_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('source', 80)->unique();
            $table->decimal('opening_balance', 14, 2)->nullable();
            $table->date('opening_date')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fund_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('source', 80)->index();
            $table->string('transaction_type', 40)->default('repair_expense');
            $table->decimal('amount', 14, 2);
            $table->date('occurred_on')->index();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('work_order_id')->nullable()->unique()->constrained('room_work_orders')->nullOnDelete();
            $table->foreignId('recommendation_id')->nullable()->constrained('carol_maintenance_recommendations')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('supplier', 160)->nullable();
            $table->string('receipt_number', 100)->nullable();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        DB::table('fund_accounts')->insert(array_map(fn (string $source) => [
            'source' => $source,
            'opening_balance' => null,
            'opening_date' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], self::SOURCES));

        Schema::table('room_work_orders', function (Blueprint $table) {
            $table->text('verified_cause')->nullable();
            $table->text('repair_performed')->nullable();
            $table->decimal('actual_cost', 14, 2)->nullable();
            $table->string('purchase_source', 80)->nullable();
            $table->string('supplier', 160)->nullable();
            $table->string('receipt_number', 100)->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('room_block_id')->nullable()->constrained('room_blocks')->nullOnDelete();
            $table->foreignId('carol_maintenance_recommendation_id')->nullable()
                ->constrained('carol_maintenance_recommendations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('room_work_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('completed_by');
            $table->dropConstrainedForeignId('room_block_id');
            $table->dropConstrainedForeignId('carol_maintenance_recommendation_id');
            $table->dropColumn(['verified_cause', 'repair_performed', 'actual_cost', 'purchase_source', 'supplier', 'receipt_number']);
        });
        Schema::dropIfExists('fund_transactions');
        Schema::dropIfExists('fund_accounts');
        Schema::dropIfExists('carol_maintenance_recommendations');
    }
};
