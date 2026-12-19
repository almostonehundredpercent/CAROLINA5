<?php

namespace App\Http\Controllers;

use App\Mail\BookingUpdate;
use App\Mail\RoomPriceChangeRequested;
use App\Mail\RoomPriceChangeApplied;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingTimeAdjustment;
use App\Models\GuestNote;
use App\Models\GuestIssueMessage;
use App\Models\GuestIssueThread;
use App\Models\GuestRestriction;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Room;
use App\Models\RateApprovalSetting;
use App\Models\RoomPriceChangeRequest;
use App\Models\RoomBlock;
use App\Models\User;
use App\Services\OperationalDecisionSupport;
use App\Services\RoomReadinessDecisionSupport;
use App\Services\GuestReviewInvitationService;
use App\Services\PayMongoCheckout;
use App\Services\PayMongoPaymentReconciler;
use App\Support\AdminPermissions;
use App\Support\FinancialSummary;
use App\Support\PromoPricing;
use App\Support\PropertyTime;
use App\Support\StayPricing;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function index(OperationalDecisionSupport $decisionSupport)
    {
        if (AdminPermissions::role(request()->user()) === 'viewer') {
            $rooms = $this->roomsWithDisplayStatus();

            return view('admin.viewer-dashboard', compact('rooms'));
        }

        // Keep booking activity available even if one of the optional dashboard
        // summaries fails. The chart covers the last seven calendar days.
        $chartDates = collect(range(6, 0))->map(fn ($daysAgo) => now()->startOfDay()->subDays($daysAgo));
        $chartLabels = $chartDates->map(fn ($date) => $date->format('M j'));
        $chartValues = collect(array_fill(0, 7, 0));
        try {
            $chartStart = $chartDates->first()->copy();
            $chartEnd = $chartDates->last()->copy()->addDay();
            $bookingsByDay = Booking::query()
                ->where('created_at', '>=', $chartStart)
                ->where('created_at', '<', $chartEnd)
                ->get(['created_at'])
                ->groupBy(fn (Booking $booking) => $booking->created_at->toDateString());
            $chartValues = $chartDates->map(fn ($date) => $bookingsByDay->get($date->toDateString(), collect())->count());
        } catch (\Throwable $exception) {
            Log::warning('Admin booking activity chart query failed.', ['exception' => $exception]);
        }

        $metricTrends = [];
        $paymentAsOf = now('Asia/Manila');
        view()->share('paymentMonth', $paymentAsOf->format('F Y'));
        view()->share('paymentDay', $paymentAsOf->format('M j, Y'));
        try {
            $metricTrends = \App\Support\DashboardTrends::build($paymentAsOf);
        } catch (\Throwable $exception) {
            Log::warning('Dashboard metric trends unavailable.', ['exception' => $exception]);
        }
        view()->share('metricTrends', $metricTrends);
        view()->share('reservationStatusCounts', Booking::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->all());
        $monthlyBookings = Booking::query()
            ->where('created_at', '>=', $paymentAsOf->copy()->startOfMonth()->utc())
            ->where('created_at', '<', $paymentAsOf->copy()->utc());
        $monthlyBookingCounts = (clone $monthlyBookings)
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        view()->share([
            'monthlyBookingCounts' => $monthlyBookingCounts,
            'monthlyBookingCount' => (int) $monthlyBookingCounts->sum(),
            'confirmedBookings' => (clone $monthlyBookings)->where('status', 'confirmed')
                ->with(['user', 'room'])->orderBy('check_in_at')->orderBy('check_in')->get(),
            'monthlyBookingDetails' => $monthlyBookings->with(['user', 'room'])->latest()->orderByDesc('id')->take(8)->get(),
        ]);
        try {
            $roomBlockRefreshStarted = hrtime(true);
            try {
                $this->refreshInventory();
            } catch (QueryException $exception) {
                // Existing inventory is still shown below; only the automatic
                // completion marker is deferred until the database is updated.
                Log::warning('Room-block completion refresh skipped.', ['exception' => $exception]);
            } finally {
                request()->attributes->set('room_block_refresh_ms', (hrtime(true) - $roomBlockRefreshStarted) / 1e6);
            }
            [$revenue, $paymentPending, $paymentSourceLabel] = $this->paymentDashboardMetrics();
            $recentBookings = Booking::with(['user', 'room'])->latest()->orderByDesc('id')->take(5)->get();
            $rooms = $this->roomsWithDisplayStatus();
            $operationalMetrics = $this->dashboardOperationalMetrics($rooms);
            $availableRoomDetails = $rooms->whereIn('display_status', ['available', 'reserved'])->values();
            $paymentModalTotals = null;
            $paymentDetails = collect();
            try {
                $dayStart = $paymentAsOf->copy()->startOfDay();
                $dailyPayments = \App\Support\DashboardTrends::paymentEntries($dayStart, $paymentAsOf);
                $paymentTotalsByStatus = (clone $dailyPayments)
                    ->selectRaw('status, SUM(amount) as total')
                    ->groupBy('status')
                    ->get()
                    ->keyBy('status');
                $paidTotal = (float) ($paymentTotalsByStatus->get('paid')?->total ?? 0);
                $refundTotal = (float) ($paymentTotalsByStatus->get('refunded')?->total ?? 0);
                $expenses = \App\Support\DashboardTrends::stockExpenses($dayStart, $paymentAsOf);
                $paymentModalTotals = [
                    'paid' => $paidTotal,
                    'refunds' => $refundTotal,
                    'expenses' => $expenses,
                    'net_collected' => $paidTotal - $refundTotal - $expenses,
                ];
                $paymentDetails = $dailyPayments->with(['booking.user'])
                    ->orderByRaw('COALESCE(paid_at, created_at) DESC')->orderByDesc('id')
                    ->take(12)
                    ->get();
            } catch (QueryException $exception) {
                $paymentModalTotals = null;
                Log::warning('Daily payment detail modal unavailable.', [
                    'exception' => $exception,
                ]);
            }

            return view('admin.admin_dashboard', [
                'viewer' => AdminPermissions::role(request()->user()) === 'viewer',
                'bookingCount' => Booking::count(),
                'pendingCount' => Booking::query()->blocking()->where('status', 'pending')->count(),
                'confirmedCount' => Booking::where('status', 'confirmed')->count(),
                'roomCount' => $rooms->count(),
                'revenue' => $revenue,
                'paymentPending' => $paymentPending,
                'paymentSourceLabel' => $paymentSourceLabel,
                'paymentModalTotals' => $paymentModalTotals,
                'paymentDetails' => $paymentDetails,
                'availableRoomDetails' => $availableRoomDetails,
                'pendingBookingDetails' => $operationalMetrics['pendingBookingDetails'],
                'checkedInCount' => $operationalMetrics['checkedInCount'],
                'checkedOutCount' => $operationalMetrics['checkedOutCount'],
                'cancelledCount' => Booking::where('status', 'cancelled')->count(),
                'roomsByStatus' => $operationalMetrics['roomsByStatus'],
                'alerts' => $operationalMetrics['alerts'],
                'bookings' => $recentBookings,
                'bookingGuestUrls' => $recentBookings->mapWithKeys(fn (Booking $booking) => [
                    $booking->id => route('admin.guests.show', $this->guestToken($this->guestKey($booking))),
                ]),
                'overviewChart' => $metricTrends['overviewChart'] ?? [],
                'paymentDelta' => isset($metricTrends['yesterdayNet'], $paymentModalTotals)
                    ? $paymentModalTotals['net_collected'] - $metricTrends['yesterdayNet'] : null,
                'recentActivity' => ActivityLog::with(['booking.room', 'user'])->latest()->take(6)->get(),
                'leastBookedRooms' => Room::query()->where('is_active', true)
                    ->withCount(['bookings as bookings_count' => fn ($query) => $query->where('status', 'confirmed')])
                    ->orderBy('bookings_count')->orderBy('name')->take(3)->get(),
                'turnovers' => $decisionSupport->upcomingTurnovers(),
                'chartLabels' => $chartLabels,
                'chartValues' => $chartValues,
                'recommendations' => $decisionSupport->dashboardSignals($rooms, session('carol.dismissed_signatures', [])),
            ]);
        } catch (\Throwable $exception) {
            // The dashboard is an operational overview. A non-essential
            // summary query must never lock staff out of the admin area.
            Log::error('Admin dashboard summary failed; rendering safe fallback.', [
                'exception' => $exception,
            ]);

            // Summary-only failures should not turn live inventory into plausible-looking zeros.
            // Reuse already-loaded room state when available; otherwise make a fresh read.
            $fallbackRooms = $rooms ?? $this->roomsWithDisplayStatus();
            $operationalMetrics = $operationalMetrics ?? $this->dashboardOperationalMetrics($fallbackRooms);

            $bookingCount = Booking::count();
            $pendingCount = Booking::query()->blocking()->where('status', 'pending')->count();
            $confirmedCount = Booking::where('status', 'confirmed')->count();
            $cancelledCount = Booking::where('status', 'cancelled')->count();
            $fallbackRevenue = (float) Booking::where('payment_status', 'paid')->sum('total_amount');
            $recentBookings ??= Booking::with(['user', 'room'])->latest()->orderByDesc('id')->take(5)->get();

            return view('admin.admin_dashboard', [
                'viewer' => AdminPermissions::role(request()->user()) === 'viewer',
                'bookingCount' => $bookingCount,
                'pendingCount' => $pendingCount,
                'confirmedCount' => $confirmedCount,
                'roomCount' => $fallbackRooms->count(),
                'revenue' => $fallbackRevenue,
                'paymentPending' => Booking::where('status', '!=', 'cancelled')->where('payment_status', '!=', 'paid')->count(),
                'paymentSourceLabel' => 'Legacy booking payment records (ledger unavailable)',
                'paymentModalTotals' => null,
                'paymentDetails' => collect(),
                'availableRoomDetails' => $fallbackRooms->whereIn('display_status', ['available', 'reserved'])->values(),
                'pendingBookingDetails' => $operationalMetrics['pendingBookingDetails'],
                'checkedInCount' => $operationalMetrics['checkedInCount'],
                'checkedOutCount' => $operationalMetrics['checkedOutCount'],
                'cancelledCount' => $cancelledCount,
                'roomsByStatus' => $operationalMetrics['roomsByStatus'],
                'alerts' => $operationalMetrics['alerts'],
                'bookings' => $recentBookings,
                'bookingGuestUrls' => $recentBookings->mapWithKeys(fn (Booking $booking) => [
                    $booking->id => route('admin.guests.show', $this->guestToken($this->guestKey($booking))),
                ]),
                'overviewChart' => $metricTrends['overviewChart'] ?? [],
                'recentActivity' => collect(),
                'leastBookedRooms' => collect(),
                'turnovers' => collect(),
                'chartLabels' => $chartLabels,
                'chartValues' => $chartValues,
                'recommendations' => collect([[
                    'kind' => null,
                    'title' => 'Operational summary temporarily unavailable',
                    'evidence' => 'The dashboard is showing core booking data while a non-essential operational summary is restored.',
                    'rule' => 'This message appears when an operational summary query fails.',
                ]]),
            ]);
        }
    }

    public function updateBooking(Request $request, Booking $booking, GuestReviewInvitationService $reviewInvitations)
    {
        abort_unless($request->user()->canManageBookings(), 403, 'Your staff role cannot manage bookings.');
        $action = $request->input('action');

        if ($action === 'check_in') {
            $checkedIn = DB::transaction(function () use ($booking) {
                $room = Room::whereKey($booking->room_id)->lockForUpdate()->firstOrFail();
                $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                if ($locked->checked_out_at) {
                    throw ValidationException::withMessages(['check_in' => 'Check-in blocked: this guest has already checked out.']);
                }
                if ($locked->status !== 'confirmed') {
                    throw ValidationException::withMessages(['check_in' => 'Check-in blocked: only confirmed bookings can be checked in.']);
                }
                if ($locked->cancellation_request_status === 'requested') {
                    throw ValidationException::withMessages(['check_in' => 'Check-in blocked: resolve the guest’s pending cancellation request first.']);
                }
                $now = PropertyTime::now();
                if ($locked->check_in_at && $locked->check_in_at->gt($now)) {
                    throw ValidationException::withMessages(['check_in' => 'Check-in blocked: the scheduled arrival time has not arrived yet.']);
                }
                $previousGuestIsStillInHouse = $room->bookings()->whereKeyNot($locked->id)
                    ->whereNotNull('checked_in_at')->whereNull('checked_out_at')->exists();
                $cleaningInProgress = $room->blocks()->where('status', 'cleaning')
                    ->overlapping($now, $now->copy()->addSecond())->exists();
                if ($previousGuestIsStillInHouse || $cleaningInProgress) {
                    throw ValidationException::withMessages(['check_in' => $previousGuestIsStillInHouse
                        ? 'Check-in blocked: the previous guest is still checked in. Check in this guest when the room is ready.'
                        : 'Check-in blocked: the room is still being cleaned. Check in the guest when the room is ready.']);
                }
                $locked->update(['checked_in_at' => $now, 'status' => 'confirmed']);

                return $locked;
            });
            $this->log($checkedIn, $request->user()->id, 'checked_in', 'Guest checked in by staff.');
            $this->email($checkedIn->fresh('room'), 'Welcome to Carolina', 'You have been checked in. We hope you enjoy your stay.');

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Guest checked in and notified.']);
            }

            return back()->with('success', 'Guest checked in and notified.');
        }
        if ($action === 'check_out') {
            $extraPayment = $request->validate([
                'checkout_payment_amount' => ['nullable', 'required_with:checkout_payment_reason', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
                'checkout_payment_reason' => ['nullable', 'required_with:checkout_payment_amount', 'string', 'max:500'],
            ]);
            abort_if(! $booking->checked_in_at || $booking->checked_out_at, 422, 'This guest is not currently checked in.');
            $checkout = DB::transaction(function () use ($booking, $request, $extraPayment) {
                $lockedRoom = Room::whereKey($booking->room_id)->lockForUpdate()->firstOrFail();
                $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                abort_if(! $lockedBooking->checked_in_at || $lockedBooking->checked_out_at, 422, 'This guest is not currently checked in.');

                $checkedOutAt = PropertyTime::now();
                $wasEarlyCheckoutRequest = $lockedBooking->early_checkout_status === 'requested';
                $financial = FinancialSummary::forBooking($lockedBooking->load('payments'));
                abort_if($financial['outstanding'] > 0.001, 422, 'Record the remaining balance before checking out this guest.');
                if (isset($extraPayment['checkout_payment_amount'])) {
                    $lockedBooking->payments()->create([
                        'amount' => $extraPayment['checkout_payment_amount'],
                        'method' => 'cash',
                        'status' => 'paid',
                        'notes' => Payment::CHECKOUT_EXTRA_NOTE_PREFIX.$extraPayment['checkout_payment_reason'],
                        'paid_at' => $checkedOutAt,
                        'recorded_by' => $request->user()->id,
                    ]);
                }
                $attributes = ['checked_out_at' => $checkedOutAt];
                if ($wasEarlyCheckoutRequest) {
                    $attributes += [
                        'early_checkout_status' => 'confirmed',
                        'early_checkout_reviewed_at' => $checkedOutAt,
                        'early_checkout_reviewed_by' => $request->user()->id,
                    ];
                }
                $lockedBooking->update($attributes);
                $cleaningBlock = RoomBlock::create([
                    'room_id' => $lockedRoom->id,
                    'status' => 'cleaning',
                    'starts_at' => $checkedOutAt,
                    'ends_at' => $checkedOutAt->copy()->addHours(Booking::CLEANING_HOURS),
                    'notes' => $wasEarlyCheckoutRequest
                        ? 'Automatic 2-hour cleaning period after staff-confirmed early check-out.'
                        : 'Automatic 2-hour cleaning period after check-out.',
                    'created_by' => $request->user()->id,
                ]);
                \App\Models\CheckoutRoomCheckup::start($lockedBooking, $cleaningBlock);
                return ['booking' => $lockedBooking, 'early_request' => $wasEarlyCheckoutRequest, 'checked_out_at' => $checkedOutAt];
            });
            $checkedOutBooking = $checkout['booking'];
            $this->log(
                $checkedOutBooking,
                $request->user()->id,
                $checkout['early_request'] ? 'early_checkout_confirmed' : 'checked_out',
                $checkout['early_request']
                    ? 'Staff confirmed the guest’s early check-out request; the actual departure was recorded and a 2-hour cleaning timer started.'
                    : 'Guest checked out; 2-hour room cleaning timer started.',
                $checkout['early_request'] ? ['early_checkout_status' => 'requested'] : [],
                ['checked_out_at' => $checkout['checked_out_at']->toIso8601String()],
            );
            if ($checkout['early_request']) {
                $this->email($checkedOutBooking->fresh(['room', 'user']), 'Early check-out confirmed', 'Reception confirmed your early check-out and recorded your departure at '.$checkout['checked_out_at']->format('M j, Y g:i A').'. Your booking total is unchanged. Refunds are handled separately and are not issued automatically.');
            }
            $reviewInvitations->send($checkedOutBooking->fresh(['room', 'user']));

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Guest checked out.']);
            }

            return back()->with('success', $checkout['early_request']
                ? 'Early check-out confirmed. The departure was recorded and a 2-hour cleaning timer is now active.'
                : 'Guest checked out. A 2-hour cleaning timer is now active.');
        }

        $data = $request->validate(['status' => 'required|in:pending,confirmed,cancelled', 'staff_note' => 'nullable|string|max:500', 'cancellation_reason' => 'nullable|string|max:500']);
        $status = $data['status'];
        $before = DB::transaction(function () use ($booking, $status, $data, $request) {
            $lockedRoom = Room::whereKey($booking->room_id)->lockForUpdate()->firstOrFail();
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $before = $lockedBooking->only(['status', 'staff_notes', 'cancelled_at', 'cancelled_by', 'cancellation_reason', 'cancellation_request_status', 'cancellation_reviewed_at', 'cancellation_reviewed_by']);
            if ($status === 'confirmed') {
                abort_if($lockedBooking->cancellation_request_status === 'requested', 422, 'Resolve the guest’s cancellation request before confirming this booking.');
                if ((float) $lockedBooking->deposit_amount > 0 && $lockedBooking->deposit_status !== 'verified' && ! $lockedBooking->deposit_verified_at) {
                    throw ValidationException::withMessages(['status' => 'Verify the required downpayment before confirming this online reservation.']);
                }
                if ($lockedBooking->status !== 'pending' && ! $lockedBooking->isExpiredHoldRecord()) {
                    throw ValidationException::withMessages(['status' => 'This booking is no longer pending. Refresh the bookings page before taking action.']);
                }
                if (! $lockedRoom->is_active || $lockedRoom->operational_status !== 'available') {
                    throw ValidationException::withMessages(['status' => 'This room is not ready to book. Restore it only after the room is active and available.']);
                }
                $startsAt = $lockedBooking->check_in_at ?? $lockedBooking->check_in->copy()->startOfDay();
                $endsAt = $lockedBooking->check_out_at ?? $lockedBooking->check_out->copy()->startOfDay();
                $conflict = $lockedRoom->bookings()->whereKeyNot($lockedBooking->id)->blocking()->overlapping($startsAt, $endsAt)->exists()
                    || $lockedRoom->blocks()->overlapping($startsAt, $endsAt)->exists();
                if ($conflict) {
                    throw ValidationException::withMessages(['status' => 'This room is no longer available for the requested stay.']);
                }
                $resetCancellationRequest = $lockedBooking->status === 'cancelled';
                $lockedBooking->update([
                    'status' => 'confirmed',
                    'hold_expires_at' => null,
                    'cancelled_at' => null,
                    'cancelled_by' => null,
                    'cancellation_reason' => null,
                ] + ($resetCancellationRequest ? [
                    'cancellation_request_status' => null,
                    'cancellation_requested_at' => null,
                    'cancellation_reviewed_at' => null,
                    'cancellation_reviewed_by' => null,
                ] : []));
            } else {
                abort_if($status === 'cancelled' && $lockedBooking->checked_in_at && ! $lockedBooking->checked_out_at, 422, 'Check out the guest before cancelling their booking.');
                $cancellationRequestConfirmed = $status === 'cancelled' && $lockedBooking->cancellation_request_status === 'requested';
                $lockedBooking->update(['status' => $status, 'hold_expires_at' => null] + ($status === 'cancelled' ? [
                    'cancelled_at' => now(),
                    'cancelled_by' => $request->user()->id,
                    'cancellation_reason' => trim((string) ($data['cancellation_reason'] ?? '')) ?: 'Cancelled by staff.',
                    'cancellation_request_status' => $cancellationRequestConfirmed ? 'confirmed' : $lockedBooking->cancellation_request_status,
                    'cancellation_reviewed_at' => $cancellationRequestConfirmed ? PropertyTime::now() : $lockedBooking->cancellation_reviewed_at,
                    'cancellation_reviewed_by' => $cancellationRequestConfirmed ? $request->user()->id : $lockedBooking->cancellation_reviewed_by,
                ] : ['cancelled_at' => null, 'cancelled_by' => null, 'cancellation_reason' => null]));
            }

            return $before;
        });
        $booking->refresh();
        $note = trim((string) $request->input('staff_note'));
        if ($note !== '') {
            $booking->update(['staff_notes' => trim(($booking->staff_notes ? $booking->staff_notes."\n" : '').now()->format('Y-m-d H:i').' · '.$request->user()->name.': '.$note)]);
        }
        $this->log($booking->fresh(), $request->user()->id, 'booking_'.$status, 'Booking status changed to '.$status.($note ? '. Note: '.$note : '.'), $before, $booking->fresh()->only(['status', 'staff_notes', 'cancelled_at', 'cancelled_by', 'cancellation_reason', 'cancellation_request_status', 'cancellation_reviewed_at', 'cancellation_reviewed_by']));
        $this->email($booking->fresh('room'), 'Your Carolina booking was updated', 'Your booking status is now '.$status.'.');

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Booking status updated.', 'status' => $booking->status]);
        }

        return back()->with('success', 'Booking status updated.');
    }

    public function resolveCancellationRequest(Request $request, Booking $booking)
    {
        abort_unless($request->user()->canManageBookings(), 403, 'Your staff role cannot manage bookings.');
        $data = $request->validate(['decision' => 'required|in:confirm,decline']);

        $resolution = DB::transaction(function () use ($booking, $request, $data) {
            Room::whereKey($booking->room_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless(
                $locked->cancellation_request_status === 'requested'
                    && $locked->status !== 'cancelled'
                    && ! $locked->checked_in_at
                    && ! $locked->checked_out_at,
                409,
                'This cancellation request is no longer waiting for review.',
            );

            $reviewedAt = PropertyTime::now();
            $before = [
                'status' => $locked->status,
                'cancellation_request_status' => $locked->cancellation_request_status,
                'cancellation_requested_at' => $locked->cancellation_requested_at?->toIso8601String(),
            ];
            $attributes = [
                'cancellation_request_status' => $data['decision'] === 'confirm' ? 'confirmed' : 'declined',
                'cancellation_reviewed_at' => $reviewedAt,
                'cancellation_reviewed_by' => $request->user()->id,
            ];
            if ($data['decision'] === 'confirm') {
                $attributes += [
                    'status' => 'cancelled',
                    'hold_expires_at' => null,
                    'cancelled_at' => $reviewedAt,
                    'cancelled_by' => $request->user()->id,
                    'cancellation_reason' => 'Cancelled at guest request.',
                ];
            }
            $locked->update($attributes);

            return [
                'booking' => $locked,
                'before' => $before,
                'after' => $locked->only(['status', 'cancellation_request_status', 'cancellation_requested_at', 'cancellation_reviewed_at', 'cancellation_reviewed_by', 'cancelled_at', 'cancelled_by', 'cancellation_reason']),
                'reviewed_at' => $reviewedAt,
            ];
        });

        $resolvedBooking = $resolution['booking']->fresh(['room', 'user']);
        $confirmed = $data['decision'] === 'confirm';
        $this->log(
            $resolvedBooking,
            $request->user()->id,
            $confirmed ? 'cancellation_request_confirmed' : 'cancellation_request_declined',
            $confirmed
                ? 'Reception confirmed the guest’s cancellation request. The booking was cancelled and room time released.'
                : 'Reception declined the guest’s cancellation request. The booking remains active.',
            $resolution['before'],
            $resolution['after'],
        );
        $this->email(
            $resolvedBooking,
            $confirmed ? 'Your Carolina cancellation was confirmed' : 'Your Carolina cancellation request was declined',
            $confirmed
                ? 'Reception confirmed your cancellation request. Your booking is now cancelled and the room dates are available again. Any eligible refund is handled separately by Carolina.'
                : 'Reception could not approve your cancellation request. Your booking remains active. Please contact Carolina if you need help.',
        );

        return back()->with('success', $confirmed
            ? 'Cancellation confirmed. The booking is cancelled and the room time is available again.'
            : 'Cancellation request declined. The booking remains active.');
    }

    public function resolveEarlyCheckout(Request $request, Booking $booking, GuestReviewInvitationService $reviewInvitations)
    {
        abort_unless($request->user()->canManageBookings(), 403, 'Your staff role cannot manage bookings.');
        $data = $request->validate(['decision' => 'required|in:confirm,decline']);

        $resolution = DB::transaction(function () use ($booking, $request, $data) {
            $room = Room::whereKey($booking->room_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless(
                $locked->early_checkout_status === 'requested'
                    && $locked->status === 'confirmed'
                    && $locked->checked_in_at
                    && ! $locked->checked_out_at,
                409,
                'This early check-out request is no longer waiting for review.',
            );

            $resolvedAt = PropertyTime::now();
            $before = [
                'early_checkout_status' => $locked->early_checkout_status,
                'checked_out_at' => $locked->checked_out_at?->toIso8601String(),
            ];
            if ($data['decision'] === 'confirm') {
                $financial = FinancialSummary::forBooking($locked->load('payments'));
                abort_if($financial['outstanding'] > 0.001, 422, 'Record the remaining balance before confirming this early check-out.');
                $locked->update([
                    'early_checkout_status' => 'confirmed',
                    'checked_out_at' => $resolvedAt,
                    'early_checkout_reviewed_at' => $resolvedAt,
                    'early_checkout_reviewed_by' => $request->user()->id,
                ]);
                $cleaningBlock = RoomBlock::create([
                    'room_id' => $room->id,
                    'status' => 'cleaning',
                    'starts_at' => $resolvedAt,
                    'ends_at' => $resolvedAt->copy()->addHours(Booking::CLEANING_HOURS),
                    'notes' => 'Automatic 2-hour cleaning period after staff-confirmed early check-out.',
                    'created_by' => $request->user()->id,
                ]);
                \App\Models\CheckoutRoomCheckup::start($locked, $cleaningBlock);
            } else {
                $locked->update([
                    'early_checkout_status' => 'declined',
                    'early_checkout_reviewed_at' => $resolvedAt,
                    'early_checkout_reviewed_by' => $request->user()->id,
                ]);
            }

            return [
                'booking' => $locked,
                'decision' => $data['decision'],
                'resolved_at' => $resolvedAt,
                'before' => $before,
            ];
        });

        $confirmed = $resolution['decision'] === 'confirm';
        $this->log(
            $resolution['booking'],
            $request->user()->id,
            $confirmed ? 'early_checkout_confirmed' : 'early_checkout_declined',
            $confirmed
                ? 'Staff confirmed the guest’s early check-out request; the departure was recorded and a 2-hour cleaning timer started.'
                : 'Staff declined the guest’s early check-out request; the stay remains active.',
            $resolution['before'],
            [
                'early_checkout_status' => $confirmed ? 'confirmed' : 'declined',
                'checked_out_at' => $confirmed ? $resolution['resolved_at']->toIso8601String() : null,
                'early_checkout_reviewed_at' => $resolution['resolved_at']->toIso8601String(),
                'early_checkout_reviewed_by' => $request->user()->id,
            ],
        );

        if ($confirmed) {
            $freshBooking = $resolution['booking']->fresh(['room', 'user']);
            $this->email($freshBooking, 'Early check-out confirmed', 'Reception confirmed your early check-out and recorded your departure at '.$resolution['resolved_at']->format('M j, Y g:i A').'. Your booking total is unchanged. Refunds are handled separately and are not issued automatically.');
            $reviewInvitations->send($freshBooking);

            return back()->with('success', 'Early check-out confirmed. The departure was recorded and a 2-hour cleaning timer is now active.');
        }

        $this->email(
            $resolution['booking']->fresh(['room', 'user']),
            'Early check-out request update',
            'Reception could not confirm your early check-out request. Your stay remains active until staff records your departure. Please contact reception to arrange check-out.',
        );

        return back()->with('success', 'Request declined. The guest remains checked in; contact them to coordinate the departure.');
    }

    public function updatePayment(Request $request, Booking $booking)
    {
        abort_unless($request->user()->canManageBookings(), 403, 'Your staff role cannot manage payments.');
        $data = $request->validate([
            'payment_method' => 'required|in:cash,gcash',
            'amount' => 'required|numeric|min:0.01',
            'payment_reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);
        $before = $booking->only(['status', 'payment_status', 'payment_method', 'paid_at', 'deposit_status', 'deposit_verified_at']);
        $confirmation = DB::transaction(function () use ($booking, $data, $request) {
            $room = Room::whereKey($booking->room_id)->lockForUpdate()->firstOrFail();
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $hasPendingPayMongoCheckout = Payment::where('booking_id', $lockedBooking->id)
                ->where('reference', 'like', 'paymongo:%')
                ->where('status', 'pending')
                ->exists();
            if ($hasPendingPayMongoCheckout) {
                throw ValidationException::withMessages(['amount' => 'A PayMongo checkout is still pending. Verify or expire it before recording a manual payment.']);
            }
            abort_if($lockedBooking->status === 'cancelled', 422, 'A cancelled booking cannot receive a new payment.');
            if ($lockedBooking->hasExpiredHold()) {
                throw ValidationException::withMessages(['amount' => 'This booking hold expired. Check room availability and restore the booking before recording a payment.']);
            }
            $payments = $lockedBooking->payments()->lockForUpdate()->get();
            $financial = FinancialSummary::forBooking($lockedBooking->setRelation('payments', $payments));
            $amount = round((float) $data['amount'], 2);
            if ($amount - $financial['outstanding'] > 0.001) {
                throw ValidationException::withMessages(['amount' => 'The amount cannot exceed the outstanding balance of ₱'.number_format($financial['outstanding'], 2).'.']);
            }
            $depositTarget = (float) $lockedBooking->deposit_amount > 0
                ? min((float) $lockedBooking->deposit_amount, (float) $lockedBooking->total_amount)
                : (float) $lockedBooking->total_amount;
            $netAfterPayment = $financial['net_collected'] + $amount;
            $depositVerified = $lockedBooking->deposit_status === 'verified'
                || (bool) $lockedBooking->deposit_verified_at
                || $netAfterPayment + 0.001 >= $depositTarget;
            if ((float) $lockedBooking->deposit_amount > 0 && ! $depositVerified) {
                throw ValidationException::withMessages(['amount' => 'Record at least the remaining downpayment amount of ₱'.number_format(max(0, $depositTarget - $financial['net_collected']), 2).'.']);
            }

            $fullyPaid = $netAfterPayment + 0.001 >= (float) $lockedBooking->total_amount;
            Payment::create([
                'booking_id' => $lockedBooking->id,
                'amount' => $amount,
                'method' => $data['payment_method'],
                'status' => 'paid',
                'reference' => filled($data['payment_reference'] ?? null) ? trim($data['payment_reference']) : null,
                'paid_at' => now(),
                'recorded_by' => $request->user()->id,
                'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : 'Manual staff payment record.',
            ]);
            $updates = [
                'payment_method' => $data['payment_method'],
                'payment_status' => $fullyPaid ? 'paid' : 'partial',
                'paid_at' => $fullyPaid ? now() : null,
            ];
            if ((float) $lockedBooking->deposit_amount > 0) {
                $updates['deposit_status'] = $depositVerified ? 'verified' : 'awaiting_payment';
                if ($depositVerified && ! $lockedBooking->deposit_verified_at) {
                    $updates['deposit_verified_at'] = now();
                    $updates['deposit_verified_by'] = $request->user()->id;
                }
                if ($depositVerified) {
                    $updates['deposit_due_at'] = null;
                }
                if ($depositVerified && ! $fullyPaid) {
                    $updates['hold_expires_at'] = null;
                }
            }

            $confirmationBlocked = false;
            if ($depositVerified && $lockedBooking->status === 'pending') {
                $startsAt = $lockedBooking->check_in_at ?? $lockedBooking->check_in->copy()->startOfDay();
                $endsAt = $lockedBooking->check_out_at ?? $lockedBooking->check_out->copy()->startOfDay();
                $conflict = ! $room->is_active
                    || $room->operational_status !== 'available'
                    || $room->bookings()->whereKeyNot($lockedBooking->id)->blocking()->overlapping($startsAt, $endsAt)->exists()
                    || $room->blocks()->overlapping($startsAt, $endsAt)->exists();

                if ($conflict) {
                    $confirmationBlocked = true;
                } else {
                    $updates += [
                        'status' => 'confirmed',
                        'hold_expires_at' => null,
                        'cancelled_at' => null,
                        'cancelled_by' => null,
                        'cancellation_reason' => null,
                    ];
                }
            }
            $lockedBooking->update($updates);

            $autoConfirmed = $lockedBooking->status === 'confirmed' && $lockedBooking->wasChanged('status');
            if ($autoConfirmed) {
                ActivityLog::create([
                    'booking_id' => $lockedBooking->id,
                    'user_id' => $request->user()->id,
                    'event' => 'booking_auto_confirmed',
                    'description' => $fullyPaid
                        ? 'Booking automatically confirmed after staff recorded full payment and checked availability.'
                        : 'Booking automatically confirmed after staff verified the downpayment and availability.',
                    'before_values' => ['status' => 'pending'],
                    'after_values' => ['status' => 'confirmed'],
                ]);
            }

            return ['auto_confirmed' => $autoConfirmed, 'confirmation_blocked' => $confirmationBlocked];
        });
        $booking->refresh();
        $after = $booking->fresh()->only(['status', 'payment_status', 'payment_method', 'paid_at', 'deposit_status', 'deposit_verified_at']);
        $this->log($booking->fresh(), $request->user()->id, 'payment_recorded', 'Staff recorded ₱'.number_format((float) $data['amount'], 2).' via '.strtoupper($data['payment_method']).'.', $before, $after);
        $financial = FinancialSummary::forBooking($booking->fresh('payments'));
        $emailMessage = $confirmation['auto_confirmed']
            ? 'Carolina recorded your payment and automatically confirmed your booking after checking room availability. Remaining balance: ₱'.number_format($financial['outstanding'], 2).', due at the property.'
            : ($confirmation['confirmation_blocked']
                ? 'Carolina recorded your payment, but the requested room time is unavailable. Staff will contact you about your reservation.'
                : 'Carolina recorded a payment of ₱'.number_format((float) $data['amount'], 2).'. Remaining balance: ₱'.number_format($financial['outstanding'], 2).'.');
        $this->email($booking->fresh('room'), 'Payment update for your Carolina booking', $emailMessage);

        $successMessage = 'Payment of ₱'.number_format((float) $data['amount'], 2).' recorded.';
        if ($confirmation['auto_confirmed']) {
            $successMessage .= ' The booking was confirmed automatically after the availability check.';
        } elseif ($confirmation['confirmation_blocked']) {
            $successMessage .= ' The payment is recorded, but the room is unavailable; staff follow-up is required before confirming.';
        }

        return back()->with('success', $successMessage);
    }

    public function recheckPayMongoPayment(Request $request, Booking $booking, PayMongoCheckout $checkout, PayMongoPaymentReconciler $payments)
    {
        abort_unless($request->user()->canManageBookings(), 403, 'Your staff role cannot manage payments.');

        $payment = $booking->payments()
            ->where('method', 'gcash')
            ->where('status', 'pending')
            ->where('reference', 'like', 'paymongo:%')
            ->latest('id')
            ->first();
        if (! $payment) {
            return back()->withErrors(['payment_status' => 'There is no pending PayMongo checkout to verify.']);
        }

        try {
            $session = $checkout->retrieve(substr($payment->reference, strlen('paymongo:')));
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['payment_status' => 'PayMongo could not be reached. The payment remains pending; try verification again shortly.']);
        }

        if (! $payments->isMatchingPaidCheckout($booking, $payment, $session)) {
            return back()->withErrors(['payment_status' => 'PayMongo has not confirmed this matching payment yet. No booking times were changed.']);
        }

        $payments->recordPaid($booking, $payment, $request->user()->id);
        $payment->refresh();
        if ($payment->status !== 'paid') {
            return back()->withErrors(['payment_status' => 'PayMongo verified this checkout, but the booking record could not be updated. Please try again or contact support.']);
        }
        $booking->refresh();
        $adjustment = BookingTimeAdjustment::where('payment_id', $payment->id)->first();
        if ($adjustment) {
            return back()->with('success', $adjustment->status === 'applied'
                ? 'PayMongo confirmed the extra-time payment. The new booking time is active.'
                : 'PayMongo received the extra-time payment, but the room time needs staff follow-up.');
        }

        return back()->with('success', $booking->status === 'cancelled'
            ? 'PayMongo confirmed payment, but the reservation is no longer active. Carolina staff must resolve the booking.'
            : ($booking->status === 'confirmed'
                ? ($booking->payment_status === 'paid'
                    ? 'PayMongo confirmed the full payment; the booking was confirmed automatically.'
                    : 'PayMongo confirmed the downpayment; the booking was confirmed automatically after an availability check.')
                : ($booking->deposit_status === 'verified'
                    ? 'PayMongo confirmed the downpayment, but the booking needs staff resolution before it can be confirmed.'
                    : 'PayMongo confirmed the full payment. Carolina staff must resolve the booking.')));
    }

    /**
     * Record a verified manual refund. This deliberately records the staff
     * action; it does not claim to initiate a transfer through GCash or a bank.
     */
    public function refundPayment(Request $request, Booking $booking)
    {
        abort_unless($request->user()->canManageBookings(), 403, 'Your staff role cannot manage refunds.');

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $refund = DB::transaction(function () use ($booking, $data, $request) {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $payments = Payment::where('booking_id', $lockedBooking->id)->lockForUpdate()->get();
            $paid = (float) $payments->where('status', 'paid')->sum('amount');
            $alreadyRefunded = (float) $payments->where('status', 'refunded')->sum('amount');
            $refundable = max(0.0, $paid - $alreadyRefunded);
            $amount = round((float) $data['amount'], 2);

            if ($lockedBooking->status !== 'cancelled') {
                throw ValidationException::withMessages(['amount' => 'Cancel the booking before recording a refund.']);
            }

            if (! $lockedBooking->isRefundEligible()) {
                throw ValidationException::withMessages(['amount' => 'The refund cutoff has passed. Refunds are available only when cancellation is at least 3 days before check-in.']);
            }

            if ($refundable < 0.01) {
                throw ValidationException::withMessages(['amount' => 'There is no recorded payment available to refund.']);
            }

            if ($amount > $refundable + 0.00001) {
                throw ValidationException::withMessages(['amount' => 'The refund cannot exceed the remaining refundable amount of ₱'.number_format($refundable, 2).'.']);
            }

            $before = $lockedBooking->only(['payment_status', 'payment_method', 'paid_at']);
            $fullyRefunded = abs($refundable - $amount) < 0.01;
            $refund = Payment::create([
                'booking_id' => $lockedBooking->id,
                'amount' => $amount,
                'method' => in_array($lockedBooking->payment_method, ['cash', 'gcash'], true) ? $lockedBooking->payment_method : 'cash',
                'status' => 'refunded',
                'reference' => 'REF-'.$lockedBooking->reference.'-'.now()->format('YmdHis'),
                'notes' => 'Refund reason: '.trim($data['reason']),
                'paid_at' => now(),
                'recorded_by' => $request->user()->id,
            ]);

            $lockedBooking->update(['payment_status' => $fullyRefunded ? 'refunded' : 'paid']);
            $this->log(
                $lockedBooking->fresh(),
                $request->user()->id,
                'payment_refunded',
                'Refund of ₱'.number_format($amount, 2).' recorded. Reason: '.trim($data['reason']),
                $before,
                ['refund_amount' => $amount, 'remaining_refundable' => max(0, $refundable - $amount), 'payment_status' => $fullyRefunded ? 'refunded' : 'paid']
            );

            return $refund;
        });

        $freshBooking = $booking->fresh('room');
        $this->email($freshBooking, 'Refund recorded for your Carolina booking', 'A refund of ₱'.number_format((float) $refund->amount, 2).' has been recorded for booking '.$freshBooking->reference.'. Please contact Carolina if you have any questions.');

        return back()->with('success', 'Refund of ₱'.number_format((float) $refund->amount, 2).' recorded and the guest was notified.');
    }

    public function walkInForm()
    {
        $this->refreshInventory();
        // Room availability is checked again when the walk-in is confirmed.
        $rooms = Room::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
        $walkInRates = $rooms->mapWithKeys(function (Room $room): array {
            $packages = [];
            foreach (StayPricing::rates($room) as $hours => $rates) {
                foreach ($rates as $cooling => $rate) {
                    $packages[] = [
                        'hours' => (int) $hours,
                        'duration' => StayPricing::durationLabel((int) $hours),
                        'cooling' => $cooling,
                        'coolingLabel' => $cooling === 'fan' ? 'Fan' : 'Air-conditioned',
                        'rate' => (float) $rate,
                    ];
                }
            }

            return [$room->id => $packages];
        });
        $walkInPricingData = [
            'rooms' => $walkInRates->all(),
            'extraGuestRate' => StayPricing::EXTRA_GUEST_RATE,
            'today' => PropertyTime::today(),
            'now' => PropertyTime::now()->format('Y-m-d H:i'),
        ];

        return view('admin.walk_in', compact('rooms', 'walkInPricingData'));
    }

    public function todayPayments(Request $request)
    {
        $start = now('Asia/Manila')->startOfDay();
        $currentTime = now('Asia/Manila');
        $includeDetails = ! $request->boolean('summary_only');
        $payments = Payment::query()
            ->when($includeDetails, fn ($query) => $query->with(['booking.room', 'booking.user']))
            ->where('status', 'paid')
            ->where('paid_at', '>=', $start->copy()->utc())
            ->where('paid_at', '<', $start->copy()->addDay()->utc())
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        $yesterdayPayments = Payment::where('status', 'paid')
            ->where('paid_at', '>=', $start->copy()->subDay()->utc())
            ->where('paid_at', '<=', $currentTime->copy()->subDay()->utc())->get(['paid_at', 'amount']);
        $yesterday = (float) $yesterdayPayments->sum('amount');
        $collected = (float) $payments->sum('amount');
        $change = $yesterday != 0 ? ($collected - $yesterday) / abs($yesterday) * 100 : null;
        $hourlyTotals = static function ($entries) use ($currentTime): array {
            $totals = array_fill(0, $currentTime->hour + 1, 0.0);
            foreach ($entries as $payment) {
                $hour = $payment->paid_at->copy()->setTimezone('Asia/Manila')->hour;
                if (isset($totals[$hour])) {
                    $totals[$hour] += (float) $payment->amount;
                }
            }

            return $totals;
        };
        return response()->json([
            'hourly' => $hourlyTotals($payments),
            'yesterday_hourly' => $hourlyTotals($yesterdayPayments),
            'percentage' => $change,
            'comparison' => $change === null ? ($collected == 0 ? 'No change vs yesterday' : 'No yesterday baseline') : ($change > 0 ? '↑ ' : ($change < 0 ? '↓ ' : '')) . number_format(abs($change), 1) . '% vs yesterday (same time)',
            'total' => '₱'.number_format($collected, 2),
            ...($includeDetails ? ['payments' => $payments->map(fn (Payment $payment) => [
                'time' => $payment->paid_at?->setTimezone('Asia/Manila')->format('g:i A') ?? '—',
                'reference' => $payment->booking?->reference ?? '—',
                'guest' => $payment->booking?->guest_name ?? $payment->booking?->user?->name ?? 'Guest',
                'room' => $payment->booking?->room?->name ?? '—',
                'method' => strtolower((string) $payment->method) === 'gcash' ? 'GCash' : ucfirst($payment->method ?? '—'),
                'amount' => number_format((float) $payment->amount, 2),
            ])->values()] : []),
        ])->header('Cache-Control', 'no-store');
    }

    public function frontdesk(OperationalDecisionSupport $decisionSupport, RoomReadinessDecisionSupport $readiness)
    {
        $today = PropertyTime::today();
        $tomorrow = Carbon::parse($today, 'UTC')->addDay();
        $propertyNow = PropertyTime::now();
        $rooms = $this->roomsWithDisplayStatus();
        $readyRooms = $rooms->whereIn('display_status', ['available', 'reserved'])->values();
        $roomStatusCounts = [
            'available' => $readyRooms->count(),
            'occupied' => $rooms->where('display_status', 'occupied')->count(),
            'reserved' => $rooms->where('display_status', 'reserved')->count(),
            'cleaning' => $rooms->where('display_status', 'cleaning')->count(),
            'maintenance' => $rooms->where('display_status', 'maintenance')->count(),
        ];
        $canSeeDecisionSupport = AdminPermissions::allows(request()->user(), 'decision_support');
        $canManageMaintenanceRecommendations = AdminPermissions::allows(request()->user(), 'room_operations');
        $pendingBookingRecords = Booking::with(['user', 'room'])->blocking()->where('status', 'pending')->where(function ($query) {
            $query->whereNull('cancellation_request_status')->orWhere('cancellation_request_status', '!=', 'requested');
        })->orderBy('created_at')->get();
        $isCurrentStay = fn (Booking $booking) => ($booking->check_out_at ?? $booking->check_out?->copy()->endOfDay())?->gt($propertyNow) ?? false;
        $pendingBookingRequests = $pendingBookingRecords->filter($isCurrentStay)->values();
        $pastPendingBookings = $pendingBookingRecords->reject($isCurrentStay)->values();
        $guestIssueUnreadCount = GuestIssueThread::where('status', 'open')->whereHas('messages', fn ($query) => $query->where('sender_type', 'guest')->whereNull('read_by_staff_at'))->count();
        $latestGuestIssueMessageId = (int) (GuestIssueMessage::where('sender_type', 'guest')->max('id') ?? 0);
        $activeStays = Booking::with(['user', 'room', 'payments'])
            ->whereNotNull('checked_in_at')->whereNull('checked_out_at')->get();
        $departures = $activeStays->filter(
            fn (Booking $booking) => $booking->check_out !== null && $booking->check_out->toDateString() <= $today
        )->values();

        $arrivals = Booking::with(['user', 'room', 'payments'])->where('status', 'confirmed')->whereDate('check_in', $today)->whereNull('checked_in_at')->get();
        $roomOperationBlocks = RoomBlock::with(['room', 'checkoutCheckup'])
            ->whereIn('status', ['cleaning', 'maintenance'])->overlapping($today, $tomorrow)
            ->orderBy('starts_at')->get();
        $occupiedArrivalRooms = $activeStays->pluck('room_id')->filter()->flip();
        $arrivalWindowEnd = $propertyNow->copy()->addSecond();
        $cleaningArrivalRooms = $roomOperationBlocks->where('status', 'cleaning')
            ->filter(fn (RoomBlock $block) => $block->starts_at->lt($arrivalWindowEnd) && $block->ends_at->gt($propertyNow))
            ->pluck('room_id')->filter()->flip();
        $cleaningRoomIds = $roomOperationBlocks->where('status', 'cleaning')->pluck('room_id')->unique();
        $canSeeCleaningInventory = AdminPermissions::allows(request()->user(), 'inventory') && $cleaningRoomIds->isNotEmpty();

        $roomReadinessAlerts = $readiness->forToday($rooms);
        $carolActionQueue = app(\App\Services\CarolActionQueueService::class)->build($roomReadinessAlerts);

        return view('admin.frontdesk', [
            'arrivals' => $arrivals,
            'arrivalConflicts' => $arrivals->mapWithKeys(fn (Booking $booking) => [$booking->id => match (true) {
                (bool) $booking->checked_out_at => 'Guest already checked out',
                $booking->cancellation_request_status === 'requested' => 'Cancellation request pending',
                $occupiedArrivalRooms->has($booking->room_id) => 'Previous guest still checked in',
                $cleaningArrivalRooms->has($booking->room_id) => 'Room is being cleaned',
                default => null,
            }]),
            'activeStays' => $activeStays,
            'earlyCheckoutRequests' => Booking::with(['user', 'room', 'payments'])->where('early_checkout_status', 'requested')->whereNull('checked_out_at')->orderBy('early_checkout_requested_at')->get(),
            'cancellationRequests' => Booking::with(['user', 'room'])->where('cancellation_request_status', 'requested')->where('status', '!=', 'cancelled')->whereNull('checked_in_at')->whereNull('checked_out_at')->orderBy('cancellation_requested_at')->get(),
            'departures' => $departures,
            'roomOperationBlocks' => $roomOperationBlocks,
            'cleaningMaterials' => $canSeeCleaningInventory
                ? DB::table('inventory_items as items')->where('items.category', 'cleaning_consumables')->orderBy('items.name')
                    ->select('items.id', 'items.name', 'items.unit', 'items.stock')
                    ->selectSub(DB::table('booking_supplies')->whereColumn('inventory_item_id', 'items.id')
                        ->whereNull('deducted')->selectRaw('COALESCE(SUM(quantity), 0)'), 'reserved')
                    ->get()
                : collect(),
            'cleaningTools' => $canSeeCleaningInventory
                ? DB::table('inventory_items')->where('category', 'cleaning')->orderBy('name')->get(['id', 'name', 'stock'])
                : collect(),
            'cleaningToolLoans' => $canSeeCleaningInventory
                ? DB::table('cleaning_stock_loans as loans')->join('inventory_items as items', 'items.id', '=', 'loans.inventory_item_id')
                    ->where('items.category', 'cleaning')->whereIn('loans.room_id', $cleaningRoomIds)
                    ->get(['loans.room_id', 'loans.inventory_item_id', 'loans.quantity', 'loans.generation'])->groupBy('inventory_item_id')
                : collect(),
            'propertyNow' => $propertyNow,
            'roomStatusCounts' => $roomStatusCounts,
            'roomDetails' => $rooms,
            'readyRooms' => $readyRooms,
            'roomReadinessAlerts' => $roomReadinessAlerts,
            'carolActionQueue' => $carolActionQueue,
            'pendingRequests' => $pendingBookingRequests->count(),
            'pendingBookingRequests' => $pendingBookingRequests,
            'pastPendingBookings' => $pastPendingBookings,
            'guestIssueUnreadCount' => $guestIssueUnreadCount,
            'latestGuestIssueMessageId' => $latestGuestIssueMessageId,
            'recentActivity' => $canSeeDecisionSupport ? ActivityLog::with('user')->latest()->orderByDesc('id')->take(12)->get() : collect(),
            'carolSignals' => $canSeeDecisionSupport
                ? $this->todayCarolSignals($decisionSupport, $rooms)
                : ($canManageMaintenanceRecommendations
                    ? $this->todayMaintenanceCards()
                    : collect()),
            'canSeeDecisionSupport' => $canSeeDecisionSupport,
            'canManageMaintenanceRecommendations' => $canManageMaintenanceRecommendations,
        ]);
    }

    public function frontdeskRoomReadiness(RoomReadinessDecisionSupport $readiness)
    {
        return response()->view('admin.partials.carol-room-readiness', [
            'roomReadinessAlerts' => $readiness->forToday(),
        ])->header('Cache-Control', 'private, no-store')
            ->header('X-Carolina-Room-Readiness', '1');
    }

    private function todayCarolSignals(OperationalDecisionSupport $decisionSupport, $rooms)
    {
        try {
            $signals = $decisionSupport->dashboardSignals($rooms, session('carol.dismissed_signatures', []));
        } catch (\Throwable $exception) {
            Log::warning('Today operational recommendations unavailable.', ['exception' => $exception]);
            $signals = collect();
        }

        $maintenanceCards = $this->todayMaintenanceCards();
        $coveredRoomIds = $maintenanceCards->flatMap(function (array $card) {
            return collect($card['affected_rooms'] ?? [])->pluck('id')
                ->merge(collect($card['work_orders'] ?? [])->pluck('room_id'));
        })->map(fn ($id) => (int) $id)->unique()->all();

        $signals = $signals->reject(fn (array $signal) => ($signal['kind'] ?? null) === 'repeated_maintenance'
            && in_array((int) ($signal['room_id'] ?? 0), $coveredRoomIds, true));

        return $maintenanceCards->concat($signals)->values();
    }

    private function todayMaintenanceCards(): \Illuminate\Support\Collection
    {
        try {
            return app(\App\Services\CarolMaintenanceRecommendationService::class)->dashboardCards();
        } catch (\Throwable $exception) {
            Log::warning('Today maintenance recommendations unavailable.', ['exception' => $exception]);

            return collect();
        }
    }

    public function storeWalkIn(Request $request)
    {
        abort_unless($request->user()->canManageBookings(), 403, 'Your staff role cannot create walk-ins.');
        $this->refreshInventory();

        if (! $request->filled('hours') && $request->filled('check_out')) {
            $staleForm = $request->validate([
                'room_id' => 'required|exists:rooms,id',
                'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.PropertyTime::today()],
                'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
                'check_in_time' => 'nullable|date_format:H:i',
                'check_out_time' => 'nullable|date_format:H:i',
            ]);
            $room = Room::whereKey($staleForm['room_id'])->firstOrFail();
            $startsAt = Carbon::parse($staleForm['check_in'].' '.($staleForm['check_in_time'] ?? '12:00'), 'UTC');
            $endsAt = Carbon::parse($staleForm['check_out'].' '.($staleForm['check_out_time'] ?? '12:00'), 'UTC');
            if ($endsAt->gt($startsAt) && ($room->bookings()->blocking()->overlapping($startsAt, $endsAt)->exists()
                || $room->blocks()->overlapping($startsAt, $endsAt)->exists())) {
                throw ValidationException::withMessages(['room_id' => 'That room is unavailable for the selected stay.']);
            }

            throw ValidationException::withMessages(['room_id' => 'Refresh this form to choose a room rate package.']);
        }

        $data = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'guest_name' => 'nullable|string|max:255',
            'guest_email' => 'nullable|email:rfc|max:255',
            'guest_phone' => 'nullable|string|max:30',
            'promo_code' => 'nullable|string|max:40',
            'guests' => 'required|integer|min:1|max:30',
            'booking_type' => 'required|in:hourly',
            'hours' => 'required|integer|min:3|max:720',
            'cooling_type' => 'required|in:fan,aircon',
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.PropertyTime::today()],
            'check_in_time' => ['required', 'date_format:H:i', 'regex:/^\d{2}:00$/'],
        ], ['check_in.after_or_equal' => 'Walk-in check-in must be today or a future date. Refresh the form and try again.']);

        $room = Room::whereKey($data['room_id'])->firstOrFail();
        abort_unless($room->is_active, 422, 'This room is unavailable.');
        $guests = (int) $data['guests'];
        $hours = (int) $data['hours'];
        $coolingType = $data['cooling_type'];
        if (! StayPricing::isOffered($hours, $coolingType, $room)) {
            throw ValidationException::withMessages(['hours' => 'That rate package is not available for the selected room.']);
        }
        if ($guests > $room->booking_guest_limit) {
            throw ValidationException::withMessages(['guests' => "{$room->name} accommodates up to {$room->booking_guest_limit} guests."]);
        }

        $checkInAt = Carbon::parse($data['check_in'].' '.($data['check_in_time'] ?? '12:00'), 'UTC');
        if ($checkInAt->lt(PropertyTime::now())) {
            throw ValidationException::withMessages(['check_in_time' => 'Choose a future check-in time.']);
        }
        $checkOutAt = StayPricing::checkoutAt($checkInAt, $hours);
        $nights = max(1, (int) ceil($checkInAt->diffInSeconds($checkOutAt) / 86400));
        $booking = DB::transaction(function () use ($data, $checkInAt, $checkOutAt, $nights, $hours, $coolingType, $guests) {
            $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            abort_unless($room->is_active, 422, 'This room is unavailable.');
            if ($guests > $room->booking_guest_limit) {
                throw ValidationException::withMessages(['guests' => "{$room->name} accommodates up to {$room->booking_guest_limit} guests."]);
            }
            if (! StayPricing::isOffered($hours, $coolingType, $room)) {
                throw ValidationException::withMessages(['hours' => 'That rate package is not available for the selected room.']);
            }
            $conflict = $room->bookings()->blocking()->overlapping($checkInAt, $checkOutAt)->exists()
                || $room->blocks()->overlapping($checkInAt, $checkOutAt)->exists();
            if ($conflict) {
                throw ValidationException::withMessages(['room_id' => 'That room is unavailable for the selected stay.']);
            }

            $packageRate = StayPricing::rate($hours, $coolingType, $room);
            $total = StayPricing::total($hours, $coolingType, $guests, $room);
            $promoCode = $data['promo_code'] ?? '';
            $pricing = $promoCode !== '' ? PromoPricing::quote($promoCode, $room, $hours, $total, $checkInAt, true) : null;
            $promo = $pricing['promo'] ?? null;

            $booking = Booking::create([
                'user_id' => null,
                'room_id' => $room->id,
                'promo_code_id' => $promo?->id,
                'promo_code' => $promo?->code,
                'booking_type' => 'hourly',
                'hours' => $hours,
                'cooling_type' => $coolingType,
                'room_rate_at_booking' => $packageRate,
                'guest_name' => $data['guest_name'] ?? null,
                'guest_email' => $data['guest_email'] ?? null,
                'guest_phone' => $data['guest_phone'] ?? null,
                'billing_street' => 'Walk-in guest',
                'billing_city' => 'Tabaco City',
                'billing_province' => 'Albay',
                'billing_postal_code' => '4511',
                'billing_verified_at' => now(),
                'check_in' => $checkInAt->toDateString(),
                'check_out' => $checkOutAt->toDateString(),
                'check_in_at' => $checkInAt,
                'check_out_at' => $checkOutAt,
                'guests' => $guests,
                'nights' => $nights,
                'total_amount' => $pricing['total'] ?? $total,
                'original_amount' => $total,
                'discount_amount' => $pricing['discount'] ?? 0,
                'add_ons' => [
                    'cooling_type' => $coolingType,
                    'package_rate' => $packageRate,
                    'extra_guests' => max(0, $guests - 2),
                ],
                'status' => 'confirmed',
                'payment_method' => 'cash',
                'special_request' => 'Walk-in booking created by admin.',
            ]);

            $promo?->increment('times_used');

            return $booking;
        });

        return redirect()->route('admin.bookings')->with('success', 'Walk-in booking confirmed.');
    }

    public function rooms()
    {
        $this->refreshInventory();
        $rooms = $this->roomsWithDisplayStatus();
        $pendingRoomCheckups = AdminPermissions::allows(request()->user(), 'room_operations')
            ? \App\Models\CheckoutRoomCheckup::whereIn('room_id', $rooms->modelKeys())->whereNull('completed_at')->orderBy('due_at')->get()->groupBy('room_id')
            : collect();
        $amenityCounts = DB::table('room_inventory')->join('inventory_items', 'inventory_items.id', '=', 'room_inventory.inventory_item_id')
            ->where('category', 'amenities')->where('quantity', '>', 0)->groupBy('room_id')
            ->selectRaw('room_id, SUM(quantity) AS assigned_units, SUM(observed) AS observed, COUNT(*) AS assigned, COUNT(observed) AS counted')->get()->keyBy('room_id');
        foreach ($rooms as $room) {
            $count = $amenityCounts->get($room->id);
            $room->assigned_amenities = (int) ($count->assigned_units ?? 0);
            $room->counted_amenities = $count && $count->assigned === $count->counted ? $count->observed : null;
            $room->pending_room_checkups = $pendingRoomCheckups->get($room->id, collect());
        }

        if (! AdminPermissions::allows(request()->user(), 'bookings')) {
            return view('admin.room-board', compact('rooms'));
        }

        $roomInclusionCatalog = request()->user()->isAdmin()
            ? DB::table('inventory_items')->whereIn('category', ['equipment', 'amenities'])->orderBy('name')->get(['category', 'name'])
            : collect();

        $canAssignCleaningStock = request()->user()->isAdmin() && AdminPermissions::allows(request()->user(), 'inventory');
        $cleaningStockCatalog = $canAssignCleaningStock
            ? DB::table('inventory_items')->where('category', 'cleaning')->where('stock', '>', 0)->orderBy('name')->get(['id', 'name', 'stock'])
            : collect();
        $cleaningStockAssignments = $canAssignCleaningStock
            ? DB::table('room_inventory')->join('inventory_items', 'inventory_items.id', '=', 'room_inventory.inventory_item_id')
                ->whereIn('room_id', $rooms->modelKeys())->where('category', 'cleaning')->where('quantity', '>', 0)
                ->orderBy('name')->get(['room_id', 'name', 'quantity', 'under_repair'])->groupBy('room_id')
            : collect();

        return view('admin.rooms', compact('rooms', 'roomInclusionCatalog', 'canAssignCleaningStock', 'cleaningStockCatalog', 'cleaningStockAssignments'));
    }

    public function createRoom(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only Organization Admins can add rooms.');

        return view('admin.room-form', ['room' => new Room, 'action' => route('admin.rooms.store'), 'method' => 'POST']);
    }

    public function storeRoom(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only Organization Admins can add rooms.');
        $room = Room::create($this->roomData($request));
        $this->audit($request->user()->id, 'room_created', 'Room added to the catalog.', $room, [], $room->only(['name', 'room_type', 'price_per_night', 'guests', 'is_active']));

        return redirect()->route('admin.rooms')->with('success', 'Room added to the catalog.');
    }

    public function editRoom(Request $request, Room $room)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only Organization Admins can edit room details.');

        return view('admin.room-form', [
            'room' => $room,
            'action' => route('admin.rooms.update', $room),
            'method' => 'PATCH',
            'priceChanges' => $room->priceChangeRequests()->latest()->take(8)->get(),
            'ownerEmailConfigured' => (bool) (RateApprovalSetting::query()->find(1)?->recipient_email ?: config('mail.room_price_owner_address')),
        ]);
    }

    public function updateRoom(Request $request, Room $room)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only Organization Admins can edit room details.');
        $before = $room->only(['name', 'room_type', 'description', 'guests', 'beds', 'amenities', 'image_url', 'is_active']);
        $room->update($this->roomData($request, $room));
        $this->audit($request->user()->id, 'room_updated', 'Room details updated. Base rate is controlled by the owner-approval workflow.', $room, $before, $room->fresh()->only(['name', 'room_type', 'description', 'guests', 'beds', 'amenities', 'image_url', 'is_active']));

        return redirect()->route('admin.rooms')->with('success', 'Room details updated.');
    }

    public function updateRoomInclusions(Request $request, Room $room)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate(['inclusions' => 'nullable|array|max:100', 'inclusions.*' => 'required|string|max:120|distinct']);
        $before = $room->amenities;
        $room->amenities = array_values($data['inclusions'] ?? []);
        $room->listing_checklist_set = true;
        $room->save();
        $this->audit($request->user()->id, 'room_updated', 'Guest-facing equipment and amenities updated.', $room, ['amenities' => $before], ['amenities' => $room->amenities]);
        return back()->with('success', 'Room equipment and amenities saved and synced to the guest listing.');
    }

    public function requestRoomPriceChange(Request $request, Room $room)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only Organization Admins can request a room rate change.');
        $ownerEmail = (string) (RateApprovalSetting::query()->find(1)?->recipient_email ?: config('mail.room_price_owner_address'));
        if (! filter_var($ownerEmail, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors(['owner_email' => 'Configure ROOM_PRICE_OWNER_ADDRESS (or MAIL_ADMIN_ADDRESS) before requesting a rate change.']);
        }
        $data = $request->validate([
            'proposed_price' => 'required|numeric|min:0.01|max:999999|decimal:0,2',
            'reason' => 'required|string|min:10|max:1000',
        ]);
        $plainToken = Str::random(64);
        $change = DB::transaction(function () use ($room, $request, $data, $ownerEmail, $plainToken) {
            $lockedRoom = Room::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();
            RoomPriceChangeRequest::query()
                ->where('room_id', $lockedRoom->id)
                ->where('status', 'requested')
                ->where('approval_expires_at', '<=', now())
                ->update(['status' => 'expired', 'approval_token_hash' => null, 'updated_at' => now()]);

            if (RoomPriceChangeRequest::query()->where('room_id', $lockedRoom->id)->whereIn('status', ['requested', 'approved'])->exists()) {
                throw ValidationException::withMessages(['proposed_price' => 'Resolve the current pending or approved rate request before creating another.']);
            }

            $currentCents = (int) round((float) $lockedRoom->price_per_night * 100);
            $proposedCents = (int) round((float) $data['proposed_price'] * 100);
            if ($currentCents === $proposedCents) {
                throw ValidationException::withMessages(['proposed_price' => 'The proposed rate must differ from the current room rate.']);
            }

            $change = RoomPriceChangeRequest::create([
                'room_id' => $lockedRoom->id,
                'requested_by' => $request->user()->id,
                'reference' => 'RATE-'.Str::upper(Str::random(10)),
                'old_price' => $lockedRoom->price_per_night,
                'proposed_price' => number_format($proposedCents / 100, 2, '.', ''),
                'owner_email' => $ownerEmail,
                'reason' => trim($data['reason']),
                'status' => 'requested',
                'approval_token_hash' => hash('sha256', $plainToken),
                'approval_expires_at' => now()->addDays(7),
            ]);

            $this->audit($request->user()->id, 'room_rate_change_requested', 'Owner approval requested for a room rate change.', $change, [
                'room_id' => $lockedRoom->id,
                'room_name' => $lockedRoom->name,
                'price_per_night' => $lockedRoom->price_per_night,
            ], [
                'reference' => $change->reference,
                'old_price' => $change->old_price,
                'proposed_price' => $change->proposed_price,
                'reason' => $change->reason,
                'owner_email' => $ownerEmail,
                'requested_at' => now()->toIso8601String(),
                'approval_expires_at' => $change->approval_expires_at->toIso8601String(),
            ]);

            return $change;
        });

        $reviewUrl = URL::temporarySignedRoute('room-price-approval.show', now()->addDays(7), ['change' => $change->id, 'token' => $plainToken]);
        try {
            Mail::to($ownerEmail)->send(new RoomPriceChangeRequested($change->load(['room', 'requester']), $reviewUrl));
        } catch (\Throwable $exception) {
            report($exception);
            $change->update(['status' => 'email_failed', 'approval_token_hash' => null]);
            $this->audit($request->user()->id, 'room_rate_change_email_failed', 'The owner approval email could not be delivered; no rate was changed.', $change, [], [
                'reference' => $change->reference,
                'owner_email' => $ownerEmail,
                'failed_at' => now()->toIso8601String(),
            ]);

            return back()->withErrors(['owner_email' => 'The request was recorded, but the owner email could not be sent. Check mail configuration and submit a new request.']);
        }

        return back()->with('success', "Approval request {$change->reference} emailed to the owner. The live rate is unchanged until approval and admin application.");
    }

    public function applyApprovedRoomPriceChange(Request $request, Room $room, RoomPriceChangeRequest $change)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only Organization Admins can apply an approved room rate.');

        DB::transaction(function () use ($request, $room, $change) {
            $lockedRoom = Room::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();
            $lockedChange = RoomPriceChangeRequest::query()->whereKey($change->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $lockedChange->room_id === (int) $lockedRoom->id, 404);
            abort_unless($lockedChange->status === 'approved', 422, 'Only an owner-approved request can be applied.');
            if ((int) round((float) $lockedRoom->price_per_night * 100) !== (int) round((float) $lockedChange->old_price * 100)) {
                throw ValidationException::withMessages(['price_change' => 'The room rate changed after this approval was requested. Ask the owner to review a fresh request.']);
            }

            $lockedRoom->update(['price_per_night' => $lockedChange->proposed_price]);
            $lockedChange->update(['status' => 'applied', 'applied_by' => $request->user()->id, 'applied_at' => now()]);
            $this->audit($request->user()->id, 'room_rate_change_applied', 'Owner-approved room rate applied by an authorized administrator.', $lockedChange, [
                'room_id' => $lockedRoom->id,
                'room_name' => $lockedRoom->name,
                'price_per_night' => $lockedChange->old_price,
            ], [
                'reference' => $lockedChange->reference,
                'old_price' => $lockedChange->old_price,
                'new_price' => $lockedChange->proposed_price,
                'owner_email' => $lockedChange->owner_email,
                'approved_at' => $lockedChange->approved_at?->toIso8601String(),
                'applied_at' => $lockedChange->applied_at?->toIso8601String(),
                'applied_by' => $request->user()->id,
            ]);
        });

        try {
            Mail::to($change->owner_email)->send(new RoomPriceChangeApplied($change->fresh()->load(['room', 'applier'])));
        } catch (\Throwable $exception) {
            report($exception);
            return back()->with('success', "Approved rate applied. The owner-copy email could not be delivered; approval reference {$change->reference} is saved in the activity log.");
        }

        return back()->with('success', "Approved rate applied. Approval reference: {$change->reference}.");
    }

    public function archiveRoom(Request $request, Room $room)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only Organization Admins can archive rooms.');
        abort_if($room->bookings()->blocking()->where('check_out_at', '>', PropertyTime::now())->exists(), 422, 'This room has future or active confirmed stays and cannot be archived yet.');
        $room->update(['is_active' => false]);
        $this->audit($request->user()->id, 'room_archived', 'Room archived without deleting booking history.', $room, ['is_active' => true], ['is_active' => false]);

        return back()->with('success', 'Room archived. Historical reservations were kept.');
    }

    public function calendar(Request $request)
    {
        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'view' => ['nullable', Rule::in(['month', 'week', 'day', 'year'])],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
        ]);

        $selectedDate = Carbon::parse($filters['date'] ?? PropertyTime::today())->startOfDay();
        $month = Carbon::createFromFormat('!Y-m', $filters['month'] ?? $selectedDate->format('Y-m'))->startOfMonth();
        if ($selectedDate->format('Y-m') !== $month->format('Y-m')) {
            $selectedDate = $month->copy();
        }

        $calendarView = $filters['view'] ?? 'month';
        $selectedRoomId = isset($filters['room_id']) ? (int) $filters['room_id'] : null;
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();

        if ($calendarView === 'year') {
            $rangeStart = $summaryStart = $month->copy()->startOfYear();
            $rangeEnd = $summaryEnd = $month->copy()->endOfYear();
        } elseif ($calendarView === 'week') {
            $rangeStart = $selectedDate->copy()->startOfWeek(Carbon::SUNDAY);
            $rangeEnd = $selectedDate->copy()->endOfWeek(Carbon::SATURDAY);
            $summaryStart = $rangeStart->copy();
            $summaryEnd = $rangeEnd->copy();
        } elseif ($calendarView === 'day') {
            $rangeStart = $selectedDate->copy();
            $rangeEnd = $selectedDate->copy();
            $summaryStart = $selectedDate->copy();
            $summaryEnd = $selectedDate->copy();
        } else {
            $rangeStart = $monthStart->copy()->startOfWeek(Carbon::SUNDAY);
            $rangeEnd = $monthEnd->copy()->endOfWeek(Carbon::SATURDAY);
            $summaryStart = $monthStart->copy();
            $summaryEnd = $monthEnd->copy();
        }

        $rooms = Room::query()->orderBy('name')->get(['id', 'name']);
        $bookings = Booking::query()
            ->with(['room:id,name', 'user:id,name'])
            ->where(function ($query) use ($rangeStart, $rangeEnd) {
                $query->where(function ($active) use ($rangeStart, $rangeEnd) {
                    $active->where(fn ($status) => $status->where('status', 'confirmed')
                        ->orWhere(fn ($pending) => $pending->where('status', 'pending')->blocking()))
                        ->where('check_in', '<=', $rangeEnd->toDateString())
                        ->where(fn ($overlap) => $overlap->where('check_out', '>=', $rangeStart->toDateString())
                            ->orWhere('checked_out_at', '>', $rangeStart));
                })->orWhere(function ($cancelled) use ($rangeStart, $rangeEnd) {
                    $cancelled->where('status', 'cancelled')
                        ->whereBetween('check_in', [$rangeStart->toDateString(), $rangeEnd->toDateString()]);
                });
            })
            ->when($selectedRoomId, fn ($query) => $query->where('room_id', $selectedRoomId))
            ->orderBy('check_in')
            ->orderBy('check_in_at')
            ->get(['id', 'room_id', 'user_id', 'guest_name', 'status', 'check_in', 'check_out',
                'check_in_at', 'check_out_at', 'checked_out_at']);

        $showDateGrid = in_array($calendarView, ['week', 'month'], true);
        $eventsByDate = [];
        $selectedBookings = [];
        $bookingSummary = ['confirmed' => 0, 'pending' => 0, 'cancelled' => 0];
        foreach ($bookings as $booking) {
            $checkIn = $booking->check_in->copy()->startOfDay();
            $endTime = $booking->checked_out_at ?? $booking->check_out_at;
            $checkOut = ($endTime ?? $booking->check_out)->copy()->startOfDay();
            // Date-only stays end at the start of checkout day. A timed stay
            // that ends after midnight still occupies part of that day.
            $lastBookedDay = match (true) {
                $booking->status === 'cancelled', $checkOut->lte($checkIn) => $checkIn->copy(),
                $endTime?->gt($checkOut) === true => $checkOut->copy(),
                default => $checkOut->copy()->subDay(),
            };
            if ($checkIn->lte($summaryEnd) && $lastBookedDay->gte($summaryStart)) {
                $bookingSummary[$booking->status]++;
            }
            if ($checkIn->lte($selectedDate) && $lastBookedDay->gte($selectedDate)) {
                $selectedBookings[] = $booking;
            }
            if ($showDateGrid) {
                $eventDay = ($checkIn->lt($rangeStart) ? $rangeStart : $checkIn)->copy();
                $eventEnd = $lastBookedDay->gt($rangeEnd) ? $rangeEnd : $lastBookedDay;
                for (; $eventDay->lte($eventEnd); $eventDay->addDay()) {
                    $eventsByDate[$eventDay->toDateString()][] = $booking;
                }
            }
        }

        $calendarDays = [];
        if ($showDateGrid) {
            for ($day = $rangeStart->copy(); $day->lte($rangeEnd); $day->addDay()) {
                $calendarDays[] = $day->copy();
            }
        }
        $selectedBookings = collect($selectedBookings)
            ->sortBy(fn (Booking $booking) => $booking->room?->name ?? '')
            ->values();

        if ($calendarView === 'year') {
            $previousDate = $selectedDate->copy()->subYearNoOverflow();
            $nextDate = $selectedDate->copy()->addYearNoOverflow();
        } elseif ($calendarView === 'week') {
            $previousDate = $selectedDate->copy()->subWeek();
            $nextDate = $selectedDate->copy()->addWeek();
        } elseif ($calendarView === 'day') {
            $previousDate = $selectedDate->copy()->subDay();
            $nextDate = $selectedDate->copy()->addDay();
        } else {
            $previousMonth = $month->copy()->subMonthNoOverflow();
            $nextMonth = $month->copy()->addMonthNoOverflow();
            $previousDate = $previousMonth->copy()->day(min($selectedDate->day, $previousMonth->daysInMonth));
            $nextDate = $nextMonth->copy()->day(min($selectedDate->day, $nextMonth->daysInMonth));
        }
        $previousMonth = $previousDate->copy()->startOfMonth();
        $nextMonth = $nextDate->copy()->startOfMonth();
        $periodLabel = match ($calendarView) {
            'year' => $month->format('Y'),
            'week' => $rangeStart->format('M j').' – '.$rangeEnd->format('M j, Y'),
            'day' => $selectedDate->format('l, F j, Y'),
            default => $month->format('F Y'),
        };
        $today = PropertyTime::today();

        return view('admin.calendar', compact(
            'bookingSummary', 'calendarDays', 'calendarView', 'eventsByDate',
            'month', 'nextDate', 'nextMonth', 'periodLabel', 'previousDate', 'previousMonth',
            'rooms', 'selectedDate', 'selectedBookings', 'selectedRoomId', 'today'
        ));
    }

    public function bookings(Request $request)
    {
        $this->refreshInventory();
        $period = $request->string('period', 'daily')->value();
        abort_unless(in_array($period, ['daily', 'weekly', 'monthly', 'yearly'], true), 404);

        $propertyNow = PropertyTime::now();
        $bookingQuery = $this->bookingListQuery($request)->with(['user', 'room', 'payments']);
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';
        $sort = $request->query('sort', 'booked');
        if ($sort === 'guest') {
            $bookingQuery->orderByRaw("LOWER(COALESCE(bookings.guest_name, (SELECT users.name FROM users WHERE users.id = bookings.user_id), '')) ".$direction);
        } elseif ($sort === 'stay') {
            $bookingQuery->orderBy('check_in', $direction)
                ->orderByRaw('CASE WHEN check_in_at IS NULL THEN 1 ELSE 0 END')->orderBy('check_in_at', $direction);
        } else {
            $bookingQuery->orderBy($sort === 'total' ? 'total_amount' : 'created_at', $direction);
        }
        $perPage = $request->integer('per_page', 25);
        $individualBookings = $bookingQuery->orderByDesc('id')
            ->paginate(in_array($perPage, [5, 10, 15, 25, 50, 100], true) ? $perPage : 25, ['*'], 'booking_page')
            ->withQueryString();
        $counts = Booking::query()->selectRaw(
            "COUNT(*) AS all_count,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status = 'confirmed' AND checked_in_at IS NULL AND checked_out_at IS NULL THEN 1 ELSE 0 END) AS confirmed,
            SUM(CASE WHEN status != 'cancelled' AND checked_in_at IS NOT NULL AND checked_out_at IS NULL THEN 1 ELSE 0 END) AS in_house,
            SUM(CASE WHEN status != 'cancelled' AND checked_out_at IS NOT NULL THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
            SUM(CASE WHEN status = 'confirmed' AND checked_in_at IS NULL AND check_in = ? THEN 1 ELSE 0 END) AS arriving,
            SUM(CASE WHEN status = 'confirmed' AND checked_in_at IS NOT NULL AND checked_out_at IS NULL AND check_out = ? THEN 1 ELSE 0 END) AS departing",
            [$propertyNow->toDateString(), $propertyNow->toDateString()]
        )->first();
        $roomOptions = Room::orderBy('name')->pluck('name', 'id');
        $guestUrls = $individualBookings->getCollection()->mapWithKeys(fn (Booking $booking) => [
            $booking->id => route('admin.guests.show', $this->guestToken($this->guestKey($booking))),
        ]);

        return view('admin.bookings', compact('individualBookings', 'counts', 'roomOptions', 'propertyNow', 'guestUrls'));
    }

    private function bookingListQuery(Request $request)
    {
        $query = Booking::query();
        $today = PropertyTime::now()->toDateString();
        $status = $request->string('status')->value();
        match ($status) {
            'in_house' => $query->where('status', '!=', 'cancelled')->whereNotNull('checked_in_at')->whereNull('checked_out_at'),
            'completed' => $query->where('status', '!=', 'cancelled')->whereNotNull('checked_out_at'),
            'confirmed' => $query->where('status', 'confirmed')->whereNull('checked_in_at')->whereNull('checked_out_at'),
            'pending', 'cancelled' => $query->where('status', $status),
            default => null,
        };
        if ($request->query('shift') === 'arriving') {
            $query->where('status', 'confirmed')->whereNull('checked_in_at')->whereDate('check_in', $today);
        }
        if ($request->query('shift') === 'departing') {
            $query->where('status', 'confirmed')->whereNotNull('checked_in_at')->whereNull('checked_out_at')->whereDate('check_out', $today);
        }
        if ($request->boolean('payment_pending')) {
            $query->where('status', '!=', 'cancelled')->where('payment_status', '!=', 'paid');
        }
        if ($request->boolean('checked_out_today')) {
            $query->whereDate('checked_out_at', $today);
        }
        if ($request->filled('arrival')) {
            $arrival = $request->string('arrival')->value();
            $query->where(fn ($dates) => $dates->whereDate('check_in', $arrival)->orWhereDate('check_out', $arrival));
        }
        foreach (['start' => '>=', 'end' => '<='] as $key => $operator) {
            $date = $request->string($key)->value();
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                $query->whereDate('check_in', $operator, $date);
            }
        }
        $payment = $request->string('payment')->value();
        if (in_array($payment, ['paid', 'partial', 'refunded'], true)) {
            $query->where('payment_status', $payment);
        } elseif ($payment === 'unpaid') {
            $query->where(fn ($status) => $status->whereNull('payment_status')->orWhereNotIn('payment_status', ['paid', 'partial', 'refunded']));
        }
        if ($request->integer('room') > 0) {
            $query->where('room_id', $request->integer('room'));
        }
        if ($request->filled('search')) {
            $search = '%'.mb_strtolower(mb_substr($request->string('search')->trim()->value(), 0, 100)).'%';
            $query->where(fn ($match) => $match->whereRaw('LOWER(reference) LIKE ?', [$search])
                ->orWhereRaw('LOWER(guest_name) LIKE ?', [$search])
                ->orWhereRaw('LOWER(guest_email) LIKE ?', [$search])
                ->orWhere('guest_phone', 'like', $search)
                ->orWhereHas('user', fn ($user) => $user->whereRaw('LOWER(name) LIKE ?', [$search])->orWhereRaw('LOWER(email) LIKE ?', [$search])));
        }
        return $query;
    }

    public function reviews()
    {
        return view('admin.reviews', [
            'reviews' => Review::with(['booking.room', 'user'])
                ->where('status', '!=', 'approved')
                ->latest('created_at')
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'pendingReviewCount' => Review::where('status', 'pending')->count(),
        ]);
    }

    public function showBooking(Request $request, Booking $booking)
    {
        $booking->load(['user', 'room', 'payments.recordedBy', 'activityLogs.user']);
        $financial = FinancialSummary::forBooking($booking);
        $backUrl = $request->query('from') === 'today'
            ? route('admin.frontdesk')
            : route('admin.bookings');

        if ($request->boolean('drawer')) {
            return response()->view('admin.partials.bookings-drawer-content', [
                'booking' => $booking, 'financial' => $financial, 'propertyNow' => PropertyTime::now(),
            ])->header('Cache-Control', 'private, no-store');
        }

        $checkoutExtraTotal = $booking->payments->where('status', 'paid')->where('method', 'cash')
            ->sum(fn (Payment $payment) => str_starts_with((string) $payment->notes, Payment::CHECKOUT_EXTRA_NOTE_PREFIX)
                ? (float) $payment->amount
                : 0);

        return view('admin.booking-show', compact('booking', 'financial', 'backUrl', 'checkoutExtraTotal'));
    }

    public function exportBookings(Request $request)
    {
        $query = $this->bookingListQuery($request)->with(['user', 'room']);
        if ($request->filled('selected')) {
            $ids = array_slice(explode(',', $request->string('selected')->value()), 0, 100);
            $query->whereKey(array_values(array_filter($ids, 'ctype_digit')));
        }
        $filename = 'carolina-bookings-'.now()->format('Y-m-d').'.csv';
        $this->audit($request->user()->id, 'booking_exported', 'Booking CSV exported.', $request->user(), [], ['filters' => $request->only(['status', 'shift', 'arrival', 'start', 'end', 'payment', 'room', 'search', 'selected'])]);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Guest', 'Email', 'Phone', 'Room', 'Room rate at booking', 'Check-in', 'Check-out', 'Status', 'Payment status', 'Total']);
            $query->chunkById(200, function ($bookings) use ($out) {
                foreach ($bookings as $booking) {
                    fputcsv($out, array_map(fn ($value) => $this->csvValue($value), [
                        $booking->reference, $booking->guest_name ?? $booking->user?->name, $booking->guest_email ?? $booking->user?->email, $booking->guest_phone,
                        $booking->room?->name, $booking->room_rate_at_booking ?? 'Not recorded', $booking->check_in_at?->toIso8601String() ?? $booking->check_in->toDateString(), $booking->check_out_at?->toIso8601String() ?? $booking->check_out->toDateString(),
                        $booking->status, $booking->payment_status, $booking->total_amount,
                    ]));
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function search(Request $request)
    {
        $query = trim($request->validate(['q' => 'nullable|string|max:80'])['q'] ?? '');
        $groups = ['Bookings' => [], 'Guests' => [], 'Rooms' => []];
        $staff = $request->user();
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($query)).'%';

        if (mb_strlen($query) >= 2) {
            $matches = fn ($builder, $column) => $builder->whereRaw("LOWER($column) LIKE ? ESCAPE '!'", [$pattern]);
            if (AdminPermissions::allows($staff, 'bookings')) {
                $groups['Bookings'] = Booking::where(fn ($builder) => $matches($builder, 'reference')
                    ->orWhere(fn ($builder) => $matches($builder, 'guest_name')))
                    ->latest('id')->limit(5)->get(['id', 'reference', 'guest_name'])
                    ->map(fn ($booking) => ['label' => $booking->reference.' · '.($booking->guest_name ?: 'Guest'), 'url' => route('admin.bookings.show', $booking)]);
            }
            if (AdminPermissions::allows($staff, 'guests')) {
                $groups['Guests'] = Booking::with('user:id,name,email')
                    ->where(fn ($builder) => $matches($builder, 'guest_name')
                        ->orWhere(fn ($builder) => $matches($builder, 'guest_email'))
                        ->orWhereHas('user', fn ($builder) => $matches($builder, 'name')))
                    ->latest('id')->limit(50)->get(['id', 'user_id', 'guest_name', 'guest_email', 'guest_phone'])
                    ->unique(fn ($booking) => $this->guestKey($booking))->take(5)->values()
                    ->map(fn ($booking) => [
                        'label' => $booking->guest_name ?: ($booking->user?->name ?? 'Guest'),
                        'url' => route('admin.guests.show', $this->guestToken($this->guestKey($booking))),
                    ]);
            }
            if (AdminPermissions::allows($staff, 'rooms')) {
                $groups['Rooms'] = $matches(Room::query()->where('is_active', true), 'name')
                    ->orderBy('name')->limit(5)->get(['id', 'name'])
                    ->map(fn ($room) => ['label' => $room->name, 'url' => route('admin.rooms.checklist', $room)]);
            }
        }

        return response()->json($groups)->header('Cache-Control', 'private, no-store');
    }

    public function guests(Request $request)
    {
        $search = trim($request->string('search')->toString());
        $accountFilter = $request->string('account')->toString();
        $accountFilter = in_array($accountFilter, ['with', 'without'], true) ? $accountFilter : 'all';

        $groups = Booking::with('user')->latest()->get()->groupBy(fn (Booking $booking) => $this->guestKey($booking))->map(function ($bookings, $key) {
            $latest = $bookings->first();

            return (object) [
                'token' => $this->guestToken($key),
                'name' => $latest->guest_name ?? $latest->user?->name ?? 'Guest',
                'email' => $latest->guest_email ?? $latest->user?->email,
                'phone' => $latest->guest_phone,
                'bookings' => $bookings->count(),
                'latest' => $latest,
                'hasAccount' => $bookings->contains(fn (Booking $booking) => $booking->user !== null),
            ];
        })->values();

        if ($search !== '') {
            $needle = strtolower($search);
            $groups = $groups->filter(fn ($guest) => str_contains(strtolower($guest->name.' '.$guest->email.' '.$guest->phone), $needle));
        }

        $withAccount = $groups->where('hasAccount', true);
        $withoutAccount = $groups->where('hasAccount', false);
        $accountCounts = ['all' => $groups->count(), 'with' => $withAccount->count(), 'without' => $withoutAccount->count()];
        $groups = match ($accountFilter) {
            'with' => $withAccount,
            'without' => $withoutAccount,
            default => $groups,
        };

        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 15;
        $guests = new LengthAwarePaginator($groups->forPage($page, $perPage)->values(), $groups->count(), $perPage, $page, ['path' => route('admin.guests'), 'query' => $request->only(['search', 'account'])]);

        return view('admin.guests', compact('guests', 'search', 'accountFilter', 'accountCounts'));
    }

    public function showGuest(Request $request, string $guest)
    {
        $key = $this->guestKeyFromToken($guest);
        $bookings = Booking::with('user:id,name,email')->latest()->get()
            ->filter(fn (Booking $booking) => $this->guestKey($booking) === $key)->values();
        abort_if($bookings->isEmpty(), 404);
        $bookings->load(['room', 'payments']);
        $latest = $bookings->first();
        $notes = GuestNote::with('author')->where('guest_key', $key)->latest()->get();
        $restriction = GuestRestriction::with('createdBy')->where('guest_key', $key)->whereNull('removed_at')->first();

        return view('admin.guest-show', ['guestKey' => $key, 'guestToken' => $guest, 'guest' => $latest, 'bookings' => $bookings, 'notes' => $notes, 'restriction' => $restriction]);
    }

    public function storeGuestNote(Request $request, string $guest)
    {
        $key = $this->guestKeyFromToken($guest);
        $data = $request->validate(['content' => 'required|string|max:2000']);
        $note = GuestNote::create(['guest_key' => $key, 'author_id' => $request->user()->id, 'content' => trim($data['content'])]);
        $this->audit($request->user()->id, 'guest_note_added', 'Guest note added.', $note, [], ['guest_key' => $key]);

        return back()->with('success', 'Guest note saved.');
    }

    public function updateGuestRestriction(Request $request, string $guest)
    {
        $key = $this->guestKeyFromToken($guest);
        $data = $request->validate(['action' => 'required|in:restrict,remove', 'reason' => 'nullable|string|max:500']);
        $restriction = GuestRestriction::firstOrNew(['guest_key' => $key]);
        if ($data['action'] === 'restrict') {
            $reason = trim((string) ($data['reason'] ?? ''));
            if ($reason === '') {
                return back()->withErrors(['reason' => 'Provide an internal reason for this booking restriction.']);
            }
            $restriction->fill(['reason' => $reason, 'created_by' => $request->user()->id, 'removed_at' => null, 'removed_by' => null])->save();
            $this->audit($request->user()->id, 'guest_restriction_added', 'Guest booking restriction added.', $restriction, [], ['guest_key' => $key]);

            return back()->with('success', 'Guest booking restriction added.');
        }
        if ($restriction->exists) {
            $restriction->update(['removed_at' => now(), 'removed_by' => $request->user()->id]);
            $this->audit($request->user()->id, 'guest_restriction_removed', 'Guest booking restriction removed.', $restriction, [], ['guest_key' => $key]);
        }

        return back()->with('success', 'Guest booking restriction removed.');
    }

    public function updateReview(Request $request, Review $review)
    {
        abort_unless($request->user()->canManageBookings(), 403, 'Your staff role cannot moderate reviews.');
        $approving = $request->input('status') === 'approved';
        $data = $request->validate([
            'status' => 'required|in:approved,hidden',
            'guest_name' => 'prohibited',
            'comment' => 'prohibited',
            'privacy_checked' => 'prohibited',
        ]);
        $review->update([
            'status' => $data['status'],
            'approved_at' => $approving ? now() : null,
            'approved_by' => $approving ? $request->user()->id : null,
        ]);
        $this->log($review->booking, $request->user()->id, 'review_'.$data['status'], 'Guest review '.$data['status'].' by staff.');

        return back()->with('success', 'Review '.$data['status'].'.');
    }

    public function account()
    {
        return view('admin.account', [
            'rateApprovalEmail' => RateApprovalSetting::query()->find(1)?->recipient_email ?: config('mail.room_price_owner_address'),
        ]);
    }

    public function updateAccountEmail(Request $request)
    {
        $user = $request->user();
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);
        $email = Str::lower(trim($data['email']));
        $before = ['name' => $user->name, 'email' => $user->email];
        $changed = Str::lower($user->email) !== $email;
        $user->name = trim($data['name']);
        if ($changed) {
            $user->email = $email;
            $user->email_verified_at = null;
        }
        $user->save();
        $this->audit($user->id, 'staff_account_updated', 'Staff member updated their account details.', $user, $before, ['name' => $user->name, 'email' => $user->email]);

        if ($changed) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $exception) {
                report($exception);

                return back()->with('success', 'Account updated. The new email is saved; use the verification page to request another verification link.');
            }

            return back()->with('success', 'Account updated. Check the new email address for a verification link.');
        }

        return back()->with('success', 'Account details saved.');
    }

    public function updateRateApprovalEmail(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only Organization Admins can change the rate approval inbox.');

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'recipient_email' => ['required', 'email:rfc', 'max:255'],
        ]);
        $setting = RateApprovalSetting::query()->find(1);
        $before = ['recipient_email' => $setting?->recipient_email ?: config('mail.room_price_owner_address')];
        $setting = RateApprovalSetting::query()->updateOrCreate(
            ['id' => 1],
            ['recipient_email' => Str::lower(trim($data['recipient_email'])), 'updated_by' => $request->user()->id]
        );
        $this->audit($request->user()->id, 'rate_approval_email_updated', 'Organization Admin changed the room rate approval inbox.', $setting, $before, [
            'recipient_email' => $setting->recipient_email,
        ]);

        return back()->with('success', 'Rate approval inbox updated. New rate requests will be sent to the new address; existing requests keep their original recipient.');
    }

    public function updateAccountPassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $user = $request->user();
        $user->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => Str::random(60),
        ])->save();
        Auth::logoutOtherDevices($data['password']);
        $request->session()->regenerate();
        $this->audit($user->id, 'staff_password_updated', 'Staff member changed their account password.', $user);

        return back()->with('success', 'Password changed. Other signed-in sessions have been signed out.');
    }

    public function reports(Request $request)
    {
        $this->refreshInventory();
        $reportableBooking = static fn (Booking $booking): bool =>
            ! $booking->hasExpiredHold() && ! $booking->isExpiredHoldRecord();
        $period = $request->string('period', 'daily')->value();
        $metric = $request->string('metric', 'payments')->value();
        if ($metric === 'earnings') {
            $metric = 'payments';
        } // retain old shared links without retaining misleading wording
        abort_unless(in_array($period, ['today', 'daily', 'weekly', 'monthly', 'yearly', 'custom'], true), 404);
        abort_unless(in_array($metric, ['payments', 'bookings', 'guests'], true), 404);

        try {
            $range = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        } catch (ValidationException $exception) {
            if ($period !== 'custom') {
                throw $exception;
            }

            return redirect()
                ->route('admin.reports', ['metric' => $metric, 'period' => 'monthly'])
                ->withInput($request->only(['from', 'to']))
                ->withErrors($exception->errors());
        }

        $customWeeklyBuckets = false;
        $customBucketKeyForDate = null;
        if ($period === 'custom') {
            $rangeErrors = [];
            if (empty($range['from'])) {
                $rangeErrors['from'] = 'Choose a start date for the custom report.';
            }
            if (empty($range['to'])) {
                $rangeErrors['to'] = 'Choose an end date for the custom report.';
            }

            if ($rangeErrors !== []) {
                return redirect()
                    ->route('admin.reports', ['metric' => $metric, 'period' => 'monthly'])
                    ->withInput($request->only(['from', 'to']))
                    ->withErrors($rangeErrors);
            }

            $from = Carbon::parse($range['from'])->startOfDay();
            $to = Carbon::parse($range['to'])->endOfDay();
            $lastAllowedDay = $from->copy()->addMonthsNoOverflow(3);
            if (Carbon::parse($range['to'])->startOfDay()->gt($lastAllowedDay)) {
                return redirect()
                    ->route('admin.reports', ['metric' => $metric, 'period' => 'monthly'])
                    ->withInput($request->only(['from', 'to']))
                    ->withErrors(['to' => 'Choose a custom report range of three months or less.']);
            }
            $customWeeklyBuckets = $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) > 13;
            if ($customWeeklyBuckets) {
                $customBucketKeyForDate = static function (Carbon $date) use ($from): string {
                    $start = $from->copy()->startOfDay();
                    $daysFromStart = (int) $start->diffInDays($date->copy()->startOfDay());

                    return $start->addDays(intdiv($daysFromStart, 7) * 7)->toDateString();
                };
                $bucketStarts = collect();
                for ($bucketStart = $from->copy()->startOfDay(); $bucketStart->lte($to); $bucketStart->addDays(7)) {
                    $bucketStarts->push($bucketStart->copy());
                }
                $keys = $bucketStarts->map(fn (Carbon $date) => $date->toDateString());
                $labels = $bucketStarts->map(fn (Carbon $date) => $date->format('M j'));
            } else {
                $dates = collect(CarbonPeriod::create($from, '1 day', $to))->map(fn (Carbon $date) => $date->copy());
                $keys = $dates->map(fn (Carbon $date) => $date->toDateString());
                $labels = $dates->map(fn (Carbon $date) => $date->format('M j'));
            }
            $periodStart = $from;
            $periodEnd = $to;
            $chartAxisLabels = $labels;
            $bookings = Booking::with(['user', 'room', 'payments'])->whereBetween('created_at', [$periodStart, $periodEnd])->get()->filter($reportableBooking)->values();
            $grouped = $bookings->groupBy(fn (Booking $booking) => $customWeeklyBuckets
                ? $customBucketKeyForDate($booking->created_at)
                : $booking->created_at->toDateString());
        } else {
            [$dates, $keys, $labels] = $this->reportPeriods($period);
            $chartAxisLabels = $labels;
            if ($period === 'today') {
                $hourStarts = collect(range(0, Carbon::now('Asia/Manila')->hour))->map(
                    fn (int $hour) => $dates->first()->copy()->setTimezone('Asia/Manila')->startOfDay()->addHours($hour)
                );
                $keys = $hourStarts->map(fn (Carbon $date) => $date->format('Y-m-d H'));
                $labels = $hourStarts->map(fn (Carbon $date) => $date->format('g A'));
                $lastHourIndex = $hourStarts->count() - 1;
                $chartAxisLabels = $hourStarts->map(fn (Carbon $date, int $index) => $index % 4 === 0 || $index === $lastHourIndex ? $date->format('g A') : '');
                $propertyToday = $dates->first()->copy();
                $periodStart = $propertyToday->copy()->startOfDay()->setTimezone('UTC');
                $periodEnd = $propertyToday->copy()->endOfDay()->setTimezone('UTC');
            } else {
                $periodStart = $dates->first();
                $periodEnd = now()->endOfDay();
            }
            $bookings = Booking::with(['user', 'room', 'payments'])->whereBetween('created_at', [$periodStart, $periodEnd])->get()->filter($reportableBooking)->values();
            $grouped = $bookings->groupBy(fn (Booking $booking) => $period === 'today'
                ? $booking->created_at->copy()->setTimezone('Asia/Manila')->format('Y-m-d H')
                : $this->reportKey($booking->created_at, $period));
        }
        $paymentStart = $periodStart;
        $paymentEnd = $periodEnd;
        $overallCosts = ['inventory' => 0.0, 'operations' => 0.0];
        $costBuckets = [];
        $paymentBucket = fn (Carbon $date) => $period === 'custom'
            ? ($customWeeklyBuckets ? $customBucketKeyForDate($date) : $date->toDateString())
            : ($period === 'today' ? $date->copy()->setTimezone('Asia/Manila')->format('Y-m-d H') : $this->reportKey($date, $period));
        if ($metric === 'payments') {
            $stockFrom = $period === 'today' ? $paymentStart->copy()->setTimezone('Asia/Manila') : $paymentStart;
            $stockTo = $period === 'today' ? $paymentEnd->copy()->setTimezone('Asia/Manila') : $paymentEnd;
            $inventoryCosts = \App\Support\DashboardTrends::stockExpenseEntries($stockFrom, $stockTo->copy()->addMicrosecond())
                ->selectRaw('movement_date, created_at, COALESCE(total_cost, unit_price * stock_delta, 0) AS amount')->get();
            $operationsCosts = DB::table('room_work_orders')
                ->where('status', 'complete')
                ->whereBetween('completed_at', [$paymentStart, $paymentEnd])
                ->selectRaw('completed_at, COALESCE(actual_cost, repair_cost, 0) AS amount')->get();
            $operationsCosts = $operationsCosts->concat(DB::table('property_damage_reports')
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('inventory_movements')->whereColumn('damage_report_id', 'property_damage_reports.id'))
                ->whereBetween('resolved_at', [$paymentStart, $paymentEnd])
                ->whereNotNull('actual_cost')
                ->selectRaw('resolved_at AS completed_at, actual_cost AS amount')->get());
            foreach (['inventory' => $inventoryCosts, 'operations' => $operationsCosts] as $type => $entries) {
                foreach ($entries as $entry) {
                    $date = Carbon::parse($entry->created_at ?? $entry->completed_at, 'UTC')->setTimezone($stockFrom->getTimezone());
                    // A recorded movement date takes precedence over data entry time.
                    if ($type === 'inventory' && $entry->movement_date && $entry->movement_date !== $date->toDateString()) {
                        $date = Carbon::parse($entry->movement_date, $stockFrom->getTimezone());
                    }
                    $key = $paymentBucket($date);
                    $overallCosts[$type] += (float) $entry->amount;
                    $costBuckets[$key] = ($costBuckets[$key] ?? 0) + (float) $entry->amount;
                }
            }
        }
        $paymentGroups = $metric === 'payments'
            ? Payment::with(['booking.user', 'booking.room'])
                ->whereIn('status', ['paid', 'refunded'])
                ->whereBetween('paid_at', [$paymentStart, $paymentEnd])->get()
                ->groupBy(fn (Payment $payment) => $paymentBucket($payment->paid_at))
            : collect();
        $values = $keys->map(function (string $key) use ($grouped, $paymentGroups, $metric) {
            $items = $grouped->get($key, collect());

            return match ($metric) {
                'payments' => (float) $paymentGroups->get($key, collect())->sum(fn (Payment $payment) => $payment->status === 'refunded' ? -$payment->amount : $payment->amount),
                default => $items->count(),
            };
        });
        $titles = ['payments' => ['Payments collected', 'Net collected payments'], 'bookings' => ['Total bookings', 'Bookings'], 'guests' => ['Guest bookings', 'Bookings']];
        $guestGroups = $metric === 'guests' ? $bookings->groupBy(fn (Booking $booking) => $this->guestKey($booking)) : collect();
        $durationForBooking = static function (Booking $booking): ?array {
            if ($booking->check_in_at && $booking->check_out_at) {
                return [
                    'booking' => $booking,
                    'hours' => max(0, ($booking->check_out_at->getTimestamp() - $booking->check_in_at->getTimestamp()) / 3600),
                    'basis' => 'Recorded check-in and check-out',
                ];
            }

            if ($booking->booking_type === 'hourly' && (int) $booking->hours > 0) {
                return ['booking' => $booking, 'hours' => (float) $booking->hours, 'basis' => 'Saved hourly duration'];
            }

            return (int) $booking->nights > 0
                ? ['booking' => $booking, 'hours' => (float) $booking->nights * 24, 'basis' => 'Booked nights']
                : null;
        };
        $durationBookingDetails = $metric === 'guests' ? $bookings->map($durationForBooking)->filter()->values() : collect();
        $durationHours = $durationBookingDetails->pluck('hours');

        $financialMetrics = array_merge(
            FinancialSummary::forBookings($bookings),
            ['period_ledger' => FinancialSummary::forPayments($paymentGroups->flatten())]
        );

        if ($request->query('export') === 'csv') {
            $filename = 'carolina-report-'.$metric.'-'.$period.'-'.now()->format('Y-m-d').'.csv';
            $this->audit($request->user()->id, 'report_csv_exported', 'Admin report CSV exported.', $request->user(), [], [
                'metric' => $metric,
                'period' => $period,
                'range' => $range,
            ]);

            return response()->streamDownload(function () use ($metric, $bookings, $paymentGroups) {
                $out = fopen('php://output', 'w');
                if ($metric === 'payments') {
                    fputcsv($out, ['Payment date', 'Booking reference', 'Guest', 'Room', 'Payment status', 'Payment method', 'Amount (PHP)', 'Net impact (PHP)']);
                    $paidTotal = 0.0;
                    $refundTotal = 0.0;
                    foreach ($paymentGroups->flatten()->sortBy('paid_at') as $payment) {
                        $amount = (float) $payment->amount;
                        $isRefund = $payment->status === 'refunded';
                        $paidTotal += $isRefund ? 0 : $amount;
                        $refundTotal += $isRefund ? $amount : 0;
                        $booking = $payment->booking;
                        fputcsv($out, array_map(fn ($value) => $this->csvValue($value), [
                            $payment->paid_at?->toIso8601String(),
                            $booking?->reference,
                            $booking?->guest_name ?? $booking?->user?->name ?? 'Guest',
                            $booking?->room?->name,
                            $payment->status,
                            $payment->method,
                            number_format($amount, 2, '.', ''),
                            number_format($isRefund ? -$amount : $amount, 2, '.', ''),
                        ]));
                    }
                    fputcsv($out, []);
                    fputcsv($out, ['TOTALS']);
                    fputcsv($out, ['Total paid (PHP)', number_format($paidTotal, 2, '.', '')]);
                    fputcsv($out, ['Total refunded (PHP)', number_format($refundTotal, 2, '.', '')]);
                    fputcsv($out, ['Net collected (PHP)', number_format($paidTotal - $refundTotal, 2, '.', '')]);
                } else {
                    fputcsv($out, ['Booking date', 'Booking reference', 'Guest', 'Email', 'Room', 'Check-in', 'Check-out', 'Status', 'Booking total (PHP)', 'Amount paid (PHP)', 'Refunds (PHP)', 'Net collected (PHP)', 'Remaining balance (PHP)']);
                    $totals = ['booking' => 0.0, 'paid' => 0.0, 'refunds' => 0.0, 'net' => 0.0, 'balance' => 0.0];
                    foreach ($bookings->sortByDesc('created_at') as $booking) {
                        $financial = FinancialSummary::forBooking($booking);
                        $totals['booking'] += $financial['booking_value'];
                        $totals['paid'] += $financial['paid'];
                        $totals['refunds'] += $financial['refunds'];
                        $totals['net'] += $financial['net_collected'];
                        $totals['balance'] += $financial['outstanding'];
                        fputcsv($out, array_map(fn ($value) => $this->csvValue($value), [
                            $booking->created_at?->toIso8601String(),
                            $booking->reference,
                            $booking->guest_name ?? $booking->user?->name ?? 'Guest',
                            $booking->guest_email ?? $booking->user?->email,
                            $booking->room?->name,
                            $booking->check_in_at?->toIso8601String() ?? $booking->check_in?->toDateString(),
                            $booking->check_out_at?->toIso8601String() ?? $booking->check_out?->toDateString(),
                            $booking->status,
                            number_format($financial['booking_value'], 2, '.', ''),
                            number_format($financial['paid'], 2, '.', ''),
                            number_format($financial['refunds'], 2, '.', ''),
                            number_format($financial['net_collected'], 2, '.', ''),
                            number_format($financial['outstanding'], 2, '.', ''),
                        ]));
                    }
                    fputcsv($out, []);
                    fputcsv($out, ['TOTALS', '', '', '', '', '', '', '', number_format($totals['booking'], 2, '.', ''), number_format($totals['paid'], 2, '.', ''), number_format($totals['refunds'], 2, '.', ''), number_format($totals['net'], 2, '.', ''), number_format($totals['balance'], 2, '.', '')]);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $checkoutPeriodStart = $period === 'today'
            ? Carbon::parse(PropertyTime::today(), 'UTC')->startOfDay()
            : $periodStart;
        $checkoutPeriodEnd = $period === 'today'
            ? $checkoutPeriodStart->copy()->endOfDay()
            : $periodEnd;

        $completedBookings = $metric === 'bookings'
            ? Booking::with(['user', 'room'])
                ->whereNotNull('checked_out_at')
                ->whereBetween('checked_out_at', [$checkoutPeriodStart, $checkoutPeriodEnd])
                ->orderByDesc('checked_out_at')
                ->get()
            : collect();
        $bookingReportMetrics = $metric === 'bookings' ? [
            'total' => $bookings->count(),
            'cancelled' => $bookings->where('status', 'cancelled')->count(),
            'roomsBooked' => $bookings->where('status', '!=', 'cancelled')->pluck('room_id')->unique()->count(),
            'completed' => $completedBookings->count(),
        ] : null;
        $days = $period === 'today' ? 1
            : (int) $periodStart->copy()->startOfDay()->diffInDays($periodEnd->copy()->startOfDay()) + 1;
        $previousStart = $periodStart->copy()->subDays($days);
        $previous = Booking::query()->where('created_at', '>=', $previousStart)->where('created_at', '<', $periodStart);
        $previousGuestKeys = $earlierKeys = $priorKeys = $priorBookings = collect();
        if ($metric === 'guests') {
            $priorBookings = (clone $previous)->with(['user:id,email', 'payments'])->get()->filter($reportableBooking)->values();
            $priorKeys = $priorBookings->map(fn (Booking $booking) => $this->guestKey($booking))->unique();
            $earlierKeys = Booking::with(['user:id,email', 'payments'])->where('created_at', '<', $previousStart)->get()
                ->filter($reportableBooking)->map(fn (Booking $booking) => $this->guestKey($booking))->unique()->flip();
            $previousGuestKeys = $earlierKeys->union($priorKeys->values()->flip());
        }
        $guestReportMetrics = $metric === 'guests' ? [
            'total' => $guestGroups->count(),
            'new' => $guestGroups->keys()->filter(fn (string $key) => ! $previousGuestKeys->has($key))->count(),
            'returning' => $guestGroups->keys()->filter(fn (string $key) => $previousGuestKeys->has($key))->count(),
            'averageDurationHours' => $durationHours->isNotEmpty() ? round((float) $durationHours->avg(), 1) : null,
        ] : null;
        if ($metric === 'bookings') {
            $currentCounts = $bookingReportMetrics;
            $previousBookings = (clone $previous)->with('payments')->get()->filter($reportableBooking)->values();
            $previousCounts = [
                'total' => $previousBookings->count(),
                'cancelled' => $previousBookings->where('status', 'cancelled')->count(),
                'roomsBooked' => $previousBookings->where('status', '!=', 'cancelled')->pluck('room_id')->unique()->count(),
                'completed' => Booking::query()->where('checked_out_at', '>=', $checkoutPeriodStart->copy()->subDays($days))
                    ->where('checked_out_at', '<', $checkoutPeriodStart)->count(),
            ];
        } elseif ($metric === 'guests') {
            $currentCounts = $guestReportMetrics;
            $returning = $priorKeys->filter(fn (string $key) => $earlierKeys->has($key))->count();
            $priorHours = $priorBookings->map($durationForBooking)->filter()->pluck('hours');
            $previousCounts = [
                'total' => $priorKeys->count(),
                'new' => $priorKeys->count() - $returning,
                'returning' => $returning,
                'averageDurationHours' => $priorHours->isEmpty() ? null : round((float) $priorHours->avg(), 1),
            ];
        } else {
            $ledger = $financialMetrics['period_ledger'];
            $priorLedger = FinancialSummary::forPayments(Payment::query()->whereIn('status', ['paid', 'refunded'])
                ->where('paid_at', '>=', $previousStart)->where('paid_at', '<', $periodStart)->get(['status', 'amount']));
            $currentCounts = ['paid' => $ledger['paid'], 'refunded' => $ledger['refunds'], 'net' => $ledger['net_collected']];
            $previousCounts = ['paid' => $priorLedger['paid'], 'refunded' => $priorLedger['refunds'], 'net' => $priorLedger['net_collected']];
        }

        $reportChanges = [];
        foreach ($previousCounts as $key => $baseline) {
            $current = $currentCounts[$key];
            $change = $current !== null && $baseline !== null && abs($baseline) > 0.0001
                ? round(100 * ($current - $baseline) / abs($baseline), 1) : null;
            $reportChanges[$key] = [
                'direction' => $change > 0 ? 'up' : ($change < 0 ? 'down' : 'neutral'),
                'label' => $current === null ? 'No current-period data' : ($change === null ? 'No prior-period baseline'
                    : ($change > 0 ? '↑ +' : ($change < 0 ? '↓ ' : '')) . number_format($change, 1)
                        . '% vs previous ' . $days . ($days === 1 ? ' day' : ' days')),
            ];
        }
        $reportPaymentEntries = $paymentGroups->flatten()->sortByDesc('paid_at')->values();
        $roomBookingDetails = $metric === 'bookings'
            ? $bookings->where('status', '!=', 'cancelled')->groupBy('room_id')->map(function ($roomBookings) {
                $first = $roomBookings->first();

                return [
                    'room' => $first->room?->name ?? 'No room assigned',
                    'bookings' => $roomBookings->count(),
                    'guests' => $roomBookings->map(fn (Booking $booking) => $booking->guest_name ?? $booking->user?->name ?? 'Guest')->unique()->implode(', '),
                ];
            })->sortBy('room')->values()
            : collect();
        $guestReportDetails = $metric === 'guests'
            ? $guestGroups->map(function ($guestBookings, string $guestKey) use ($previousGuestKeys) {
                $orderedBookings = $guestBookings->sortBy('created_at');
                $first = $orderedBookings->first();
                $latest = $orderedBookings->last();

                return [
                    'name' => $latest->guest_name ?? $latest->user?->name ?? 'Guest',
                    'email' => $latest->guest_email ?? $latest->user?->email,
                    'bookings' => $guestBookings->count(),
                    'rooms' => $guestBookings->map(fn (Booking $booking) => $booking->room?->name)->filter()->unique()->implode(', '),
                    'first_booking' => $first->created_at,
                    'latest_booking' => $latest->created_at,
                    'returning' => $previousGuestKeys->has($guestKey),
                ];
            })->sortBy('name')->values()
            : collect();
        $outstandingBookingDetails = $metric === 'payments'
            ? $bookings->map(fn (Booking $booking) => [
                'booking' => $booking,
                'financial' => FinancialSummary::forBooking($booking),
            ])->filter(fn (array $details) => $details['financial']['outstanding'] > 0.001)->values()
            : collect();

        return view('admin.reports', [
            'metric' => $metric,
            'period' => $period,
            'range' => $range,
            'metricTitle' => $titles[$metric][0],
            'chartTitle' => $titles[$metric][1],
            'total' => $values->sum(),
            'chartLabels' => $labels,
            'chartAxisLabels' => $chartAxisLabels,
            'chartValues' => $values,
            'paymentChartSeries' => $metric === 'payments' ? [
                'paid' => $keys->map(fn ($key) => $paymentGroups->get($key, collect())->where('status', 'paid')->sum('amount')),
                'refunded' => $keys->map(fn ($key) => $paymentGroups->get($key, collect())->where('status', 'refunded')->sum('amount')),
                'net' => $values,
                'overall' => $keys->map(fn ($key, $index) => round($values[$index] - ($costBuckets[$key] ?? 0), 2)),
            ] : [],
            'chartGrouping' => $period === 'custom' ? ($customWeeklyBuckets ? 'weekly' : 'daily') : $period,
            'bookings' => $bookings,
            'latestBookings' => $bookings->sortByDesc('created_at')->take(5)->values(),
            'bookingReportMetrics' => $bookingReportMetrics,
            'reportChanges' => $reportChanges,
            'guestReportMetrics' => $guestReportMetrics,
            'completedBookings' => $completedBookings,
            'roomBookingDetails' => $roomBookingDetails,
            'guestReportDetails' => $guestReportDetails,
            'durationBookingDetails' => $durationBookingDetails,
            'financialMetrics' => $financialMetrics,
            'overallCosts' => $overallCosts,
            'reportPaymentEntries' => $reportPaymentEntries,
            'outstandingBookingDetails' => $outstandingBookingDetails,
        ]);
    }

    public function activity(Request $request)
    {
        return view('admin.activity', [
            'logs' => ActivityLog::with(['booking.room', 'user'])->latest()->paginate(30)->withQueryString(),
        ]);
    }

    public function staff(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only Organization Admins can manage staff roles.');

        return view('admin.staff', [
            'staff' => User::where('is_admin', true)
                ->orWhereIn('staff_role', [...array_keys(AdminPermissions::STAFF_ACCOUNT_ROLES), 'repair'])
                ->orderByDesc('is_admin')->orderBy('name')->get(),
            'staffRoles' => AdminPermissions::STAFF_ACCOUNT_ROLES,
        ]);
    }

    public function storeStaff(Request $request)
    {
        abort_unless(AdminPermissions::allows($request->user(), 'staff'), 403);

        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users')],
            'staff_role' => ['required', Rule::in(array_keys(AdminPermissions::STAFF_ACCOUNT_ROLES))],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed', function ($attribute, $value, $fail) {
                if (is_string($value) && (strlen($value) > 72 || str_contains($value, chr(0)))) {
                    $fail('Choose a shorter password using standard characters.');
                }
            }],
        ]);

        $member = DB::transaction(function () use ($request, $data) {
            $member = User::create($data);
            $this->audit($request->user()->id, 'staff_account_created', 'Staff account created.', $member, [], [
                'staff_role' => $member->staff_role,
            ]);

            return $member;
        });

        return to_route('admin.staff')->with('success', "Staff account created for {$member->name}.");
    }

    public function sendStaffPasswordReset(Request $request, User $user)
    {
        abort_unless(AdminPermissions::allows($request->user(), 'staff')
            && ! $user->isAdmin() && isset(AdminPermissions::STAFF_ACCOUNT_ROLES[$user->staff_role]), 403);

        try {
            $status = Password::sendResetLink(['id' => $user->id, 'email' => $user->email]);
        } catch (\Throwable $exception) {
            Log::warning('Staff password reset email failed.', ['staff_id' => $user->id, 'exception_type' => get_class($exception)]);

            return back()->withErrors(['staff_reset' => 'The reset email could not be sent. Try again later.']);
        }

        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', 'Password reset email queued for '.$user->name.'.')
            : back()->withErrors(['staff_reset' => __($status)]);
    }

    public function updateStaffRole(Request $request, User $user)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only Organization Admins can manage staff roles.');
        abort_unless((isset(AdminPermissions::STAFF_ACCOUNT_ROLES[$user->staff_role]) || $user->staff_role === 'repair') && ! $user->isAdmin(), 403);
        $role = $request->validate([
            'staff_role' => ['required', Rule::in(array_keys(AdminPermissions::STAFF_ACCOUNT_ROLES))],
        ])['staff_role'];
        $before = $user->only(['staff_role', 'is_admin']);
        $user->update(['staff_role' => $role]);
        $this->audit($request->user()->id, 'staff_role_updated', 'Staff role updated.', $user, $before, $user->fresh()->only(['staff_role', 'is_admin']));

        return back()->with('success', $user->name."'s staff role was updated.");
    }

    public function updateRoomStatus(Request $request, Room $room)
    {
        abort_unless($request->user()->canManageRooms(), 403, 'Your staff role cannot manage room operations.');
        // Housekeeping uses one work date with a start and finish hour. Keep the
        // older separate-date fields working for the administrator room tools.
        if (! $request->filled('operational_starts_at') && $request->filled('operational_date') && $request->filled('operational_start_time')) {
            $request->merge(['operational_starts_at' => $request->input('operational_date').' '.$request->input('operational_start_time')]);
        }
        if (! $request->filled('operational_until') && $request->filled('operational_date') && $request->filled('operational_end_time')) {
            $request->merge(['operational_until' => $request->input('operational_date').' '.$request->input('operational_end_time')]);
        }
        if (! $request->filled('operational_starts_at') && $request->filled('operational_start_date') && $request->filled('operational_start_time')) {
            $request->merge(['operational_starts_at' => $request->input('operational_start_date').' '.$request->input('operational_start_time')]);
        }
        if (! $request->filled('operational_until') && $request->filled('operational_end_date') && $request->filled('operational_end_time')) {
            $request->merge(['operational_until' => $request->input('operational_end_date').' '.$request->input('operational_end_time')]);
        }
        $data = $request->validate([
            'operational_status' => 'required|in:available,cleaning,maintenance',
            'operational_starts_at' => 'nullable|date',
            'operational_until' => 'nullable|date|after:operational_starts_at',
            'operational_date' => 'nullable|date',
            'operational_start_date' => 'nullable|date',
            'operational_end_date' => 'nullable|date',
            'operational_start_time' => 'nullable|date_format:H:i',
            'operational_end_time' => 'nullable|date_format:H:i',
            'notes' => 'nullable|string|max:255',
            'force_override' => 'nullable|boolean',
        ]);
        if ($data['operational_status'] === 'available') {
            $propertyNow = PropertyTime::now();
            $room->blocks()->where('ends_at', '>', $propertyNow)->where('starts_at', '<=', $propertyNow)->delete();
            $this->audit($request->user()->id, 'room_block_cleared', 'Active room block cleared.', $room);

            return back()->with('success', 'Active room blocks cleared.');
        }
        if (empty($data['operational_starts_at']) || empty($data['operational_until'])) {
            return back()->withErrors(['operational_until' => 'Set both a start and end time for this room block.']);
        }
        $startsAt = Carbon::parse($data['operational_starts_at']);
        $endsAt = Carbon::parse($data['operational_until']);
        $override = (bool) ($data['force_override'] ?? false);
        $notes = $data['notes'] ?? null;
        $overlap = DB::transaction(function () use ($room, $startsAt, $endsAt, $override, $notes, $data, $request) {
            $lockedRoom = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();
            $overlap = $lockedRoom->bookings()->blocking()->overlapping($startsAt, $endsAt, includeCleaning: false)->exists();

            if ($overlap && (! $override || ! $request->user()->isAdmin())) {
                throw ValidationException::withMessages(['operational_until' => 'This operation overlaps a confirmed stay. Choose another time, or have an Organization Admin record an override.']);
            }

            $existingBlock = $lockedRoom->blocks()->overlapping($startsAt, $endsAt)->orderBy('starts_at')->first();
            if ($existingBlock) {
                $existingStatus = ucfirst($existingBlock->status);
                $existingStart = $existingBlock->starts_at->format('M j, g:i A');
                $existingEnd = $existingBlock->ends_at->format('M j, g:i A');

                throw ValidationException::withMessages(['operational_until' => "Room {$lockedRoom->name} already has {$existingStatus} scheduled from {$existingStart} to {$existingEnd}. Choose a time outside that window."]);
            }

            $blockNotes = $overlap && $override
                ? trim(($notes ? $notes.' · ' : '').'Manager override by '.$request->user()->name)
                : $notes;

            RoomBlock::create(['room_id' => $lockedRoom->id, 'status' => $data['operational_status'], 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'notes' => $blockNotes, 'created_by' => $request->user()->id]);

            return $overlap;
        });
        $this->audit($request->user()->id, 'room_block_created', ucfirst($data['operational_status']).' block scheduled.', $room, [], ['status' => $data['operational_status'], 'starts_at' => $startsAt->toDateTimeString(), 'ends_at' => $endsAt->toDateTimeString()]);

        return back()->with('success', $overlap ? 'Scheduled room block saved with manager override.' : 'Scheduled room block saved.');
    }

    private function roomData(Request $request, ?Room $room = null): array
    {
        $slugRule = ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('rooms', 'slug')->ignore($room?->id)];
        $data = $request->validate([
            'name' => 'required|string|max:255', 'slug' => $slugRule, 'room_type' => 'required|string|max:100',
            'description' => 'required|string|max:3000', 'beds' => 'required|integer|min:1|max:20', 'guests' => 'required|integer|min:2|max:30',
            'price_per_night' => $room ? 'sometimes|numeric|min:0|max:999999|decimal:0,2' : 'required|numeric|min:0|max:999999|decimal:0,2', 'rental_hours' => 'nullable|integer|in:3,6,8,12,22,720', 'default_check_in_time' => 'nullable|date_format:H:i',
            'amenities' => 'nullable|string|max:1200', 'image_url' => 'nullable|url|max:2048', 'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'is_active' => 'nullable|boolean', 'remove_image' => 'nullable|boolean',
        ]);
        if ($room) {
            if (array_key_exists('price_per_night', $data)
                && (int) round((float) $data['price_per_night'] * 100) !== (int) round((float) $room->fresh()->price_per_night * 100)) {
                throw ValidationException::withMessages(['price_per_night' => 'Room rates are locked. Request owner approval to change this rate.']);
            }
            unset($data['price_per_night']);
        }
        if ($request->boolean('remove_image')) {
            $data['image_url'] = null;
        }
        if ($request->hasFile('image')) {
            if ($room?->image_url && Str::startsWith($room->image_url, 'room-images/')) {
                Storage::disk('public')->delete($room->image_url);
            }
            $data['image_url'] = $request->file('image')->store('room-images', 'public');
        }
        $data['amenities'] = collect(explode(',', (string) ($data['amenities'] ?? '')))->map(fn ($item) => trim($item))->filter()->values()->all();
        $data['is_active'] = $request->boolean('is_active');
        unset($data['image'], $data['remove_image']);

        return $data;
    }

    private function dashboardOperationalMetrics($rooms): array
    {
        $now = PropertyTime::now();
        $today = PropertyTime::today();
        $pendingBookings = Booking::query()->blocking()->where('status', 'pending');

        return [
            'checkedInCount' => Booking::whereNotNull('checked_in_at')->whereNull('checked_out_at')->count(),
            'checkedOutCount' => Booking::whereDate('checked_out_at', $today)->count(),
            'roomsByStatus' => [
                'available' => $rooms->whereIn('display_status', ['available', 'reserved'])->count(),
                'occupied' => $rooms->where('display_status', 'occupied')->count(),
                'maintenance' => $rooms->whereIn('display_status', ['maintenance', 'cleaning'])->count(),
            ],
            'pendingBookingDetails' => (clone $pendingBookings)->with(['room', 'user'])->latest()->orderByDesc('id')->limit(12)->get(),
            'alerts' => [
                'arrivals' => Booking::where('status', 'confirmed')->whereNull('checked_in_at')->whereNull('checked_out_at')
                    ->where(fn ($stay) => $stay->where('check_out_at', '>', $now)
                        ->orWhere(fn ($legacy) => $legacy->whereNull('check_out_at')->whereDate('check_out', '>=', $today)))
                    ->where(fn ($query) => $query->where('check_in_at', '<=', $now)
                        ->orWhere(fn ($legacy) => $legacy->whereNull('check_in_at')->whereDate('check_in', '<=', $today)))
                    ->count(),
                'departures' => Booking::whereNotNull('checked_in_at')->whereNull('checked_out_at')
                    ->where(fn ($query) => $query->where('check_out_at', '<=', $now)
                        ->orWhere(fn ($legacy) => $legacy->whereNull('check_out_at')->whereDate('check_out', '<=', $today)))
                    ->count(),
                'pending' => $pendingBookings->count(),
                'roomBlocks' => RoomBlock::whereNull('completed_at')
                    ->whereHas('room', fn ($room) => $room->where('is_active', true))
                    ->where('starts_at', '<=', $now->copy()->addDay())
                    ->where('ends_at', '>', $now)
                    ->distinct()->pluck('room_id')
                    ->merge(Room::where('is_active', true)->whereIn('operational_status', ['maintenance', 'cleaning'])
                        ->where(fn ($query) => $query->whereNull('operational_until')->orWhere('operational_until', '>', $now))
                        ->pluck('id'))
                    ->unique()->count(),
            ],
        ];
    }

    public function roomsWithDisplayStatus()
    {
        $now = PropertyTime::now();
        $today = $now->copy()->startOfDay();

        return Room::where('is_active', true)->with(['bookings' => fn ($query) => $query
            ->with('user')
            ->blocking()
            ->where('check_out', '>=', $today->toDateString())
            ->orderBy('check_in'), 'blocks' => fn ($query) => $query->with('checkoutCheckup')->whereNull('completed_at')
                ->where(fn ($active) => $active->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', $now))
                ->where('ends_at', '>', $now)->orderBy('starts_at')])
            ->orderBy('id')
            ->get()
            ->map(function (Room $room) use ($now) {
                $startsAt = fn (Booking $booking) => $booking->check_in_at ?? $booking->check_in->copy()->startOfDay();
                $endsAt = fn (Booking $booking) => $booking->check_out_at ?? $booking->check_out->copy()->startOfDay();
                $currentBooking = $room->bookings->first(fn (Booking $booking) => $startsAt($booking)->lte($now) && $endsAt($booking)->gt($now));
                $upcomingBooking = $room->bookings->first(fn (Booking $booking) => $startsAt($booking)->gt($now));
                $currentBlock = $room->blocks->first(fn (RoomBlock $block) => $block->starts_at->lte($now) && $block->ends_at->gt($now));
                $upcomingBlock = $room->blocks->first(fn (RoomBlock $block) => $block->starts_at->gt($now));
                $room->display_booking = $currentBooking ?? $upcomingBooking;
                $room->display_block = $currentBlock ?? $upcomingBlock;
                $legacyRoomBlock = in_array($room->operational_status, ['maintenance', 'cleaning'], true)
                    && (! $room->operational_until || $room->operational_until->gt($now))
                    ? $room->operational_status
                    : null;
                $room->display_status = $currentBlock?->status ?? $legacyRoomBlock ?? ($currentBooking ? 'occupied' : ($upcomingBooking ? 'reserved' : 'available'));

                return $room;
            });
    }

    private function refreshInventory(): void
    {
        $now = PropertyTime::now();
        RoomBlock::whereNull('completed_at')->where('ends_at', '<=', $now)->update(['completed_at' => $now]);
    }

    /**
     * The payment ledger was introduced after live reservations already
     * existed. A dashboard should never become unavailable while an older
     * database is catching up, so retain the legacy booking fields as a
     * read-only fallback for its summary cards.
     */
    private function paymentDashboardMetrics(): array
    {
        try {
            $ledger = FinancialSummary::paymentLedgerTotals();
            $stockExpenses = DB::table('inventory_movements')->where('purchase_source', 'Business Funds')
                ->where('stock_delta', '!=', 0)->sum('total_cost');

            return [
                $ledger['net_collected'] - $stockExpenses,
                Booking::where('status', '!=', 'cancelled')
                    ->whereDoesntHave('payments', fn ($query) => $query->where('status', 'paid'))
                    ->count(),
                'Net of refunds and Business Funds stock purchases',
            ];
        } catch (QueryException $exception) {
            Log::warning('Payment ledger unavailable for dashboard; using legacy payment fields.', [
                'exception' => $exception,
            ]);

            return [
                Booking::where('payment_status', 'paid')->sum('total_amount'),
                Booking::where('status', '!=', 'cancelled')->where('payment_status', '!=', 'paid')->count(),
                'Legacy booking payment records (ledger unavailable)',
            ];
        }
    }

    private function log(Booking $booking, ?int $userId, string $event, string $description, array $before = [], array $after = []): void
    {
        ActivityLog::create(['booking_id' => $booking->id, 'user_id' => $userId, 'subject_type' => $booking::class, 'subject_id' => $booking->id, 'event' => $event, 'description' => $description, 'before_values' => $before ?: null, 'after_values' => $after ?: null]);
    }

    private function audit(?int $userId, string $event, string $description, mixed $subject, array $before = [], array $after = []): void
    {
        ActivityLog::create([
            'booking_id' => $subject instanceof Booking ? $subject->id : null,
            'user_id' => $userId,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'event' => $event,
            'description' => $description,
            'before_values' => $before ?: null,
            'after_values' => $after ?: null,
        ]);
    }

    private function email(Booking $booking, string $subject, string $message): void
    {
        $email = $booking->guest_email ?? $booking->user?->email;
        if (! $email) {
            return;
        }
        try {
            Mail::to($email)->send(new BookingUpdate($booking, $subject, $message));
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    private function bookingChartData(string $period): array
    {
        $now = now();
        $configuration = match ($period) {
            'weekly' => [4, fn (int $index) => $now->copy()->subWeeks(3 - $index)->startOfWeek(), 'W'],
            'monthly' => [12, fn (int $index) => $now->copy()->subMonths(11 - $index)->startOfMonth(), 'M'],
            'yearly' => [5, fn (int $index) => $now->copy()->subYears(4 - $index)->startOfYear(), 'Y'],
            default => [7, fn (int $index) => $now->copy()->subDays(6 - $index)->startOfDay(), 'D'],
        };

        [$count, $dateForIndex, $format] = $configuration;
        $dates = collect(range(0, $count - 1))->map($dateForIndex);
        $bookings = Booking::where('created_at', '>=', $dates->first())->get();
        $keys = $dates->map(fn (Carbon $date) => match ($period) {
            'weekly' => $date->format('o-W'),
            'monthly' => $date->format('Y-m'),
            'yearly' => $date->format('Y'),
            default => $date->format('Y-m-d'),
        });
        $grouped = $bookings->groupBy(fn (Booking $booking) => match ($period) {
            'weekly' => $booking->created_at->format('o-W'),
            'monthly' => $booking->created_at->format('Y-m'),
            'yearly' => $booking->created_at->format('Y'),
            default => $booking->created_at->format('Y-m-d'),
        });

        return [$dates->map(fn (Carbon $date) => $period === 'weekly' ? 'Week '.$date->weekOfYear : $date->format($format)), $keys->map(fn (string $key) => $grouped->get($key, collect())->count())];
    }

    private function reportPeriods(string $period): array
    {
        $now = now();
        $configuration = match ($period) {
            'today' => [1, fn (int $index) => $now->copy()->setTimezone('Asia/Manila')->startOfDay(), fn (Carbon $date) => 'Today'],
            'weekly' => [4, fn (int $index) => $now->copy()->subWeeks(3 - $index)->startOfWeek(), fn (Carbon $date) => 'Week '.$date->weekOfYear],
            'monthly' => [12, fn (int $index) => $now->copy()->subMonths(11 - $index)->startOfMonth(), fn (Carbon $date) => $date->format('M')],
            'yearly' => [5, fn (int $index) => $now->copy()->subYears(4 - $index)->startOfYear(), fn (Carbon $date) => $date->format('Y')],
            default => [7, fn (int $index) => $now->copy()->subDays(6 - $index)->startOfDay(), fn (Carbon $date) => $date->format('D')],
        };
        [$count, $dateForIndex, $labelForDate] = $configuration;
        $dates = collect(range(0, $count - 1))->map($dateForIndex);

        return [$dates, $dates->map(fn (Carbon $date) => $this->reportKey($date, $period)), $dates->map($labelForDate)];
    }

    private function reportKey(Carbon $date, string $period): string
    {
        return match ($period) {
            'today' => $date->copy()->setTimezone('Asia/Manila')->toDateString(),
            'weekly' => $date->format('o-W'),
            'monthly' => $date->format('Y-m'),
            'yearly' => $date->format('Y'),
            default => $date->format('Y-m-d'),
        };
    }

    private function guestKey(Booking $booking): string
    {
        $email = strtolower(trim((string) ($booking->guest_email ?? $booking->user?->email)));
        if ($email !== '') {
            return 'email:'.$email;
        }
        $phone = preg_replace('/\D+/', '', (string) $booking->guest_phone);

        return $phone !== '' ? 'phone:'.$phone : 'booking:'.$booking->id;
    }

    private function csvValue(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@]/', $value) ? "'".$value : $value;
    }

    private function guestToken(string $key): string
    {
        return rtrim(strtr(base64_encode($key), '+/', '-_'), '=');
    }

    private function guestKeyFromToken(string $token): string
    {
        $key = base64_decode(strtr($token, '-_', '+/'), true);
        abort_unless($key && preg_match('/^(email|phone|booking):/', $key), 404);

        return $key;
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
