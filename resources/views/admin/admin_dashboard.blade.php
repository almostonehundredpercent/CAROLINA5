@extends('layouts.admin')
@section('pageTitle', 'Overview')
@section('documentTitle', 'Admin Dashboard - Carolina')
@section('mainAttributes')
class="admin-main overview-workspace"
@endsection

@push('styles')



<link rel="stylesheet" href="{{ asset('css/admin-admin-dashboard-view.css') }}?v={{ filemtime(public_path('css/admin-admin-dashboard-view.css')) }}">
@endpush

@section('content')
<div data-overview>
    <x-admin.page-header class="ov-header" data-ov-header title="Property" accent="overview" subtitle="Carolina Transient House">
        <x-slot:stats>
            <div><dt>In house</dt><dd>{{ $checkedInCount }}</dd></div>
            <div><dt>Departing</dt><dd>{{ $alerts['departures'] }}</dd></div>
            <div><dt>Available</dt><dd>{{ $roomsByStatus['available'] }}</dd></div>
        </x-slot:stats>
        <x-slot:actions><div class="ov-header-actions">
            <button class="ov-control" type="button" data-ov-refresh title="Refresh" aria-label="Refresh"><x-admin.header-icon name="refresh" /><span><small>Updated {{ \App\Support\PropertyTime::now()->format('g:i A') }}</small></span></button>
        </div></x-slot:actions>
    </x-admin.page-header>
    @if(session('success'))<p class="admin-flash" role="status">{{ session('success') }}</p>@endif
    @if($errors->any())<p class="admin-flash" role="alert">{{ $errors->first() }}</p>@endif
    <x-admin.tabs class="ov-nav" aria-label="Overview sections">
        <a class="ov-nav-link" href="#overview-performance" data-ov-view-link="performance" aria-current="location">Performance &amp; shift priorities</a>
        <a class="ov-nav-link" href="#bookings" data-ov-view-link="bookings">Recent bookings &amp; room planning</a>
    </x-admin.tabs>
    <div class="ov-view" data-ov-view="performance">
        <section class="ov-section" id="overview-performance">
            <h2 class="admin-section-title">Performance</h2>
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
                <div class="ov-card ov-metrics">
                    <table aria-label="Performance metrics">
                        <thead><tr><th scope="col">Metric</th><th scope="col">Count</th></tr></thead>
                        <tbody>
                            @foreach([
                                ['Bookings this month', $monthlyBookingCount, 'dashboard-bookings-dialog', null, 'positive'],
                                ['Confirmed this month', $monthlyBookingCounts->get('confirmed', 0), 'dashboard-confirmed-dialog', null, 'neutral'],
                                ['Available now', $roomsByStatus['available'], null, route('admin.rooms', ['room_status' => 'available']), 'neutral'],
                                ['Requests awaiting review', $alerts['pending'], null, route('admin.bookings', ['status' => 'pending']), $alerts['pending'] ? 'warning' : 'neutral'],
                            ] as [$label, $count, $dialog, $href, $tone])
                                <tr data-tone="{{ $tone }}">
                                    <th scope="row">
                                        @if($dialog)
                                            <button type="button" class="ov-metric-action" data-popup="{{ $dialog }}" aria-haspopup="dialog">{{ $label }}</button>
                                        @else
                                            <a class="ov-metric-action" href="{{ $href }}">{{ $label }}</a>
                                        @endif
                                    </th>
                                    <td>{{ number_format($count) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div id="reports">@include('admin.partials.overview-area-chart')</div>
            </div>
        </section>
        <section class="ov-section" id="overview-operations">
            <h2 class="admin-section-title">Shift priorities</h2>
            @include('admin.partials.overview-priorities')
        </section>
    </div>
    <div class="ov-view ov-booking-planning" data-ov-view="bookings">
        @include('admin.partials.overview-recent-bookings')
        <section class="ov-section" id="overview-planning">
            <h2 class="admin-section-title">Room planning</h2>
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
    </div>
    @include('admin.partials.overview-detail-dialogs')
</div>
@endsection

@push('scripts')
<script defer src="{{ asset('js/admin-overview.js') }}?v={{ filemtime(public_path('js/admin-overview.js')) }}"></script>
@endpush
