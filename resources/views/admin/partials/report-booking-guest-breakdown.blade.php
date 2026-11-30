@if($metric === 'bookings' || $metric === 'guests')
<dialog class="dashboard-detail-dialog report-breakdown-dialog" id="report-booking-guest-breakdown" aria-labelledby="report-booking-guest-breakdown-title" data-report-breakdown-dialog>
    <div class="dashboard-detail-shell">
        <header class="dashboard-detail-header"><div><p class="admin-kicker">SELECTED REPORT PERIOD</p><h2 id="report-booking-guest-breakdown-title">{{ $metric === 'bookings' ? 'Booking details' : 'Guest details' }}</h2><p>Records contributing to the selected report summary.</p></div><button class="dashboard-detail-close" type="button" data-report-breakdown-close aria-label="Close report details">×</button></header>
        <div class="dashboard-detail-body">
            @if($metric === 'bookings')
            <section class="dashboard-detail-section" data-report-breakdown-panel="booking-total" hidden>
                <h3>Bookings created · {{ $bookingReportMetrics['total'] }}</h3>
                @include('admin.partials.report-booking-detail-table', ['entries' => $bookings->sortByDesc('created_at')->values(), 'dateLabel' => 'Booked', 'dateField' => 'created_at', 'tableLabel' => 'Bookings created in selected period', 'emptyMessage' => 'No bookings were created in this period.'])
            </section>
            <section class="dashboard-detail-section" data-report-breakdown-panel="booking-cancelled" hidden>
                <h3>Cancelled bookings · {{ $bookingReportMetrics['cancelled'] }}</h3>
                <p class="report-breakdown-explainer">Cancelled bookings created within the selected report period.</p>
                @include('admin.partials.report-booking-detail-table', ['entries' => $bookings->where('status', 'cancelled')->sortByDesc('created_at')->values(), 'dateLabel' => 'Booked', 'dateField' => 'created_at', 'tableLabel' => 'Cancelled bookings', 'emptyMessage' => 'There are no cancelled bookings in this period.'])
            </section>
            <section class="dashboard-detail-section" data-report-breakdown-panel="booking-rooms" hidden>
                <h3>Rooms booked · {{ $bookingReportMetrics['roomsBooked'] }}</h3>
                <p class="report-breakdown-explainer">Distinct rooms with non-cancelled bookings in this period.</p>
                @if($roomBookingDetails->isNotEmpty())
                <div class="dashboard-detail-table-wrap" role="region" aria-label="Rooms booked in selected period" tabindex="0">
                    <table class="dashboard-detail-table"><thead><tr><th>Room</th><th>Bookings</th><th>Guests</th></tr></thead><tbody>
                        @foreach($roomBookingDetails as $roomBookingDetail)
                        <tr><td>{{ $roomBookingDetail['room'] }}</td><td>{{ $roomBookingDetail['bookings'] }}</td><td>{{ $roomBookingDetail['guests'] ?: '—' }}</td></tr>
                        @endforeach
                    </tbody></table>
                </div>
                @else
                <p class="dashboard-detail-empty">There are no booked rooms in this period.</p>
                @endif
            </section>
            <section class="dashboard-detail-section" data-report-breakdown-panel="booking-completed" hidden>
                <h3>Stays checked out · {{ $bookingReportMetrics['completed'] }}</h3>
                <p class="report-breakdown-explainer">Check-outs recorded during the selected report period.</p>
                @include('admin.partials.report-booking-detail-table', ['entries' => $completedBookings, 'dateLabel' => 'Checked out', 'dateField' => 'checked_out_at', 'tableLabel' => 'Stays checked out in selected period', 'emptyMessage' => 'No check-outs were recorded in this period.'])
            </section>
            @else
            <section class="dashboard-detail-section" data-report-breakdown-panel="guest-all" hidden>
                <h3>Guests in period · {{ $guestReportMetrics['total'] }}</h3>
                @include('admin.partials.report-guest-detail-table', ['guestGroup' => 'all', 'tableLabel' => 'Guests with bookings in selected period', 'emptyMessage' => 'No guests had bookings in this period.'])
            </section>
            <section class="dashboard-detail-section" data-report-breakdown-panel="guest-new" hidden>
                <h3>First-time guests · {{ $guestReportMetrics['new'] }}</h3>
                <p class="report-breakdown-explainer">No earlier booking was found for these guests.</p>
                @include('admin.partials.report-guest-detail-table', ['guestGroup' => 'new', 'tableLabel' => 'First-time guests', 'emptyMessage' => 'There are no first-time guests in this period.'])
            </section>
            <section class="dashboard-detail-section" data-report-breakdown-panel="guest-returning" hidden>
                <h3>Returning guests · {{ $guestReportMetrics['returning'] }}</h3>
                <p class="report-breakdown-explainer">These guests have at least one booking before this report period.</p>
                @include('admin.partials.report-guest-detail-table', ['guestGroup' => 'returning', 'tableLabel' => 'Returning guests', 'emptyMessage' => 'There are no returning guests in this period.'])
            </section>
            <section class="dashboard-detail-section" data-report-breakdown-panel="guest-duration" hidden>
                <h3>Average booked duration · {{ $guestReportMetrics['averageDurationHours'] === null ? '—' : number_format($guestReportMetrics['averageDurationHours'], 1).' hours' }}</h3>
                <p class="report-breakdown-explainer">{{ $durationBookingDetails->count() }} stays with a known duration. Recorded times are used when available; otherwise saved hours or booked nights are used.</p>
                @if($durationBookingDetails->isNotEmpty())
                <div class="dashboard-detail-table-wrap" role="region" aria-label="Stay durations in selected period" tabindex="0">
                    <table class="dashboard-detail-table"><thead><tr><th>Booked</th><th>Reference</th><th>Guest</th><th>Room</th><th>Duration</th><th>Based on</th></tr></thead><tbody>
                        @foreach($durationBookingDetails as $durationDetail)
                        @php($durationBooking = $durationDetail['booking'])
                        <tr><td>{{ $durationBooking->created_at?->format('M j, Y g:i A') ?? '—' }}</td><td>{{ $durationBooking->reference ?? '—' }}</td><td>{{ $durationBooking->guest_name ?? $durationBooking->user?->name ?? 'Guest' }}</td><td>{{ $durationBooking->room?->name ?? '—' }}</td><td>{{ number_format($durationDetail['hours'], 1) }} hours</td><td>{{ $durationDetail['basis'] }}</td></tr>
                        @endforeach
                    </tbody></table>
                </div>
                @else
                <p class="dashboard-detail-empty">No stays with a known duration were recorded in this period.</p>
                @endif
            </section>
            @endif
        </div>
    </div>
</dialog>
@endif
