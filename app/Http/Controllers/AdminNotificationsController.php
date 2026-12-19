<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\AdminPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminNotificationsController extends Controller
{
    private const STOCK_EVENTS = ['inventory_damage','inventory_adjusted','inventory_low_stock','damage_decision','replacement_needed','replacement_fulfilled'];

    private const WORK_EVENTS = [
        'work_order_created', 'work_order_updated', 'work_order_rescheduled', 'repair_work_order_completed',
        'work_order_auto_started', 'work_order_auto_completed', 'work_order_awaiting_closeout',
        'work_order_missed', 'work_order_stock_blocked', 'work_order_due', 'work_order_overdue',
        'work_order_started', 'work_order_completed', 'work_order_archived', 'guest_issue_work_order_created',
        'carol_maintenance_applied', 'carol_quote_review_applied',
    ];

    private static function describe(\Illuminate\Database\Eloquent\Collection $logs, User $staff): void
    {
        $bookings = AdminPermissions::allows($staff, 'bookings');
        if ($bookings) {
            $logs->load(['booking:id,reference,room_id', 'booking.room:id,name']);
        }
        $operations = AdminPermissions::allows($staff, 'room_operations');
        $ids = $logs->whereIn('event', self::WORK_EVENTS)->pluck('subject_id')->filter();
        $orders = !$operations || $ids->isEmpty() ? collect() : DB::table('room_work_orders as w')
            ->join('rooms as r', 'r.id', '=', 'w.room_id')->whereIn('w.id', $ids)
            ->get(['w.id', 'w.room_id', 'w.kind', 'w.status', 'w.archived_at', 'r.name as room'])->keyBy('id');

        foreach ($logs as $log) {
            if (!$bookings) $log->setRelation('booking', null);
            $log->title = \Illuminate\Support\Str::headline($log->event);
            $log->roomName = $log->booking?->room?->name;
            $log->queueUrl = null;
            if (in_array($log->event,self::STOCK_EVENTS,true)) {
                $log->title = ucfirst(str_replace('_',' ',$log->event)).' · '.$log->description;
                $log->queueUrl = $log->subject_type === 'damage_report'
                    ? route('admin.room-operations.damage',['report'=>$log->subject_id])
                    : route('admin.inventory',['valuation'=>$log->subject_id]).'#valuation';
                continue;
            }
            if (!$operations) continue;
            if ($log->event === 'room_inspection_flagged') {
                $log->roomName = $log->description;
                $log->queueUrl = route('admin.room-operations', ['view'=>'checklists', 'room_id'=>$log->subject_id]);
                continue;
            }
            if (!in_array($log->event, self::WORK_EVENTS, true)) continue;
            $order = $orders->get($log->subject_id);
            $log->queueUrl = route('admin.room-operations', $order ? [
                'queue_room' => $order->room_id, 'status' => $order->archived_at ? 'archived' : $order->status,
            ] : []).'#work-queue-title';
            if ($order) {
                $log->roomName = $order->room;
                $log->title = ucfirst($order->kind).' #'.$order->id.' · '.match ($log->event) {
                    'work_order_due' => 'Due to start',
                    'work_order_overdue' => 'Overdue',
                    'guest_issue_work_order_created', 'carol_maintenance_applied', 'carol_quote_review_applied' => 'Created',
                    default => \Illuminate\Support\Str::headline(preg_replace('/^(repair_)?work_order_/', '', $log->event)),
                };
            }
        }
    }

    private static function feed(User $staff): Builder
    {
        $bookings = AdminPermissions::allows($staff, 'bookings');
        $work = AdminPermissions::allows($staff, 'room_operations');

        return ActivityLog::query()->where(function (Builder $query) use ($bookings, $work, $staff) {
            $query->whereRaw('1 = 0');
            if (AdminPermissions::allows($staff,'inventory')) $query->orWhereIn('event',self::STOCK_EVENTS);
            if ($bookings) {
                $query->orWhereNotNull('booking_id');
            }
            if ($work) {
                $query->orWhereIn('event', [...self::WORK_EVENTS, 'room_inspection_flagged']);
            }
        });
    }

    private static function unread(User $staff): Builder
    {
        return self::feed($staff)->whereNotExists(function ($query) use ($staff) {
            $query->selectRaw('1')->from('admin_notification_reads')
                ->whereColumn('activity_log_id', 'activity_logs.id')->where('user_id', $staff->id);
        });
    }

    public static function unreadCount(User $staff): int
    {
        return self::unread($staff)->latest('id')->limit(100)->get(['id'])->count();
    }

    public static function latestId(User $staff): int
    {
        return (int) self::feed($staff)->max('id');
    }

    public function recent(Request $request)
    {
        $input = $request->validate(['after' => 'required|integer|min:0']);
        $staff = $request->user();
        $events = self::unread($staff)->where('activity_logs.id', '>', $input['after'])
            ->orderBy('activity_logs.id')->limit(20)->get(['id', 'event', 'booking_id', 'created_at', 'subject_id', 'subject_type', 'description']);
        self::describe($events, $staff);

        return response()->json([
            'events' => $events->map(fn (ActivityLog $log) => [
                'id' => $log->id, 'title' => $log->title,
                'url'=>$log->queueUrl,
                'reference' => $log->booking?->reference,
                'room' => $log->roomName,
                'time' => $log->created_at?->copy()->setTimezone('Asia/Manila')->format('M j, g:i A'),
            ]),
            'unread' => self::unreadCount($staff),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request)
    {
        $staff = $request->user();
        $logs = self::feed($staff)->latest('id')->limit(8)->get(['id', 'event', 'booking_id', 'created_at', 'subject_id', 'subject_type', 'description']);
        self::describe($logs, $staff);
        $unread = self::unread($staff)->whereIn('activity_logs.id', $logs->pluck('id'))->pluck('activity_logs.id')->flip();

        return response()->json([
            'items' => $logs->map(fn (ActivityLog $log) => [
                'label' => $log->roomName ? $log->roomName.' · '.$log->title : $log->title,
                'time' => $log->created_at?->diffForHumans(),
                'unread' => $unread->has($log->id),
                'url' => $log->queueUrl ?? route('admin.notifications').'#notification-'.$log->id,
            ]),
            'unread' => self::unreadCount($staff),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request)
    {
        $staff = $request->user();
        $logs = self::feed($staff)->latest('id')->paginate(25);
        self::describe($logs->getCollection(), $staff);
        $read = DB::table('admin_notification_reads')->where('user_id', $staff->id)
            ->whereIn('activity_log_id', $logs->pluck('id'))->pluck('activity_log_id')->flip();

        return view('admin.notifications', ['logs' => $logs, 'read' => $read, 'unreadNotifications' => self::unreadCount($staff)]);
    }

    public function markRead(Request $request, int $notification)
    {
        $staff = $request->user();
        $log = self::feed($staff)->findOrFail($notification);
        DB::table('admin_notification_reads')->insertOrIgnore([
            'user_id' => $staff->id, 'activity_log_id' => $log->id,
        ]);

        return back();
    }

    public function markAllRead(Request $request)
    {
        $staff = $request->user();
        DB::table('admin_notification_reads')->insertOrIgnoreUsing(
            ['user_id', 'activity_log_id'],
            self::unread($staff)->selectRaw('? as user_id, activity_logs.id', [$staff->id])->toBase(),
        );

        return $request->expectsJson() ? response()->json(['unread' => 0]) : redirect()->route('admin.notifications');
    }
}
