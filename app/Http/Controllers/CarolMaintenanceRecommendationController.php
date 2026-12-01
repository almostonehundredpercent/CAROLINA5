<?php

namespace App\Http\Controllers;

use App\Models\CarolMaintenanceRecommendation;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Services\CarolMaintenanceRecommendationService;
use App\Support\PropertyTime;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CarolMaintenanceRecommendationController extends Controller
{
    public function apply(Request $request, CarolMaintenanceRecommendation $recommendation, CarolMaintenanceRecommendationService $recommendations)
    {
        $data = $request->validate([
            'signature' => ['required', 'regex:/^[a-f0-9]{64}$/'],
            'rooms' => ['required', 'array', 'min:1'],
            'rooms.*.starts_at' => ['required', 'date_format:Y-m-d\\TH:i'],
            'rooms.*.duration_hours' => ['required', 'in:1,2,4'],
        ]);

        $orders = DB::transaction(function () use ($request, $recommendation, $recommendations, $data) {
            $locked = CarolMaintenanceRecommendation::whereKey($recommendation->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'pending', 409, 'This CAROL draft has already been applied or discarded.');

            $recommendations->refreshDrafts();
            $locked->refresh();
            abort_unless(hash_equals($locked->signature, $data['signature']), 409, 'The maintenance evidence changed. Review the updated CAROL draft before applying it.');

            $expectedRoomIds = collect($locked->affected_rooms)->pluck('id')->map(fn ($id) => (int) $id)->sort()->values();
            $submittedRoomIds = collect(array_keys($data['rooms']))->map(fn ($id) => (int) $id)->sort()->values();
            abort_unless($expectedRoomIds->all() === $submittedRoomIds->all(), 422, 'Choose a schedule for every affected room.');

            $roomRecords = Room::whereIn('id', $expectedRoomIds)->where('is_active', true)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            abort_unless($roomRecords->count() === $expectedRoomIds->count(), 409, 'One of the affected rooms is no longer active. Review the recommendation again.');

            $scheduleRows = [];
            $conflicts = [];
            foreach ($expectedRoomIds as $roomId) {
                $room = $roomRecords->get($roomId);
                $schedule = $data['rooms'][$roomId] ?? $data['rooms'][(string) $roomId] ?? null;
                abort_unless($schedule, 422, 'Choose a schedule for every affected room.');
                $start = Carbon::createFromFormat('!Y-m-d\\TH:i', $schedule['starts_at'], 'UTC');
                $end = $start->copy()->addHours((int) $schedule['duration_hours']);
                if ($start->lt(PropertyTime::now()->startOfMinute())) {
                    $conflicts[] = $room->name.': choose a future inspection time.';
                    continue;
                }
                if ($room->bookings()->blocking()->overlapping($start, $end, includeCleaning: false)->exists()) {
                    $conflicts[] = $room->name.': the inspection overlaps a booking.';
                }
                if ($room->blocks()->overlapping($start, $end)->exists()) {
                    $conflicts[] = $room->name.': the inspection overlaps another room operation.';
                }
                $scheduleRows[] = ['room' => $room, 'start' => $start, 'end' => $end];
            }

            if ($conflicts !== []) {
                throw ValidationException::withMessages(['rooms' => $conflicts]);
            }

            $createdOrders = [];
            foreach ($scheduleRows as $schedule) {
                $room = $schedule['room'];
                $start = $schedule['start'];
                $end = $schedule['end'];
                $notes = 'CAROL inspection for '.$locked->title.'. '.$locked->inspection_step;
                $block = RoomBlock::create([
                    'room_id' => $room->id,
                    'status' => 'maintenance',
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'notes' => Str::limit($notes, 255, ''),
                    'created_by' => $request->user()->id,
                ]);
                $orderId = DB::table('room_work_orders')->insertGetId([
                    'room_id' => $room->id,
                    'kind' => 'maintenance',
                    'status' => 'pending',
                    'notes' => Str::limit($notes, 500, ''),
                    'problem' => $locked->possible_cause,
                    'priority' => 'normal',
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'updated_by' => $request->user()->id,
                    'room_block_id' => $block->id,
                    'carol_maintenance_recommendation_id' => $locked->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $createdOrders[] = [
                    'id' => $orderId,
                    'room' => $room->name,
                    'label' => $room->name.' · Inspection scheduled',
                    'detail' => $start->format('M j, g:i A').' · Work order #'.$orderId,
                ];
            }

            $locked->update([
                'status' => 'applied',
                'active_key' => null,
                'work_order_ids' => collect($createdOrders)->pluck('id')->all(),
                'applied_at' => now(),
                'reviewed_by' => $request->user()->id,
            ]);

            foreach ($createdOrders as $order) {
                \App\Models\ActivityLog::create([
                    'user_id' => $request->user()->id,
                    'event' => 'carol_maintenance_applied',
                    'subject_type' => null,
                    'subject_id' => $order['id'],
                    'description' => 'CAROL inspection scheduled · '.$order['room'].' · '.$locked->title,
                ]);
            }

            return $createdOrders;
        });

        $payload = ['message' => 'Inspection work orders were scheduled. The same orders will stay open through any repair.', 'rows' => $orders, 'completed' => true];

        return $request->expectsJson() ? response()->json($payload) : back()->with('success', $payload['message']);
    }

    public function discard(Request $request, CarolMaintenanceRecommendation $recommendation)
    {
        $data = $request->validate(['signature' => ['required', 'regex:/^[a-f0-9]{64}$/']]);
        DB::transaction(function () use ($request, $recommendation, $data) {
            $draft = CarolMaintenanceRecommendation::whereKey($recommendation->id)->lockForUpdate()->firstOrFail();
            abort_unless($draft->status === 'pending' && hash_equals($draft->signature, $data['signature']), 409, 'This CAROL draft is no longer available.');
            $draft->update(['status' => 'dismissed', 'active_key' => null, 'dismissed_at' => now(), 'reviewed_by' => $request->user()->id]);
        });

        $payload = ['message' => 'CAROL discarded this recommendation.', 'rows' => [], 'completed' => true];

        return $request->expectsJson() ? response()->json($payload) : back()->with('success', $payload['message']);
    }
}
