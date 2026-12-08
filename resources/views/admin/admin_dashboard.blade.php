<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard - Carolina</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
<link rel="stylesheet" href="{{ asset('css/admin-admin-dashboard-view.css') }}?v={{ filemtime(public_path('css/admin-admin-dashboard-view.css')) }}">
</head>
<body>
<div class="admin-shell">
    @include('admin.partials.sidebar', ['hideSidebarAccountActions' => true])
    <main class="admin-main overview-workspace">
        <header class="admin-topbar"><div><h1>Overview</h1><p class="admin-subtitle">Carolina Transient House</p></div><div class="overview-account-actions"><div class="admin-user"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><div><b>{{ auth()->user()->name }}</b><small>Organization Admin</small></div></div><button class="theme-toggle overview-theme-toggle" type="button" role="switch" aria-label="Dark mode" aria-checked="false">
                    <svg class="nav-theme-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <g class="nav-theme-sun"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></g>
                        <path class="nav-theme-moon" d="M20.8 15A9 9 0 0 1 9 3.2 9 9 0 1 0 20.8 15Z"/>
                    </svg>
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="overview-logout" type="submit">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-8h7a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-7"/></svg>
                        Log out
                    </button>
                </form>
            </div></header>
        @if(session('success'))<div class="admin-flash" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())
            <div class="admin-flash dashboard-save-error" role="alert">{{ $errors->first() }}</div>
        @endif
        @once('admin-status-assets')
            @vite(['resources/css/status-badge.css', 'resources/js/components/ui/demo.tsx'])
        @endonce
        <div data-overview-navigation>
            <nav class="overview-navigation" aria-label="Overview sections">
                <a href="#overview-operations">Shift priorities</a>
                <a href="#overview-performance">Performance</a>
                <a href="#bookings">Recent bookings</a>
                <a href="#overview-planning">Room planning</a>
            </nav>
        </div>
        <section class="overview-section" id="overview-performance" aria-labelledby="overview-performance-title">
        <h2 id="overview-performance-title">Performance</h2>
        <article class="overview-revenue" aria-labelledby="overview-net-payments">
            <header><h3 id="overview-net-payments">Net payments today</h3><span>PHP</span></header>
            <strong class="overview-revenue-value">{{ $paymentModalTotals === null ? 'Unavailable' : '₱'.number_format($paymentModalTotals['net_collected'], 2) }}</strong>
            <div class="overview-revenue-context">
                <span>{{ $paymentDay }} · Philippine time</span>
            </div>
            <div class="overview-revenue-actions">
                <a href="#reports">View booking activity <span aria-hidden="true">↗</span></a>
                <button type="button" data-dashboard-dialog-open="dashboard-payments-dialog" aria-haspopup="dialog" aria-controls="dashboard-payments-dialog">View payment details <span aria-hidden="true">→</span></button>
            </div>
            @if($paymentModalTotals !== null)
                <dl class="overview-revenue-breakdown">
                    @foreach(['paid' => 'Total paid', 'refunds' => 'Refunds', 'expenses' => 'Stock purchases'] as $key => $label)
                        <div><dt>{{ $label }}</dt><dd>₱{{ number_format($paymentModalTotals[$key], 2) }}</dd></div>
                    @endforeach
                </dl>
            @endif
        </article>
        <div class="metric-grid" id="rooms">
            <button class="metric-card metric-card--bookings metric-card--interactive" type="button" data-dashboard-dialog-open="dashboard-bookings-dialog" aria-haspopup="dialog" aria-controls="dashboard-bookings-dialog"><span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 2a2 2 0 0 0-2 2H5a3 3 0 0 0-3 3v12a3 3 0 0 0 3 3h14a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3h-1a2 2 0 0 0-2-2H8Zm0 2h8v2H8V4Zm-2 6h2v2H6v-2Zm4 0h8v2h-8v-2Zm-4 4h2v2H6v-2Zm4 0h8v2h-8v-2Zm-4 4h2v2H6v-2Zm4 0h8v2h-8v-2Z"/></svg></span><small>Total bookings</small><strong>{{ $bookingCount }}</strong><em>All reservations</em><span class="metric-card-detail-cue">View booking breakdown</span></button>
            <button class="metric-card metric-card--confirmed metric-card--interactive" type="button" data-dashboard-dialog-open="dashboard-confirmed-dialog" aria-haspopup="dialog" aria-controls="dashboard-confirmed-dialog"><span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path fill-rule="evenodd" d="M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Zm4.78-12.88a1 1 0 0 0-1.56-1.24l-4.18 5.22-2.33-2.33a1 1 0 0 0-1.42 1.42l3.12 3.12a1 1 0 0 0 1.49-.08l4.88-6.11Z" clip-rule="evenodd"/></svg></span><small>Confirmed</small><strong>{{ $confirmedCount }}</strong><em>Ready for arrival</em><span class="metric-card-detail-cue">View confirmed stays</span></button>
            <button class="metric-card metric-card--available metric-card--interactive" type="button" data-dashboard-dialog-open="dashboard-available-dialog" aria-haspopup="dialog" aria-controls="dashboard-available-dialog"><span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12.67 2.5a1 1 0 0 0-1.34 0l-9 8A1 1 0 0 0 3 12.25h1V20a2 2 0 0 0 2 2h4v-6h4v6h4a2 2 0 0 0 2-2v-7.75h1a1 1 0 0 0 .67-1.75l-9-8Z"/></svg></span><small>Available now</small><strong>{{ $roomsByStatus['available'] }}</strong><em>{{ $roomCount }} active room{{ $roomCount === 1 ? '' : 's' }}</em><span class="metric-card-detail-cue">View available rooms</span></button>
            <div class="overview-pending-metric"><small>Requests awaiting review</small><strong>{{ $alerts['pending'] }}</strong><a href="#overview-operations">View shift priorities <span aria-hidden="true">→</span></a></div>
        </div>
        <script>
        document.querySelectorAll('#rooms .metric-card').forEach((card, position) => {
            const index = position + 1;
            const trends = {{ Illuminate\Support\Js::from($metricTrends ?? []) }};
            const trend = trends[index];
            if (trend && trend.values) {
                card.querySelector('small').textContent = trend.title;
                card.querySelector('strong').textContent = (index === 0 ? '₱' : '') + Number(trend.value).toLocaleString('en-PH', {maximumFractionDigits: index === 0 ? 2 : 0});
                card.querySelector('em').textContent = trend.detail + ' · ' + trend.period;
                card.querySelector('.metric-card-detail-cue').textContent = index === 0 ? 'View this month’s payment details' : (index === 1 ? 'View this month’s booking breakdown' : 'View this month’s confirmed bookings');
            }
            const comparison = document.createElement('span');
            comparison.className = 'metric-card-detail-cue';
            comparison.textContent = trend?.comparison ?? 'Comparison unavailable';
            comparison.style.color = comparison.textContent.startsWith('↓') ? '#c64435' : (comparison.textContent.startsWith('↑') ? '#348354' : 'inherit');
            if (trend?.values) comparison.title = `This month: ${trend.value}; same dates last month: ${trend.previous}. Daily chart and total cover ${trend.period}.`;
            card.append(comparison);
            if (!trend?.values) return;
            const values = trend.values;
            const maximum = Math.max(1, ...values);
            const minimum = Math.min(0, ...values);
            const span = Math.max(1, maximum - minimum);
            const points = values.map((value, i) => `${4 + i * 70 / Math.max(1, values.length - 1)},${48 - (value - minimum) / span * 40}`).join(' ');
            const gradient = `metric-chart-fill-${index}`;
            card.insertAdjacentHTML('beforeend', `<svg class="metric-sparkline" viewBox="0 0 78 56" role="img" aria-label="${trend.label}"><title>${trend.label}: ${values.join(', ')}</title><defs><linearGradient id="${gradient}" x1="0" y1="0" x2="0" y2="1"><stop stop-color="currentColor" stop-opacity=".32"/><stop offset="1" stop-color="currentColor" stop-opacity="0"/></linearGradient></defs><polygon points="4,56 ${points} 74,56" fill="url(#${gradient})"/><polyline points="${points}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>`);
        });
        </script>
        <dialog class="dashboard-detail-dialog" id="dashboard-payments-dialog" aria-labelledby="dashboard-payments-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">PAYMENT LEDGER</p><h2 id="dashboard-payments-title">Net payments today</h2><p>{{ $paymentDay }} · Philippine time</p></div><button class="dashboard-detail-close" type="button" data-dashboard-dialog-close aria-label="Close payment details">×</button></header>
                <div class="dashboard-detail-body">
                    @if($paymentModalTotals === null)
                    <p class="dashboard-detail-empty">Today’s payment ledger is unavailable.</p>
                    @else
                    <div class="dashboard-detail-metrics">
                        <div><small>Total paid</small><strong>₱{{ number_format($paymentModalTotals['paid'], 2) }}</strong></div>
                        <div><small>Refunds recorded</small><strong>₱{{ number_format($paymentModalTotals['refunds'], 2) }}</strong></div>
                        <div><small>Business Funds stock purchases</small><strong>₱{{ number_format($paymentModalTotals['expenses'], 2) }}</strong></div>
                        <div><small>Net after refunds and purchases</small><strong>₱{{ number_format($paymentModalTotals['net_collected'], 2) }}</strong></div>
                    </div>
                    <section class="dashboard-detail-section"><h3>Latest payment and refund entries</h3>
                        @if($paymentDetails->isNotEmpty())<div class="dashboard-detail-table-wrap" role="region" aria-label="Latest payment and refund records" tabindex="0"><table class="dashboard-detail-table"><thead><tr><th>Recorded</th><th>Reference</th><th>Guest</th><th>Method</th><th>Status</th><th>Amount</th></tr></thead><tbody>
                            @foreach($paymentDetails as $paymentEntry)<tr><td>{{ ($paymentEntry->paid_at ?? $paymentEntry->created_at)?->copy()->timezone('Asia/Manila')->format('g:i A') ?? '—' }}</td><td>{{ $paymentEntry->booking?->reference ?? '—' }}</td><td>{{ $paymentEntry->booking?->guest_name ?? $paymentEntry->booking?->user?->name ?? 'Guest' }}</td><td>{{ ucfirst($paymentEntry->method ?? '—') }}</td><td><span class="dashboard-detail-status">{{ ucfirst($paymentEntry->status) }}</span></td><td>{{ $paymentEntry->status === 'refunded' ? '−' : '' }}₱{{ number_format((float) $paymentEntry->amount, 2) }}</td></tr>@endforeach
                        </tbody></table></div>@else<p class="dashboard-detail-empty">No payments or refunds recorded today.</p>@endif
                    </section>
                    @endif
                </div>
            </div>
        </dialog>
        <dialog class="dashboard-detail-dialog" id="dashboard-bookings-dialog" aria-labelledby="dashboard-bookings-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">MONTHLY RESERVATIONS</p><h2 id="dashboard-bookings-title">Bookings this month · {{ $monthlyBookingCount }}</h2><p>{{ $paymentMonth }} · Bookings created month to date (Philippine time)</p></div><button class="dashboard-detail-close" type="button" data-dashboard-dialog-close aria-label="Close booking details">×</button></header>
                <div class="dashboard-detail-body">
                    <div class="dashboard-detail-metrics"><div><small>Pending</small><strong>{{ $monthlyBookingCounts->get('pending', 0) }}</strong></div><div><small>Confirmed</small><strong>{{ $monthlyBookingCounts->get('confirmed', 0) }}</strong></div><div><small>Cancelled</small><strong>{{ $monthlyBookingCounts->get('cancelled', 0) }}</strong></div></div>
                    <section class="dashboard-detail-section"><h3>Latest bookings this month · showing {{ $monthlyBookingDetails->count() }} of {{ $monthlyBookingCount }}</h3>
                        @if($monthlyBookingDetails->isNotEmpty())<div class="dashboard-detail-table-wrap" role="region" aria-label="Latest booking records" tabindex="0"><table class="dashboard-detail-table"><thead><tr><th>Created</th><th>Reference</th><th>Guest</th><th>Room</th><th>Stay</th><th>Status</th><th>Total</th></tr></thead><tbody>
                            @foreach($monthlyBookingDetails as $modalBooking)<tr><td>{{ $modalBooking->created_at?->copy()->timezone('Asia/Manila')->format('M j, Y') }}</td><td>{{ $modalBooking->reference }}</td><td>{{ $modalBooking->guest_name ?? $modalBooking->user?->name ?? 'Guest' }}</td><td>{{ $modalBooking->room?->name ?? 'Room removed' }}</td><td>{{ $modalBooking->check_in?->format('M j') }}–{{ $modalBooking->check_out?->format('M j, Y') }}</td><td><span class="dashboard-detail-status">{{ ucfirst($modalBooking->status) }}</span></td><td>₱{{ number_format((float) $modalBooking->total_amount, 2) }}</td></tr>@endforeach
                        </tbody></table></div>@else<p class="dashboard-detail-empty">No reservations have been created this month.</p>@endif
                    </section>
                </div>
            </div>
        </dialog>
        <dialog class="dashboard-detail-dialog" id="dashboard-confirmed-dialog" aria-labelledby="dashboard-confirmed-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">CONFIRMED RESERVATIONS</p><h2 id="dashboard-confirmed-title">Confirmed this month · {{ $confirmedBookings->count() }}</h2><p>{{ $paymentMonth }} · Bookings created this month and currently confirmed (Philippine time)</p></div><button class="dashboard-detail-close" type="button" data-dashboard-dialog-close aria-label="Close confirmed reservation details">×</button></header>
                <div class="dashboard-detail-body"><section class="dashboard-detail-section">
                    @if($confirmedBookings->isNotEmpty())<div class="dashboard-detail-table-wrap" role="region" aria-label="Confirmed reservations" tabindex="0"><table class="dashboard-detail-table"><thead><tr><th>Reference</th><th>Guest</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Stay status</th></tr></thead><tbody>
                        @foreach($confirmedBookings as $confirmedBooking)<tr><td>{{ $confirmedBooking->reference }}</td><td>{{ $confirmedBooking->guest_name ?? $confirmedBooking->user?->name ?? 'Guest' }}</td><td>{{ $confirmedBooking->room?->name ?? 'Room removed' }}</td><td>{{ $confirmedBooking->check_in_at?->format('M j, Y g:i A') ?? $confirmedBooking->check_in?->format('M j, Y') ?? '—' }}</td><td>{{ $confirmedBooking->check_out_at?->format('M j, Y g:i A') ?? $confirmedBooking->check_out?->format('M j, Y') ?? '—' }}</td><td><span class="dashboard-detail-status">{{ $confirmedBooking->checked_out_at ? 'Checked out' : ($confirmedBooking->checked_in_at ? 'Checked in' : 'Upcoming') }}</span></td></tr>@endforeach
                    </tbody></table></div>@else<p class="dashboard-detail-empty">No currently confirmed reservations were created this month.</p>@endif
                </section></div>
            </div>
        </dialog>
        <dialog class="dashboard-detail-dialog" id="dashboard-available-dialog" aria-labelledby="dashboard-available-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">CURRENT ROOM STATUS</p><h2 id="dashboard-available-title">Available now · {{ $availableRoomDetails->count() }}</h2><p>Includes rooms with a later reservation. Check dates before assigning a stay.</p></div><button class="dashboard-detail-close" type="button" data-dashboard-dialog-close aria-label="Close available room details">×</button></header>
                <div class="dashboard-detail-body"><section class="dashboard-detail-section">
                    @if($availableRoomDetails->isNotEmpty())<div class="dashboard-detail-table-wrap" role="region" aria-label="Available rooms" tabindex="0"><table class="dashboard-detail-table"><thead><tr><th>Room</th><th>Status</th><th>Next check-in</th><th>Type</th><th>Capacity</th><th>Beds</th><th>Nightly rate</th></tr></thead><tbody>
                        @foreach($availableRoomDetails as $availableRoom)<tr><td>{{ $availableRoom->name }}</td><td>{{ $availableRoom->display_status === 'reserved' ? 'Booked later' : 'Available' }}</td><td>{{ $availableRoom->display_status === 'reserved' ? ($availableRoom->display_booking?->check_in_at?->format('M j, Y g:i A') ?? $availableRoom->display_booking?->check_in?->format('M j, Y') ?? '—') : '—' }}</td><td>{{ $availableRoom->room_type ? ucfirst($availableRoom->room_type) : 'Room' }}</td><td>{{ $availableRoom->guests }} guests</td><td>{{ $availableRoom->beds ?: '—' }}</td><td>₱{{ number_format((float) $availableRoom->price_per_night, 2) }}</td></tr>@endforeach
                    </tbody></table></div>@else<p class="dashboard-detail-empty">No rooms are currently available.</p>@endif
                </section></div>
            </div>
        </dialog>
        <section class="dashboard-grid" id="reports">
            @include('admin.partials.overview-area-chart')
        </section>
        </section>
        <h2 class="overview-lower-heading" id="overview-operations-title">Shift priorities</h2>
        <div class="overview-lower-grid">
            <div class="overview-shift-stack">
        <section class="overview-section" id="overview-operations" aria-labelledby="overview-operations-title">
        <div class="dashboard-summary-grid">
            <article class="panel dashboard-summary-panel dashboard-shift-panel">
                <div class="panel-heading"><span class="summary-heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 8v5m0 3h.01M10.3 4.8 3 17.5A1.7 1.7 0 0 0 4.5 20h15a1.7 1.7 0 0 0 1.5-2.5L13.7 4.8a2 2 0 0 0-3.4 0Z"/></svg></span><div><h2>Needs attention</h2></div></div>
                <div class="status-row"><span>Arrivals ready to check in</span><b @class(['dashboard-action-count' => $alerts['arrivals'] > 0])>{{ $alerts['arrivals'] }}</b></div>
                <div class="status-row"><span>Guests due for check-out</span><b @class(['dashboard-action-count' => $alerts['departures'] > 0])>{{ $alerts['departures'] }}</b></div>
                <div class="status-row"><span>Active requests waiting for review</span><b @class(['dashboard-action-count' => $alerts['pending'] > 0])>{{ $alerts['pending'] }}</b></div>
                <div class="status-row"><span>Rooms with cleaning or maintenance scheduled</span><b @class(['dashboard-action-count' => $alerts['roomBlocks'] > 0])>{{ $alerts['roomBlocks'] }}</b></div>
                @if(\App\Support\AdminPermissions::allows(auth()->user(), 'frontdesk'))
                    <a class="dashboard-shift-link" href="{{ route('admin.frontdesk') }}">Open Today <span aria-hidden="true">→</span></a>
                @endif
            </article>
            <article class="panel status-panel dashboard-summary-panel">
                <div class="panel-heading"><span class="summary-heading-icon summary-heading-icon--rooms" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-8h6v8"/></svg></span><div><h2>Rooms today</h2><p class="summary-subtitle">Current property activity</p></div></div>
                <div class="status-row"><span>Booked or held right now</span><b>{{ $roomsByStatus['occupied'] }}</b></div>
                <div class="status-row"><span>Cleaning / maintenance</span><b>{{ $roomsByStatus['maintenance'] }}</b></div>
                <div class="status-row"><span>Guests checked in</span><b>{{ $checkedInCount }}</b></div>
                <div class="status-row"><span>Guests checked out today</span><b>{{ $checkedOutCount }}</b></div>
                <details class="summary-explanation"><summary>How room counts work</summary><p>Future reservations are not counted as in-house until their stay begins. Check-ins are recorded by staff.</p></details>
            </article>
            <article class="panel status-panel dashboard-summary-panel">
                <div class="panel-heading"><span class="summary-heading-icon summary-heading-icon--review" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 3h14v18l-3-2-4 2-4-2-3 2V3Zm4 5h6m-6 4h6m-6 4h3"/></svg></span><div><h2>Payments and cancellations</h2></div></div>
                <div class="status-row"><span>Payment records pending</span><b>{{ $paymentPending }}</b></div>
                <div class="status-row"><span>Cancelled reservations (all time)</span><b>{{ $cancelledCount }}</b></div>
                <details class="summary-explanation"><summary>About payment records</summary><p>PayMongo payments are reflected after verification; cash payments are entered by staff. See Reports for paid, refunded, net, and outstanding totals.</p></details>
            </article>
        </div>
        </section>
            </div>
        <section class="panel bookings-panel" id="bookings"><div class="panel-heading"><div><h2>Recent bookings</h2></div>@if(\App\Support\AdminPermissions::allows(auth()->user(), 'bookings'))
                <a class="dashboard-shift-link" href="{{ route('admin.bookings') }}">All bookings <span aria-hidden="true">→</span></a>
            @endif</div><div class="admin-table-wrap" role="region" aria-label="Recent bookings list" tabindex="0"><table><thead><tr><th>Guest</th><th>Room</th><th>Stay dates</th><th>Total</th><th>Status</th></tr></thead><tbody>@forelse($bookings as $booking)<tr><td><b>{{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</b><small>{{ $booking->guest_email ?? $booking->user?->email }} · {{ $booking->reference }}</small></td><td>{{ $booking->room?->name ?? 'Room removed' }}</td><td>{{ $booking->check_in->format('M j') }} - {{ $booking->check_out->format('M j, Y') }}</td><td>₱{{ number_format($booking->total_amount) }}@if((float) $booking->deposit_amount > 0)<small>Deposit ₱{{ number_format((float) $booking->deposit_amount, 2) }} · {{ $booking->deposit_status === 'verified' || $booking->deposit_verified_at ? 'verified' : 'awaiting' }}</small>@endif</td><td><div class="overview-booking-actions">@if(\App\Support\AdminPermissions::allows(auth()->user(), 'bookings'))
                @include('admin.partials.status-action', [
                    'href' => route('admin.bookings.show', $booking),
                    'action' => 'Open booking details',
                    'label' => ucfirst($booking->status),
                    'variant' => match ($booking->status) { 'confirmed' => 'success', 'cancelled' => 'failed', default => 'pending' },
                ])
                @include('admin.partials.status-action', [
                    'href' => route('admin.bookings.show', $booking).'#payment-details',
                    'action' => 'Open payment details',
                    'label' => 'Payment '.ucfirst($booking->payment_status ?? 'pending'),
                    'variant' => match ($booking->payment_status) { 'paid' => 'success', 'failed' => 'failed', 'refunded' => 'submitted', 'partial' => 'progress', default => 'pending' },
                ])
            @endif
            @if($booking->status === 'pending' && (float) $booking->deposit_amount > 0 && $booking->deposit_status !== 'verified' && ! $booking->deposit_verified_at)<a class="status-select" href="{{ route('admin.bookings.show', $booking) }}">Verify downpayment</a>@else<form class="dashboard-booking-status" method="POST" action="{{ route('admin.bookings.update', $booking) }}">@csrf @method('PATCH')<select class="status-select {{ $booking->status }}" name="status" aria-label="Status for booking {{ $booking->reference }}">@foreach(['pending','confirmed','cancelled'] as $status)@if($status !== 'confirmed' || (float) $booking->deposit_amount <= 0 || $booking->deposit_status === 'verified' || $booking->deposit_verified_at)<option value="{{ $status }}" @selected($booking->status === $status)>{{ ucfirst($status) }}</option>@endif @endforeach</select><button type="submit" class="dashboard-status-save" aria-label="Save status for booking {{ $booking->reference }}">Save</button></form>@endif</div></td></tr>@empty<tr><td colspan="5" class="no-bookings">No bookings have been placed yet.</td></tr>@endforelse</tbody></table></div></section>
        </div>
        <section class="overview-section" id="overview-planning" aria-labelledby="overview-planning-title">
        <h2 id="overview-planning-title">Room planning</h2>
        <div class="decision-support-grid">
            <article class="panel">
                <div class="panel-heading">
                    <div>
                        <h2>Recommendations</h2>
                        <p class="dss-brand-expansion">Carolina Assistant for Reservations, Operations &amp; Lodging</p>
                    </div>
                </div>
                @include('admin.partials.carol-recommendation-deck', ['signals' => $recommendations])
            </article>
            <article class="panel">
                <div class="panel-heading">
                    <div><h2>Room turnover priorities</h2><p class="dss-brand-expansion">Upcoming 7 days</p></div>
                </div>
                <div class="turnover-list">
                    @forelse($turnovers as $turnover)
                        <section class="turnover-item">
                            <h3>{{ $turnover['room']?->name ?? 'Room' }}</h3>
                            <p>Checkout {{ $turnover['check_out_at']->format('D, M j · g:i A') }}<br>Next check-in {{ $turnover['next_check_in_at']->format('g:i A') }}</p>
                            <small class="turnover-window">{{ $turnover['gap_label'] }} between stays to prepare the room.</small>
                        </section>
                    @empty
                        <p class="empty-copy">No same-day room turnovers are scheduled in the next 7 days.</p>
                    @endforelse
                </div>
            </article>
            <article class="panel">
                <div class="panel-heading"><div><h2>Least booked rooms</h2><p class="dss-brand-expansion">Confirmed reservations by room</p></div></div>
                @forelse($leastBookedRooms as $room)
                    <div class="status-row demand-room-row"><span class="demand-room-rank">{{ $loop->iteration }}</span><span>{{ $room->name }}</span><b>{{ $room->bookings_count }}<small>booking{{ $room->bookings_count === 1 ? '' : 's' }}</small></b></div>
                @empty
                    <p class="empty-copy">No active rooms are available to compare.</p>
                @endforelse
            </article>
        </div>
        </section>
    </main>
</div>
<script>
    (() => {
        document.querySelectorAll('[data-dashboard-dialog-open]').forEach((trigger) => {
            const dialog = document.getElementById(trigger.dataset.dashboardDialogOpen);
            if (!dialog || typeof dialog.showModal !== 'function') return;

            trigger.addEventListener('click', () => dialog.showModal());
            dialog.querySelector('[data-dashboard-dialog-close]')?.addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
            dialog.addEventListener('close', () => trigger.focus());
        });
    })();
</script>
</body>
</html>
