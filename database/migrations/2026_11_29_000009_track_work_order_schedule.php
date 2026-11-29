<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('room_work_orders', function (Blueprint $table) {
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
        });

        DB::table('room_work_orders')->chunkById(100, function ($jobs) {
            foreach ($jobs as $job) {
                $matches = DB::table('room_blocks')->where('room_id', $job->room_id)
                    ->where('status', $job->kind === 'cleaning' ? 'cleaning' : 'maintenance')
                    ->where('notes', Str::limit($job->notes, 255, ''))
                    ->where('created_at', $job->created_at)->limit(2)->get(['starts_at', 'ends_at']);
                if ($matches->count() === 1) {
                    DB::table('room_work_orders')->where('id', $job->id)
                        ->update(['starts_at' => $matches[0]->starts_at, 'ends_at' => $matches[0]->ends_at]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('room_work_orders', fn (Blueprint $table) => $table->dropColumn(['starts_at', 'ends_at']));
    }
};
