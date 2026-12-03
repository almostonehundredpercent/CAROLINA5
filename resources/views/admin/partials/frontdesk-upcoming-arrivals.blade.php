@php
    $upcomingArrivals = $arrivals
        ->filter(fn ($booking) => !$booking->checked_out_at && (!$booking->check_out_at || $booking->check_out_at->gt($propertyNow)))
        ->sortBy(fn ($booking) => $booking->check_in_at?->timestamp ?? PHP_INT_MAX);
    $riskBookingIds = $roomReadinessAlerts->keyBy('booking_id');
@endphp

<button class="frontdesk-upcoming-trigger" id="frontdesk-upcoming-arrivals-trigger" type="button" data-frontdesk-metric-panel="frontdesk-upcoming-arrivals" aria-haspopup="dialog" aria-controls="frontdesk-metric-dialog">
    <span class="frontdesk-feature-icon" aria-hidden="true">▦</span>
    <span class="frontdesk-metric-label">Upcoming arrivals</span>
    <span class="frontdesk-upcoming-count">{{ $upcomingArrivals->count() }} awaiting check-in</span>
    <span class="frontdesk-upcoming-chevron" aria-hidden="true"></span>
</button>

<section class="frontdesk-upcoming-panel" id="frontdesk-upcoming-arrivals" hidden>
    <p class="frontdesk-upcoming-date">{{ $propertyNow->format('l, F j') }}</p>
    @if($upcomingArrivals->isEmpty())
        <p class="frontdesk-empty">No arrivals awaiting check-in today.</p>
    @else
        <table class="frontdesk-upcoming-table">
            <thead>
                <tr><th scope="col">Check-in</th><th scope="col">Room</th><th scope="col">Room readiness</th></tr>
            </thead>
            <tbody>
                @foreach($upcomingArrivals as $booking)
                    @php
                        $atRisk = $riskBookingIds->has($booking->id);
                        $readiness = $booking->room ? $booking->readiness : null;
                        $readinessLabel = match($readiness) {
                            'ready' => 'Ready',
                            'preparing' => 'Preparing',
                            default => 'Unconfirmed',
                        };
                    @endphp
                    <tr>
                        <td>
                            @if($booking->check_in_at)
                                <time datetime="{{ $booking->check_in_at->copy()->shiftTimezone('Asia/Manila')->toIso8601String() }}">{{ $booking->check_in_at->format('g:i A') }}</time>
                            @else
                                Time not recorded
                            @endif
                        </td>
                        <th scope="row">{{ $booking->room?->name ?? 'Room unassigned' }}</th>
                        <td>
                            <span class="frontdesk-upcoming-status" data-upcoming-readiness="{{ $booking->id }}"
                                data-status="{{ $atRisk ? 'at-risk' : $readiness }}" data-published-status="{{ $readiness }}"
                                data-published-label="{{ $readinessLabel }}">{{ $atRisk ? 'At risk' : $readinessLabel }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
