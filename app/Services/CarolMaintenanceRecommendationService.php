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

        $this->refreshRepairCostDrafts();
    }

    private function refreshRepairCostDrafts(): void
    {
        $orders = DB::table('room_work_orders')
            ->join('rooms', 'rooms.id', '=', 'room_work_orders.room_id')
            ->where('rooms.is_active', true)
            ->whereIn('room_work_orders.kind', ['maintenance', 'repair'])
            ->where('room_work_orders.status', 'complete')
            ->whereNotNull('room_work_orders.completed_at')
            ->whereBetween('room_work_orders.completed_at', [now()->subYear(), now()])
            ->orderBy('room_work_orders.completed_at')
            ->get([
                'room_work_orders.id', 'room_work_orders.room_id', 'room_work_orders.problem',
                'room_work_orders.notes', 'room_work_orders.verified_cause', 'room_work_orders.repair_performed',
                'room_work_orders.actual_cost', 'room_work_orders.repair_cost', 'room_work_orders.completed_at',
                'rooms.name AS room_name',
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

            $order->recorded_cost = $order->actual_cost ?? $order->repair_cost;
            $groups->push(['order' => $order, 'issue' => $issue, 'text' => $text]);
        }

        $activeKeys = [];
        foreach ($groups->groupBy(fn (array $match) => $match['order']->room_id.'|'.$match['issue']['key']) as $matches) {
            $costed = $matches->filter(fn (array $match) => $match['order']->recorded_cost !== null);
            if ($matches->count() < 3 || $costed->count() < 2) {
                continue;
            }

            $first = $matches->first();
            $roomId = (int) $first['order']->room_id;
            $roomName = $first['order']->room_name;
            $issue = $first['issue'];
            $activeKey = 'cost_review:'.$issue['key'].':'.$roomId;
            $activeKeys[] = $activeKey;
            $ids = $matches->pluck('order.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $costTotal = $costed->sum(fn (array $match) => (float) $match['order']->recorded_cost);
            $signatureParts = $matches->map(fn (array $match) => $match['order']->id.':'
                .hash('sha256', $match['text'].'|'.($match['order']->recorded_cost ?? 'unrecorded')))->sort()->implode('|');
            $signature = hash('sha256', $activeKey.':'.$signatureParts);
            $costSummary = '₱'.number_format($costTotal, 2).' recorded across '.$costed->count().' of '.$matches->count()
                .' completed '.$issue['label'].' records in the last 12 months.';
            $evidenceItems = $matches->sortByDesc(fn (array $match) => $match['order']->completed_at)
                ->take(4)->map(fn (array $match) => [
                    'work_order_id' => (int) $match['order']->id,
                    'room_id' => $roomId,
                    'room' => $roomName,
                    'date' => PropertyTime::wallClock(\Carbon\Carbon::parse($match['order']->completed_at, 'UTC'))->format('M j, Y'),
                    'cost' => $match['order']->recorded_cost === null ? null : number_format((float) $match['order']->recorded_cost, 2),
                    'note' => Str::limit(collect([$match['order']->verified_cause, $match['order']->repair_performed, $match['order']->problem, $match['order']->notes])
                        ->filter(fn ($value) => is_string($value) && trim($value) !== '')
                        ->map(fn ($value) => trim($value))->implode(' · '), 165),
                ])->values()->all();
            $existing = CarolMaintenanceRecommendation::where('recommendation_type', 'repair_cost_review')
                ->where('active_key', $activeKey)->where('status', 'pending')->first();
            if ($existing && hash_equals($existing->signature, $signature)) {
                continue;
            }
            $signatureOwner = CarolMaintenanceRecommendation::where('signature', $signature)->first();
            if ($signatureOwner && (! $existing || $signatureOwner->id !== $existing->id)) {
                continue;
            }

            $values = [
                'recommendation_type' => 'repair_cost_review',
                'active_key' => $activeKey,
                'signature' => $signature,
                'status' => 'pending',
                'title' => 'Review repeat repair costs · '.$roomName,
                'possible_cause' => $issue['cause'],
                'confidence' => 'Low',
                'inspection_step' => 'Confirm these '.$issue['label'].' records refer to the same equipment, fixture, or service issue. Request a vendor quote for a lasting fix before approving another repeat repair.',
                'evidence' => [
                    'summary' => $costSummary,
                    'items' => $evidenceItems,
                    'repair_count' => $matches->count(),
                    'costed_count' => $costed->count(),
                    'recorded_total' => number_format($costTotal, 2),
                    'issue_label' => $issue['label'],
                ],
                'affected_rooms' => [['id' => $roomId, 'name' => $roomName]],
                'source_work_order_ids' => $ids,
            ];

            if ($existing) {
                $existing->update($values);
            } else {
                CarolMaintenanceRecommendation::create(['issue_key' => $issue['key']] + $values);
            }
        }

        CarolMaintenanceRecommendation::where('recommendation_type', 'repair_cost_review')
            ->where('status', 'pending')
            ->whereNotIn('active_key', $activeKeys)
            ->get()->each(fn (CarolMaintenanceRecommendation $draft) => $draft->update([
                'status' => 'dismissed', 'active_key' => null, 'dismissed_at' => now(),
            ]));
    }

    public function dashboardCards(): Collection
    {
        $this->refreshDrafts();

        $pending = CarolMaintenanceRecommendation::where('status', 'pending')->where('recommendation_type', 'maintenance')->orderBy('created_at')->get()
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

        $costReviews = CarolMaintenanceRecommendation::where('status', 'pending')->where('recommendation_type', 'repair_cost_review')
            ->orderBy('created_at')->get()->map(fn (CarolMaintenanceRecommendation $draft) => [
                'kind' => 'carol_repair_cost_review',
                'recommendation_id' => $draft->id,
                'signature' => $draft->signature,
                'title' => $draft->title,
                'evidence' => $draft->evidence['summary'] ?? 'Repeat repair costs were found in completed work orders.',
                'possible_cause' => $draft->possible_cause,
                'confidence' => $draft->confidence,
                'inspection_step' => $draft->inspection_step,
                'evidence_items' => $draft->evidence['items'] ?? [],
                'recorded_total' => $draft->evidence['recorded_total'] ?? '0.00',
                'repair_count' => $draft->evidence['repair_count'] ?? count($draft->source_work_order_ids ?? []),
                'costed_count' => $draft->evidence['costed_count'] ?? 0,
                'issue_label' => $draft->evidence['issue_label'] ?? $draft->issue_key,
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

                $isQuoteFollowup = $draft->recommendation_type === 'repair_cost_review';

                return [
                    'kind' => $isQuoteFollowup ? 'carol_quote_followup_active' : 'carol_maintenance_active',
                    'recommendation_id' => $draft->id,
                    'title' => ($isQuoteFollowup ? 'Quote follow-up open · ' : 'Inspection open · ')
                        .collect($draft->affected_rooms)->pluck('name')->implode(' & '),
                    'evidence' => $isQuoteFollowup
                        ? 'Keep this work order open while gathering a vendor quote. Closing it does not record a purchase.'
                        : 'Keep these work orders open through repair.',
                    'possible_cause' => $draft->possible_cause,
                    'confidence' => $draft->confidence,
                    'inspection_step' => $draft->inspection_step,
                    'work_orders' => $orders->map(fn ($order) => [
                        'id' => (int) $order->id,
                        'room_id' => (int) $order->room_id,
                        'room' => $order->room_name,
                        'kind' => $order->kind === 'quote_review' ? 'Quote follow-up' : ucfirst($order->kind),
                        'status' => match ($order->status) { 'in_progress' => 'In progress', default => 'Pending' },
                    ])->all(),
                ];
            })->filter()->values();

        return $pending->concat($costReviews)->concat($active);
    }
}
