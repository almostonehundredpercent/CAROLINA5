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
    private static function feed(User $staff): Builder
    {
        $bookings = AdminPermissions::allows($staff, 'bookings');
        $work = AdminPermissions::allows($staff, 'room_operations');

        return ActivityLog::query()->where(function (Builder $query) use ($bookings, $work) {
            $query->whereRaw('1 = 0');
            if ($bookings) {
                $query->orWhereNotNull('booking_id');
            }
            if ($work) {
                $query->orWhereIn('event', [
                    'work_order_created', 'work_order_updated', 'work_order_rescheduled', 'repair_work_order_completed',
                    'work_order_auto_started', 'work_order_auto_completed', 'work_order_awaiting_closeout',
                    'work_order_missed', 'work_order_stock_blocked',
                ]);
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
            ->with(['booking:id,reference,room_id', 'booking.room:id,name'])
            ->orderBy('activity_logs.id')->limit(20)->get(['id', 'event', 'booking_id', 'created_at']);

        return response()->json([
            'events' => $events->map(fn (ActivityLog $log) => [
                'id' => $log->id, 'title' => \Illuminate\Support\Str::headline($log->event),
                'reference' => $log->booking?->reference,
                'room' => $log->booking?->room?->name,
                'time' => $log->created_at?->copy()->setTimezone('Asia/Manila')->format('M j, g:i A'),
            ]),
            'unread' => self::unreadCount($staff),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request)
    {
        $staff = $request->user();
        $logs = self::feed($staff)->latest('id')->limit(8)->get(['id', 'event', 'booking_id', 'created_at']);
        $unread = self::unread($staff)->whereIn('activity_logs.id', $logs->pluck('id'))->pluck('activity_logs.id')->flip();

        return response()->json([
            'items' => $logs->map(fn (ActivityLog $log) => [
                'label' => \Illuminate\Support\Str::headline($log->event),
                'time' => $log->created_at?->diffForHumans(),
                'unread' => $unread->has($log->id),
                'url' => route('admin.notifications').'#notification-'.$log->id,
            ]),
            'unread' => self::unreadCount($staff),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request)
    {
        $staff = $request->user();
        $logs = self::feed($staff)->with(['booking:id,reference,room_id', 'booking.room:id,name'])->latest('id')->paginate(25);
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
