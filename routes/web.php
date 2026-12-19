<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\GuestIssueController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DecisionSupportController;
use App\Http\Controllers\PayMongoWebhookController;
use App\Http\Controllers\PromoCodeController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\RoomPriceApprovalController;
use App\Http\Controllers\StayController;
use App\Models\Room;
use App\Models\Review;
use App\Support\RoomAvailability;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/deployment-version', fn () => response()
    ->json(['version' => config('app.deployment_version')])
    ->header('Cache-Control', 'no-store'))->name('deployment.version');

Route::get('/', function () {
    $rooms = Room::where('is_active', true)
        ->withAvg('approvedReviews', 'rating')
        ->withCount('approvedReviews')
        ->orderBy('id')
        ->get();
    $publishedReviews = Review::where('status', 'approved')
        ->with('room:id,name')
        ->orderByDesc('approved_at')
        ->orderByDesc('created_at')
        ->limit(3)
        ->get();
    [$startsAt, $endsAt] = RoomAvailability::window([]);
    RoomAvailability::annotate($rooms, $startsAt, $endsAt);

    return response()->view('home', [
        'featuredRooms' => $rooms->sortBy(fn (Room $room) => (float) $room->price_per_night)->take(6)->values(),
        'availabilityRooms' => $rooms,
        'publishedReviews' => $publishedReviews,
    ])->header('Cache-Control', 'private, no-store');
})->name('home');
Route::get('/sitemap.xml', function () {
    $urls = collect([route('home'), route('rooms.index'), route('about'), route('contact'), route('bookings.lookup'), route('privacy'), route('terms')])->merge(Room::where('is_active', true)->pluck('slug')->map(fn ($slug) => route('rooms.show', $slug)));

    return response()->view('sitemap', compact('urls'))->header('Content-Type', 'application/xml');
})->name('sitemap');
Route::get('/health', function () {
    $started = hrtime(true);
    DB::connection()->getReadPdo();
    $connected = hrtime(true);
    DB::select('select 1');

    return response()->json(['status' => 'ok'])->header('Server-Timing', sprintf(
        'db_connect;dur=%.2F, db_probe;dur=%.2F',
        ($connected - $started) / 1e6,
        (hrtime(true) - $connected) / 1e6,
    ));
})->withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
])->name('health');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/terms', 'legal.terms')->name('terms');
Route::get('/book', [RoomController::class, 'bookingStart'])->name('booking.start');
Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
Route::view('/about', 'about')->name('about');
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::get('/rooms/{room:slug}', [RoomController::class, 'show'])->name('rooms.show');
// This public read must not write a stale session while checkout saves a receipt.
Route::get('/rooms/{room:slug}/availability', [BookingController::class, 'availability'])
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ])->middleware('throttle:30,1')->name('rooms.availability');
Route::post('/rooms/{room:slug}/promo-quote', [BookingController::class, 'promoQuote'])->middleware('throttle:20,1')->name('rooms.promos.quote');
Route::get('/booking-lookup', [BookingController::class, 'lookupForm'])->name('bookings.lookup');
Route::get('/booking-lookup/{booking}', [BookingController::class, 'lookupResult'])->name('bookings.lookup.show');
Route::get('/stay/{booking}', [StayController::class, 'show'])->middleware(['signed', 'throttle:60,1'])->name('stay.show');
Route::post('/stay/{booking}/arrival', [StayController::class, 'arrival'])->middleware(['signed', 'throttle:10,1'])->name('stay.arrival');
Route::get('/stay/{booking}/help/messages', [GuestIssueController::class, 'guestMessages'])->middleware(['signed:after_id', 'throttle:120,1'])->name('stay.issue-messages.index');
Route::post('/stay/{booking}/help/messages', [GuestIssueController::class, 'guestMessage'])->middleware(['signed', 'throttle:10,1'])->name('stay.issue-messages.store');
Route::post('/booking-lookup', [BookingController::class, 'lookup'])->middleware('throttle:5,1')->name('bookings.lookup.submit');
Route::patch('/booking-lookup/{booking}/cancel', [BookingController::class, 'cancelGuest'])->middleware('throttle:5,1')->name('bookings.lookup.cancel');
Route::patch('/booking-lookup/{booking}/reschedule', [BookingController::class, 'rescheduleGuest'])->middleware('throttle:5,1')->name('bookings.lookup.reschedule');
Route::post('/booking-lookup/{booking}/extend', [BookingController::class, 'extendCheckedInStay'])->middleware('throttle:6,1')->name('bookings.lookup.extend');
Route::post('/booking-lookup/{booking}/early-checkout', [BookingController::class, 'earlyCheckout'])->middleware('throttle:5,1')->name('bookings.lookup.early-checkout');
Route::get('/guest-feedback/{booking}', [BookingController::class, 'guestReviewForm'])->middleware(['signed', 'throttle:30,1'])->name('bookings.guest-review.form');
Route::post('/guest-feedback/{booking}', [BookingController::class, 'submitGuestReview'])->middleware(['signed', 'throttle:6,1'])->name('bookings.guest-review.submit');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/login/form', [AuthController::class, 'showLoginForm'])->name('login.form');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:staff-login')->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.submit');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->middleware('guest')->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware(['guest', 'throttle:5,1'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
Route::get('/email/verify', fn () => view('auth.verify-email'))->middleware('auth')->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();

    return redirect()->route('home')->with('success', 'Your email address has been verified.');
})->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/email/verification-notification', function (Request $request) {
    try {
        $request->user()->sendEmailVerificationNotification();
    } catch (Throwable $exception) {
        report($exception);
    }

    return back()->with('success', 'If mail is configured, a verification link has been sent.');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/rooms/{room:slug}/book', [BookingController::class, 'create'])->name('bookings.create');
