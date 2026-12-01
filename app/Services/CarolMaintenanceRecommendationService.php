<?php

namespace App\Services;

use App\Models\CarolMaintenanceRecommendation;
use App\Support\PropertyTime;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CarolMaintenanceRecommendationService
{
    public function __construct(private readonly MaintenanceIssueClassifier $classifier)
    {
    }

    public function refreshDrafts(): void
    {
        $orders = DB::table('room_work_orders')
            ->join('rooms', 'rooms.id', '=', 'room_work_orders.room_id')
            ->where('rooms.is_active', true)
            ->whereIn('room_work_orders.kind', ['maintenance', 'repair'])
            ->whereNull('room_work_orders.carol_maintenance_recommendation_id')
            ->where(function ($query) {
                $since = now()->subDays(30);
                $query->where('room_work_orders.created_at', '>=', $since)
                    ->orWhere('room_work_orders.completed_at', '>=', $since);
            })
            ->orderBy('room_work_orders.created_at')
            ->get([
                'room_work_orders.id', 'room_work_orders.room_id', 'room_work_orders.problem',
                'room_work_orders.notes', 'room_work_orders.verified_cause', 'room_work_orders.repair_performed',
                'room_work_orders.created_at', 'room_work_orders.completed_at', 'rooms.name AS room_name',
            ]);

        $groups = collect();
        foreach ($orders as $order) {
            $text = collect([
                'Reported problem' => $order->problem,
                'Work-order notes' => $order->notes,
                'Confirmed cause' => $order->verified_cause,
                'Repair performed' => $order->repair_performed,
            ])->filter(fn ($value) => is_string($value) && trim($value) !== '')
                ->map(fn ($value, $label) => $label.': '.trim($value))
                ->implode(' · ');
            $issue = $this->classifier->classify($text);
            if ($issue === null) {
                continue;
            }

            $groups->push(['order' => $order, 'issue' => $issue, 'text' => $text]);
        }

        foreach ($groups->groupBy(fn (array $match) => $match['issue']['key']) as $issueKey => $matches) {
            $rooms = $matches->pluck('order.room_id')->unique()->values();
            $sameRoomRepeat = $rooms->count() === 1 && $matches->count() >= 3;
            if ($rooms->count() < 2 && ! $sameRoomRepeat) {
                continue;
            }

            $first = $matches->first();
            $issue = $first['issue'];
            $affectedRooms = $matches->map(fn (array $match) => $match['order'])
                ->groupBy('room_id')->map(fn (Collection $roomOrders, $roomId) => [
                    'id' => (int) $roomId,
                    'name' => $roomOrders->first()->room_name,
                    'work_order_ids' => $roomOrders->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                ])->values()->all();
            $evidence = $matches->take(8)->map(fn (array $match) => [
                'work_order_id' => (int) $match['order']->id,
                'room_id' => (int) $match['order']->room_id,
                'room' => $match['order']->room_name,
                'date' => PropertyTime::wallClock(\Carbon\Carbon::parse(
                    $match['order']->completed_at ?: $match['order']->created_at,
                    'UTC'
                ))->format('M j'),
                'note' => Str::limit($match['text'], 165),
            ])->values()->all();
            $ids = $matches->pluck('order.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $signatureParts = $matches->map(fn (array $match) => $match['order']->id.':'.hash('sha256', $match['text']))->sort()->implode('|');
            $signature = hash('sha256', $issueKey.':'.$signatureParts);
            $roomNames = collect($affectedRooms)->pluck('name')->implode(' & ');
            $title = $rooms->count() > 1
                ? $issue['title'].' found in '.$roomNames
                : 'Repeated '.$issue['label'].' reports · '.$roomNames;
            $confidence = $rooms->count() > 1 ? 'Medium' : 'Low';
            $evidenceSummary = count($ids).' matching maintenance/repair records found across '.count($affectedRooms)
                .' room'.(count($affectedRooms) === 1 ? '' : 's').' in the last 30 days.';

            if (CarolMaintenanceRecommendation::where('signature', $signature)->exists()) {
                continue;
            }

            $draft = CarolMaintenanceRecommendation::where('active_key', $issueKey)->where('status', 'pending')->first();
            $values = [
                'active_key' => $issueKey,
                'signature' => $signature,
                'status' => 'pending',
                'title' => $title,
                'possible_cause' => $issue['cause'],
                'confidence' => $confidence,
                'inspection_step' => $issue['inspection'],
                'evidence' => ['summary' => $evidenceSummary, 'items' => $evidence],
                'affected_rooms' => $affectedRooms,
                'source_work_order_ids' => $ids,
            ];

            if ($draft) {
                $draft->update($values);
            } else {
                CarolMaintenanceRecommendation::create(['issue_key' => $issueKey] + $values);
            }
        }
    }

    public function dashboardCards(): Collection
    {
        $this->refreshDrafts();

        $pending = CarolMaintenanceRecommendation::where('status', 'pending')->orderBy('created_at')->get()
            ->map(fn (CarolMaintenanceRecommendation $draft) => [
                'kind' => 'carol_maintenance',
                'recommendation_id' => $draft->id,
                'signature' => $draft->signature,
                'title' => $draft->title,
                'evidence' => $draft->evidence['summary'] ?? 'Related notes found in recent maintenance records.',
                'possible_cause' => $draft->possible_cause,
                'confidence' => $draft->confidence,
                'inspection_step' => $draft->inspection_step,
                'evidence_items' => $draft->evidence['items'] ?? [],
                'affected_rooms' => $draft->affected_rooms ?? [],
            ]);

        $active = CarolMaintenanceRecommendation::where('status', 'applied')->orderByDesc('applied_at')->limit(10)->get()
            ->map(function (CarolMaintenanceRecommendation $draft) {
                $ids = $draft->work_order_ids ?? [];
                $orders = DB::table('room_work_orders')->join('rooms', 'rooms.id', '=', 'room_work_orders.room_id')
                    ->whereIn('room_work_orders.id', $ids)->whereIn('room_work_orders.status', ['pending', 'in_progress'])
                    ->orderBy('room_work_orders.room_id')->get(['room_work_orders.id', 'room_work_orders.room_id', 'room_work_orders.kind', 'room_work_orders.status', 'rooms.name AS room_name']);
                if ($orders->isEmpty()) {
                    return null;
                }

                return [
                    'kind' => 'carol_maintenance_active',
                    'recommendation_id' => $draft->id,
                    'title' => 'Inspection open · '.collect($draft->affected_rooms)->pluck('name')->implode(' & '),
                    'evidence' => 'Keep these work orders open through repair.',
                    'possible_cause' => $draft->possible_cause,
                    'confidence' => $draft->confidence,
                    'inspection_step' => $draft->inspection_step,
                    'work_orders' => $orders->map(fn ($order) => [
                        'id' => (int) $order->id,
                        'room_id' => (int) $order->room_id,
                        'room' => $order->room_name,
                        'kind' => ucfirst($order->kind),
                        'status' => match ($order->status) { 'in_progress' => 'In progress', default => 'Pending' },
                    ])->all(),
                ];
            })->filter()->values();

        return $pending->concat($active);
    }
}
