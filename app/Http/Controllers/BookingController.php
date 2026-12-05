<?php

namespace App\Http\Controllers;

use App\Mail\BookingConfirmation;
use App\Mail\BookingUpdate;
use App\Mail\NewBookingRequest;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\GuestIssueThread;
use App\Models\GuestRestriction;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Services\BookingTimeAdjustmentService;
use App\Services\GuestBookingRescheduleService;
use App\Services\PayMongoCheckout;
use App\Services\PayMongoCheckoutCreationException;
use App\Services\PayMongoPaymentReconciler;
use App\Support\BookingSelection;
use App\Support\FinancialSummary;
use App\Support\PropertyTime;
use App\Support\PromoPricing;
use App\Support\StayPricing;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function create(Request $request, Room $room)
    {
        if (! $room->is_active) {
            abort(404);
        }
        $guestDraft = $request->session()->get('guest_booking_draft');
        if (! is_array($guestDraft) || (int) ($guestDraft['expires_at'] ?? 0) <= now()->timestamp) {
            $request->session()->forget('guest_booking_draft');
            $guestDraft = null;
        }
        if (! $request->boolean('guest')) {
            $guestDraft = null;
        }
        $blockedRanges = $this->blockedRanges($room);

        $key = 'booking-submission:'.$room->id;
        $submissionToken = $request->session()->get($key) ?: (string) Str::uuid();
        $request->session()->put($key, $submissionToken);
        $bookingSearch = BookingSelection::query($request);
        $propertyToday = Carbon::now('Asia/Manila')->toDateString();
        $hourlyDate = old('hourly_date', $bookingSearch['check_in'] ?? $propertyToday);
        $selectedHours = BookingSelection::hours($bookingSearch, $room);
        $allowedHours = StayPricing::durations($room);
        $selectionNotice = in_array($selectedHours, $allowedHours, true) ? null : 'The searched duration is not offered for this room. Choose one of its available stay packages below.';
        $selectedHours = in_array($selectedHours, $allowedHours, true) ? $selectedHours : ($allowedHours[0] ?? 3);
        $hourlyBlockedSlots = $this->hourlyBlockedSlots($room);

        return view('bookings.create', [
            'room' => $room,
            'guestDraft' => $guestDraft,
            'isGuest' => $request->boolean('guest'),
            'bookingMode' => 'hourly',
            'bookingSearch' => $bookingSearch,
            'propertyToday' => $propertyToday,
            'selectedHours' => $selectedHours,
            'allowedHours' => $allowedHours,
            'selectedTime' => $bookingSearch['check_in_time'] ?? ($room->default_check_in_time ? substr($room->default_check_in_time, 0, 5) : '12:00'),
            'selectedGuests' => isset($bookingSearch['guests']) && (int) $bookingSearch['guests'] <= $room->booking_guest_limit ? (int) $bookingSearch['guests'] : 2,
            'selectionNotice' => $selectionNotice,
            'blockedRanges' => $blockedRanges,
            'hourlyBlockedSlots' => $hourlyBlockedSlots,
            'hourlyDate' => $hourlyDate,
            'hourlyBookedWindows' => $this->bookedWindowsForDate($hourlyBlockedSlots, $hourlyDate),
            'submissionToken' => $submissionToken,
            'roomPromos' => $room->promoCodes()->where('promo_codes.is_active', true)->where('promo_codes.review_status', 'approved')
                ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
                ->where(fn ($query) => $query->whereNull('usage_limit')->orWhereColumn('times_used', '<', 'usage_limit'))
                ->get(),
        ]);
    }

    public function saveGuestDraft(Request $request)
    {
        $data = $request->validate([
            'guest_name' => 'present|nullable|string|max:255',
            'guest_email' => 'present|nullable|string|max:255',
            'guest_phone' => 'present|nullable|string|max:20',
        ]);

        $request->session()->put('guest_booking_draft', [
            'guest_name' => trim((string) ($data['guest_name'] ?? '')),
            'guest_email' => trim((string) ($data['guest_email'] ?? '')),
            'guest_phone' => trim((string) ($data['guest_phone'] ?? '')),
            'expires_at' => now()->addMinutes(30)->timestamp,
        ]);

        return response()->noContent();
    }

    public function availability(Request $request, Room $room)
    {
        if ($request->filled('start')) {
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
                'start' => 'required|date',
                'end' => 'required|date|after:start',
                'booking_type' => 'sometimes|in:dates,hourly',
            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422)
                    ->header('Cache-Control', 'no-store');
            }
            $data = $validator->validated();
            $start = Carbon::parse($data['start']);
            $end = Carbon::parse($data['end']);
            $bookingType = $data['booking_type'] ?? 'dates';
            $past = $bookingType === 'hourly'
                ? $start->lt(PropertyTime::now())
                : $start->toDateString() < PropertyTime::today();

            if ($past) {
                return response()->json([
                    'available' => false,
                    'reason' => 'past',
                    'message' => 'The selected check-in date or time has already passed.',
                ])->header('Cache-Control', 'no-store');
            }

            $available = $room->is_active && ! $room->bookings()->blocking()->overlapping($start, $end)->exists()
                && ! $room->blocks()->overlapping($start, $end)->exists();

            return response()->json(['available' => $available])->header('Cache-Control', 'no-store');
        }

        $now = PropertyTime::now();
        $bookings = $room->bookings()->blocking()
            ->where('check_out', '>=', $now->copy()->startOfDay()->subHours(Booking::CLEANING_HOURS)->toDateString())
            ->orderBy('check_in')->get(['check_in', 'check_out', 'check_in_at', 'check_out_at', 'booking_type', 'nights']);
        $blocks = $this->calendarBlocks($room);

        return response()->json([
            'ranges' => $this->blockedRanges($room, $bookings->filter(fn (Booking $booking) => $booking->check_out->toDateString() >= $now->toDateString()), $blocks)->values(),
            'slots' => $this->hourlyBlockedSlots($room, $bookings, $blocks)->values(),
        ])
            ->header('Cache-Control', 'private, no-store');
    }

    public function promoQuote(Request $request, Room $room)
    {
        $data = $request->validate([
            'promo_code' => ['required', 'string', 'max:40'],
            'booking_type' => ['required', 'in:hourly'],
            'hours' => ['required', 'integer', 'in:'.implode(',', StayPricing::durations($room))],
            'cooling_type' => ['required', 'in:fan,aircon'],
            'guests' => ['required', 'integer', 'min:1', 'max:'.$room->booking_guest_limit],
            'check_in' => ['nullable', 'date'],
        ]);
        $hours = (int) $data['hours'];
        if (! StayPricing::isOffered($hours, $data['cooling_type'], $room)) {
            throw ValidationException::withMessages(['cooling_type' => 'That cooling option is not offered for the selected stay length.']);
        }
        $original = StayPricing::total($hours, $data['cooling_type'], (int) $data['guests'], $room);
        $checkIn = ! empty($data['check_in']) ? Carbon::parse($data['check_in']) : null;
        $quote = PromoPricing::quote($data['promo_code'], $room, $hours, $original, $checkIn);
        return response()->json([
            'code' => $quote['promo']->code, 'name' => $quote['promo']->name,
            'original' => $quote['original'], 'discount' => $quote['discount'], 'total' => $quote['total'],
            'message' => $quote['promo']->name.' applied. You save ₱'.number_format($quote['discount'], 2).'.',
        ])->header('Cache-Control', 'no-store');
    }

    private function calendarBlocks(Room $room)
    {
        return $room->blocks()->whereNull('completed_at')
            ->where(fn ($active) => $active->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', now()))
            ->where('ends_at', '>', PropertyTime::now())->get(['starts_at', 'ends_at']);
    }

    private function blockedRanges(Room $room, $bookings = null, $blocks = null)
    {
        $ranges = ($bookings ?? $room->bookings()
            ->blocking()
            ->whereDate('check_out', '>=', Carbon::now('Asia/Manila')->toDateString())
            ->orderBy('check_in')
            ->get(['check_in', 'check_out']))
            ->map(fn (Booking $booking) => [
                'start' => $booking->check_in->toDateString(),
                'end' => $booking->check_out->toDateString(),
            ]);
        ($blocks ?? $this->calendarBlocks($room))
            ->each(fn (RoomBlock $block) => $ranges->push(['start' => $block->starts_at->toDateString(), 'end' => $block->ends_at->copy()->addDay()->toDateString()]));

        return $ranges;

    }

    private function hourlyBlockedSlots(Room $room, $bookings = null, $blocks = null)
    {
        $slots = ($bookings ?? $room->bookings()
            ->blocking()
            ->whereDate('check_out', '>=', PropertyTime::now()->startOfDay()->subHours(Booking::CLEANING_HOURS)->toDateString())
            ->orderBy('check_in')
            ->get())
            ->map(function (Booking $booking) {
                $start = $booking->check_in_at ?? $booking->check_in->copy()->startOfDay();
                $end = $booking->check_out_at ?? $booking->check_out->copy()->startOfDay();

                return [
                    'start' => $start->toIso8601String(),
                    'end' => $end->copy()->addHours(Booking::CLEANING_HOURS)->toIso8601String(),
                    'conflict_start' => $start->copy()->subHours(Booking::CLEANING_HOURS)->toIso8601String(),
                    'booking_type' => $booking->booking_type,
                    'nights' => $booking->nights,
                ];
            });
        ($blocks ?? $this->calendarBlocks($room))
            ->each(fn (RoomBlock $block) => $slots->push(['start' => $block->starts_at->toIso8601String(), 'end' => $block->ends_at->toIso8601String()]));

        return $slots;
    }

    private function bookedWindowsForDate($slots, string $date): array
    {
        // Datetimes are persisted as UTC-formatted values representing the
        // property's local wall-clock time. Keep the picker on that convention.
        $timezone = 'UTC';
        $dayStart = Carbon::parse($date, $timezone)->startOfDay();
        $dayEnd = $dayStart->copy()->addDay();

        return collect($slots)->map(function (array $slot) use ($dayStart, $dayEnd, $timezone) {
            $start = Carbon::parse($slot['start']);
            $end = Carbon::parse($slot['end']);
            $windowStart = max($start->timestamp, $dayStart->timestamp);
            $windowEnd = min($end->timestamp, $dayEnd->timestamp);

            if ($windowStart >= $windowEnd) {
                return null;
            }

            if ($windowStart === $dayStart->timestamp && $windowEnd === $dayEnd->timestamp) {
                return 'All day';
            }

            $format = function (int $timestamp) use ($timezone): string {
                $time = Carbon::createFromTimestamp($timestamp, $timezone);

                return $time->format('i') === '00' ? $time->format('g A') : $time->format('g:i A');
            };

            return $format($windowStart).' – '.$format($windowEnd);
        })->filter()->unique()->values()->all();
    }

    public function store(Request $request, Room $room)
    {
        if (! $room->is_active) {
            abort(404);
        }
        if ($request->filled('guest_email')) {
            $request->merge(['guest_email' => strtolower(trim((string) $request->input('guest_email')))]);
        }
        if ($request->filled('guest_phone')) {
            $request->merge(['guest_phone' => preg_replace('/[\s()\-]/', '', (string) $request->input('guest_phone'))]);
        }
        if ($request->filled('promo_code')) {
            $request->merge(['promo_code' => Str::upper(trim((string) $request->input('promo_code')))]);
        }
        $rules = ['booking_type' => 'required|in:hourly', 'guests' => 'required|integer|min:1|max:'.$room->booking_guest_limit, 'children_count' => 'nullable|integer|min:0|max:10|lte:guests', 'pets_count' => 'nullable|integer|min:0|max:5', 'special_request' => 'nullable|string|max:500', 'promo_code' => 'nullable|string|max:40', 'checkout_type' => 'required|in:guest,account', 'submission_token' => 'required|uuid', 'terms_accepted' => 'accepted', 'hours' => 'required|integer|in:'.implode(',', StayPricing::durations($room)), 'cooling_type' => 'required|in:fan,aircon', 'hourly_date' => 'required|date|after_or_equal:'.PropertyTime::today(), 'check_in_time' => ['required', 'date_format:H:i', 'regex:/^(0[6-9]|1[0-9]|2[0-3]):00$/']];
        if ($request->input('checkout_type') === 'guest') {
            $rules += ['guest_name' => 'required|string|max:255', 'guest_email' => 'required|email:rfc|max:255', 'guest_phone' => ['nullable', 'regex:/^(?:\\+63|63|0)9\\d{9}$/'], 'terms_accepted' => 'accepted'];
        }
        $data = $request->validate($rules);
        $restrictionEmail = $data['checkout_type'] === 'guest' ? ($data['guest_email'] ?? null) : $request->user()?->email;
        $restrictionPhone = $data['checkout_type'] === 'guest' ? ($data['guest_phone'] ?? null) : null;
        $guestKey = $restrictionEmail ? 'email:'.strtolower(trim($restrictionEmail)) : 'phone:'.preg_replace('/\D+/', '', (string) $restrictionPhone);
        abort_if(GuestRestriction::where('guest_key', $guestKey)->whereNull('removed_at')->exists(), 422, 'This reservation cannot be accepted online. Please contact Carolina directly.');
        $existing = Booking::where('submission_token', $data['submission_token'])->first();
        if ($existing) {
            $request->session()->forget('guest_booking_draft');
            return redirect()->route('bookings.receipt', $existing)->with('success', 'Your reservation request was already received.');
        }
        if ($data['checkout_type'] === 'account' && ! $request->user()) {
            return redirect()->route('login')->with('success', 'Please sign in to use account checkout.');
        }
        if (! StayPricing::isOffered((int) $data['hours'], $data['cooling_type'], $room)) {
            throw ValidationException::withMessages(['cooling_type' => 'That cooling option is not offered for the selected stay length.']);
        }
        $checkInAt = Carbon::parse($data['hourly_date'].' '.$data['check_in_time'], 'UTC');
        $checkOutAt = StayPricing::checkoutAt($checkInAt, (int) $data['hours']);
        $nights = max(1, (int) ceil($checkInAt->diffInSeconds($checkOutAt) / 86400));
        $total = StayPricing::total((int) $data['hours'], $data['cooling_type'], (int) $data['guests'], $room);
        $data['check_in'] = $checkInAt->toDateString();
        $data['check_out'] = $checkOutAt->toDateString();
        $data['check_in_at'] = $checkInAt;
        $data['check_out_at'] = $checkOutAt;
        $guestData = $data['checkout_type'] === 'guest' ? ['guest_name' => $data['guest_name'], 'guest_email' => $data['guest_email'], 'guest_phone' => $data['guest_phone'] ?? null] : [];
        try {
            $booking = DB::transaction(function () use ($room, $data, $guestData, $request, $nights, $total, $checkInAt, $checkOutAt) {
                $lockedRoom = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();
                abort_if(! $lockedRoom->is_active, 422, 'This room is unavailable.');
                if ($data['booking_type'] === 'hourly' && $checkInAt->lt(PropertyTime::now())) {
                    throw ValidationException::withMessages(['check_in_time' => 'That check-in time has already passed. Choose a future time.']);
                }
                $maintenanceConflict = $lockedRoom->blocks()->overlapping($checkInAt, $checkOutAt)
                    ->where('status', 'maintenance')->exists();
                $taken = $lockedRoom->bookings()->blocking()->overlapping($checkInAt, $checkOutAt)->exists()
                    || $lockedRoom->blocks()->overlapping($checkInAt, $checkOutAt)->exists();
                if ($taken) {
                    throw ValidationException::withMessages(['availability' => $maintenanceConflict
                        ? 'This room is under maintenance during the selected time. Please choose another time.'
                        : 'Those dates or hours are unavailable. Please choose another time.']);
                }

                $hours = (int) $data['hours'];
                $baseTotal = $total;
                $pricing = ! empty($data['promo_code']) ? PromoPricing::quote($data['promo_code'], $lockedRoom, $hours, $baseTotal, $checkInAt, true) : null;
                $booking = Booking::create($data + $guestData + [
                    'user_id' => $request->user()?->id,
                    'room_id' => $lockedRoom->id,
                    'room_rate_at_booking' => StayPricing::rate($hours, $data['cooling_type'], $lockedRoom),
                    'promo_code_id' => $pricing ? $pricing['promo']->id : null,
                    'promo_code' => $pricing ? $pricing['promo']->code : null,
                    'nights' => $nights,
                    'total_amount' => $pricing ? $pricing['total'] : $baseTotal,
                    'original_amount' => $pricing ? $pricing['original'] : $baseTotal,
                    'discount_amount' => $pricing ? $pricing['discount'] : 0,
                    'deposit_amount' => min(round((($pricing ? $pricing['original'] : $baseTotal) * 0.30), 2), (float) ($pricing ? $pricing['total'] : $baseTotal)),
                    'deposit_status' => 'awaiting_payment',
                    'deposit_due_at' => now()->addMinutes(Booking::holdMinutes()),
                    'add_ons' => ['cooling_type' => $data['cooling_type'], 'package_rate' => StayPricing::rate($hours, $data['cooling_type'], $lockedRoom), 'extra_guests' => max(0, (int) $data['guests'] - 2)],
                    'hold_expires_at' => now()->addMinutes(Booking::holdMinutes()),
                    'payment_method' => null,
                    'status' => 'pending',
                ]);
                if ($pricing) {
                    $pricing['promo']->increment('times_used');
                }

                return $booking;
            });
        } catch (QueryException $exception) {
            $booking = Booking::where('submission_token', $data['submission_token'])->first();
            if (! $booking) {
                throw $exception;
            }

            $request->session()->forget('guest_booking_draft');
            return redirect()->route('bookings.receipt', $booking)->with('success', 'Your reservation request was already received.');
        }
        $request->session()->forget('booking-submission:'.$room->id);
        $request->session()->forget('guest_booking_draft');
        try {
            $this->log($booking, $request->user()?->id, 'booking_created', 'Booking created and awaiting payment verification or staff review.');
        } catch (\Throwable $exception) {
            report($exception);
        }
        $request->session()->put('guest_booking_reference', $booking->reference);
        $email = $booking->guest_email ?? $request->user()?->email;
        if ($email) {
            try {
                Mail::to($email)->queue((new BookingConfirmation($booking))->onConnection('database')->onQueue('mail'));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
        $staffEmail = config('mail.notifications.address');
        if (filter_var($staffEmail, FILTER_VALIDATE_EMAIL) && strcasecmp((string) $staffEmail, (string) $email) !== 0) {
            try {
                Mail::to($staffEmail)->queue((new NewBookingRequest($booking))->onConnection('database')->onQueue('mail'));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return redirect()->route('bookings.receipt', $booking)->with('success', 'Reservation request recorded. Carolina will confirm availability before your stay is final.');
    }

    public function index(Request $request)
    {
        return view('bookings.index', [
            'bookings' => $request->user()->bookings()->with(['room', 'review', 'payments'])->latest()->paginate(10)->withQueryString(),
        ]);
    }

    public function submitReview(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()?->id, 403);
        abort_if($booking->status === 'cancelled' || ! $booking->checked_out_at, 422, 'Reviews are available after check-out.');
        abort_if($booking->review()->exists(), 422, 'You have already reviewed this stay.');

        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'cleanliness_rating' => 'nullable|integer|between:1,5',
            'comfort_rating' => 'nullable|integer|between:1,5',
            'value_rating' => 'nullable|integer|between:1,5',
            'comment' => 'nullable|string|max:750',
        ]);

        Review::create($data + [
            'booking_id' => $booking->id,
            'room_id' => $booking->room_id,
            'user_id' => $request->user()->id,
            'guest_name' => $request->user()->name,
            'status' => 'pending',
        ]);
        $this->log($booking, $request->user()->id, 'review_submitted', 'Guest submitted a review for staff approval.');

        return back()->with('success', 'Thank you. Your review was submitted for approval.');
    }

    public function guestReviewForm(Request $request, Booking $booking)
    {
        abort_if($booking->status === 'cancelled' || ! $booking->checked_out_at, 404);
        $booking->loadMissing(['room', 'user', 'review']);

        return response()->view('bookings.guest-review', compact('booking'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function submitGuestReview(Request $request, Booking $booking)
    {
        abort_if($booking->status === 'cancelled' || ! $booking->checked_out_at, 404);
        $data = $request->validate([
            'guest_name' => 'required|string|max:100',
            'rating' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:750',
            'publish_consent' => 'accepted',
        ]);

        $submitted = DB::transaction(function () use ($booking, $data) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->status === 'cancelled' || ! $locked->checked_out_at, 404);
            if ($locked->review()->exists()) {
                return false;
            }

            Review::create([
                'booking_id' => $locked->id,
                'room_id' => $locked->room_id,
                'user_id' => $locked->user_id,
                'guest_name' => trim($data['guest_name']),
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
                'status' => 'pending',
            ]);

            $this->log($locked, $locked->user_id, 'review_submitted', 'Guest submitted a review through the post-checkout email link.');

            return true;
        });

        return redirect()->route('bookings.guest-review.form', array_merge(['booking' => $booking->id], $request->query()))
            ->with($submitted ? 'success' : 'info', $submitted
                ? 'Thank you. Your feedback was submitted and is awaiting staff review.'
                : 'We already received feedback for this stay. Thank you.');
    }

    public function receipt(Request $request, Booking $booking)
    {
        $this->authorizeBookingAccess($request, $booking);
        $booking->loadMissing('payments');
        $financial = FinancialSummary::forBooking($booking);
        $activePayMongoCheckout = $booking->payments()
            ->where('method', 'gcash')
            ->where('status', 'pending')
            ->where('reference', 'like', 'paymongo:%')
            ->whereDoesntHave('timeAdjustment')
            ->latest('id')
            ->first();

        return view('bookings.receipt', compact('booking', 'financial', 'activePayMongoCheckout'));
    }

    public function confirmation(Request $request, Booking $booking)
    {
        $isOwner = $booking->user_id && $request->user() && $booking->user_id === $request->user()->id;
        $isGuestSession = $booking->user_id === null && $request->session()->get('guest_booking_reference') === $booking->reference;
        abort_unless($isOwner || $isGuestSession || $request->user()?->is_admin, 403);

        return view('bookings.confirmation', compact('booking'));
    }

    public function startPayMongoCheckout(Request $request, Booking $booking, PayMongoCheckout $checkout, PayMongoPaymentReconciler $payments)
    {
        $data = $request->validate([
            'payment_option' => 'nullable|in:deposit,full',
        ]);
        $paymentOption = $data['payment_option'] ?? 'deposit';
        $this->authorizeBookingAccess($request, $booking);
        $state = $this->reservePayMongoCheckoutAttempt($request, $booking->id, paymentOption: $paymentOption);

        while ($state['kind'] === 'existing') {
            $booking = $state['booking'];
            $pendingPayment = $state['payment'];
            try {
                $providerSession = $checkout->retrieve(substr($pendingPayment->reference, strlen('paymongo:')));
            } catch (\Throwable $exception) {
                Log::warning('Existing PayMongo checkout could not be checked before resuming.', [
                    'attempt_id' => $booking->paymongo_checkout_attempt_id,
                    'booking_id' => $booking->id,
                    'payment_id' => $pendingPayment->id,
                    'exception' => $exception::class,
                ]);

                return $request->expectsJson()
                    ? response()->json(['message' => 'Online GCash checkout is unavailable right now. Please try again shortly.'], 503)
                    : back()->withErrors(['payment' => 'Online GCash checkout is unavailable right now. Please try again later.']);
            }

            if ($payments->isMatchingPaidCheckout($booking, $pendingPayment, $providerSession)) {
                $payments->recordPaid($booking, $pendingPayment, $request->user()?->id);

                return $request->expectsJson()
                    ? response()->json(['message' => 'PayMongo has already received this payment. Refresh the receipt for its latest status.'], 409)
                    : redirect()->route('bookings.receipt', $booking)->with('success', 'PayMongo has already received this payment. The receipt now shows its latest status.');
            }

            $providerStatus = strtolower((string) data_get($providerSession, 'data.attributes.status'));
            if (in_array($providerStatus, ['expired', 'failed'], true)) {
                $state = $this->reservePayMongoCheckoutAttempt($request, $booking->id, $pendingPayment->id, $providerStatus, $paymentOption);
                continue;
            }

            if ($providerStatus === 'active' && is_string(data_get($providerSession, 'data.attributes.checkout_url'))) {
                if (abs((float) $pendingPayment->amount - (float) $state['amount']) >= 0.01) {
                    $message = 'A PayMongo checkout for ₱'.number_format((float) $pendingPayment->amount, 2).' is already active. Finish it or wait for it to expire before choosing a different amount.';

                    return $request->expectsJson()
                        ? response()->json(['message' => $message], 409)
                        : back()->withErrors(['payment' => $message]);
                }

                $booking = Booking::findOrFail($booking->id);
                if ($booking->status === 'cancelled' || $booking->hasExpiredHold() || in_array($booking->payment_status, ['paid', 'refunded'], true)) {
                    $this->expireUnusableCheckout($checkout, $booking, $pendingPayment, $payments);

                    return $request->expectsJson()
                        ? response()->json(['message' => 'This reservation hold expired. Please choose an available stay or contact Carolina before paying.'], 422)
                        : redirect()->route('bookings.receipt', $booking)->withErrors(['payment' => 'This reservation hold expired. Please choose an available stay or contact Carolina before paying.']);
                }

                $checkoutUrl = data_get($providerSession, 'data.attributes.checkout_url');
                $this->log($booking, $request->user()?->id, 'payment_checkout_resumed', 'Guest resumed an active PayMongo GCash checkout.');

                return $request->expectsJson()
                    ? response()->json(['checkout_url' => $checkoutUrl])
                    : redirect()->away($checkoutUrl);
            }

            return $request->expectsJson()
                ? response()->json(['message' => 'PayMongo is still processing this checkout. Please wait a moment and refresh your receipt before trying again.'], 409)
                : back()->withErrors(['payment' => 'PayMongo is still processing this checkout. Please wait a moment and refresh your receipt before trying again.']);
        }

        $booking = $state['booking'];
        $attemptId = $state['attempt_id'];
        $checkoutAmount = (float) $state['amount'];
        try {
            $session = $checkout->create($booking->loadMissing(['room', 'user']), $attemptId, null, $checkoutAmount);
        } catch (PayMongoCheckoutCreationException $exception) {
            if ($exception->definitive) {
                $this->rotatePayMongoCheckoutAttempt($booking->id, $attemptId);
            }

            Log::warning('PayMongo checkout could not be started.', [
                'attempt_id' => $attemptId,
                'booking_id' => $booking->id,
                'exception' => $exception::class,
                'definitive' => $exception->definitive,
            ]);

            return $request->expectsJson()
                ? response()->json(['message' => 'Online GCash checkout is unavailable right now. Please try again shortly.'], 503)
                : back()->withErrors(['payment' => 'Online GCash checkout is unavailable right now. Please try again later.']);
        } catch (\Throwable $exception) {
            Log::warning('PayMongo checkout could not be started.', [
                'attempt_id' => $attemptId,
                'booking_id' => $booking->id,
                'exception' => $exception::class,
            ]);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Online GCash checkout is unavailable right now. Please try again shortly.'], 503);
            }

            return back()->withErrors(['payment' => 'Online GCash checkout is unavailable right now. Please try again later.']);
        }

        $stored = $this->storePayMongoCheckoutSession($booking, $attemptId, $session, $checkoutAmount);
        $booking = $stored['booking'];
        if ($stored['unusable']) {
            $this->expireUnusableCheckout($checkout, $booking, $stored['payment'], $payments);

            return $request->expectsJson()
                ? response()->json(['message' => 'This reservation hold expired. Please choose an available stay or contact Carolina before paying.'], 422)
                : redirect()->route('bookings.receipt', $booking)->withErrors(['payment' => 'This reservation hold expired. Please choose an available stay or contact Carolina before paying.']);
        }

        $this->log($booking, $request->user()?->id, 'payment_checkout_started', 'Guest started a PayMongo test GCash checkout.');

        if ($request->expectsJson()) {
            return response()->json(['checkout_url' => $session['url']]);
        }

        return redirect()->away($session['url']);
    }

    private function reservePayMongoCheckoutAttempt(Request $request, int $bookingId, ?int $expiredPaymentId = null, ?string $providerStatus = null, string $paymentOption = 'deposit'): array
    {
        return DB::transaction(function () use ($request, $bookingId, $expiredPaymentId, $providerStatus, $paymentOption): array {
            $snapshot = Booking::findOrFail($bookingId);
            Room::whereKey($snapshot->room_id)->lockForUpdate()->firstOrFail();
            $booking = Booking::with(['room', 'user'])->whereKey($bookingId)->lockForUpdate()->firstOrFail();
            $this->authorizeBookingAccess($request, $booking);

            abort_if($booking->hasExpiredHold(), 422, 'This reservation hold expired. Please choose an available stay or contact Carolina before paying.');
            abort_if($booking->status === 'cancelled', 422, 'Cancelled reservations cannot be paid online.');
            abort_if(in_array($booking->payment_status, ['paid', 'refunded'], true), 422, 'This reservation has already been paid.');
            abort_if((float) $booking->deposit_amount > 0 && ($booking->deposit_status === 'verified' || $booking->deposit_verified_at), 422, 'The downpayment is already verified. Please pay the remaining balance at the property.');

            $payments = $booking->payments()->lockForUpdate()->get();
            $netCollected = (float) $payments->where('status', 'paid')->sum('amount') - (float) $payments->where('status', 'refunded')->sum('amount');
            $financial = FinancialSummary::forBooking($booking->setRelation('payments', $payments));
            $depositTarget = (float) $booking->deposit_amount > 0
                ? min((float) $booking->deposit_amount, (float) $booking->total_amount)
                : (float) $booking->total_amount;
            $depositDue = max(0, $depositTarget - $netCollected);
            $checkoutAmount = round(min($financial['outstanding'], $paymentOption === 'full' ? $financial['outstanding'] : $depositDue), 2);
            abort_if($checkoutAmount <= 0, 422, 'There is no online payment due for this reservation. Please contact Carolina if you need help.');

            if ($expiredPaymentId !== null) {
                $expiredPayment = Payment::where('booking_id', $booking->id)->whereKey($expiredPaymentId)->lockForUpdate()->first();
                if ($expiredPayment?->status === 'pending') {
                    $expiredPayment->update([
                        'status' => 'failed',
                        'notes' => 'PayMongo checkout session '.($providerStatus ?? 'expired').'.',
                    ]);
                }
            }

            $pendingPayment = $booking->payments()
                ->where('method', 'gcash')
                ->where('status', 'pending')
                ->where('reference', 'like', 'paymongo:%')
                ->whereDoesntHave('timeAdjustment')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($pendingPayment) {
                return ['kind' => 'existing', 'booking' => $booking, 'payment' => $pendingPayment, 'amount' => $checkoutAmount];
            }

            $attemptId = $booking->paymongo_checkout_attempt_id;
            if (! is_string($attemptId) || $attemptId === '') {
                $attemptId = (string) Str::uuid();
                $booking->update(['paymongo_checkout_attempt_id' => $attemptId]);
            }

            return ['kind' => 'create', 'booking' => $booking, 'attempt_id' => $attemptId, 'amount' => $checkoutAmount];
        });
    }

    private function storePayMongoCheckoutSession(Booking $booking, string $attemptId, array $session, float $checkoutAmount): array
    {
        return DB::transaction(function () use ($booking, $attemptId, $session, $checkoutAmount): array {
            $snapshot = Booking::findOrFail($booking->id);
            Room::whereKey($snapshot->room_id)->lockForUpdate()->firstOrFail();
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $reference = 'paymongo:'.$session['id'];
            $payment = Payment::where('booking_id', $lockedBooking->id)
                ->where('reference', $reference)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                $payment = Payment::create([
                    'booking_id' => $lockedBooking->id,
                    'amount' => $checkoutAmount,
                    'method' => 'gcash',
                    'status' => 'pending',
                    'reference' => $reference,
                    'notes' => (float) $lockedBooking->deposit_amount > 0 ? 'PayMongo test downpayment checkout session.' : 'PayMongo test checkout session.',
                ]);
            }

            if ($lockedBooking->paymongo_checkout_attempt_id === $attemptId) {
                $lockedBooking->update(['paymongo_checkout_attempt_id' => null]);
            }

            $unusable = $lockedBooking->status === 'cancelled'
                || $lockedBooking->hasExpiredHold()
                || in_array($lockedBooking->payment_status, ['paid', 'refunded'], true)
                || ((float) $lockedBooking->deposit_amount > 0 && ($lockedBooking->deposit_status === 'verified' || $lockedBooking->deposit_verified_at));

            if ($payment->status === 'pending' && ! in_array($lockedBooking->payment_status, ['paid', 'refunded'], true)) {
                $lockedBooking->update(['payment_method' => 'gcash', 'payment_status' => 'pending']);
            }

            return ['booking' => $lockedBooking, 'payment' => $payment, 'unusable' => $unusable];
        });
    }

    private function rotatePayMongoCheckoutAttempt(int $bookingId, string $attemptId): void
    {
        DB::transaction(function () use ($bookingId, $attemptId): void {
            $snapshot = Booking::findOrFail($bookingId);
            Room::whereKey($snapshot->room_id)->lockForUpdate()->firstOrFail();
            $booking = Booking::whereKey($bookingId)->lockForUpdate()->firstOrFail();
            if ($booking->paymongo_checkout_attempt_id !== $attemptId) {
                return;
            }

            $hasPendingSession = $booking->payments()
                ->where('method', 'gcash')
                ->where('status', 'pending')
                ->where('reference', 'like', 'paymongo:%')
                ->whereDoesntHave('timeAdjustment')
                ->exists();
            if (! $hasPendingSession) {
                $booking->update(['paymongo_checkout_attempt_id' => (string) Str::uuid()]);
            }
        });
    }

    private function expireUnusableCheckout(PayMongoCheckout $checkout, Booking $booking, Payment $payment, PayMongoPaymentReconciler $payments): void
    {
        $checkoutId = substr((string) $payment->reference, strlen('paymongo:'));
        if ($checkoutId === '') {
            return;
        }

        try {
            $providerSession = $checkout->expire($checkoutId);
            if ($payments->isMatchingPaidCheckout($booking, $payment, $providerSession)) {
                $payments->recordPaid($booking, $payment);

                return;
            }

            $providerStatus = strtolower((string) data_get($providerSession, 'data.attributes.status'));
            if (in_array($providerStatus, ['expired', 'failed'], true)) {
                DB::transaction(function () use ($booking, $payment, $providerStatus): void {
                    $snapshot = Booking::findOrFail($booking->id);
                    Room::whereKey($snapshot->room_id)->lockForUpdate()->firstOrFail();
                    $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                    $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->first();

                    if ($lockedPayment?->status === 'pending') {
                        $lockedPayment->update([
                            'status' => 'failed',
                            'notes' => 'PayMongo checkout session '.$providerStatus.'.',
                        ]);
                    }
                    if ($lockedBooking->payment_method === 'gcash' && $lockedBooking->payment_status === 'pending') {
                        $lockedBooking->update(['payment_status' => 'failed']);
                    }
                });
            }
        } catch (\Throwable $exception) {
            Log::warning('Unusable PayMongo checkout could not be expired and will be retried by the hold cleanup.', [
                'booking_id' => $booking->id,
                'payment_id' => $payment->id,
                'exception' => $exception::class,
            ]);
        }
    }

    public function returnFromPayMongo(Request $request, Booking $booking, PayMongoCheckout $checkout, PayMongoPaymentReconciler $payments, BookingTimeAdjustmentService $adjustments)
    {
        abort_unless($request->user()?->canManageBookings()
            || ($booking->user_id && $request->user()?->id === $booking->user_id)
            || ($booking->user_id === null && $request->session()->get('guest_booking_reference') === $booking->reference)
            || $request->session()->get('booking_lookup_reference') === $booking->reference, 403);
        $adjustment = $request->integer('adjustment')
            ? $booking->timeAdjustments()->whereKey($request->integer('adjustment'))->first()
            : null;
        abort_if($request->integer('adjustment') && ! $adjustment, 404);
        $payment = $adjustment?->payment ?? $booking->payments()
            ->where('method', 'gcash')->where('reference', 'like', 'paymongo:%')->latest('id')->first();
        if (! $payment) {
            return redirect()->route('bookings.receipt', $booking)->withErrors(['payment' => 'No pending online payment was found for this reservation.']);
        }
        if ($payment->status === 'paid') {
            if ($adjustment?->status === 'needs_review') {
                return redirect()->route('bookings.receipt', $booking)->with('success', 'PayMongo received your extra-time payment. Carolina staff will contact you to confirm the room time.');
            }
            if ($adjustment?->status === 'applied') {
                return redirect()->route('bookings.receipt', $booking)->with('success', 'Your extra stay time is paid and confirmed. The updated checkout time is shown on your receipt.');
            }
            $booking->refresh();

            return redirect()->route('bookings.receipt', $booking)->with('success', $booking->status === 'cancelled'
                ? 'PayMongo confirmed the payment, but the reservation is no longer active. Contact Carolina for staff resolution.'
                : ($booking->status === 'confirmed'
                    ? ($booking->payment_status === 'paid'
                        ? 'GCash full payment confirmed by PayMongo. Your reservation is confirmed.'
                        : 'GCash downpayment confirmed by PayMongo. Your reservation is confirmed automatically; the remaining balance is due at the property.')
                    : ($booking->deposit_status === 'verified'
                        ? 'GCash downpayment confirmed by PayMongo, but staff must resolve an availability issue before the reservation can be confirmed.'
                        : 'GCash payment confirmed by PayMongo. Contact Carolina for staff resolution.')))
                ->with('booking_payment_success', true);
        }
        if ($request->query('outcome') === 'cancelled') {
            if ($adjustment) {
                $adjustments->cancel($adjustment, 'Guest cancelled the PayMongo time-change checkout.');

                return redirect()->route('bookings.receipt', $booking)->with('success', 'The extra-time checkout was cancelled. Your original booking time is unchanged.');
            }

            return redirect()->route('bookings.receipt', $booking)->with('success', 'The GCash test checkout was cancelled. Your reservation remains pending.');
        }
        if ($payment->status !== 'pending') {
            return redirect()->route('bookings.receipt', $booking)->withErrors(['payment' => 'This online payment is not pending verification. Please contact Carolina if you need help.']);
        }

        try {
            $session = $checkout->retrieve(substr($payment->reference, strlen('paymongo:')));
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('bookings.receipt', $booking)->withErrors(['payment' => 'We could not confirm the test payment yet. Please try again in a moment.']);
        }
        if (! $payments->isMatchingPaidCheckout($booking, $payment, $session)) {
            return redirect()->route('bookings.receipt', $booking)->withErrors(['payment' => 'The test payment was not completed. You can try GCash checkout again.']);
        }

        $payments->recordPaid($booking, $payment, $request->user()?->id);
        $payment->refresh();
        if ($payment->status !== 'paid') {
            return redirect()->route('bookings.receipt', $booking)->withErrors(['payment' => 'PayMongo verified the checkout, but Carolina could not update the payment record. Please contact staff.']);
        }

        $booking->refresh();

        if ($adjustment) {
            $adjustment->refresh();

            return redirect()->route('bookings.receipt', $booking)->with('success', $adjustment->status === 'applied'
                ? 'Your extra stay time is paid and confirmed. The updated checkout time is shown on your receipt.'
                : 'PayMongo confirmed your extra-time payment, but the room time needs staff attention. Carolina will contact you.');
        }

        return redirect()->route('bookings.receipt', $booking)->with('success', $booking->status === 'cancelled'
            ? 'Test payment recorded, but this reservation is no longer held. Contact Carolina for staff resolution; your room was not re-reserved.'
            : ($booking->status === 'confirmed'
                ? ($booking->payment_status === 'paid'
                    ? 'GCash full payment confirmed. Your reservation is confirmed.'
                    : 'GCash downpayment confirmed. Your reservation is confirmed automatically; the remaining balance is due at the property.')
                : ($booking->deposit_status === 'verified'
                    ? 'GCash downpayment confirmed, but staff must resolve an availability issue before the reservation can be confirmed.'
                    : 'GCash test payment confirmed. Contact Carolina for staff resolution.')))
            ->with('booking_payment_success', true);
    }

    public function cancel(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()?->id, 403);
        $this->cancelOnline($booking, $request->user()?->id);

        return back()->with('success', 'Your booking was cancelled. Any eligible refund is handled separately by Carolina.');
    }

    public function cancelGuest(Request $request, Booking $booking)
    {
        if ($request->filled('email')) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        }
        $data = $request->validate(['email' => 'required|email:rfc|max:255', 'reference' => 'required|string']);
        abort_unless(
            $booking->user_id === null
                && strcasecmp($booking->reference, trim($data['reference'])) === 0
                && strcasecmp((string) $booking->guest_email, trim($data['email'])) === 0,
            403
        );

        $this->cancelOnline($booking, null);
        session()->flash('success', 'Your booking was cancelled. Any eligible refund is handled separately by Carolina.');

        return view('bookings.lookup-result', ['booking' => $booking->fresh('room'), 'lookupEmail' => $data['email']]);
    }

    public function reschedule(Request $request, Booking $booking, GuestBookingRescheduleService $rescheduler)
    {
        abort_unless($booking->user_id === $request->user()?->id, 403);
        $newStart = $this->requestedRescheduleStart($request, $booking);
        $updated = $rescheduler->reschedule($booking, $newStart, $request->user()?->id);
        $message = $this->rescheduleMessage($updated);
        $this->emailUpdate($updated, 'Your Carolina booking was rescheduled', $message);

        return back()->with('success', $message);
    }

    public function rescheduleGuest(Request $request, Booking $booking, GuestBookingRescheduleService $rescheduler)
    {
        if ($request->filled('email')) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        }
        $data = $request->validate([
            'email' => 'required|email:rfc|max:255',
            'reference' => 'required|string',
            'new_check_in' => 'required_without:new_check_in_at|nullable|date_format:Y-m-d',
            'new_check_in_at' => 'required_without:new_check_in|nullable|date_format:Y-m-d\\TH:i',
        ]);
        abort_unless(
            $booking->user_id === null
                && strcasecmp($booking->reference, trim($data['reference'])) === 0
                && strcasecmp((string) $booking->guest_email, trim($data['email'])) === 0,
            403
        );
        $newStart = $this->requestedRescheduleStart($request, $booking);
        $updated = $rescheduler->reschedule($booking, $newStart);
        $message = $this->rescheduleMessage($updated);
        $this->emailUpdate($updated, 'Your Carolina booking was rescheduled', $message);
        session()->flash('success', $message);

        return view('bookings.lookup-result', ['booking' => $updated, 'lookupEmail' => $data['email']]);
    }

    private function requestedRescheduleStart(Request $request, Booking $booking): Carbon
    {
        if ($booking->booking_type === 'hourly') {
            $data = $request->validate(['new_check_in_at' => ['required', 'date_format:Y-m-d\\TH:i']]);

            return Carbon::createFromFormat('Y-m-d\\TH:i', $data['new_check_in_at'], 'UTC');
        }

        $data = $request->validate(['new_check_in' => ['required', 'date_format:Y-m-d']]);
        $oldStart = $booking->check_in_at ?? $booking->check_in->copy()->startOfDay();
        $newStart = Carbon::createFromFormat('Y-m-d', $data['new_check_in'], 'UTC');

        return $newStart->setTime($oldStart->hour, $oldStart->minute, $oldStart->second);
    }

    private function rescheduleMessage(Booking $booking): string
    {
        $newStart = $booking->check_in_at ?? $booking->check_in->copy()->startOfDay();

        return 'Your booking is rescheduled to '.$newStart->format('M j, Y'.($booking->booking_type === 'hourly' ? ' · g:i A' : '')).'. The room and price are unchanged. '.($booking->reschedulesRemaining()).' online reschedule'.($booking->reschedulesRemaining() === 1 ? '' : 's').' remaining.';
    }

    public function lookupForm()
    {
        return view('bookings.lookup');
    }

    public function lookupResult(Request $request, Booking $booking)
    {
        $this->authorizeBookingAccess($request, $booking);
        $booking->loadMissing(['room', 'payments', 'user']);

        $guestIssueChatEnabled = $booking->checked_in_at !== null && $booking->checked_out_at === null;
        $guestIssueThread = $guestIssueChatEnabled
            ? GuestIssueThread::with(['messages' => fn ($query) => $query->orderByDesc('id')->limit(100)])->where('booking_id', $booking->id)->first()
            : null;
        $guestIssueMessages = $guestIssueThread?->messages?->sortBy('id')->values() ?? collect();
        $guestIssueSendUrl = $guestIssueChatEnabled
            ? URL::temporarySignedRoute('stay.issue-messages.store', now()->addDays(7), ['booking' => $booking->id])
            : null;
        $guestIssuePollUrl = $guestIssueChatEnabled
            ? URL::temporarySignedRoute('stay.issue-messages.index', now()->addDays(7), ['booking' => $booking->id])
            : null;

        return response()->view('bookings.lookup-result', [
            'booking' => $booking,
            'lookupEmail' => $request->session()->get('booking_lookup_email', $booking->guest_email ?? $booking->user?->email),
            'guestIssueChatEnabled' => $guestIssueChatEnabled,
            'guestIssueMessages' => $guestIssueMessages,
            'guestIssueSendUrl' => $guestIssueSendUrl,
            'guestIssuePollUrl' => $guestIssuePollUrl,
        ])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function lookup(Request $request)
    {
        if ($request->filled('email')) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        } $data = $request->validate(['email' => 'required|email:rfc|max:255', 'reference' => 'required|string']);
        $booking = Booking::with(['room', 'payments'])->where('reference', strtoupper(trim($data['reference'])))->where(function ($query) use ($data) {
            $query->where('guest_email', $data['email'])->orWhereHas('user', fn ($user) => $user->where('email', $data['email']));
        })->first();
        if (! $booking) {
            return back()->withErrors(['reference' => 'No booking matches that email and reference code.']);
        }
        $request->session()->put('booking_lookup_reference', $booking->reference);
        $request->session()->put('booking_lookup_email', $data['email']);
        if ($booking->user_id === null) {
            $request->session()->put('guest_booking_reference', $booking->reference);
        }

        return redirect()->route('bookings.lookup.show', $booking);
    }

    public function extendCheckedInStay(Request $request, Booking $booking)
    {
        $this->authorizeBookingAccess($request, $booking);

        return $this->applyStayExtension($request, $booking, false);
    }

    public function extendCheckedInStayForStaff(Request $request, Booking $booking)
    {
        return $this->applyStayExtension($request, $booking, true);
    }

    private function applyStayExtension(Request $request, Booking $booking, bool $byStaff)
    {
        $data = $request->validate(['hours' => 'nullable|integer|min:1|max:168']);
        $hoursToAdd = (int) ($data['hours'] ?? 1);

        DB::transaction(function () use ($booking, $request, $hoursToAdd, $byStaff) {
            $room = Room::whereKey($booking->room_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->checked_in_at && ! $locked->checked_out_at && $locked->status !== 'cancelled', 422, 'An extra hour is available only during an active checked-in stay.');
            $oldCheckout = $locked->check_out_at ?? $locked->check_out->copy()->startOfDay();
            $extensionStart = $oldCheckout->gt(PropertyTime::now()) ? $oldCheckout->copy() : PropertyTime::now();
            $newCheckout = $extensionStart->copy()->addHours($hoursToAdd);
            $bookingConflict = $room->bookings()->blocking()->overlapping($extensionStart, $newCheckout)->whereKeyNot($locked->id)->exists();
            $blockConflict = $room->blocks()->overlapping($extensionStart, $newCheckout->copy()->addHours(Booking::CLEANING_HOURS))->exists();
            if ($bookingConflict || $blockConflict) {
                throw ValidationException::withMessages(['extension' => 'The room is reserved or unavailable for that extension. Choose fewer hours or contact Carolina.']);
            }
            $oldTotal = (float) $locked->total_amount;
            $oldOriginal = (float) ($locked->original_amount ?? $oldTotal);
            $before = ['check_out_at' => $oldCheckout->toIso8601String(), 'total_amount' => $oldTotal, 'hours' => (int) ($locked->hours ?? 0)];
            $locked->check_out_at = $newCheckout;
            $locked->check_out = $newCheckout->toDateString();
            $locked->hours = (int) ($locked->hours ?? 0) + $hoursToAdd;
            $locked->nights = max(1, (int) ceil(($locked->check_in_at ?? $locked->check_in->copy()->startOfDay())->diffInSeconds($newCheckout) / 86400));
            $extraHourTotal = round(StayPricing::EXTRA_HOUR_RATE * $hoursToAdd, 2);
            $locked->total_amount = round($oldTotal + $extraHourTotal, 2);
            $locked->original_amount = round($oldOriginal + $extraHourTotal, 2);
            $addOns = $locked->add_ons ?? [];
            $addOns['extra_hours'] = (int) ($addOns['extra_hours'] ?? 0) + $hoursToAdd;
            $addOns['extra_hour_total'] = round((float) ($addOns['extra_hour_total'] ?? 0) + $extraHourTotal, 2);
            $locked->add_ons = $addOns;
            $ledger = FinancialSummary::forBooking($locked->load('payments'));
            $locked->payment_status = $ledger['net_collected'] >= (float) $locked->total_amount ? 'paid' : ($ledger['net_collected'] > 0 ? 'partial' : 'pending');
            $locked->save();
            ActivityLog::create([
                'booking_id' => $locked->id,
                'user_id' => $request->user()?->id,
                'event' => 'stay_extended',
                'description' => ($byStaff ? 'Staff' : 'Guest').' added '.$hoursToAdd.' hour'.($hoursToAdd === 1 ? '' : 's').' to the checked-in stay for ₱'.number_format($extraHourTotal, 2).'.',
                'before_values' => $before,
                'after_values' => ['check_out_at' => $newCheckout->toIso8601String(), 'total_amount' => (float) $locked->total_amount, 'hours' => (int) $locked->hours],
            ]);
        });
        return back()->with('success', $hoursToAdd.' extra hour'.($hoursToAdd === 1 ? '' : 's').' added for ₱'.number_format(StayPricing::EXTRA_HOUR_RATE * $hoursToAdd, 2).'. The updated checkout time and balance are shown below.');
    }

    public function earlyCheckout(Request $request, Booking $booking)
    {
        $this->authorizeBookingAccess($request, $booking);

        $requestResult = DB::transaction(function () use ($booking) {
            Room::whereKey($booking->room_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'confirmed' && $locked->checked_in_at && ! $locked->checked_out_at, 422, 'Early checkout is available only during an active checked-in stay.');
            $financial = FinancialSummary::forBooking($locked->load('payments'));
            abort_if($financial['outstanding'] > 0.001, 422, 'Pay the remaining balance before requesting an early check-out.');

            abort_if($locked->early_checkout_status === 'requested', 409, 'Your early check-out request is already waiting for reception.');
            abort_if($locked->early_checkout_status === 'confirmed', 409, 'Reception has already confirmed your early check-out.');
            abort_if($locked->early_checkout_status === 'declined', 409, 'Reception could not approve your last request. Please contact reception to arrange an early check-out.');

            $requestedAt = PropertyTime::now();
            $scheduledCheckout = $locked->check_out_at ?? $locked->check_out->copy()->endOfDay();
            abort_if($scheduledCheckout->lte($requestedAt), 422, 'Your scheduled checkout time has passed. Please contact reception to check out.');

            $locked->update([
                'early_checkout_status' => 'requested',
                'early_checkout_requested_at' => $requestedAt,
                'early_checkout_reviewed_at' => null,
                'early_checkout_reviewed_by' => null,
            ]);

            return $locked;
        });
        $requested = $requestResult;

        $this->log(
            $requested,
            $request->user()?->id,
            'early_checkout_requested',
            'Guest requested an early check-out. The stay remains active until reception confirms the departure.',
        );
        $this->emailUpdate(
            $requested->fresh(['room', 'user']),
            'Early check-out request received',
            'Reception received your request to check out early. Your stay remains active until staff confirms your departure. Your booking total is unchanged, and no refund is issued automatically.',
        );

        return back()->with('success', 'Your early check-out request was sent to reception. Your stay remains active until staff confirms your departure.');
    }
    private function cancelOnline(Booking $booking, ?int $userId): void
    {
        $cancelled = DB::transaction(function () use ($booking, $userId) {
            Room::whereKey($booking->room_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canCancelOnline()) {
                throw ValidationException::withMessages(['cancellation' => 'This booking cannot be cancelled online. Contact reception for help.']);
            }

            $locked->update([
                'status' => 'cancelled',
                'hold_expires_at' => null,
                'cancelled_at' => PropertyTime::now(),
                'cancelled_by' => $userId,
                'cancellation_reason' => 'Cancelled online by guest.',
            ]);

            return $locked;
        });

        $this->log($cancelled, $userId, 'booking_cancelled', 'Guest cancelled online; room time was released.');
        $this->emailUpdate(
            $cancelled->fresh(['room', 'user']),
            'Your Carolina booking was cancelled',
            $cancelled->isRefundEligible()
                ? 'Your booking is cancelled. Contact Carolina about any eligible refund of recorded payments.'
                : 'Your booking is cancelled. It was cancelled less than 3 days before check-in and is not eligible for a refund.',
        );
    }

    private function authorizeBookingAccess(Request $request, Booking $booking): void
    {
        $isOwner = $booking->user_id && $request->user() && $booking->user_id === $request->user()->id;
        $isGuestSession = $booking->user_id === null && $request->session()->get('guest_booking_reference') === $booking->reference;
        $isVerifiedLookup = $request->session()->get('booking_lookup_reference') === $booking->reference;
        abort_unless($isOwner || $isGuestSession || $isVerifiedLookup || $request->user()?->is_admin, 403);
    }

    private function log(Booking $booking, ?int $userId, string $event, string $description): void
    {
        ActivityLog::create(['booking_id' => $booking->id, 'user_id' => $userId, 'event' => $event, 'description' => $description]);
    }

    private function emailUpdate(Booking $booking, string $subject, string $message): void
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
}
