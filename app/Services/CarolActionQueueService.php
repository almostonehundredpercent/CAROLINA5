<?php

namespace App\Services;

use App\Models\CarolActionReview;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CarolActionQueueService
{
    public function build(Collection $arrivalRisks): array
    {
        $actions = $this->candidateActions($arrivalRisks);
        $reviewed = $actions->isEmpty()
            ? []
            : CarolActionReview::whereIn('action_key', $actions->pluck('key'))->pluck('decision', 'action_key')->all();

        $todayStart = now('Asia/Manila')->startOfDay()->utc();

        return [
            'items' => $actions
                ->reject(fn (array $action) => isset($reviewed[$action['key']]))
                ->sort(fn (array $a, array $b) => ($b['priority'] <=> $a['priority']) ?: ($a['sort_at'] <=> $b['sort_at']))
                ->take(3)
                ->values(),
            'recent' => CarolActionReview::with('user')
                ->where('acted_at', '>=', now()->subDays(7))
                ->orderByDesc('acted_at')
                ->take(5)
                ->get(),
            'reviewed_today' => CarolActionReview::where('acted_at', '>=', $todayStart)->count(),
        ];
    }

    public function findCurrentAction(string $key, Collection $arrivalRisks): ?array
    {
        return $this->candidateActions($arrivalRisks)->firstWhere('key', $key);
    }

    private function candidateActions(Collection $arrivalRisks): Collection
    {
        return $this->arrivalActions($arrivalRisks)
            ->concat($this->waitingGuestIssues())
            ->concat($this->urgentRoomWork())
            ->values();
    }

    private function arrivalActions(Collection $alerts): Collection
    {
        $now = now('Asia/Manila');

        return $alerts->map(function (array $alert) use ($now): array {
            $arrivalAt = $alert['arrival_at'];
            $readyAt = $alert['ready_at'];
            $minutesUntil = (int) floor(($arrivalAt->getTimestamp() - $now->getTimestamp()) / 60);
            $priority = $minutesUntil <= 0 ? 94 : ($minutesUntil <= 60 ? 89 : ($minutesUntil <= 180 ? 82 : 74));
            $priority += $readyAt === null ? 6 : (($alert['delay_minutes'] ?? 0) >= 60 ? 4 : 0);
            $blockers = array_values($alert['blockers'] ?? []);
            $key = hash('sha256', implode('|', [
                'arrival-risk',
                (string) $alert['booking_id'],
                $arrivalAt->toIso8601String(),
                $readyAt?->toIso8601String() ?? 'unconfirmed',
                implode(';', $blockers),
            ]));

            return [
                'key' => $key,
                'source' => 'arrival_risk',
                'priority' => min(99, $priority),
                'priority_label' => $priority >= 90 ? 'Act now' : ($priority >= 80 ? 'Soon' : 'Review'),
                'title' => 'Room may miss check-in · '.$alert['room'],
                'evidence' => implode(' ', $blockers),
                'recommendation' => 'Confirm who is preparing the room, update its ready time, or check backup rooms.',
                'link_label' => 'Review arrival',
                'url' => route('admin.arrivals'),
                'booking_id' => (int) $alert['booking_id'],
                'booking_reference' => $alert['reference'] ?? 'Arrival',
                'booking_url' => route('admin.bookings.show', ['booking' => $alert['booking_id'], 'from' => 'today']),
                'sort_at' => $arrivalAt->getTimestamp(),
                'when' => $arrivalAt->setTimezone('Asia/Manila')->format('M j · g:i A'),
            ];
        });
    }

    private function waitingGuestIssues(): Collection
    {
        $latestMessages = DB::table('guest_issue_messages')
            ->selectRaw('thread_id, MAX(id) as latest_message_id')
            ->groupBy('thread_id');

        return DB::table('guest_issue_threads as threads')
            ->joinSub($latestMessages, 'latest_guest_message', fn ($join) => $join->on('latest_guest_message.thread_id', '=', 'threads.id'))
            ->join('guest_issue_messages as message', 'message.id', '=', 'latest_guest_message.latest_message_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'threads.room_id')
            ->where('threads.status', 'open')
            ->where('message.sender_type', 'guest')
            ->orderBy('message.created_at')
            ->limit(10)
            ->get([
                'threads.id as thread_id',
                'rooms.name as room_name',
                'message.id as message_id',
                'message.message as message_body',
                'message.created_at as message_created_at',
            ])
            ->map(function (object $row): array {
                $createdAt = Carbon::parse($row->message_created_at, 'UTC');
                $ageMinutes = max(0, (int) floor((now('UTC')->getTimestamp() - $createdAt->getTimestamp()) / 60));
                $priority = $ageMinutes >= 240 ? 99 : ($ageMinutes >= 60 ? 94 : ($ageMinutes >= 15 ? 87 : 78));
                $room = $row->room_name ?: 'Room not listed';
                $body = preg_replace('/\s+/u', ' ', trim((string) $row->message_body)) ?: 'Guest sent a new message.';
                $key = hash('sha256', 'guest-issue|'.$row->thread_id.'|'.$row->message_id);

                return [
                    'key' => $key,
                    'source' => 'guest_issue',
                    'priority' => $priority,
                    'priority_label' => $ageMinutes >= 60 ? 'Waiting' : 'New',
                    'title' => 'Guest message waiting for a reply · '.$room,
                    'evidence' => 'Guest message: “'.Str::limit($body, 130).'”',
                    'recommendation' => 'Reply to the guest, then decide whether room operations needs a work order.',
                    'link_label' => 'Open guest chats',
                    'url' => null,
                    'sort_at' => $createdAt->getTimestamp(),
                    'when' => $createdAt->setTimezone('Asia/Manila')->format('M j · g:i A'),
                ];
            });
    }

    private function urgentRoomWork(): Collection
    {
        $now = now('UTC');

        return DB::table('room_work_orders')
            ->join('rooms', 'rooms.id', '=', 'room_work_orders.room_id')
            ->whereNull('room_work_orders.completed_at')
            ->whereNull('room_work_orders.archived_at')
            ->whereIn('room_work_orders.status', ['pending', 'in_progress'])
            ->where(function ($query) use ($now) {
                $query->where('room_work_orders.priority', 'urgent')
                    ->orWhere(fn ($overdue) => $overdue->where('room_work_orders.status', 'pending')
                        ->whereNotNull('room_work_orders.starts_at')
                        ->where('room_work_orders.starts_at', '<', $now))
                    ->orWhere(fn ($overdue) => $overdue->where('room_work_orders.status', 'in_progress')
                        ->whereNotNull('room_work_orders.ends_at')
                        ->where('room_work_orders.ends_at', '<', $now));
            })
            ->orderByRaw("CASE WHEN room_work_orders.priority = 'urgent' THEN 0 ELSE 1 END")
            ->orderBy('room_work_orders.ends_at')
            ->limit(10)
            ->get([
                'room_work_orders.id',
                'room_work_orders.room_id',
                'room_work_orders.kind',
                'room_work_orders.status',
                'room_work_orders.priority',
                'room_work_orders.problem',
                'room_work_orders.notes',
                'room_work_orders.starts_at',
                'room_work_orders.ends_at',
                'room_work_orders.updated_at',
                'rooms.name as room_name',
            ])
            ->map(function (object $row) use ($now): array {
                $isUrgent = strtolower((string) $row->priority) === 'urgent';
                $isOverdue = $row->status === 'in_progress'
                    ? ($row->ends_at && Carbon::parse($row->ends_at, 'UTC')->lt($now))
                    : ($row->starts_at && Carbon::parse($row->starts_at, 'UTC')->lt($now));
                $priority = $isUrgent ? 100 : ($isOverdue ? 96 : 90);
                $kind = ucfirst((string) $row->kind);
                $room = $row->room_name ?: 'Room '.$row->room_id;
                $problem = trim((string) ($row->problem ?: $row->notes));
                $evidence = $problem !== '' ? Str::limit($problem, 130) : $kind.' work is '.$row->status.'.';
                $updatedAt = $row->updated_at ? Carbon::parse($row->updated_at, 'UTC')->toIso8601String() : '';
                $key = hash('sha256', implode('|', ['room-work', $row->id, $row->status, $row->priority, $updatedAt]));
                $time = $row->ends_at ?: $row->starts_at;
                $sortAt = $time ? Carbon::parse($time, 'UTC')->getTimestamp() : $now->getTimestamp();
                $startsAt = $row->starts_at ? Carbon::parse($row->starts_at, 'UTC') : null;
                $endsAt = $row->ends_at ? Carbon::parse($row->ends_at, 'UTC') : null;

                return [
                    'key' => $key,
                    'source' => 'room_work',
                    'priority' => $priority,
                    'priority_label' => $isUrgent ? 'Urgent' : 'Overdue',
                    'title' => ($isUrgent ? 'Urgent ' : 'Overdue ').strtolower($kind).' · '.$room,
                    'evidence' => $evidence,
                    'recommendation' => 'Review the work order and update its schedule, status, or completion.',
                    'link_label' => 'Open work orders',
                    'url' => route('admin.room-operations').'#work-table-all',
                    'work_order_id' => (int) $row->id,
                    'room_name' => $room,
                    'kind' => (string) $row->kind,
                    'status' => (string) $row->status,
                    'priority' => (string) $row->priority,
                    'problem' => $problem !== '' ? $problem : $kind.' work',
                    'starts_at' => $startsAt?->format('Y-m-d\\TH:i') ?? '',
                    'ends_at' => $endsAt?->format('Y-m-d\\TH:i') ?? '',
                    'update_url' => route('admin.room-operations.update', $row->id),
                    'reschedule_url' => route('admin.room-operations.reschedule', $row->id),
                    'closeout_url' => route('admin.room-operations.closeout', $row->id),
                    'schedule_label' => $startsAt && $endsAt
                        ? $startsAt->format('M j, Y · g:i A')
                            .' – '.$endsAt->format('g:i A')
                        : 'No work time scheduled',
                    'sort_at' => $sortAt,
                    'when' => $time ? Carbon::parse($time, 'UTC')->setTimezone('Asia/Manila')->format('M j · g:i A') : 'No time set',
                ];
            });
    }
}
