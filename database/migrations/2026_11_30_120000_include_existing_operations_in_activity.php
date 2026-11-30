<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $cutoff = DB::table('activity_logs')->where('event', 'inventory_changed')->min('created_at');
        $movements = DB::table('inventory_movements')->join('inventory_items', 'inventory_items.id', '=', 'inventory_movements.inventory_item_id')
            ->select('inventory_movements.*', 'inventory_items.name')->orderBy('inventory_movements.id');
        if ($cutoff) $movements->where('inventory_movements.created_at', '<', $cutoff);
        foreach ($movements->get() as $movement) {
            DB::table('activity_logs')->insert([
                'user_id' => $movement->user_id, 'event' => 'recorded_inventory_movement',
                'subject_type' => null, 'subject_id' => $movement->id,
                'description' => 'Existing stock record #'.$movement->id.' · '.$movement->name.' · '.$movement->reason.' · Stock change '.($movement->stock_delta > 0 ? '+' : '').$movement->stock_delta
                    .($movement->room_id ? ' · Room #'.$movement->room_id : '')
                    .($movement->total_cost !== null ? ' · Cost ₱'.number_format($movement->total_cost, 2).' · '.$movement->purchase_source : ''),
                'created_at' => $movement->created_at, 'updated_at' => now(),
            ]);
        }
        foreach (DB::table('room_work_orders')->get() as $job) {
            if (DB::table('activity_logs')->where('event', 'work_order_created')->where('description', 'like', '%'.$job->notes.'%')->exists()) continue;
            DB::table('activity_logs')->insert([
                'user_id' => $job->updated_by, 'event' => 'recorded_work_order',
                'subject_type' => null, 'subject_id' => $job->id,
                'description' => 'Existing work record #'.$job->id.' · Room #'.$job->room_id.' · '.$job->kind.' · Latest recorded status: '.$job->status.' · '.$job->notes,
                'created_at' => $job->updated_at ?? $job->created_at, 'updated_at' => now(),
            ]);
        }
    }
    public function down(): void
    {
        DB::table('activity_logs')->whereIn('event', ['recorded_inventory_movement', 'recorded_work_order'])->delete();
    }
};
