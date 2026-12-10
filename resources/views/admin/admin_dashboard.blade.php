@extends('layouts.admin')
@section('pageTitle', 'Overview')
@section('documentTitle', 'Admin Dashboard - Carolina')
@section('mainAttributes')
class="admin-main overview-workspace"
@endsection

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600&display=swap">
<link rel="stylesheet" href="{{ asset('css/admin-admin-dashboard-view.css') }}?v={{ filemtime(public_path('css/admin-admin-dashboard-view.css')) }}">
@endpush

@section('content')
<div data-overview>
    <header class="ov-header" data-ov-header>
        <div><h1>Overview</h1><p>Carolina Transient House</p></div>
        <div class="ov-header-actions">
            <p>{{ $checkedInCount }} in house · {{ $alerts['departures'] }} departing · {{ $roomsByStatus['available'] }} available</p>
            <button class="ov-control" type="button" data-ov-refresh><x-admin.header-icon name="refresh" /><span>Refresh<small>Updated {{ \App\Support\PropertyTime::now()->format('g:i A') }}</small></span></button>
        </div>
    </header>
    @if(session('success'))<p class="admin-flash" role="status">{{ session('success') }}</p>@endif
    @if($errors->any())<p class="admin-flash" role="alert">{{ $errors->first() }}</p>@endif
    <nav class="ov-nav" aria-label="Overview sections">
        <a class="ov-nav-link" href="#overview-performance" aria-current="location">Performance</a>
        <a class="ov-nav-link" href="#overview-operations">Shift priorities</a>
        <a class="ov-nav-link" href="#bookings">Recent bookings</a>
        <a class="ov-nav-link" href="#overview-planning">Room planning</a>
    </nav>
    <section class="ov-section" id="overview-performance">
        <h2>Performance</h2>
        <div class="ov-performance">
            <article class="ov-revenue">
                <header><h3>Net payments today</h3><span>PHP</span></header>
                <strong>{{ $paymentModalTotals === null ? 'Unavailable' : '₱'.number_format($paymentModalTotals['net_collected'], 2) }}</strong>
                @if($paymentModalTotals !== null && abs($paymentModalTotals['net_collected']) < 0.005)<p>No payments recorded yet today</p>@endif
                @if(isset($paymentDelta))<p>{{ $paymentDelta < 0 ? '−' : '+' }}₱{{ number_format(abs($paymentDelta), 2) }} vs yesterday</p>@endif
                <div class="ov-actions">
                    <button class="ov-control ov-primary" type="button" data-popup="dashboard-payments-dialog">View payment details</button>
                    <a class="ov-control" href="#reports">View booking activity</a>
                </div>
                @if($paymentModalTotals !== null)
                    <dl>
                        @foreach(['paid' => 'Total paid', 'refunds' => 'Refunds', 'expenses' => 'Stock purchases'] as $key => $label)
                            <div><dt>{{ $label }}</dt><dd>₱{{ number_format($paymentModalTotals[$key], 2) }}</dd></div>
                        @endforeach
                    </dl>
                @endif
            </article>
            <div class="ov-kpis">
                @foreach([
                    ['Bookings this month', $monthlyBookingCount, '▤', 'dashboard-bookings-dialog', null, 'positive'],
                    ['Confirmed this month', $monthlyBookingCounts->get('confirmed', 0), '✓', 'dashboard-confirmed-dialog', null, 'neutral'],
                    ['Available now', $roomsByStatus['available'], '⌂', null, route('admin.rooms', ['room_status' => 'available']), 'neutral'],
                    ['Requests awaiting review', $alerts['pending'], '!', null, route('admin.bookings', ['status' => 'pending']), $alerts['pending'] ? 'warning' : 'neutral'],
                ] as [$label, $count, $icon, $dialog, $href, $tone])
                    @if($dialog)<button type="button" class="ov-card ov-kpi" data-popup="{{ $dialog }}" aria-haspopup="dialog" data-tone="{{ $tone }}">
                    @else<a class="ov-card ov-kpi" href="{{ $href }}" data-tone="{{ $tone }}">@endif
                        <span class="ov-icon" aria-hidden="true">{{ $icon }}</span><span>{{ $label }}</span><strong>{{ $count }}</strong>
                    @if($dialog)</button>@else</a>@endif
                @endforeach
            </div>
            <div id="reports">@include('admin.partials.overview-area-chart')</div>
        </div>
    </section>
    <div class="ov-lower">
        <section class="ov-section" id="overview-operations">
            <h2>Shift priorities</h2>
            @include('admin.partials.overview-priorities')
        </section>
        @include('admin.partials.overview-recent-bookings')
    </div>
    <section class="ov-section" id="overview-planning">
        <h2>Room planning</h2>
        <div class="ov-planning">
            <article class="ov-card">
                <header class="ov-card-title"><span class="ov-icon" aria-hidden="true">✦</span><div><h3>Recommendations</h3><p>Carolina Assistant for Reservations, Operations &amp; Lodging</p></div></header>
                @include('admin.partials.overview-recommendations', ['signals' => $recommendations])
            </article>
            <article class="ov-card">
                <header class="ov-card-title"><span class="ov-icon" aria-hidden="true">⇄</span><div><h3>Room turnover priorities</h3><p>Upcoming 7 days</p></div></header>
                @forelse($turnovers as $turnover)
                    <div class="ov-turnover"><strong>{{ $turnover['room']?->name ?? 'Room' }}</strong>
                        <p>Checkout {{ $turnover['check_out_at']->format('D, M j · g:i A') }} · Next check-in {{ $turnover['next_check_in_at']->format('g:i A') }}</p>
                        <small>{{ $turnover['gap_label'] }} between stays</small>
                    </div>
                @empty
                    <div class="ov-empty"><span class="ov-icon" aria-hidden="true">✓</span><p>No same-day turnovers in the next 7 days</p></div>
                @endforelse
            </article>
            <article class="ov-card">
                <header class="ov-card-title"><span class="ov-icon" aria-hidden="true">≡</span><div><h3>Least booked rooms</h3><p>Confirmed reservations by room</p></div></header>
                @forelse($leastBookedRooms as $room)
                    <a class="ov-demand" href="{{ route('admin.rooms', ['room' => $room->getKey()]) }}">
                        <span>{{ $loop->iteration }}</span><strong>{{ $room->name }}</strong>
                        <span class="ov-track" aria-hidden="true"><span style="width:{{ 100 * $room->bookings_count / max(1, $leastBookedRooms->max('bookings_count')) }}%"></span></span>
                        <span>{{ $room->bookings_count }} bookings</span>
                    </a>
                @empty
                    <p class="ov-empty">No active rooms are available to compare.</p>
                @endforelse
            </article>
        </div>
    </section>
    @include('admin.partials.overview-detail-dialogs')
</div>
@endsection

@push('scripts')
<script defer src="{{ asset('js/admin-overview.js') }}?v={{ filemtime(public_path('js/admin-overview.js')) }}"></script>
@endpush
