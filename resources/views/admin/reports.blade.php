<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Reports - Carolina Admin</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}"><link rel="stylesheet" href="{{ asset('css/admin-report-calendar.css') }}?v={{ filemtime(public_path('css/admin-report-calendar.css')) }}"><link rel="stylesheet" href="{{ asset('css/admin-reports-toolbar.css') }}?v={{ filemtime(public_path('css/admin-reports-toolbar.css')) }}"><style>.report-line{max-width:720px;margin-inline:auto}.report-line svg{height:auto;aspect-ratio:600/220}.report-line .chart-labels{max-width:720px;margin-inline:auto}.report-chart-note{display:block;margin:-3px 0 8px;color:var(--muted);font-size:11px}.report-bars{min-width:0;overflow-x:auto;overscroll-behavior-x:contain}.report-bars>div{flex:1 0 35px}.booking-filters{display:flex;flex-wrap:wrap;gap:8px;align-items:end;margin:0 0 18px}.booking-filters label{display:grid;gap:4px;font-size:11px;font-weight:700;color:var(--muted)}.booking-filters input{border:1px solid var(--line);border-radius:6px;padding:8px;background:#fff;font:inherit}.booking-filters button{border:0;border-radius:6px;padding:9px 12px;background:var(--orange);color:#fff;font-weight:700;cursor:pointer}.booking-filters small{color:var(--muted);font-size:11px}.booking-filters .report-range-error{color:#b42318;font-weight:700;flex-basis:100%}.booking-filters #report-range-hint{flex-basis:100%}</style></head>
<body class="reports-page"><div class="admin-shell">@include('admin.partials.sidebar')
<main class="admin-main"><header class="admin-topbar"><div><p class="admin-kicker">ANALYTICS</p><h1>Reports</h1><p class="admin-subtitle">Track collected payments, bookings, and guest activity.</p></div><div class="admin-user"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><div><b>{{ auth()->user()->name }}</b><small>Organization Admin</small></div></div></header>
<nav class="report-tabs report-type-tabs" aria-label="Report sections" style="margin-bottom: 14px"><a class="active" aria-current="page" href="{{ route('admin.reports') }}">Payments, bookings &amp; guests</a><a href="{{ route('admin.reports.equipment') }}">Equipment &amp; operations</a></nav>
<section class="report-toolbar" aria-label="Report filters"><nav class="report-tabs report-type-tabs" aria-label="Report type"><a class="{{ $metric === 'payments' ? 'active' : '' }}" href="{{ route('admin.reports', ['metric' => 'payments', 'period' => $period] + $range) }}">Payments collected</a><a class="{{ $metric === 'bookings' ? 'active' : '' }}" href="{{ route('admin.reports', ['metric' => 'bookings', 'period' => $period] + $range) }}">Bookings</a><a class="{{ $metric === 'guests' ? 'active' : '' }}" href="{{ route('admin.reports', ['metric' => 'guests', 'period' => $period] + $range) }}">Guests</a></nav><div class="report-toolbar-actions"><form method="GET" class="report-period" aria-label="Report period"><input type="hidden" name="metric" value="{{ $metric }}"><button name="period" value="today" class="{{ $period === 'today' ? 'active' : '' }}">Today</button><button name="period" value="daily" class="{{ $period === 'daily' ? 'active' : '' }}">Daily</button><button name="period" value="weekly" class="{{ $period === 'weekly' ? 'active' : '' }}">Weekly</button><button name="period" value="monthly" class="{{ $period === 'monthly' ? 'active' : '' }}">Monthly</button><button name="period" value="yearly" class="{{ $period === 'yearly' ? 'active' : '' }}">Yearly</button></form><a class="report-export" href="{{ route('admin.reports', array_merge(request()->query(), ['export' => 'csv'])) }}">Export CSV <span aria-hidden="true">↓</span></a></div></section>
@include('admin.partials.carol-report-insight')
@php($rangeError = $errors->first('from') ?: $errors->first('to'))
<form id="report-range-form" method="GET" class="booking-filters" aria-label="Custom report range"><input type="hidden" name="metric" value="{{ $metric }}"><input type="hidden" name="period" value="custom"><div class="report-range-fields" data-report-date-calendars><input type="hidden" name="from" required value="{{ old('from', $range['from'] ?? '') }}"><input type="hidden" name="to" required value="{{ old('to', $range['to'] ?? '') }}"><div class="report-date-field"><span>From</span><button type="button" class="report-date-trigger" data-date-trigger="from" aria-label="Choose start date" aria-haspopup="dialog" aria-expanded="false" aria-controls="report-calendar-from"><span class="report-date-value" data-date-value>{{ ($value = old('from', $range['from'] ?? '')) ? \Carbon\Carbon::parse($value)->format('M j, Y') : 'Choose date' }}</span><svg viewBox="0 0 20 20" aria-hidden="true"><rect x="3" y="5" width="14" height="12" rx="2"/><path d="M6 3v4M14 3v4M3 9h14"/></svg></button><div id="report-calendar-from" class="report-date-calendar" data-date-calendar="from" role="dialog" aria-label="Choose start date" hidden></div></div><div class="report-date-field report-date-field-to"><span>To</span><button type="button" class="report-date-trigger" data-date-trigger="to" aria-label="Choose end date" aria-haspopup="dialog" aria-expanded="false" aria-controls="report-calendar-to"><span class="report-date-value" data-date-value>{{ ($value = old('to', $range['to'] ?? '')) ? \Carbon\Carbon::parse($value)->format('M j, Y') : 'Choose date' }}</span><svg viewBox="0 0 20 20" aria-hidden="true"><rect x="3" y="5" width="14" height="12" rx="2"/><path d="M6 3v4M14 3v4M3 9h14"/></svg></button><div id="report-calendar-to" class="report-date-calendar" data-date-calendar="to" role="dialog" aria-label="Choose end date" hidden></div></div></div><div class="report-range-actions"><button type="submit">Custom range</button><a class="report-range-reset" href="{{ route('admin.reports', ['metric' => $metric]) }}">Reset range</a></div><small id="report-range-error" class="report-range-error" role="alert" aria-live="polite" @if(!$rangeError) hidden @endif>{{ $rangeError }}</small><small id="report-range-hint">Choose a start date; the end date will fill in 3 months later. You can shorten it.</small></form>
@if($metric === 'payments')
<section class="report-booking-metrics" aria-label="Payment report summary">
    @foreach ([
        'paid' => ['Paid in period', $financialMetrics['period_ledger']['paid']],
        'refunded' => ['Refunded in period', $financialMetrics['period_ledger']['refunds']],
        'net' => ['Net collected', $financialMetrics['period_ledger']['net_collected']],
        'outstanding' => ['Outstanding balance', $financialMetrics['outstanding_balance']],
    ] as $key => [$label, $amount])
        <button type="button" class="report-breakdown-card" data-report-breakdown-open="{{ $key }}" aria-haspopup="dialog" aria-controls="report-payment-breakdown">
            <small>{{ $label }}</small><strong>₱{{ number_format($amount, 2) }}</strong>
            @isset($reportChanges[$key])
                @include('admin.partials.report-period-change', ['comparison' => $reportChanges[$key]])
            @endisset
            @if(isset($paymentChartSeries[$key]))
                @include('admin.partials.report-area-plot', ['values' => $paymentChartSeries[$key], 'plotId' => $key, 'mini' => true])
            @else
                <em>Current balance · no historical snapshots</em>
            @endif
        </button>
    @endforeach
