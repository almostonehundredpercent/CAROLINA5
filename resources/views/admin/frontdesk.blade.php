@extends('layouts.admin')

@section('pageTitle')
Today
@endsection
@section('documentTitle')
Today · Carolina
@endsection
@section('bodyAttributes')
 class="frontdesk-page"
@endsection

@push('styles')




    <link rel="stylesheet" href="{{ asset('css/frontdesk.css') }}?v={{ filemtime(public_path('css/frontdesk.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/cleaning-stepper.css') }}?v={{ filemtime(public_path('css/cleaning-stepper.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/cleaning-picker.css') }}?v={{ filemtime(public_path('css/cleaning-picker.css')) }}">
    <script src="{{ asset('js/cleaning-countdown.js') }}?v={{ filemtime(public_path('js/cleaning-countdown.js')) }}" defer></script>
    <script src="{{ asset('js/room-work-countdown.js') }}?v={{ filemtime(public_path('js/room-work-countdown.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/admin-frontdesk-view.css') }}?v={{ filemtime(public_path('css/admin-frontdesk-view.css')) }}">
@endpush

@section('content')
        <x-admin.page-header title="Today’s" accent="front desk" subtitle="Front desk overview" :date="$propertyNow->format('l, F j, Y')">
            <x-slot:status><span data-staff-live-status>{{ $activeStays->count() }} in house · {{ $departures->count() }} departing · {{ $arrivals->count() }} arrivals</span></x-slot:status>
            <x-slot:stats>
                <div><dt>In house</dt><dd>{{ $activeStays->count() }}</dd></div>
                <div><dt>Departing</dt><dd>{{ $departures->count() }}</dd></div>
                <div><dt>Available</dt><dd>{{ $roomStatusCounts['available'] }}</dd></div>
            </x-slot:stats>
            <x-slot:actions>
                <a class="staff-primary" href="{{ route('admin.walk-ins.create') }}" data-staff-walk-in><x-admin.header-icon name="plus" /> New walk-in <kbd>N</kbd></a>
                <button class="staff-refresh" type="button" data-staff-refresh title="Refresh" aria-label="Refresh"><x-admin.header-icon name="refresh" /><span><small aria-live="polite" data-staff-updated>Updated {{ $propertyNow->format('g:i A') }}</small></span></button>
            </x-slot:actions>
        </x-admin.page-header>
        @include('admin.partials.flash')

        <section class="frontdesk-summary today-layout" aria-label="Today's overview">
            <section class="carol-room-readiness" aria-labelledby="carol-room-readiness-heading" data-carol-room-readiness="{{ route('admin.frontdesk.room-readiness', [], false) }}" @if($roomReadinessAlerts->isEmpty()) hidden @endif>
                <header class="carol-readiness-header">
                    <span class="frontdesk-feature-icon" aria-hidden="true">✦</span>
                    <h2 id="carol-room-readiness-heading">CAROL · Arrivals at risk</h2>
                </header>
                <div data-carol-readiness-list>
                    @include('admin.partials.carol-room-readiness')
                </div>
            </section>
        </section>

        <div hidden data-guest-issue-center data-summary-url="{{ route('admin.today.guest-issues.summary') }}" data-index-url="{{ route('admin.today.guest-issues.index') }}" data-work-orders-url="{{ route('admin.room-operations') }}#work-table-all" data-can-create-work-orders="{{ \App\Support\AdminPermissions::allows(auth()->user(), 'room_operations') ? 'true' : 'false' }}" data-initial-latest-id="{{ $latestGuestIssueMessageId }}"></div>
        <dialog class="dashboard-detail-dialog frontdesk-guest-issues-dialog" id="frontdesk-guest-issues-dialog" aria-labelledby="frontdesk-guest-issues-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header">
                    <div><p class="admin-kicker">ACTIVE-STAY GUEST MESSAGES</p><h2 id="frontdesk-guest-issues-title">Guest help chats</h2><p>Messages are linked to the guest’s active stay and room.</p></div>
                    <button class="dashboard-detail-close" type="button" data-guest-issues-close aria-label="Close guest help chats">×</button>
                </header>
                <div class="frontdesk-guest-issues-layout">
                    <nav class="frontdesk-guest-issue-list" data-guest-issue-thread-list aria-label="Open guest chats"></nav>
                    <section class="frontdesk-guest-issue-conversation" aria-label="Selected guest chat">
                        <div class="frontdesk-guest-issue-conversation-head"><div><h3 data-guest-issue-thread-title>Select a guest chat</h3><small data-guest-issue-thread-meta></small></div><button class="frontdesk-guest-issue-close" type="button" data-guest-issue-close-thread hidden>Close chat</button></div>
                        <p class="frontdesk-guest-issue-suggestion" data-guest-issue-suggestion hidden></p>
                        <div class="frontdesk-guest-issue-messages" data-guest-issue-messages aria-live="polite" aria-relevant="additions text"><p class="frontdesk-empty">Choose a guest chat to review its messages.</p></div>
                        <form class="frontdesk-guest-issue-reply" data-guest-issue-reply hidden>
                            @csrf
                            <textarea id="frontdesk-guest-issue-reply-message" name="message" rows="2" maxlength="1500" placeholder="Reply to the guest…" required></textarea>
                            <div class="frontdesk-guest-issue-reply-actions">
                                <label for="frontdesk-guest-issue-reply-message">Reply to the guest</label>
                                <button class="frontdesk-carol-button is-primary" type="submit">Send reply</button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </dialog>
        <button class="frontdesk-guest-issue-toast" type="button" data-guest-issue-toast hidden aria-live="polite"></button>

        @if($pendingRequests || $pastPendingBookings->isNotEmpty() || $cancellationRequests->isNotEmpty() || $earlyCheckoutRequests->isNotEmpty())
            <dialog class="dashboard-detail-dialog" id="frontdesk-request-dialog" aria-labelledby="frontdesk-request-dialog-title">
                <div class="dashboard-detail-shell">
                    <header class="dashboard-detail-header">
                        <div><p class="admin-kicker">SHIFT PRIORITIES</p><h2 id="frontdesk-request-dialog-title">Requests needing action</h2><p>Pending bookings are not confirmed yet. Past stays are listed separately.</p></div>
                        <button class="dashboard-detail-close" type="button" data-frontdesk-request-dialog-close aria-label="Close request details">×</button>
                    </header>
                    <div class="dashboard-detail-body">
                        @if($pendingBookingRequests->isNotEmpty())
                        <section class="dashboard-detail-section">
                            <h3>Unconfirmed bookings · {{ $pendingBookingRequests->count() }}</h3>
                            <div class="dashboard-detail-table-wrap" role="region" aria-label="Booking requests waiting for review" tabindex="0">
                                <table class="dashboard-detail-table"><thead><tr><th>Guest / reference</th><th>Room</th><th>Stay</th><th>Guests</th><th>Payment</th><th>Action</th></tr></thead><tbody>
                                    @foreach($pendingBookingRequests as $requestBooking)
                                        <tr>
                                            <td><strong>{{ $requestBooking->guest_name ?? $requestBooking->user?->name ?? 'Guest' }}</strong><small>{{ $requestBooking->reference }}</small></td>
                                            <td>{{ $requestBooking->room?->name ?? 'Room removed' }}</td>
                                            <td>{{ $requestBooking->check_in_at?->format('M j, Y · g:i A') ?? $requestBooking->check_in?->format('M j, Y') }}<br>{{ $requestBooking->check_out_at?->format('M j, Y · g:i A') ?? $requestBooking->check_out?->format('M j, Y') }}</td>
                                            <td>{{ $requestBooking->guests ?? 1 }}</td>
                                            <td>₱{{ number_format((float) $requestBooking->total_amount, 2) }}<small>{{ $requestBooking->payment_method ? strtoupper($requestBooking->payment_method).' · ' : '' }}{{ ucfirst(str_replace('_', ' ', (string) $requestBooking->payment_status)) }}</small>
                                                @if((float) $requestBooking->deposit_amount > 0)<small>Downpayment ₱{{ number_format((float) $requestBooking->deposit_amount, 2) }} · {{ $requestBooking->deposit_status === 'verified' || $requestBooking->deposit_verified_at ? 'verified' : 'awaiting verification' }}</small>@endif
                                            </td>
                                            <td><div class="frontdesk-request-actions">
                                                @if((float) $requestBooking->deposit_amount <= 0 || $requestBooking->deposit_status === 'verified' || $requestBooking->deposit_verified_at)
                                                    <form method="POST" action="{{ route('admin.bookings.update', $requestBooking) }}" data-admin-confirm data-confirm-title="Confirm this booking?" data-confirm-message="Confirm {{ $requestBooking->guest_name ?? $requestBooking->user?->name ?? 'this guest' }}’s booking for {{ $requestBooking->room?->name ?? 'this room' }}? This reserves the room for the listed stay dates." data-confirm-action="Confirm booking">
                                                        @csrf @method('PATCH')<input type="hidden" name="status" value="confirmed"><button class="status-select confirmed" type="submit">Confirm</button>
                                                    </form>
                                                @else
                                                    <button class="status-select" type="button" disabled title="Verify the required downpayment before confirming">Verify payment first</button>
                                                @endif
                                                <form method="POST" action="{{ route('admin.bookings.update', $requestBooking) }}" data-admin-confirm data-confirm-title="Cancel this booking?" data-confirm-message="Cancel {{ $requestBooking->reference }}? The room dates will be released." data-confirm-action="Cancel booking" data-confirm-style="cancellation">
                                                    @csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><button class="status-select cancelled" type="submit">Cancel</button>
                                                </form>
                                            </div></td>
                                        </tr>
                                    @endforeach
                                </tbody></table>
                            </div>
                        </section>
                        @endif

                        @if($pastPendingBookings->isNotEmpty())
                        <section class="dashboard-detail-section">
                            <h3>Past stays still marked pending · {{ $pastPendingBookings->count() }}</h3>
                            <p class="dashboard-detail-empty">These stay dates have ended, but the booking status was never finalized.</p>
                            <div class="dashboard-detail-table-wrap" role="region" aria-label="Past stays still marked pending" tabindex="0">
                                <table class="dashboard-detail-table"><thead><tr><th>Guest / reference</th><th>Room</th><th>Stay</th><th>Guests</th><th>Payment</th></tr></thead><tbody>
                                    @foreach($pastPendingBookings as $requestBooking)
                                        <tr>
                                            <td><strong>{{ $requestBooking->guest_name ?? $requestBooking->user?->name ?? 'Guest' }}</strong><small>{{ $requestBooking->reference }}</small></td>
                                            <td>{{ $requestBooking->room?->name ?? 'Room removed' }}</td>
                                            <td>{{ $requestBooking->check_in_at?->format('M j, Y · g:i A') ?? $requestBooking->check_in?->format('M j, Y') }}<br>{{ $requestBooking->check_out_at?->format('M j, Y · g:i A') ?? $requestBooking->check_out?->format('M j, Y') }}</td>
                                            <td>{{ $requestBooking->guests ?? 1 }}</td>
                                            <td>₱{{ number_format((float) $requestBooking->total_amount, 2) }}<small>{{ $requestBooking->payment_method ? strtoupper($requestBooking->payment_method).' · ' : '' }}{{ ucfirst(str_replace('_', ' ', (string) $requestBooking->payment_status)) }}</small>
                                                @if((float) $requestBooking->deposit_amount > 0)<small>Downpayment ₱{{ number_format((float) $requestBooking->deposit_amount, 2) }} · {{ $requestBooking->deposit_status === 'verified' || $requestBooking->deposit_verified_at ? 'verified' : 'awaiting verification' }}</small>@endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody></table>
                            </div>
                        </section>
                        @endif

                        @if($cancellationRequests->isNotEmpty())
                        <section class="dashboard-detail-section">
                            <h3>Cancellation requests · {{ $cancellationRequests->count() }}</h3>
                            <div class="dashboard-detail-table-wrap" role="region" aria-label="Cancellation requests from the previous approval workflow" tabindex="0">
                                <table class="dashboard-detail-table"><thead><tr><th>Guest / reference</th><th>Room</th><th>Check-in</th><th>Requested</th><th>Reason</th><th>Action</th></tr></thead><tbody>
                                    @foreach($cancellationRequests as $cancellationRequest)
                                        <tr>
                                            <td><strong>{{ $cancellationRequest->guest_name ?? $cancellationRequest->user?->name ?? 'Guest' }}</strong><small>{{ $cancellationRequest->reference }}</small></td><td>{{ $cancellationRequest->room?->name ?? 'Room removed' }}</td><td>{{ $cancellationRequest->check_in_at?->format('M j, Y · g:i A') ?? $cancellationRequest->check_in?->format('M j, Y') }}</td><td>{{ $cancellationRequest->cancellation_requested_at?->format('M j · g:i A') ?? '—' }}</td><td>{{ $cancellationRequest->cancellation_reason ?: 'No reason provided' }}</td>
                                            <td><div class="frontdesk-request-actions">
                                                <form method="POST" action="{{ route('admin.bookings.cancellation-request.resolve', $cancellationRequest) }}" data-admin-confirm data-confirm-title="Confirm cancellation?" data-confirm-message="Confirm {{ $cancellationRequest->guest_name ?? $cancellationRequest->user?->name ?? 'this guest' }}’s request? This cancels the booking and releases the room dates." data-confirm-action="Confirm cancellation" data-confirm-style="cancellation">
                                                    @csrf<input type="hidden" name="decision" value="confirm"><button class="status-select cancelled" type="submit">Confirm</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.bookings.cancellation-request.resolve', $cancellationRequest) }}" data-admin-confirm data-confirm-title="Decline cancellation?" data-confirm-message="Decline this request? The booking will remain active and the room will stay reserved." data-confirm-action="Decline request">
                                                    @csrf<input type="hidden" name="decision" value="decline"><button class="status-select" type="submit">Decline</button>
                                                </form>
                                            </div></td>
                                        </tr>
                                    @endforeach
                                </tbody></table>
                            </div>
                        </section>
                        @endif

                        @if($earlyCheckoutRequests->isNotEmpty())
                        <section class="dashboard-detail-section">
                            <h3>Early check-out requests · {{ $earlyCheckoutRequests->count() }}</h3>
                            <div class="dashboard-detail-table-wrap" role="region" aria-label="Early check-out requests waiting for confirmation" tabindex="0">
                                <table class="dashboard-detail-table"><thead><tr><th>Guest / reference</th><th>Room</th><th>Scheduled check-out</th><th>Requested</th><th>Balance</th><th>Action</th></tr></thead><tbody>
                                    @foreach($earlyCheckoutRequests as $earlyCheckoutRequest)
                                        @php($earlyCheckoutBalance = \App\Support\FinancialSummary::forBooking($earlyCheckoutRequest)['outstanding'])
                                        <tr>
                                            <td><strong>{{ $earlyCheckoutRequest->guest_name ?? $earlyCheckoutRequest->user?->name ?? 'Guest' }}</strong><small>{{ $earlyCheckoutRequest->reference }}</small></td><td>{{ $earlyCheckoutRequest->room?->name ?? 'Room removed' }}</td><td>{{ $earlyCheckoutRequest->check_out_at?->format('M j, Y · g:i A') ?? $earlyCheckoutRequest->check_out?->format('M j, Y') }}</td><td>{{ $earlyCheckoutRequest->early_checkout_requested_at?->format('M j · g:i A') ?? '—' }}</td><td>₱{{ number_format($earlyCheckoutBalance, 2) }}@if($earlyCheckoutBalance > 0.001)<small>Pay before check-out</small>@endif</td>
                                            <td><div class="frontdesk-request-actions">
                                                <form method="POST" action="{{ route('admin.bookings.early-checkout.resolve', $earlyCheckoutRequest) }}" data-admin-confirm data-confirm-title="Confirm early check-out?" data-confirm-message="Confirm {{ $earlyCheckoutRequest->guest_name ?? $earlyCheckoutRequest->user?->name ?? 'this guest' }}’s departure now? This marks the booking checked out and starts room cleaning. The booking total stays the same; refunds are handled separately." data-confirm-action="Confirm check-out">
                                                    @csrf<input type="hidden" name="decision" value="confirm"><button class="status-select confirmed" type="submit" @disabled($earlyCheckoutBalance > 0.001) title="{{ $earlyCheckoutBalance > 0.001 ? 'Pay the remaining balance before confirming' : 'Confirm early check-out' }}">Confirm check-out</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.bookings.early-checkout.resolve', $earlyCheckoutRequest) }}" data-admin-confirm data-confirm-title="Decline early check-out?" data-confirm-message="Decline this request? The guest will remain checked in." data-confirm-action="Decline request" data-confirm-style="cancellation">
                                                    @csrf<input type="hidden" name="decision" value="decline"><button class="status-select cancelled" type="submit">Decline</button>
                                                </form>
                                            </div></td>
                                        </tr>
                                    @endforeach
                                </tbody></table>
                            </div>
                        </section>
                        @endif
                    </div>
                </div>
            </dialog>
        @endif

        <section class="today-workspace-main" aria-labelledby="today-shift-heading">
        <div class="frontdesk-details-heading"><h2 id="today-shift-heading">Shift board</h2>

        </div>

        <section class="today-grid">
            @if($cancellationRequests->isNotEmpty())
                <section class="panel" aria-labelledby="cancellation-requests-title">
                    <div class="panel-heading"><div><p class="admin-kicker">LEGACY REQUESTS</p><h2 id="cancellation-requests-title">{{ $cancellationRequests->count() }} cancellation request{{ $cancellationRequests->count() === 1 ? '' : 's' }}</h2></div></div>
                    <p class="today-panel-note">The booking stays active and the room stays reserved until you confirm.</p>
                    <div class="today-list">
                        @foreach($cancellationRequests as $booking)
                            <article class="today-item">
                                <b>{{ $booking->reference }} · {{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</b>
                                <small>{{ $booking->room?->name }} · Requested {{ $booking->cancellation_requested_at?->format('M j, g:i A') }}</small>
                                <div class="today-actions">
                                    <form method="POST" action="{{ route('admin.bookings.cancellation-request.resolve', $booking) }}" data-admin-confirm data-confirm-title="Confirm cancellation?" data-confirm-message="Confirm this guest’s request? This cancels the booking and releases the room dates." data-confirm-action="Confirm cancellation" data-confirm-style="cancellation">
                                        @csrf<input type="hidden" name="decision" value="confirm"><button class="status-select cancelled" type="submit">Confirm cancellation</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.bookings.cancellation-request.resolve', $booking) }}" data-admin-confirm data-confirm-title="Decline cancellation?" data-confirm-message="Decline this request? The booking will remain active and the room will stay reserved." data-confirm-action="Decline request">
                                        @csrf<input type="hidden" name="decision" value="decline"><button class="status-select" type="submit">Decline</button>
                                    </form>
                                    <button class="status-select" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">View booking</button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($earlyCheckoutRequests->isNotEmpty())
                <section class="panel" aria-labelledby="early-checkout-requests-title">
                    <div class="panel-heading"><div><p class="admin-kicker">GUEST REQUESTS</p><h2 id="early-checkout-requests-title">{{ $earlyCheckoutRequests->count() }} early check-out request{{ $earlyCheckoutRequests->count() === 1 ? '' : 's' }}</h2></div></div>
                    <p class="today-panel-note">The guest remains checked in until you confirm the departure.</p>
                    <div class="today-list">
                        @foreach($earlyCheckoutRequests as $booking)
                            <article class="today-item">
                                <b>{{ $booking->reference }} · {{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</b>
                                <small>{{ $booking->room?->name }} · Requested {{ $booking->early_checkout_requested_at?->format('M j, g:i A') }}</small>
                                @php($earlyCheckoutBalance = \App\Support\FinancialSummary::forBooking($booking)['outstanding'])
                                <div class="today-actions">
                                    <form method="POST" action="{{ route('admin.bookings.early-checkout.resolve', $booking) }}" data-admin-confirm data-confirm-title="Confirm early check-out?" data-confirm-message="Confirm {{ $booking->guest_name ?? $booking->user?->name ?? 'this guest' }}’s departure now? This marks the booking checked out and starts room cleaning. The booking total stays the same; refunds are handled separately." data-confirm-action="Confirm check-out">
                                        @csrf<input type="hidden" name="decision" value="confirm"><button class="checkout-action-button" type="submit" @disabled($earlyCheckoutBalance > 0.001)>Confirm check-out</button>
                                    </form>
                                    @if($earlyCheckoutBalance > 0.001)
                                        @include('admin.partials.balance-dialog', ['booking' => $booking, 'balance' => $earlyCheckoutBalance, 'dialogContext' => 'early-request'])
                                    @endif
                                    <form method="POST" action="{{ route('admin.bookings.early-checkout.resolve', $booking) }}" data-admin-confirm data-confirm-title="Decline this request?" data-confirm-message="Decline this early check-out request? The guest will remain checked in." data-confirm-action="Decline request" data-confirm-style="cancellation">
                                        @csrf<input type="hidden" name="decision" value="decline"><button class="status-select cancelled" type="submit">Decline</button>
                                    </form>
                                    <button class="status-select" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">View booking</button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

        <div class="admin-folder-unit">
            <x-admin.tabs class="shift-jump" aria-labelledby="today-shift-heading" data-shift-tabs>
                <a class="shift-tab" href="#shift-arrivals">Arrivals <b @class(['is-empty' => $arrivals->isEmpty()])>{{ $arrivals->count() }}</b></a>
                <a class="shift-tab" href="#shift-in-house">In house <b @class(['is-empty' => $activeStays->isEmpty()])>{{ $activeStays->count() }}</b></a>
                <a class="shift-tab" href="#shift-departures">Departures <b @class(['is-empty' => $departures->isEmpty()])>{{ $departures->count() }}</b></a>
                <a class="shift-tab" href="#shift-operations">Room operations <b @class(['is-empty' => $roomOperationBlocks->isEmpty()])>{{ $roomOperationBlocks->count() }}</b></a>
            </x-admin.tabs>
            <section class="panel admin-folder-panel" id="shift-arrivals" tabindex="-1">
                <div class="panel-heading"><h2>Arrivals awaiting check-in · {{ $arrivals->count() }}</h2></div>
                @if($arrivals->isEmpty())
                    <div class="today-arrivals-empty">
                        <span aria-hidden="true"><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-13 5 2 2 5-5"/></svg></span>
                        <p>No arrivals need check-in today.</p>
                        <a class="dashboard-shift-link" href="{{ route('admin.walk-ins.create') }}">Create walk-in</a>
                    </div>
                @else
                <p class="today-panel-note">A guest appears under In house after staff records their actual arrival.</p>
                <div class="shift-table-scroll">
                <table class="shift-details-table"><thead><tr><th scope="col">Guest &amp; status</th><th scope="col">Room &amp; payment</th><th scope="col">Stay schedule</th><th scope="col">Actions</th></tr></thead><tbody>
                    @foreach($arrivals as $booking)
                        <tr><td>
                            <b>{{ $booking->reference }} · {{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</b>
                            @if($booking->check_in_at && $booking->check_in_at->lte($propertyNow))
                                <span class="today-arrival-status is-overdue">Check-in time passed · confirm arrival</span>
                            @else
                                <span class="today-arrival-status">Expected today</span>
                            @endif
                            </td><td><div class="shift-room-payment"><span>{{ $booking->room?->name }}</span><span class="shift-payment-status {{ $booking->payment_status === 'paid' ? 'is-paid' : 'is-pending' }}">Payment: {{ ucfirst((string) ($booking->payment_status ?: 'Not recorded')) }}</span></div></td><td>
                            <dl class="today-schedule">
                                <div><dt>Check-in</dt><dd><time datetime="{{ $booking->check_in_at?->toIso8601String() }}">{{ $booking->check_in_at?->format('M j, Y') ?? $booking->check_in?->format('M j, Y') }}</time></dd><dd>{{ $booking->check_in_at?->format('g:i A') ?? 'Time not recorded' }}</dd></div>
                                <div><dt>Check-out</dt><dd><time datetime="{{ $booking->check_out_at?->toIso8601String() }}">{{ $booking->check_out_at?->format('M j, Y') ?? $booking->check_out?->format('M j, Y') }}</time></dd><dd>{{ $booking->check_out_at?->format('g:i A') ?? 'Time not recorded' }}</dd></div>
                            </dl>
                            </td><td><div class="today-actions">
                                <button class="status-select" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">View booking</button>
                                @if($arrivalConflicts->get($booking->id))
                                    <span class="today-arrival-status is-overdue shift-arrival-conflict">Check-in blocked · {{ $arrivalConflicts->get($booking->id) }}</span>
                                @elseif($booking->check_in_at?->lte($propertyNow))
                                    <form method="POST" action="{{ route('admin.bookings.check-in', $booking) }}" data-admin-confirm data-confirm-title="Check in this guest?" data-confirm-message="Check in {{ $booking->guest_name ?? $booking->user?->name ?? 'this guest' }} now? This marks the reservation as checked in." data-confirm-action="Check in guest">
                                        @csrf<input type="hidden" name="action" value="check_in"><button class="status-select confirmed">Check in</button>
                                    </form>
                                @endif
                                @if(\App\Support\FinancialSummary::forBooking($booking)['outstanding'] > 0)
                                    <button class="status-select" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" data-booking-details-target="record-payment" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">Record payment</button>
                                @endif
                            </div>
                        </td></tr>
                    @endforeach
                </tbody></table>
                </div>
                @endif
            </section>

<section class="panel admin-folder-panel" id="shift-in-house" tabindex="-1">
                <div class="panel-heading"><div><p class="admin-kicker">IN HOUSE</p><h2>{{ $activeStays->count() }} active stay{{ $activeStays->count() === 1 ? '' : 's' }}</h2></div></div>
                <div class="today-list">
                    <table class="shift-details-table"><thead><tr><th scope="col">Guest &amp; status</th><th scope="col">Room &amp; payment</th><th scope="col">Stay schedule</th><th scope="col">Actions</th></tr></thead><tbody>
                    @forelse($activeStays as $booking)
                        <tr><td>
                            @php($activeStayBalance = \App\Support\FinancialSummary::forBooking($booking)['outstanding'])
                            <b>{{ $booking->reference }} · {{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</b><span class="today-arrival-status">Checked in</span></td><td><div class="shift-room-payment"><span>{{ $booking->room?->name }}</span><span class="shift-payment-status {{ $booking->payment_status === 'paid' ? 'is-paid' : 'is-pending' }}">Payment: {{ ucfirst((string) ($booking->payment_status ?: 'Not recorded')) }}</span></div>
                            </td><td>
                            <dl class="today-schedule">
                                <div><dt>Check-in</dt><dd><time datetime="{{ $booking->check_in_at?->toIso8601String() }}">{{ $booking->check_in_at?->format('M j, Y') ?? $booking->check_in?->format('M j, Y') }}</time></dd><dd>{{ $booking->check_in_at?->format('g:i A') ?? 'Time not recorded' }}</dd></div>
                                <div><dt>Check-out</dt><dd><time datetime="{{ $booking->check_out_at?->toIso8601String() }}">{{ $booking->check_out_at?->format('M j, Y') ?? $booking->check_out?->format('M j, Y') }}</time></dd><dd>{{ $booking->check_out_at?->format('g:i A') ?? 'Time not recorded' }}</dd></div>
                            </dl>
                            </td><td><div class="today-actions">
                                <button class="status-select" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">View booking</button>
                                <button class="status-select confirmed" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" data-booking-details-target="stay-extension" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">Extend hours</button>
                                <form method="POST" action="{{ route('admin.bookings.check-out', $booking) }}" data-admin-confirm data-confirm-kicker="GUEST DEPARTURE" data-confirm-title="{{ $booking->early_checkout_status === 'requested' ? 'Confirm early check-out?' : 'Check out this guest?' }}" data-confirm-message="{{ $booking->early_checkout_status === 'requested' ? 'Confirm this guest’s requested departure now? This records check-out and starts room cleaning.' : 'Check out ' . ($booking->guest_name ?? $booking->user?->name ?? 'this guest') . ' now? This records the departure and starts room cleaning.' }}" data-confirm-action="Check out guest">
                                    @csrf<input type="hidden" name="action" value="check_out"><button class="checkout-action-button" type="submit" @disabled($activeStayBalance > 0.001)>Check out</button>
                                </form>
                                @if($activeStayBalance > 0.001)
                                    @include('admin.partials.balance-dialog', ['booking' => $booking, 'balance' => $activeStayBalance, 'dialogContext' => 'active-stay'])
                                @endif
                            </div>
                        </td></tr>
                    @empty
                        <tr><td colspan="4" class="empty-copy">No guests are currently checked in.</td></tr>
                    @endforelse
                    </tbody></table>
                </div>
            </section>

            <section class="panel admin-folder-panel" id="shift-departures" tabindex="-1">
                <div class="panel-heading"><div><p class="admin-kicker">DEPARTURES</p><h2>{{ $departures->count() }} due today</h2></div></div>
                <div class="today-list">
                    <table class="shift-details-table"><thead><tr><th scope="col">Guest &amp; status</th><th scope="col">Room &amp; payment</th><th scope="col">Stay schedule</th><th scope="col">Actions</th></tr></thead><tbody>
                    @forelse($departures as $booking)
                        <tr><td>
                            @php($departureBalance = \App\Support\FinancialSummary::forBooking($booking)['outstanding'])
                            <b>{{ $booking->reference }} · {{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</b><span class="today-arrival-status">Checked in</span></td><td><div class="shift-room-payment"><span>{{ $booking->room?->name }}</span><span class="shift-payment-status {{ $booking->payment_status === 'paid' ? 'is-paid' : 'is-pending' }}">Payment: {{ ucfirst((string) ($booking->payment_status ?: 'Not recorded')) }}</span></div>
                            </td><td>
                            <dl class="today-schedule">
                                <div><dt>Check-in</dt><dd><time datetime="{{ $booking->check_in_at?->toIso8601String() }}">{{ $booking->check_in_at?->format('M j, Y') ?? $booking->check_in?->format('M j, Y') }}</time></dd><dd>{{ $booking->check_in_at?->format('g:i A') ?? 'Time not recorded' }}</dd></div>
                                <div><dt>Check-out</dt><dd><time datetime="{{ $booking->check_out_at?->toIso8601String() }}">{{ $booking->check_out_at?->format('M j, Y') ?? $booking->check_out?->format('M j, Y') }}</time></dd><dd>{{ $booking->check_out_at?->format('g:i A') ?? 'Time not recorded' }}</dd></div>
                            </dl>
                            </td><td><div class="today-actions">
                                <form method="POST" action="{{ route('admin.bookings.check-out', $booking) }}" data-admin-confirm data-confirm-kicker="GUEST DEPARTURE" data-confirm-title="{{ $booking->early_checkout_status === 'requested' ? 'Confirm early check-out?' : 'Check out this guest?' }}" data-confirm-message="{{ $booking->early_checkout_status === 'requested' ? 'Confirm this guest’s requested departure now? This records check-out and starts room cleaning.' : 'Check out ' . ($booking->guest_name ?? $booking->user?->name ?? 'this guest') . ' now? This records the departure and marks the room for cleaning.' }}" data-confirm-action="Check out guest">
                                    @csrf<input type="hidden" name="action" value="check_out"><button class="checkout-action-button" type="submit" @disabled($departureBalance > 0.001)>{{ $booking->early_checkout_status === 'requested' ? 'Confirm request' : 'Check out' }}</button>
                                </form>
                                @if($departureBalance > 0.001)
                                    @include('admin.partials.balance-dialog', ['booking' => $booking, 'balance' => $departureBalance, 'dialogContext' => 'departure'])
                                @endif
                                <button class="status-select" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">View booking</button>
                            </div>
                        </td></tr>
                    @empty
                        <tr><td colspan="4" class="empty-copy">No departures are waiting today.</td></tr>
                    @endforelse
                    </tbody></table>
                </div>
            </section>

            <section class="panel admin-folder-panel" id="shift-operations" tabindex="-1">
                <div class="panel-heading"><div><p class="admin-kicker">ROOM OPERATIONS</p><h2>{{ $roomOperationBlocks->count() }} item{{ $roomOperationBlocks->count() === 1 ? '' : 's' }} today</h2></div></div>
                <a class="frontdesk-text-link shift-operations-link" href="{{ route('admin.room-operations') }}">Open work queue <span aria-hidden="true">→</span></a>
                <div class="today-list">
                    <table class="shift-details-table"><thead><tr><th scope="col">Room &amp; status</th><th scope="col">Schedule &amp; notes</th><th scope="col">Checkup &amp; countdown</th></tr></thead><tbody>
                    @forelse($roomOperationBlocks as $block)
                        <tr><td>
                            <b>{{ $block->room?->name ?? 'Room' }}</b>
                            <span class="today-maintenance-label {{ $block->starts_at->lte($propertyNow) && $block->ends_at->gt($propertyNow) ? 'is-active-work' : '' }}">{{ ucfirst($block->status) }} · {{ $block->starts_at->lte($propertyNow) && $block->ends_at->gt($propertyNow) ? 'In progress' : 'Scheduled today' }}</span>
                            </td><td>
                            <small>{{ $block->starts_at->format('M j · g:i A') }} – {{ $block->ends_at->format('M j · g:i A') }}</small>
                            @if($block->notes)<p class="today-maintenance-note">{{ $block->notes }}</p>@endif
                            </td><td>
                            @if($block->checkoutCheckup)<a class="status-select" href="{{ route('admin.room-operations', ['view' => 'checklists', 'room_id' => $block->room_id]) }}#room-inspection">Room checkup</a>@endif
                            @if($block->status === 'cleaning' && $block->starts_at->lte($propertyNow) && \App\Support\AdminPermissions::allows(auth()->user(), 'inventory'))
                                <button class="status-select" type="button" data-cleaning-usage-url="{{ route('admin.frontdesk.cleaning-materials', $block) }}" data-cleaning-tools-url="{{ route('admin.frontdesk.cleaning-tools', $block) }}" data-cleaning-active="{{ $block->ends_at->gt($propertyNow) ? 'yes' : 'no' }}" data-cleaning-room="{{ $block->room?->name }}" data-cleaning-room-id="{{ $block->room_id }}" aria-haspopup="dialog" aria-controls="cleaning-materials-dialog">Record materials</button>
                            @endif
                            <strong class="today-work-countdown" role="timer" data-work-window data-start="{{ $block->starts_at->timestamp - $propertyNow->timestamp }}" data-end="{{ $block->ends_at->timestamp - $propertyNow->timestamp }}">{{ $block->starts_at->gt($propertyNow) ? 'Scheduled' : ($block->ends_at->gt($propertyNow) ? 'Work in progress' : 'Work window ended') }}</strong>
                        </td></tr>
                    @empty
                        <tr><td colspan="3" class="empty-copy">No cleaning or maintenance items overlap today.</td></tr>
                    @endforelse
                    </tbody></table>
                </div>
            </section>
        </div>
        </section>
        </section>
        <section class="frontdesk-summary today-layout today-operations" aria-labelledby="today-operations-heading">
            <h2 id="today-operations-heading" class="admin-section-title">Operations overview</h2>
            <div class="today-layout-column today-layout-priorities">
                <section class="frontdesk-feature frontdesk-attention">
                    <div class="frontdesk-feature-title"><h3>Requests and guest issues</h3></div>
                    <div class="frontdesk-priority-list">
                        <button class="frontdesk-priority-row" type="button" @disabled(!$pendingRequests && $pastPendingBookings->isEmpty() && $cancellationRequests->isEmpty() && $earlyCheckoutRequests->isEmpty()) data-frontdesk-request-dialog-open aria-haspopup="dialog" aria-controls="frontdesk-request-dialog"><span>Bookings waiting for confirmation</span><strong @if(!$pendingRequests) data-empty @endif>{{ $pendingRequests }}</strong><svg class="today-row-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></button>
                        <button class="frontdesk-priority-row frontdesk-guest-issue-row" type="button" data-guest-issues-open aria-haspopup="dialog" aria-controls="frontdesk-guest-issues-dialog"><span>Guest issues waiting</span><strong data-guest-issue-open-count @if(!$guestIssueUnreadCount) data-empty @endif>{{ $guestIssueUnreadCount }}</strong><svg class="today-row-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></button>
                    </div>
                    @if($pastPendingBookings->isNotEmpty())
                        <div class="today-attention-row"><span>{{ $pastPendingBookings->count() }} past {{ Str::plural('booking', $pastPendingBookings->count()) }} still pending</span><button type="button" data-frontdesk-request-dialog-open aria-haspopup="dialog" aria-controls="frontdesk-request-dialog">Review <svg class="today-row-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></button></div>
                    @elseif(!$pendingRequests && $cancellationRequests->isEmpty() && $earlyCheckoutRequests->isEmpty())
                        <p class="today-all-clear" data-today-all-clear @if($guestIssueUnreadCount) hidden @endif><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m4 12 5 5L20 6"/></svg> All clear</p>
                    @endif
                </section>
                <section class="frontdesk-feature frontdesk-status">
                    <div class="frontdesk-feature-title"><h3>Room status</h3><span data-room-total>{{ $roomDetails->count() }} rooms total</span></div>
                    <div class="frontdesk-status-list">
                        @foreach([
                            ['Available', 'available reserved', $roomStatusCounts['available']],
                            ['Occupied or held now', 'occupied', $roomStatusCounts['occupied']],
                            ['Available rooms reserved later', 'reserved', $roomStatusCounts['reserved']],
                            ['Cleaning / maintenance', 'cleaning maintenance', $roomStatusCounts['cleaning'] + $roomStatusCounts['maintenance']],
                        ] as [$label, $statuses, $count])
                            <button type="button" class="frontdesk-room-status-tile" data-tone="{{ $count === 0 ? 'neutral' : explode(' ', $statuses)[0] }}" data-frontdesk-rooms-open data-room-statuses="{{ $statuses }}" aria-haspopup="dialog" aria-controls="frontdesk-rooms-dialog">
                                <strong>{{ $count }}</strong><span data-room-filter-label>{{ $label }}</span><svg class="today-row-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                            </button>
                        @endforeach
                    </div>
                    <p class="today-panel-note">Held arrivals count here before staff records the guest’s check-in.</p>
                    <button class="frontdesk-text-link frontdesk-rooms-open" type="button" data-frontdesk-rooms-open aria-haspopup="dialog" aria-controls="frontdesk-rooms-dialog">View all rooms <span aria-hidden="true">→</span></button>
                </section>
            </div>
        </section>
            @if($canSeeDecisionSupport || ($canManageMaintenanceRecommendations ?? false))
            <section class="frontdesk-summary today-layout frontdesk-secondary-summary" aria-label="Recommendations and recent activity">
            <div class="today-layout-column today-layout-secondary">
                <section class="frontdesk-feature frontdesk-carol">
                    <div class="frontdesk-feature-title"><span class="frontdesk-feature-icon" aria-hidden="true">✦</span><div><p class="admin-kicker">CAROL · ACTION LOOP</p><h2>Next actions</h2></div></div>
                    @include('admin.partials.carol-action-queue')
                    @include('admin.partials.carol-work-order-dialog')
                    @if(($carolSignals ?? collect())->isNotEmpty())
                        <details class="frontdesk-carol-more">
                            <summary>Other CAROL recommendations · {{ $carolSignals->count() }} <x-admin.header-icon name="chevron" /></summary>
                            @include('admin.partials.carol-recommendation-deck', ['signals' => $carolSignals, 'todayLayout' => true])
                        </details>
                    @endif
                </section>
                @if($canSeeDecisionSupport)
                    <section class="frontdesk-feature today-attention-activity" aria-label="Recent activity" data-frontdesk-recent-activity>
                        <div class="frontdesk-feature-title">
                            <h2>Recent activity</h2>
                            @if(\App\Support\AdminPermissions::allows(auth()->user(), 'activity'))
                                <a href="{{ route('admin.activity') }}">View activity log</a>
                            @endif
                        </div>
                        <?php
                            $activityGroups = [];
                            foreach ($recentActivity as $activity) {
                                $last = array_key_last($activityGroups);
                                $previous = $last === null ? null : $activityGroups[$last]['activity'];
                                if ($previous && [$previous->event, $previous->description, $previous->user_id, $previous->booking_id] === [$activity->event, $activity->description, $activity->user_id, $activity->booking_id]) {
                                    $activityGroups[$last]['count']++;
                                } else {
                                    $activityGroups[] = ['activity' => $activity, 'count' => 1];
                                }
                            }
                        ?>
                        @forelse(array_slice($activityGroups, 0, 3) as ['activity' => $activity, 'count' => $count])
                            <?php
                                $icon = match (true) {
                                    $activity->event === 'staff_login' => 'M3 12h12m-4-4 4 4-4 4m4-12h5v16h-5',
                                    str_contains($activity->event, 'payment') => 'M3 5h18v14H3zM3 10h18M7 15h4',
                                    $activity->booking_id !== null => 'M5 5h14v15H5zM8 3v4m8-4v4M8 13l2 2 5-5',
                                    default => 'M12 7v5l3 2M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
                                };
                                $time = $activity->created_at?->copy()->timezone('Asia/Manila');
                            ?>
                            <div class="frontdesk-activity-row">
                                <span class="today-event-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icon }}"/></svg></span>
                                <div>
                                    <strong>{{ $activity->event === 'staff_login' ? 'Staff signed in' : ($activity->description ?: Str::headline($activity->event)) }}@if($count > 1) · {{ $count }} times
                                    @endif</strong>
                                    <small>{{ $activity->user?->name ?? ($activity->user_id === null && (str_contains($activity->event, 'payment') || str_contains($activity->event, '_auto_')) ? 'System' : 'Unknown') }}@if($activity->user) · {{ Str::headline(\App\Support\AdminPermissions::role($activity->user)) }}@endif</small>
                                    @if($time)<time datetime="{{ $time->toIso8601String() }}" title="{{ $time->format('M j, Y · g:i A') }} Manila">{{ $time->diffForHumans() }}</time>@endif
                                </div>
                            </div>
                        @empty
                            <p class="frontdesk-empty">No recent activity recorded.</p>
                        @endforelse
                    </section>
                @endif
            </div>
            </section>
            @endif
        <section class="panel" id="ready-rooms" hidden>
            <div class="panel-heading"><div><p class="admin-kicker">ROOM AVAILABILITY</p><h2>{{ $readyRooms->count() }} room{{ $readyRooms->count() === 1 ? '' : 's' }} ready now</h2></div></div>
            <div class="shift-table-scroll" role="region" aria-label="Rooms ready now" tabindex="0">
                <table class="shift-details-table"><thead><tr><th scope="col">Room</th><th scope="col">Type</th><th scope="col">Capacity</th><th scope="col">Rate</th></tr></thead><tbody>
                @forelse($readyRooms as $readyRoom)
                    <tr><td><b>{{ $readyRoom->name }}</b>@if($readyRoom->display_status === 'reserved') <small>· Reserved later</small>@endif</td><td>{{ $readyRoom->room_type ?: 'Room' }}</td><td>{{ $readyRoom->guests }} guest{{ $readyRoom->guests === 1 ? '' : 's' }}</td><td>₱{{ number_format((float) $readyRoom->price_per_night, 2) }} {{ $readyRoom->rate_label }}</td></tr>
                @empty
                    <tr><td colspan="4" class="empty-copy">No rooms are ready right now.</td></tr>
                @endforelse
                </tbody></table>
            </div>
        </section>
        <dialog class="dashboard-detail-dialog frontdesk-metric-dialog" id="frontdesk-metric-dialog" aria-labelledby="frontdesk-metric-dialog-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">TODAY'S OVERVIEW</p><h2 id="frontdesk-metric-dialog-title" data-frontdesk-metric-title></h2><p class="frontdesk-metric-dialog-hint">Swipe sideways in tables to see all details.</p></div><button class="dashboard-detail-close" type="button" data-frontdesk-metric-close aria-label="Close details">×</button></header>
                <div class="dashboard-detail-body" data-frontdesk-metric-content></div>
            </div>
        </dialog>
        <dialog class="dashboard-detail-dialog frontdesk-booking-dialog" id="frontdesk-booking-dialog" aria-labelledby="frontdesk-booking-dialog-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">BOOKING DETAILS</p><h2 id="frontdesk-booking-dialog-title" data-frontdesk-booking-title></h2></div><button class="dashboard-detail-close" type="button" data-frontdesk-booking-close aria-label="Close booking details">×</button></header>
                <div class="dashboard-detail-body frontdesk-booking-dialog-body" data-frontdesk-booking-content aria-live="polite"></div>
            </div>
        </dialog>
        <dialog class="dashboard-detail-dialog frontdesk-rooms-dialog" id="frontdesk-rooms-dialog" aria-labelledby="frontdesk-rooms-dialog-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">LIVE INVENTORY</p><h2 id="frontdesk-rooms-dialog-title" data-room-dialog-title>All rooms · {{ $roomDetails->count() }}</h2><p>Current room availability and the next stay or work window.</p></div><button class="dashboard-detail-close" type="button" data-frontdesk-rooms-close aria-label="Close room status">×</button></header>
                <div class="dashboard-detail-body">
                    @if($roomDetails->isNotEmpty())
                        <p class="dashboard-detail-empty" data-room-filter-empty hidden>No rooms match this status.</p>
                        <div class="dashboard-detail-table-wrap" data-room-filter-table role="region" aria-label="Room statuses" tabindex="0">
                            <table class="dashboard-detail-table"><thead><tr><th scope="col">Room</th><th scope="col">Status</th><th scope="col">Guest / activity</th><th scope="col">Schedule</th></tr></thead><tbody>
                                @foreach($roomDetails as $roomDetail)
                                    @php($roomStatusLabel = match($roomDetail->display_status) { 'occupied' => 'Occupied or held', 'reserved' => 'Reserved later', 'cleaning' => 'Cleaning', 'maintenance' => 'Maintenance', default => 'Available' })
                                    <tr data-room-status="{{ $roomDetail->display_status }}">
                                        <td><strong>{{ $roomDetail->name }}</strong><small>{{ $roomDetail->room_type ?: 'Room' }}</small></td>
                                        <td><span class="dashboard-detail-status is-{{ $roomDetail->display_status }}">{{ $roomStatusLabel }}</span></td>
                                        @if($roomDetail->display_booking)
                                            <td><strong>{{ $roomDetail->display_booking->guest_name ?? $roomDetail->display_booking->user?->name ?? 'Guest' }}</strong><small>{{ $roomDetail->display_status === 'reserved' ? 'Upcoming stay' : 'Current stay' }}</small></td>
                                            <td>{{ $roomDetail->display_booking->check_in_at?->format('M j, g:i A') ?? $roomDetail->display_booking->check_in?->format('M j, Y') }}<small>to {{ $roomDetail->display_booking->check_out_at?->format('M j, g:i A') ?? $roomDetail->display_booking->check_out?->format('M j, Y') }}</small></td>
                                        @elseif($roomDetail->display_block)
                                            <td><strong>{{ ucfirst($roomDetail->display_block->status) }}</strong>@if($roomDetail->display_block->notes)<small>{{ $roomDetail->display_block->notes }}</small>@endif</td>
                                            <td>{{ $roomDetail->display_block->starts_at->format('M j, g:i A') }}<small>to {{ $roomDetail->display_block->ends_at->format('M j, g:i A') }}</small></td>
                                        @else
                                            <td>—</td><td>{{ $roomDetail->display_status === 'available' ? 'Ready now' : 'No schedule recorded' }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody></table>
                        </div>
                    @else
                        <p class="dashboard-detail-empty">No active rooms are in the room list.</p>
                    @endif
                </div>
            </div>
        </dialog>
@endsection

@push('scripts')
<nav class="frontdesk-mobile-tabs" aria-label="Quick staff navigation">
    @foreach(\App\Support\AdminPermissions::navigation(auth()->user()) as $item)
        @if($item['group'] === 'primary' && \App\Support\AdminPermissions::allows(auth()->user(), $item['ability']))
            <a href="{{ route($item['route']) }}" @if(request()->routeIs($item['route'])) aria-current="page" @endif>@include('admin.partials.sidebar-icon', ['route' => $item['route']])<span>{{ $item['label'] }}</span></a>
        @endif
    @endforeach
</nav>
@if(\App\Support\AdminPermissions::allows(auth()->user(), 'inventory') && $roomOperationBlocks->contains('status', 'cleaning'))
    @include('admin.partials.cleaning-materials')
@endif
@include('admin.partials.confirmation-dialog')
@if($canSeeDecisionSupport)
@endif
<script src="{{ asset('js/frontdesk-shift-tabs.js') }}?v={{ filemtime(public_path('js/frontdesk-shift-tabs.js')) }}" defer></script>
<script src="{{ asset('js/frontdesk-metric-dialog.js') }}?v={{ filemtime(public_path('js/frontdesk-metric-dialog.js')) }}" defer></script>
<script src="{{ asset('js/frontdesk-room-readiness.js') }}?v={{ filemtime(public_path('js/frontdesk-room-readiness.js')) }}" defer></script>
<script src="{{ asset('js/frontdesk-booking-dialog.js') }}?v={{ filemtime(public_path('js/frontdesk-booking-dialog.js')) }}" defer></script>
<script src="{{ asset('js/frontdesk-rooms-dialog.js') }}?v={{ filemtime(public_path('js/frontdesk-rooms-dialog.js')) }}" defer></script>
<script src="{{ asset('js/frontdesk-guest-issues.js') }}?v={{ filemtime(public_path('js/frontdesk-guest-issues.js')) }}" defer></script>
<script src="{{ asset('js/carol-action-queue.js') }}?v={{ filemtime(public_path('js/carol-action-queue.js')) }}" defer></script>
<script src="{{ asset('js/frontdesk-today.js') }}?v={{ filemtime(public_path('js/frontdesk-today.js')) }}" defer></script>
@endpush
