@extends('layouts.admin')

@section('pageTitle')
Calendar
@endsection
@section('documentTitle')
Booking Calendar - Carolina Admin
@endsection
@section('bodyAttributes')
 class="booking-calendar-page" data-calendar-view="{{ $calendarView }}"
@endsection

@push('styles')




    <link rel="stylesheet" href="{{ asset('css/admin-booking-calendar.css') }}?v={{ filemtime(public_path('css/admin-booking-calendar.css')) }}">
@endpush

@section('content')
        <x-admin.page-header class="admin-topbar booking-calendar-topbar">
            <div>
                <h1>Booking Calendar</h1>
                <p class="admin-subtitle">Overview of room bookings and availability.</p>
            </div>
        </x-admin.page-header>

        <section class="booking-calendar-toolbar panel" aria-label="Calendar controls">
            <div class="booking-calendar-period-nav" aria-label="Calendar date navigation">
                <h2>{{ $periodLabel }}</h2>
                <a href="{{ route('admin.calendar', ['month' => $previousMonth->format('Y-m'), 'date' => $previousDate->toDateString(), 'view' => $calendarView, 'room_id' => $selectedRoomId]) }}" aria-label="Previous {{ $calendarView }}">‹</a>
                <a href="{{ route('admin.calendar', ['month' => $nextMonth->format('Y-m'), 'date' => $nextDate->toDateString(), 'view' => $calendarView, 'room_id' => $selectedRoomId]) }}" aria-label="Next {{ $calendarView }}">›</a>
                <a class="booking-calendar-today" href="{{ route('admin.calendar', ['month' => substr($today, 0, 7), 'date' => $today, 'view' => $calendarView, 'room_id' => $selectedRoomId]) }}">Today</a>
            </div>

            <nav class="booking-calendar-views" aria-label="Calendar view">
                @foreach(['day' => 'Day', 'week' => 'Week', 'month' => 'Month', 'year' => 'Year'] as $viewKey => $viewLabel)
                    <a class="{{ $calendarView === $viewKey ? 'active' : '' }}" href="{{ route('admin.calendar', ['month' => $month->format('Y-m'), 'date' => $selectedDate->toDateString(), 'view' => $viewKey, 'room_id' => $selectedRoomId]) }}" @if($calendarView === $viewKey) aria-current="page" @endif>{{ $viewLabel }}</a>
                @endforeach
            </nav>
            <form method="GET" action="{{ route('admin.calendar') }}" class="booking-calendar-room-filter">
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                <input type="hidden" name="date" value="{{ $selectedDate->toDateString() }}">
                <input type="hidden" name="view" value="{{ $calendarView }}">
                <label for="booking-calendar-room">Room</label>
                <select id="booking-calendar-room" name="room_id">
                    <option value="">All Rooms</option>
                    @foreach($rooms as $room)
                        <option value="{{ $room->id }}" @selected($selectedRoomId === $room->id)>{{ $room->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="booking-calendar-filter-button">Apply</button>
            </form>
        </section>

        <div class="booking-calendar-layout">
            <section class="booking-calendar-main panel" aria-label="{{ ucfirst($calendarView) }} booking calendar">
                @if($calendarView === 'year')
                    <nav class="booking-calendar-year" aria-label="Months in {{ $periodLabel }}">
                        @foreach(range(1, 12) as $monthNumber)
                            @php
                                $monthDate = $month->copy()->startOfYear()->addMonths($monthNumber - 1);
                            @endphp
                            <a href="{{ route('admin.calendar', ['month' => $monthDate->format('Y-m'), 'date' => $monthDate->toDateString(), 'view' => 'month', 'room_id' => $selectedRoomId]) }}">{{ $monthDate->format('F') }}</a>
                        @endforeach
                    </nav>
                @elseif($calendarView === 'day')
                    <div class="booking-calendar-agenda">
                        <div class="booking-calendar-agenda-head"><span>ROOM</span><span>GUEST / STATUS</span><span>STAY SCHEDULE</span></div>
                        @forelse($selectedBookings as $booking)
                            @php
                                $bookingStatus = $booking->status === 'cancelled' ? 'canceled' : $booking->status;
                            @endphp
                            <article class="booking-calendar-agenda-row">
                                <strong>{{ $booking->room?->name ?? 'Room unavailable' }}</strong>
                                <div><b>{{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</b><span class="calendar-status calendar-status-{{ $bookingStatus }}">{{ ucfirst($bookingStatus) }}</span></div>
                                <span>{{ $booking->check_in->format('M j') }}{{ $booking->check_in_at ? ' · '.$booking->check_in_at->format('g:i A') : '' }} – {{ ($booking->checked_out_at ?? $booking->check_out_at ?? $booking->check_out)->format('M j, Y') }}{{ ($checkoutTime = $booking->checked_out_at ?? $booking->check_out_at) ? ' · '.$checkoutTime->format('g:i A') : '' }}{{ $booking->checked_out_at ? ' (checked out)' : '' }}</span>
                            </article>
                        @empty
                            <p class="booking-calendar-empty">No bookings scheduled for this day.</p>
                        @endforelse
                    </div>
                @else
                    <div class="booking-calendar-weekdays" aria-label="Days of the week">
                        @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
                            <span>{{ $weekday }}</span>
                        @endforeach
                    </div>
                    <div class="booking-calendar-grid" aria-label="{{ $periodLabel }}">
                        @foreach($calendarDays as $day)
                            @php
                                $dayKey = $day->toDateString();
                                $dayBookings = $eventsByDate[$dayKey] ?? [];
                                $showMarkers = $calendarView === 'month';
                                $visibleEvents = $showMarkers ? count($dayBookings) : 5;
                                $dateLabel = $day->format('l, F j, Y');
                                $dayLabel = $dayBookings ? ', '.count($dayBookings).' booking'.(count($dayBookings) === 1 ? '' : 's') : ', no bookings';
                                if ($showMarkers && $dayBookings) {
                                    foreach (collect($dayBookings)->countBy('status') as $status => $count) {
                                        $dayLabel .= ', '.$count.' '.($status === 'cancelled' ? 'canceled' : $status);
                                    }
                                }
                            @endphp
                            <a class="booking-calendar-day {{ $calendarView === 'month' && $day->format('Y-m') !== $month->format('Y-m') ? 'is-outside-month' : '' }} {{ $dayKey === $today ? 'is-today' : '' }} {{ $dayKey === $selectedDate->toDateString() ? 'is-selected' : '' }} {{ $calendarView === 'week' ? 'is-week-view' : '' }}" href="{{ route('admin.calendar', ['month' => $day->format('Y-m'), 'date' => $dayKey, 'view' => $calendarView, 'room_id' => $selectedRoomId]) }}" aria-label="{{ $dateLabel.$dayLabel }}{{ $dayKey === $selectedDate->toDateString() ? ', selected date' : '' }}{{ $dayKey === $today ? ', today' : '' }}">
                                <span class="booking-calendar-day-number">{{ $day->format('d') }}</span>
                                @if($dayBookings)
                                    <span class="booking-calendar-mobile-count" aria-hidden="true">{{ count($dayBookings) }}</span>
                                @endif
                                @if($dayBookings)
                                <span class="booking-calendar-events{{ $showMarkers ? ' is-marker-list' : '' }}">
                                @foreach(array_slice($dayBookings, 0, $visibleEvents) as $booking)
                                    @php
                                        $bookingStatus = $booking->status === 'cancelled' ? 'canceled' : $booking->status;
                                    @endphp
                                    @if($showMarkers)
                                        <span class="booking-calendar-marker calendar-status-{{ $bookingStatus }}" aria-hidden="true" title="{{ ucfirst($bookingStatus) }}"></span>
                                    @else
                                        <span class="booking-calendar-event calendar-status-{{ $bookingStatus }}" title="{{ $booking->room?->name ?? 'Room unavailable' }} · {{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }} · {{ ucfirst($bookingStatus) }}">{{ $booking->room?->name ?? 'Room' }}</span>
                                    @endif
                                @endforeach
                                </span>
                                @endif
                                @if(count($dayBookings) > $visibleEvents)
                                    <span class="booking-calendar-more">+{{ count($dayBookings) - $visibleEvents }} more</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            <aside class="booking-calendar-sidebar">
                @if($calendarView !== 'day')
                    <section class="booking-calendar-day-panel panel" aria-labelledby="booking-calendar-day-title">
                        <div class="booking-calendar-panel-heading"><h2 id="booking-calendar-day-title">Bookings on {{ $selectedDate->format('M j, Y') }}</h2><span>{{ $selectedBookings->count() }}</span></div>
                        <div class="booking-calendar-selected-table" role="region" aria-label="Selected bookings" tabindex="0"
                             @if($selectedBookings->count() > 10) data-completed-work-scroll="10" @endif>
                            <table aria-labelledby="booking-calendar-day-title">
                                <thead><tr><th scope="col">Room</th><th scope="col">Guest &amp; stay</th><th scope="col">Status</th></tr></thead>
                                <tbody>
                                    @forelse($selectedBookings as $booking)
                                        @php
                                            $bookingStatus = $booking->status === 'cancelled' ? 'canceled' : $booking->status;
                                            $checkoutTime = $booking->checked_out_at ?? $booking->check_out_at;
                                        @endphp
                                        <tr>
                                            <th scope="row">{{ $booking->room?->name ?? 'Room unavailable' }}</th>
                                            <td>
                                                <strong>{{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</strong>
                                                <small>{{ $booking->check_in->format('M j') }}{{ $booking->check_in_at ? ' · '.$booking->check_in_at->format('g:i A') : '' }} – {{ ($checkoutTime ?? $booking->check_out)->format('M j, Y') }}{{ $checkoutTime ? ' · '.$checkoutTime->format('g:i A') : '' }}{{ $booking->checked_out_at ? ' (checked out)' : '' }}</small>
                                            </td>
                                            <td><span class="calendar-status calendar-status-{{ $bookingStatus }}">{{ ucfirst($bookingStatus) }}</span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="booking-calendar-empty">No bookings on this date.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
                <section class="booking-calendar-summary panel" aria-labelledby="booking-calendar-summary-title">
                    <div class="booking-calendar-panel-heading"><h2 id="booking-calendar-summary-title">Booking Summary</h2><span>{{ $periodLabel }}</span></div>
                    <p class="booking-calendar-summary-scope">{{ $rooms->firstWhere('id', $selectedRoomId)?->name ?? 'All rooms' }} · Each reservation is counted once for this period, even if it appears on multiple dates.</p>
                    <div class="booking-calendar-counts">
                        <div class="summary-confirmed"><span>Confirmed</span><strong>{{ $bookingSummary['confirmed'] }}</strong></div>
                        <div class="summary-pending"><span>Pending</span><strong>{{ $bookingSummary['pending'] }}</strong></div>
                        <div class="summary-canceled"><span>Canceled</span><strong>{{ $bookingSummary['cancelled'] }}</strong></div>
                    </div>
                    <div class="booking-calendar-legend" aria-labelledby="booking-calendar-status-title">
                        <div class="booking-calendar-panel-heading"><h3 id="booking-calendar-status-title">Booking status</h3></div>
                        <ul>
                            <li><span class="calendar-status calendar-status-confirmed">Confirmed</span></li>
                            <li><span class="calendar-status calendar-status-pending">Pending</span></li>
                            <li><span class="calendar-status calendar-status-canceled">Canceled</span></li>
                        </ul>
                    </div>
                </section>
            </aside>
        </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/completed-work-scroll.js') }}?v={{ filemtime(public_path('js/completed-work-scroll.js')) }}" defer></script>
@endpush