</section>
<section class="report-bottom-grid report-payment-details" aria-label="Complete payment report">
    <article class="panel">
        <div class="panel-heading"><div><p class="admin-kicker">PAYMENT ACTIVITY · SELECTED PERIOD</p><h2>Recorded payment entries</h2></div></div>
        <p class="report-breakdown-explainer">Paid and refunded entries included in the totals above.</p>
        @include('admin.partials.report-payment-ledger-table', ['statuses' => ['all'], 'showNetImpact' => true, 'tableLabel' => 'Paid and refunded payment entries in selected period', 'emptyMessage' => 'No paid or refunded entries were recorded in this period.'])
    </article>
    <article class="panel">
        <div class="panel-heading"><div><p class="admin-kicker">OPEN BALANCES · SELECTED PERIOD</p><h2>Outstanding balances by booking</h2></div></div>
        <p class="report-breakdown-explainer">Current outstanding amounts for bookings created in the selected period.</p>
        @if($outstandingBookingDetails->isNotEmpty())
        <div class="dashboard-detail-table-wrap" role="region" aria-label="Outstanding balances by booking" tabindex="0">
            <table class="dashboard-detail-table"><thead><tr><th>Created</th><th>Reference</th><th>Guest</th><th>Room</th><th>Booking total</th><th>Paid</th><th>Refunded</th><th>Net paid</th><th>Outstanding</th></tr></thead><tbody>
                @foreach($outstandingBookingDetails as $balanceDetail)
                <tr><td>{{ $balanceDetail['booking']->created_at->format('M j, Y') }}</td><td>{{ $balanceDetail['booking']->reference ?? '—' }}</td><td>{{ $balanceDetail['booking']->guest_name ?? $balanceDetail['booking']->user?->name ?? 'Guest' }}</td><td>{{ $balanceDetail['booking']->room?->name ?? '—' }}</td><td>₱{{ number_format($balanceDetail['financial']['booking_value'], 2) }}</td><td>₱{{ number_format($balanceDetail['financial']['paid'], 2) }}</td><td>₱{{ number_format($balanceDetail['financial']['refunds'], 2) }}</td><td>₱{{ number_format($balanceDetail['financial']['net_collected'], 2) }}</td><td>₱{{ number_format($balanceDetail['financial']['outstanding'], 2) }}</td></tr>
                @endforeach
            </tbody></table>
        </div>
        @else
        <p class="dashboard-detail-empty">There are no outstanding booking balances in this period.</p>
        @endif
    </article>