Route::post('/booking/guest-draft', [BookingController::class, 'saveGuestDraft'])->middleware('throttle:30,1')->name('bookings.guest-draft.save');
Route::post('/rooms/{room:slug}/book', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('bookings.store');
Route::get('/bookings/{booking}/receipt', [BookingController::class, 'receipt'])->name('bookings.receipt');
Route::get('/bookings/{booking}/confirmation', [BookingController::class, 'confirmation'])->name('bookings.confirmation');
Route::post('/bookings/{booking}/paymongo', [BookingController::class, 'startPayMongoCheckout'])->middleware('throttle:paymongo-checkout')->name('bookings.paymongo.start');
Route::get('/bookings/{booking}/paymongo/return', [BookingController::class, 'returnFromPayMongo'])->middleware('throttle:15,1')->name('bookings.paymongo.return');
Route::post('/webhooks/paymongo', PayMongoWebhookController::class)->name('bookings.paymongo.webhook');
Route::get('/owner/rate-approvals/{change}/{token}', [RoomPriceApprovalController::class, 'show'])->middleware(['signed', 'throttle:30,1'])->name('room-price-approval.show');
Route::post('/owner/rate-approvals/{change}/{token}', [RoomPriceApprovalController::class, 'decide'])->middleware(['signed', 'throttle:10,1'])->name('room-price-approval.decide');
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password-reset-link', [ProfileController::class, 'sendPasswordResetLink'])->middleware('throttle:5,1')->name('profile.password.reset-link');
    Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::patch('/bookings/{booking}/reschedule', [BookingController::class, 'reschedule'])->name('bookings.reschedule');
    Route::post('/bookings/{booking}/early-checkout', [BookingController::class, 'earlyCheckout'])->middleware('throttle:5,1')->name('bookings.early-checkout');
    Route::post('/bookings/{booking}/review', [BookingController::class, 'submitReview'])->name('bookings.review');
});

