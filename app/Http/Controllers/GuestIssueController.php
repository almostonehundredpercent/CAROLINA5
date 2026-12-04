<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\GuestIssueMessage;
use App\Models\GuestIssueThread;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GuestIssueController extends Controller
{
    public function guestMessages(Request $request, Booking $booking)
    {
        $this->requireActiveStay($booking);
        $afterId = max(0, (int) $request->query('after_id', 0));
        $thread = GuestIssueThread::where('booking_id', $booking->id)->first();
        if (! $thread) {
            return response()->json(['messages' => []])->header('Cache-Control', 'private, no-store');
        }

        $messages = $thread->messages()->where('sender_type', 'staff')->where('id', '>', $afterId)->orderBy('id')->limit(50)->get();
        $thread->messages()->whereIn('id', $messages->pluck('id'))->update(['read_by_guest_at' => now()]);

        return response()->json(['messages' => $messages->map(fn (GuestIssueMessage $message) => $this->messagePayload($message))->all()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function guestMessage(Request $request, Booking $booking)
    {
        $data = $request->validate(['message' => 'required|string|max:1500']);
        $message = DB::transaction(function () use ($booking, $data) {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $this->requireActiveStay($lockedBooking);

            $thread = GuestIssueThread::firstOrCreate(
                ['booking_id' => $lockedBooking->id],
                ['room_id' => $lockedBooking->room_id, 'status' => 'open']
            );
            if ($thread->status !== 'open') {
                $thread->status = 'open';
                $thread->closed_at = null;
            }

            $message = $thread->messages()->create([
                'sender_type' => 'guest',
                'message' => trim($data['message']),
            ]);
            $thread->last_message_at = $message->created_at ?? now();
            $thread->save();

            return $message;
        });

        $booking->loadMissing('room');
        ActivityLog::create([
            'booking_id' => $booking->id,
            'event' => 'guest_issue_message',
            'description' => 'New guest help message · '.($booking->room?->name ?? 'Room unavailable'),
        ]);

        return response()->json(['message' => $this->messagePayload($message)], 201)->header('Cache-Control', 'private, no-store');
    }

    public function adminSummary(Request $request)
    {
        $counts = GuestIssueThread::where('status', 'open')->has('messages')
            ->selectRaw('COUNT(*) AS open_count')
            ->selectRaw("COUNT(CASE WHEN EXISTS (
                SELECT 1 FROM guest_issue_messages
                WHERE guest_issue_messages.thread_id = guest_issue_threads.id
                  AND sender_type = ? AND read_by_staff_at IS NULL
            ) THEN 1 END) AS unread_count", ['guest'])
            ->first();
        $afterId = max(0, $request->integer('after_id'));
        $latest = GuestIssueMessage::with(['thread.room', 'thread.booking.user'])
            ->where('sender_type', 'guest')->where('id', '>', $afterId)->latest('id')->first();

        return response()->json([
            'unread_count' => (int) $counts->unread_count,
            'open_count' => (int) $counts->open_count,
            'latest' => $latest ? [
                'id' => $latest->id,
                'thread_id' => $latest->thread_id,
                'room' => $latest->thread?->room?->name ?? 'Room unavailable',
                'guest' => $latest->thread?->booking?->guest_name ?? $latest->thread?->booking?->user?->name ?? 'Guest',
                'message' => Str::limit($latest->message, 120),
            ] : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function adminIndex()
    {
        $threads = GuestIssueThread::with(['booking.user', 'room', 'messages.sender'])
            ->where('status', 'open')->has('messages')->orderByDesc('last_message_at')->limit(25)->get()
            ->map(function (GuestIssueThread $thread) {
                $messages = $thread->messages->sortBy('id')->values();
                $guestText = $messages->where('sender_type', 'guest')->pluck('message')->take(-12)->implode(' ');
                $unreadCount = $messages->where('sender_type', 'guest')->whereNull('read_by_staff_at')->count();

                return [
                    'id' => $thread->id,
                    'room' => $thread->room?->name ?? 'Room unavailable',
                    'guest' => $thread->booking?->guest_name ?? $thread->booking?->user?->name ?? 'Guest',
                    'reference' => $thread->booking?->reference,
                    'unread_count' => $unreadCount,
                    'suggestion' => $this->carolSuggestion($guestText),
                    'messages' => $this->messagesWithWorkOrders($messages),
                ];
            })->values();

        return response()->json(['threads' => $threads, 'unread_count' => $this->unreadCount()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function markRead(GuestIssueThread $thread)
    {
        abort_unless($thread->status === 'open', 404);
        $thread->messages()->where('sender_type', 'guest')->whereNull('read_by_staff_at')->update(['read_by_staff_at' => now()]);

        return response()->json(['unread_count' => $this->unreadCount()])->header('Cache-Control', 'private, no-store');
    }

    public function reply(Request $request, GuestIssueThread $thread)
    {
        abort_unless($thread->status === 'open', 404);
        $data = $request->validate(['message' => 'required|string|max:1500']);

        $message = DB::transaction(function () use ($request, $thread, $data) {
            $lockedThread = GuestIssueThread::whereKey($thread->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedThread->status === 'open', 404);
            $lockedThread->messages()->where('sender_type', 'guest')->whereNull('read_by_staff_at')->update(['read_by_staff_at' => now()]);
            $message = $lockedThread->messages()->create([
                'sender_type' => 'staff',
                'sender_id' => $request->user()->id,
                'message' => trim($data['message']),
            ]);
            $lockedThread->last_message_at = $message->created_at ?? now();
            $lockedThread->save();

            return $message;
        });

        ActivityLog::create([
            'booking_id' => $thread->booking_id,
            'user_id' => $request->user()->id,
            'event' => 'guest_issue_reply',
            'description' => 'Staff replied to a guest help chat · '.($thread->room?->name ?? 'Room unavailable'),
        ]);

        return response()->json(['message' => $this->messagePayload($message), 'unread_count' => $this->unreadCount()], 201)
            ->header('Cache-Control', 'private, no-store');
    }

    public function createWorkOrder(Request $request, GuestIssueThread $thread)
    {
        $data = $request->validate([
            'message_id' => 'required|integer|min:1',
            'priority' => 'required|in:low,normal,high,urgent',
        ]);

        $result = DB::transaction(function () use ($request, $thread, $data) {
            $lockedThread = GuestIssueThread::whereKey($thread->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedThread->status === 'open', 409, 'This guest chat is closed. Reopen it before creating a work order.');
            $message = GuestIssueMessage::whereKey($data['message_id'])
                ->where('thread_id', $lockedThread->id)->where('sender_type', 'guest')->firstOrFail();

            $existing = DB::table('room_work_orders')->where('guest_issue_message_id', $message->id)->first();
            if ($existing) {
                return ['id' => (int) $existing->id, 'room' => $lockedThread->room?->name ?? 'Room', 'created' => false];
            }

            $room = Room::whereKey($lockedThread->room_id)->where('is_active', true)->lockForUpdate()->firstOrFail();
            $booking = Booking::whereKey($lockedThread->booking_id)->firstOrFail();
            $suggestion = $this->carolSuggestion($message->message);
            $notes = Str::limit('Guest chat · '.$booking->reference.'. CAROL inspection suggestion (unverified): '.$suggestion, 500, '');
            $orderId = DB::table('room_work_orders')->insertGetId([
                'room_id' => $room->id,
                'kind' => 'repair',
                'status' => 'pending',
                'notes' => $notes,
                'problem' => trim($message->message),
                'priority' => $data['priority'],
                'updated_by' => $request->user()->id,
                'guest_issue_message_id' => $message->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            ActivityLog::create([
                'booking_id' => $booking->id,
                'user_id' => $request->user()->id,
                'event' => 'guest_issue_work_order_created',
                'subject_type' => null,
                'subject_id' => $orderId,
                'description' => 'Repair work order created from a guest report · '.$room->name,
            ]);

            return ['id' => (int) $orderId, 'room' => $room->name, 'created' => true];
        });

        $operationUrl = route('admin.room-operations').'#work-table-all';
        $payload = [
            'message' => $result['created'] ? 'A pending repair work order was added. The guest’s room remains open and no room block or fund deduction was made.' : 'This guest report already has a work order.',
            'work_order_id' => $result['id'],
            'room' => $result['room'],
            'created' => $result['created'],
            'operation_url' => $operationUrl,
        ];

        return $request->expectsJson()
            ? response()->json($payload, $result['created'] ? 201 : 200)
            : back()->with('success', $payload['message']);
    }

    public function close(GuestIssueThread $thread)
    {
        if ($thread->status !== 'closed') {
            $thread->status = 'closed';
            $thread->closed_at = now();
            $thread->save();
            $thread->messages()->where('sender_type', 'guest')->whereNull('read_by_staff_at')->update(['read_by_staff_at' => now()]);
            ActivityLog::create([
                'booking_id' => $thread->booking_id,
                'user_id' => request()->user()->id,
                'event' => 'guest_issue_chat_closed',
                'description' => 'Guest help chat closed · '.($thread->room?->name ?? 'Room unavailable'),
            ]);
        }

        return response()->json(['open_count' => GuestIssueThread::where('status', 'open')->has('messages')->count(), 'unread_count' => $this->unreadCount()])
            ->header('Cache-Control', 'private, no-store');
    }

    private function unreadCount(): int
    {
        return GuestIssueThread::where('status', 'open')->whereHas('messages', fn ($query) => $query->where('sender_type', 'guest')->whereNull('read_by_staff_at'))->count();
    }

    private function messagesWithWorkOrders($messages): array
    {
        $orderIds = DB::table('room_work_orders')->whereIn('guest_issue_message_id', $messages->pluck('id'))
            ->pluck('id', 'guest_issue_message_id');

        return $messages->map(function (GuestIssueMessage $message) use ($orderIds) {
            return $this->messagePayload($message) + [
                'work_order_id' => $orderIds->get($message->id) ? (int) $orderIds->get($message->id) : null,
            ];
        })->all();
    }

    private function requireActiveStay(Booking $booking): void
    {
        abort_unless($booking->checked_in_at !== null && $booking->checked_out_at === null, 403, 'Guest help chat is available only during an active checked-in stay.');
    }

    private function messagePayload(GuestIssueMessage $message): array
    {
        return [
            'id' => $message->id,
            'sender_type' => $message->sender_type,
            'sender' => $message->sender?->name ?? ($message->sender_type === 'guest' ? 'You' : 'Staff'),
            'message' => $message->message,
            'created_at' => $message->created_at?->format('M j · g:i A'),
        ];
    }

    private function carolSuggestion(string $text): string
    {
        $text = mb_strtolower($text);
        $steps = [];
        if (preg_match('/\b(aircon|air\s*con|air conditioner|a\/c|\bac\b|cooling)\b/u', $text)) {
            $steps[] = 'Check the air conditioner’s power, controls, filter, and airflow, then record what is faulty.';
        }
        if (preg_match('/\b(cockroach(?:es)?|roach(?:es)?|bed[-\s]?bugs?|ants?|termites?|mosquito(?:es|s)?|rodents?|rats?|mice|mouse|fleas?|ticks?|spiders?|flies|fly|pests?|infestations?|insects?)\b/u', $text)) {
            $steps[] = 'Inspect the reported area and likely entry points for pest activity; record evidence before arranging pest control.';
        }
        if (preg_match('/\b(leak|leaking|drip|dripping|water|damp|wet|pipe|sink|faucet|tap|toilet|shower|drain)\b/u', $text)) {
            $steps[] = 'Inspect nearby water connections and surfaces for moisture, then record the confirmed source.';
        }
        if (preg_match('/\b(breaker|outlet|socket|switch|wiring|electrical|power trip|sparks)\b/u', $text)) {
            $steps[] = 'Inspect the reported electrical fixture and record the findings before restoring room use.';
        }

        return $steps ? implode(' ', $steps) : 'Review the guest’s report, inspect the room, and record the confirmed cause and repair.';
    }
}