</section>
<dialog class="dashboard-detail-dialog report-breakdown-dialog" id="report-payment-breakdown" aria-labelledby="report-payment-breakdown-title" data-report-breakdown-dialog>
    <div class="dashboard-detail-shell">
        <header class="dashboard-detail-header"><div><p class="admin-kicker">SELECTED REPORT PERIOD</p><h2 id="report-payment-breakdown-title">Payment breakdown</h2><p>Source entries for the selected payment report period.</p></div><button class="dashboard-detail-close" type="button" data-report-breakdown-close aria-label="Close report breakdown">×</button></header>
        <div class="dashboard-detail-body">
            <section class="dashboard-detail-section" data-report-breakdown-panel="paid" hidden>
                <h3>Paid in period · ₱{{ number_format($financialMetrics['period_ledger']['paid'], 2) }}</h3>
                @include('admin.partials.report-payment-ledger-table', ['statuses' => ['paid'], 'showNetImpact' => false, 'tableLabel' => 'Paid payment entries', 'emptyMessage' => 'No paid payment entries were recorded in this period.'])
            </section>
            <section class="dashboard-detail-section" data-report-breakdown-panel="refunded" hidden>
                <h3>Refunded in period · ₱{{ number_format($financialMetrics['period_ledger']['refunds'], 2) }}</h3>
                @include('admin.partials.report-payment-ledger-table', ['statuses' => ['refunded'], 'showNetImpact' => false, 'tableLabel' => 'Refund entries', 'emptyMessage' => 'No refunds were recorded in this period.'])
            </section>
            <section class="dashboard-detail-section" data-report-breakdown-panel="net" hidden>
                <h3>Net collected · ₱{{ number_format($financialMetrics['period_ledger']['net_collected'], 2) }}</h3>
                <p class="report-breakdown-explainer">Paid entries add to the total; refunds subtract from it.</p>
                @include('admin.partials.report-payment-ledger-table', ['statuses' => ['all'], 'showNetImpact' => true, 'tableLabel' => 'Paid and refunded payment entries', 'emptyMessage' => 'No paid or refunded entries were recorded in this period.'])
            </section>
            <section class="dashboard-detail-section" data-report-breakdown-panel="outstanding" hidden>
                <h3>Outstanding balance · ₱{{ number_format($financialMetrics['outstanding_balance'], 2) }}</h3>
                <p class="report-breakdown-explainer">Open balances for bookings created in the selected report period.</p>
                @if($outstandingBookingDetails->isNotEmpty())
                <div class="dashboard-detail-table-wrap" role="region" aria-label="Bookings with outstanding balances" tabindex="0">
                    <table class="dashboard-detail-table"><thead><tr><th>Reference</th><th>Guest</th><th>Room</th><th>Booking total</th><th>Net paid</th><th>Outstanding</th></tr></thead><tbody>
                        @foreach($outstandingBookingDetails as $balanceDetail)
                        <tr><td>{{ $balanceDetail['booking']->reference ?? '—' }}</td><td>{{ $balanceDetail['booking']->guest_name ?? $balanceDetail['booking']->user?->name ?? 'Guest' }}</td><td>{{ $balanceDetail['booking']->room?->name ?? '—' }}</td><td>₱{{ number_format($balanceDetail['financial']['booking_value'], 2) }}</td><td>₱{{ number_format($balanceDetail['financial']['net_collected'], 2) }}</td><td>₱{{ number_format($balanceDetail['financial']['outstanding'], 2) }}</td></tr>
                        @endforeach
                    </tbody></table>
                </div>
                @else
                <p class="dashboard-detail-empty">There are no outstanding booking balances in this period.</p>
                @endif
            </section>
        </div>
    </div>