Route::middleware(['auth', 'admin', \App\Http\Middleware\AdminResponseTiming::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/search', [AdminController::class, 'search'])->middleware('throttle:60,1')->name('search');
    Route::get('/notifications/preview', [\App\Http\Controllers\AdminNotificationsController::class, 'preview'])->name('notifications.preview');
    Route::get('/notifications', [\App\Http\Controllers\AdminNotificationsController::class, 'index'])->name('notifications');
    Route::get('/notifications/recent', [\App\Http\Controllers\AdminNotificationsController::class, 'recent'])->name('notifications.recent');
    Route::post('/notifications/read-all', [\App\Http\Controllers\AdminNotificationsController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [\App\Http\Controllers\AdminNotificationsController::class, 'markRead'])
        ->whereNumber('notification')->name('notifications.read');
    Route::get('/arrivals', [StayController::class, 'board'])->middleware('admin.permission:frontdesk')->name('arrivals');
    Route::patch('/arrivals/{booking}', [StayController::class, 'readiness'])->middleware('admin.permission:frontdesk')->name('arrivals.update');
    Route::post('/stay-notices', [StayController::class, 'notice'])->middleware('admin.permission:frontdesk')->name('stay-notices.store');
    Route::patch('/stay-notices/{notice}/resolve', [StayController::class, 'resolve'])->middleware('admin.permission:frontdesk')->name('stay-notices.resolve');
    Route::get('/dashboard', [AdminController::class, 'index'])->middleware('admin.permission:dashboard')->name('dashboard');
    Route::get('/today', [AdminController::class, 'frontdesk'])->middleware('admin.permission:frontdesk')->name('frontdesk');
    Route::get('/today/room-readiness', [AdminController::class, 'frontdeskRoomReadiness'])
        ->middleware('admin.permission:frontdesk')->name('frontdesk.room-readiness');
    Route::post('/today/carol-actions/{actionKey}/{decision}', [\App\Http\Controllers\CarolActionReviewController::class, 'store'])
        ->where('actionKey', '[a-f0-9]{64}')
        ->whereIn('decision', ['handled', 'dismissed'])
        ->middleware('admin.permission:frontdesk')->name('frontdesk.carol-actions.store');
    Route::prefix('today/guest-issues')->name('today.guest-issues.')->middleware('admin.permission:frontdesk')->controller(GuestIssueController::class)->group(function () {
        Route::get('/summary', 'adminSummary')->name('summary');
        Route::get('/', 'adminIndex')->name('index');
        Route::post('/{thread}/read', 'markRead')->whereNumber('thread')->name('read');
        Route::post('/{thread}/messages', 'reply')->whereNumber('thread')->name('reply');
        Route::post('/{thread}/work-orders', 'createWorkOrder')->whereNumber('thread')->middleware('admin.permission:room_operations')->name('work-orders.store');
        Route::post('/{thread}/close', 'close')->whereNumber('thread')->name('close');
    });
    Route::get('/today/payments-total', [AdminController::class, 'todayPayments'])->middleware('admin.permission:reports')->name('frontdesk.payments-total');
    Route::get('/rooms', [AdminController::class, 'rooms'])->middleware('admin.permission:rooms')->name('rooms');
    Route::controller(\App\Http\Controllers\InventoryOperationsController::class)->group(function () {
        Route::middleware('admin.permission:inventory')->group(function () {
            Route::get('/inventory', 'inventory')->name('inventory');
            Route::get('/inventory/funds', 'funds')->name('inventory.funds');
            Route::post('/inventory', 'createItem')->name('inventory.store');
            Route::post('/inventory/supply-rules', 'supplyRule')->name('inventory.supply-rules');
            Route::post('/inventory/{item}/movements', 'move')->whereNumber('item')->name('inventory.move');
            Route::post('/inventory/{item}/opening', 'opening')->whereNumber('item')->name('inventory.opening');
            Route::post('/inventory/replacements/{report}', 'fulfill')->whereNumber('report')->name('inventory.fulfill');
            Route::post('/inventory/batch-assignment', 'moveBatch')->name('inventory.move-batch');
            Route::post('/today/cleaning/{block}/materials', 'recordCleaningMaterials')->name('frontdesk.cleaning-materials');
            Route::post('/today/cleaning/{block}/tools', 'assignCleaningTools')->name('frontdesk.cleaning-tools');
            Route::post('/rooms/{room}/checklist/assign', 'assignInspectionItem')->name('rooms.checklist.assign');
            Route::post('/rooms/{room}/checklist/return', 'returnInspectionItem')->name('rooms.checklist.return');
            Route::patch('/inventory/funds/{account}', 'updateFundAccount')->whereNumber('account')->name('inventory.funds.update');
        });
        Route::get('/rooms/{room}/checklist', 'checklist')->middleware('admin.permission:rooms')->name('rooms.checklist');
        Route::middleware('admin.permission:room_operations')->group(function () {
            Route::post('/rooms/{room}/checklist/condition', 'saveConditionInspection')->name('rooms.checklist.condition');
            Route::post('/rooms/{room}/checklist/missing-report', 'saveRoomMissingReport')->name('rooms.checklist.missing-report');
            Route::post('/room-operations/missing-items/resolve', 'resolveMissingItem')->name('room-operations.missing-items.resolve');
            Route::patch('/rooms/{room}/checklist/{item}', 'inspect')->whereNumber('item')->name('rooms.inspect');
            Route::get('/room-operations', 'operations')->name('room-operations');
            Route::get('/room-operations/damage', [\App\Http\Controllers\PropertyDamageController::class, 'index'])->name('room-operations.damage');
            Route::post('/room-operations/damage', [\App\Http\Controllers\PropertyDamageController::class, 'store'])->name('room-operations.damage.store');
            Route::patch('/room-operations/damage/{report}', [\App\Http\Controllers\PropertyDamageController::class, 'update'])->whereNumber('report')->name('room-operations.damage.update');
            Route::get('/room-operations/damage/{report}/photo', [\App\Http\Controllers\PropertyDamageController::class, 'photo'])->whereNumber('report')->name('room-operations.damage.photo');
            Route::get('/room-operations/checkups/{checkup}', 'checkoutCheckup')->name('room-operations.checkups.show');
            Route::patch('/room-operations/checkups/{checkup}', 'saveCheckoutCheckup')->name('room-operations.checkups.update');
            Route::post('/room-operations/bookings/{booking}/supplies/{item}/return', 'returnBookingSupply')->whereNumber('item')->name('room-operations.supplies.return');
            Route::post('/room-operations/repair-review', 'repairReview')->name('room-operations.repair-review');
            Route::post('/room-operations/repair-buying-options', 'repairBuyingOptions')->middleware('throttle:12,1')->name('room-operations.repair-buying-options');
            Route::post('/room-operations', 'createJob')->name('room-operations.store');
            Route::patch('/room-operations/{job}', 'updateJob')->whereNumber('job')->name('room-operations.update');
            Route::patch('/room-operations/{job}/schedule', 'rescheduleJob')->whereNumber('job')->name('room-operations.reschedule');
            Route::post('/room-operations/{job}/closeout', 'closeoutJob')->whereNumber('job')->name('room-operations.closeout');
            Route::patch('/room-operations/{job}/archive', 'archiveJob')->whereNumber('job')->name('room-operations.archive');
        });
        Route::get('/reports/equipment', 'equipment')->middleware('admin.permission:reports')->name('reports.equipment');
    });
    Route::get('/rooms/create', [AdminController::class, 'createRoom'])->middleware('admin.permission:staff')->name('rooms.create');
    Route::post('/rooms', [AdminController::class, 'storeRoom'])->middleware('admin.permission:staff')->name('rooms.store');
    Route::get('/rooms/{room}/edit', [AdminController::class, 'editRoom'])->middleware('admin.permission:staff')->name('rooms.edit');
    Route::patch('/rooms/{room}', [AdminController::class, 'updateRoom'])->middleware('admin.permission:staff')->name('rooms.update');
    Route::patch('/rooms/{room}/inclusions', [AdminController::class, 'updateRoomInclusions'])->middleware('admin.permission:staff')->name('rooms.inclusions');
    Route::post('/rooms/{room}/price-change-requests', [AdminController::class, 'requestRoomPriceChange'])->middleware('admin.permission:staff')->name('rooms.price-changes.store');
    Route::post('/rooms/{room}/price-change-requests/{change}/apply', [AdminController::class, 'applyApprovedRoomPriceChange'])->middleware('admin.permission:staff')->name('rooms.price-changes.apply');
    Route::delete('/rooms/{room}', [AdminController::class, 'archiveRoom'])->middleware('admin.permission:staff')->name('rooms.archive');
    Route::patch('/rooms/{room}/status', [AdminController::class, 'updateRoomStatus'])->middleware('admin.permission:room_operations')->name('rooms.status');
    Route::get('/calendar', [AdminController::class, 'calendar'])->middleware('admin.permission:bookings')->name('calendar');
    Route::get('/bookings', [AdminController::class, 'bookings'])->middleware('admin.permission:bookings')->name('bookings');
    Route::get('/bookings-export.csv', [AdminController::class, 'exportBookings'])->middleware('admin.permission:exports')->name('bookings.export');
    Route::get('/bookings/{booking}', [AdminController::class, 'showBooking'])->middleware('admin.permission:bookings')->name('bookings.show');
    Route::post('/bookings/{booking}/extend', [BookingController::class, 'extendCheckedInStayForStaff'])->middleware(['admin.permission:frontdesk', 'throttle:6,1'])->name('bookings.extend');
    Route::get('/reviews', [AdminController::class, 'reviews'])->middleware('admin.permission:reviews')->name('reviews');
    Route::get('/guests', [AdminController::class, 'guests'])->middleware('admin.permission:guests')->name('guests');
    Route::get('/guests/{guest}', [AdminController::class, 'showGuest'])->middleware('admin.permission:guests')->name('guests.show');
    Route::post('/guests/{guest}/notes', [AdminController::class, 'storeGuestNote'])->middleware('admin.permission:guests')->name('guests.notes.store');
    Route::patch('/guests/{guest}/restriction', [AdminController::class, 'updateGuestRestriction'])->middleware('admin.permission:staff')->name('guests.restriction');
    Route::get('/walk-ins', [AdminController::class, 'walkInForm'])->middleware('admin.permission:frontdesk')->name('walk-ins.create');
    Route::post('/walk-ins', [AdminController::class, 'storeWalkIn'])->middleware('admin.permission:frontdesk')->name('walk-ins.store');
    Route::get('/reports', [AdminController::class, 'reports'])->middleware('admin.permission:reports')->name('reports');
    Route::get('/account', [AdminController::class, 'account'])->middleware('admin.permission:account')->name('account');
    Route::patch('/account/email', [AdminController::class, 'updateAccountEmail'])->middleware('admin.permission:account')->name('account.email');
    Route::patch('/account/password', [AdminController::class, 'updateAccountPassword'])->middleware('admin.permission:account')->name('account.password');
    Route::patch('/account/rate-approval-email', [AdminController::class, 'updateRateApprovalEmail'])->middleware('admin.permission:rate_approval_settings')->name('account.rate-approval-email');
    Route::get('/decision-support', [DecisionSupportController::class, 'index'])->middleware('admin.permission:decision_support')->name('decision-support');
    Route::patch('/decision-support/settings', [DecisionSupportController::class, 'updateSettings'])->middleware('admin.permission:decision_support')->name('decision-support.settings');
    Route::post('/decision-support/payment-reminder/{decision}', [DecisionSupportController::class, 'resolvePaymentReminderRecommendation'])->whereIn('decision', ['apply', 'enable', 'dismiss', 'disable'])->middleware('admin.permission:decision_support')->name('decision-support.payment-reminder');
    Route::post('/decision-support/recommendations/{kind}/confirm', [DecisionSupportController::class, 'confirmSignal'])->whereIn('kind', ['elevated_cancellations', 'no_rooms_available', 'repeated_maintenance', 'high_booking_demand', 'zero_turnover_gap'])->middleware('admin.permission:decision_support')->name('decision-support.recommendations.confirm');
    Route::post('/decision-support/recommendations/{kind}/dismiss', [DecisionSupportController::class, 'dismissSignal'])->whereIn('kind', ['elevated_cancellations', 'no_rooms_available', 'repeated_maintenance', 'high_booking_demand', 'zero_turnover_gap'])->middleware('admin.permission:decision_support')->name('decision-support.recommendations.dismiss');
    Route::post('/decision-support/maintenance/{recommendation}/apply', [\App\Http\Controllers\CarolMaintenanceRecommendationController::class, 'apply'])->middleware('admin.permission:room_operations')->name('decision-support.maintenance.apply');
    Route::post('/decision-support/maintenance/{recommendation}/quote-review', [\App\Http\Controllers\CarolMaintenanceRecommendationController::class, 'applyCostReview'])->middleware('admin.permission:room_operations')->name('decision-support.maintenance.quote-review');
    Route::post('/decision-support/maintenance/{recommendation}/discard', [\App\Http\Controllers\CarolMaintenanceRecommendationController::class, 'discard'])->middleware('admin.permission:room_operations')->name('decision-support.maintenance.discard');
    Route::post('/decision-support/promo-drafts/{promo}/{decision}', [DecisionSupportController::class, 'reviewPromoDraft'])->whereIn('decision', ['approve', 'dismiss'])->middleware('admin.permission:decision_support')->name('decision-support.promo-drafts.review');
    Route::post('/decision-support/seasons', [DecisionSupportController::class, 'storeSeason'])->middleware('admin.permission:decision_support')->name('decision-support.seasons.store');
    Route::delete('/decision-support/seasons/{season}', [DecisionSupportController::class, 'destroySeason'])->middleware('admin.permission:decision_support')->name('decision-support.seasons.destroy');
    Route::get('/promos', [PromoCodeController::class, 'index'])->middleware('admin.permission:promos')->name('promos');
    Route::post('/promos', [PromoCodeController::class, 'store'])->middleware('admin.permission:promos')->name('promos.store');
    Route::patch('/promos/{promo}', [PromoCodeController::class, 'update'])->middleware('admin.permission:promos')->name('promos.update');
    Route::post('/promos/{promo}/approve', [PromoCodeController::class, 'approveDraft'])->middleware('admin.permission:promos')->name('promos.approve');
    Route::post('/promos/{promo}/dismiss', [PromoCodeController::class, 'dismissDraft'])->middleware('admin.permission:promos')->name('promos.dismiss');
    Route::delete('/promos/{promo}', [PromoCodeController::class, 'destroy'])->middleware('admin.permission:promos')->name('promos.destroy');
    Route::get('/activity', [AdminController::class, 'activity'])->middleware('admin.permission:activity')->name('activity');
    Route::get('/staff', [AdminController::class, 'staff'])->middleware('admin.permission:staff')->name('staff');
    Route::post('/staff', [AdminController::class, 'storeStaff'])->middleware('admin.permission:staff')->name('staff.store');
    Route::patch('/staff/{user}/role', [AdminController::class, 'updateStaffRole'])->middleware('admin.permission:staff')->name('staff.role');
    Route::post('/staff/{user}/password-reset', [AdminController::class, 'sendStaffPasswordReset'])->middleware(['admin.permission:staff', 'throttle:6,1'])->name('staff.password-reset');
    Route::patch('/bookings/{booking}', [AdminController::class, 'updateBooking'])->middleware('admin.permission:bookings')->name('bookings.update');
    Route::patch('/bookings/{booking}/payment', [AdminController::class, 'updatePayment'])->middleware('admin.permission:payments')->name('bookings.payment');
    Route::post('/bookings/{booking}/payment/recheck-paymongo', [AdminController::class, 'recheckPayMongoPayment'])->middleware('admin.permission:payments')->name('bookings.payment.recheck-paymongo');
    Route::post('/bookings/{booking}/refunds', [AdminController::class, 'refundPayment'])->middleware('admin.permission:payments')->name('bookings.refunds.store');
    Route::post('/bookings/{booking}/cancellation-request', [AdminController::class, 'resolveCancellationRequest'])->middleware('admin.permission:bookings')->name('bookings.cancellation-request.resolve');
    Route::post('/bookings/{booking}/early-checkout', [AdminController::class, 'resolveEarlyCheckout'])->middleware('admin.permission:bookings')->name('bookings.early-checkout.resolve');
    Route::post('/bookings/{booking}/check-in', [AdminController::class, 'updateBooking'])->middleware('admin.permission:bookings')->name('bookings.check-in');
    Route::post('/bookings/{booking}/check-out', [AdminController::class, 'updateBooking'])->middleware('admin.permission:bookings')->name('bookings.check-out');
    Route::patch('/reviews/{review}', [AdminController::class, 'updateReview'])->middleware('admin.permission:reviews')->name('reviews.update');
});
