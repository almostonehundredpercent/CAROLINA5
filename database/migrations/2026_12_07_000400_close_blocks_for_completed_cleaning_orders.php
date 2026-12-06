<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('room_work_orders')->where('kind', 'cleaning')->where('status', 'complete')
            ->whereNotNull('room_block_id')->whereNotNull('completed_at')
            ->select('id', 'room_id', 'room_block_id', 'completed_at', 'completed_by')
            ->chunkById(200, function ($orders) {
                foreach ($orders as $order) {
                    DB::table('room_blocks')->where('id', $order->room_block_id)
                        ->where('room_id', $order->room_id)->where('status', 'cleaning')->whereNull('completed_at')
                        ->update(['completed_at' => $order->completed_at, 'completed_by' => $order->completed_by]);
                }
            });
    }

    public function down(): void
    {
        // Do not reopen completed cleaning windows.
    }
};