</dialog>
@endif
@if($metric === 'bookings')
<section class="report-booking-metrics" aria-label="Booking report summary">
    <button type="button" class="report-breakdown-card" data-report-breakdown-open="booking-total" aria-haspopup="dialog" aria-controls="report-booking-guest-breakdown"><small>Bookings created</small><strong>{{ $bookingReportMetrics['total'] }}</strong>@include('admin.partials.report-period-change', ['comparison' => $reportChanges['total']])<em>In the selected period</em><span>View details →</span></button>
    <button type="button" class="report-breakdown-card" data-report-breakdown-open="booking-cancelled" aria-haspopup="dialog" aria-controls="report-booking-guest-breakdown"><small>Cancelled bookings</small><strong>{{ $bookingReportMetrics['cancelled'] }}</strong>@include('admin.partials.report-period-change', ['comparison' => $reportChanges['cancelled']])<em>Among bookings created in this period</em><span>View details →</span></button>
    <button type="button" class="report-breakdown-card" data-report-breakdown-open="booking-rooms" aria-haspopup="dialog" aria-controls="report-booking-guest-breakdown"><small>Rooms booked</small><strong>{{ $bookingReportMetrics['roomsBooked'] }}</strong>@include('admin.partials.report-period-change', ['comparison' => $reportChanges['roomsBooked']])<em>Distinct rooms in non-cancelled bookings</em><span>View details →</span></button>
    <button type="button" class="report-breakdown-card" data-report-breakdown-open="booking-completed" aria-haspopup="dialog" aria-controls="report-booking-guest-breakdown"><small>Stays checked out</small><strong>{{ $bookingReportMetrics['completed'] }}</strong>@include('admin.partials.report-period-change', ['comparison' => $reportChanges['completed']])<em>Check-outs recorded in this period</em><span>View details →</span></button>
</section>
@endif
@if($metric === 'guests')
<section class="report-booking-metrics guest-report-metrics" aria-label="Guest report summary">
    <button type="button" class="report-breakdown-card" data-report-breakdown-open="guest-all" aria-haspopup="dialog" aria-controls="report-booking-guest-breakdown"><small>Guests in period</small><strong>{{ $guestReportMetrics['total'] }}</strong>@include('admin.partials.report-period-change', ['comparison' => $reportChanges['total']])<em>Unique guests with a booking in this period</em><span>View details →</span></button>
    <button type="button" class="report-breakdown-card" data-report-breakdown-open="guest-new" aria-haspopup="dialog" aria-controls="report-booking-guest-breakdown"><small>First-time guests</small><strong>{{ $guestReportMetrics['new'] }}</strong>@include('admin.partials.report-period-change', ['comparison' => $reportChanges['new']])<em>No earlier booking on record</em><span>View details →</span></button>
    <button type="button" class="report-breakdown-card" data-report-breakdown-open="guest-returning" aria-haspopup="dialog" aria-controls="report-booking-guest-breakdown"><small>Returning guests</small><strong>{{ $guestReportMetrics['returning'] }}</strong>@include('admin.partials.report-period-change', ['comparison' => $reportChanges['returning']])<em>Had a booking before this period</em><span>View details →</span></button>
    <button type="button" class="report-breakdown-card" data-report-breakdown-open="guest-duration" aria-haspopup="dialog" aria-controls="report-booking-guest-breakdown"><small>Average booked duration</small><strong>{{ $guestReportMetrics['averageDurationHours'] === null ? '—' : number_format($guestReportMetrics['averageDurationHours'], 1).' hours' }}</strong>@include('admin.partials.report-period-change', ['comparison' => $reportChanges['averageDurationHours']])<em>Recorded times or saved duration; unknown stays excluded</em><span>View details →</span></button>
</section>
@endif
@include('admin.partials.report-booking-guest-breakdown')
<section class="panel report-main-card report-area-card" aria-label="{{ $chartTitle }} over time">
    <header><h2>{{ $chartTitle }} over time</h2><span>{{ ucfirst($period === 'custom' ? $chartGrouping : $period) }} · {{ $metric === 'payments' ? '₱' . number_format($total, 2) : number_format($total) }}</span><output id="report-chart-selection" class="report-chart-selection" aria-live="polite" hidden></output></header>
    <div class="report-area-scroll" role="region" aria-label="Report trend chart" aria-describedby="report-chart-selection" tabindex="0">
        @include('admin.partials.report-area-plot', ['values' => $chartValues, 'plotId' => 'main', 'mini' => false])
    </div>
</section>
<section class="report-bottom-grid report-bottom-grid-single"><article class="panel"><div class="panel-heading"><div><p class="admin-kicker">BOOKING DETAIL · SELECTED PERIOD</p><h2>Latest bookings</h2></div></div><div class="report-table-wrap"><table class="report-table"><thead><tr><th>Date</th><th>Guest</th><th>Room</th><th>Room rate at booking</th><th>Total</th></tr></thead><tbody>@forelse($latestBookings as $booking)<tr><td>{{ $booking->created_at->format('Y-m-d') }}</td><td>{{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</td><td>{{ $booking->room?->name ?? '—' }}</td><td>{{ $booking->room_rate_at_booking !== null ? '₱'.number_format((float) $booking->room_rate_at_booking, 2) : 'Not recorded' }}</td><td>₱{{ number_format($booking->total_amount) }}</td></tr>@empty<tr><td colspan="5" class="no-bookings">No bookings were created in this period.</td></tr>@endforelse</tbody></table></div></article></section>

</main></div>
<script>
(() => {
    const dialog = document.querySelector('[data-report-breakdown-dialog]');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    let lastTrigger = null;
    document.querySelectorAll('[data-report-breakdown-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            lastTrigger = trigger;
            dialog.querySelectorAll('[data-report-breakdown-panel]').forEach((panel) => {
                panel.hidden = panel.dataset.reportBreakdownPanel !== trigger.dataset.reportBreakdownOpen;
            });
            dialog.showModal();
        });
    });

    dialog.querySelector('[data-report-breakdown-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => lastTrigger?.focus());
})();
</script>
<script type="module">import { mountReportDateCalendars } from "{{ asset('js/admin-report-calendar.mjs') }}?v={{ filemtime(public_path('js/admin-report-calendar.mjs')) }}"; mountReportDateCalendars(document.querySelector('[data-report-date-calendars]'));</script>
<script type="module" src="{{ asset('js/admin-report-scrubber.mjs') }}?v={{ filemtime(public_path('js/admin-report-scrubber.mjs')) }}"></script>
</body></html>
