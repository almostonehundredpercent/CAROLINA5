@php
    $item = \App\Support\BookingListItem::display($booking, $propertyNow);
    $detail = route('admin.bookings.show', $booking);
    $phone = $booking->guest_phone;
    $refund = max(0, $financial['net_collected']);
@endphp
<article class="bk-record">
    <header class="bk-detail-identity">
        <span class="bk-avatar" data-hue="{{ crc32(mb_strtolower(trim($item['guest']))) % 6 }}" aria-hidden="true">{{ $item['initials'] }}</span>
        <div><div class="staff-hero-eyebrow">Booking details</div>
        <h2 id="bk-details-title">{{ $item['guest'] }}</h2><div class="bk-detail-meta"><button class="bk-chip bk-reference" type="button" data-bk-copy="{{ $booking->reference }}">{{ $booking->reference }}</button>
        <div class="bk-badges"><x-admin.booking-badge :status="$item['status']" /><x-admin.booking-badge :status="$item['payment']" /></div>
        </div></div>
    </header>
    <div class="bk-detail-columns"><div>
    <section><h3>Stay</h3><dl>
        <div><dt>Arrival</dt><dd>{{ $item['starts']->format('M j, Y · g:i A') }}</dd></div>
        <div><dt>Departure</dt><dd>{{ $item['ends']->format('M j, Y · g:i A') }}</dd></div>
        <div><dt>Duration</dt><dd>{{ $booking->booking_type === 'hourly' ? round($item['starts']->diffInMinutes($item['ends'], true) / 60, 1).' hrs' : (int) $booking->check_in->diffInDays($booking->check_out, true).' nights' }}</dd></div>
        <div><dt>Room</dt><dd>{{ $booking->room?->name ?? 'Room removed' }}</dd></div>
        <div><dt>Guests</dt><dd>{{ $booking->guests }}</dd></div>
        @if($booking->room?->amenities)<div><dt>Amenities</dt><dd>@foreach($booking->room->amenities as $amenity)<span class="bk-chip">{{ $amenity }}</span> @endforeach</dd></div>@endif
        @if($booking->special_request)<div><dt>Room set-up</dt><dd>{{ $booking->special_request }}</dd></div>@endif
    </dl>
    </section>
    <section class="bk-detail-timeline"><h3>Timeline</h3><dl>
        @foreach([
            'Created' => $booking->created_at,
            'Paid' => $booking->paid_at,
            'Confirmed' => $booking->activityLogs->firstWhere('event', 'booking_confirmed')?->created_at,
            'Check-in' => $booking->checked_in_at,
            'Check-out' => $booking->checked_out_at,
        ] as $label => $time)
            <div @class(['bk-detail-future' => !$time])><dt>{{ $label }}</dt><dd>{{ $time?->copy()->timezone('Asia/Manila')->format('M j, Y · g:i A') ?? 'Not recorded' }}</dd></div>
        @endforeach
    </dl></section>
    </div><div>
    <section><h3>Contact</h3><dl>
        @foreach([
            'Email' => [$item['email'], 'mailto:', 'M3 5h18v14H3z M3 6l9 7 9-7'],
            'Phone' => [$phone, 'tel:', 'M5 3h4l2 5-3 2a14 14 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z'],
        ] as $label => [$value, $scheme, $icon])
            <div><dt>{{ $label }}</dt><dd>
                @if($value)
                    <span class="bk-detail-contact">
                        <span>{{ $value }}</span>
                        <a class="bk-chip" href="{{ $scheme }}{{ $label === 'Phone' ? preg_replace('/[^0-9+]/', '', $value) : $value }}" aria-label="{{ $label === 'Phone' ? 'Call guest' : 'Email guest' }}" title="{{ $label === 'Phone' ? 'Call guest' : 'Email guest' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                        </a>
                        <button class="bk-chip" type="button" data-bk-copy="{{ $value }}" aria-label="Copy {{ strtolower($label) }}" title="Copy {{ strtolower($label) }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 4H6a2 2 0 0 0-2 2v10"/></svg>
                        </button>
                    </span>
                @else
                    Not provided
                @endif
            </dd></div>
        @endforeach
    </dl></section>
    <section id="bk-drawer-payment" tabindex="-1"><h3>Payment</h3><dl>
        <div><dt>Method</dt><dd>{{ $booking->payment_method ? strtoupper($booking->payment_method) : 'Not recorded' }}</dd></div>
        <div><dt>Downpayment</dt><dd>₱{{ number_format((float) $booking->deposit_amount, 2) }} @if($item['verified'])<span class="bk-chip">Verified</span>@else · {{ (float) $booking->deposit_amount > 0 ? 'Awaiting verification' : 'Not required' }}@endif</dd></div>
        <div><dt>Paid</dt><dd>₱{{ number_format($financial['paid'], 2) }}</dd></div>
        <div><dt>Refunded</dt><dd>₱{{ number_format($financial['refunds'], 2) }}</dd></div>
        <div><dt>Balance</dt><dd @class(['bk-detail-due' => $financial['outstanding'] > 0])>₱{{ number_format($financial['outstanding'], 2) }}</dd></div>
    </dl>
    @foreach($booking->payments as $payment)
        <p>{{ strtoupper($payment->method ?? 'Payment') }} · ₱{{ number_format((float) $payment->amount, 2) }} · {{ ucfirst($payment->status) }} </p>
        @if($payment->reference)<div class="bk-detail-reference"><code title="{{ $payment->reference }}">{{ $payment->reference }}</code><button class="bk-chip" type="button" data-bk-copy="{{ $payment->reference }}">Copy</button></div>@endif
    @endforeach
    <a class="bk-button" href="{{ $detail }}#payment-details">Open payment record</a>
    @if($booking->payments->contains(fn ($payment) => $payment->status === 'pending' && str_contains(strtolower($payment->method ?? ''), 'gcash')))
        <form method="POST" action="{{ route('admin.bookings.payment.recheck-paymongo', $booking) }}">@csrf<button class="bk-button" type="submit">Verify with PayMongo</button></form>
    @endif
    @if($booking->status === 'cancelled' && $refund > 0 && $booking->isRefundEligible())
        <details class="bk-refund-disclosure"><summary class="bk-button bk-danger">Record refund</summary><form class="bk-refund" method="POST" action="{{ route('admin.bookings.refunds.store', $booking) }}">
            @csrf
            <p>Record this refund after completing any cash or GCash transfer separately.</p>
            <label>Amount <input name="amount" type="number" min="0.01" max="{{ number_format($refund, 2, '.', '') }}" step="0.01" required></label>
            <label>Reason <input name="reason" maxlength="500" required></label>
            <button class="bk-button bk-danger" type="submit">Record refund</button>
        </form></details>
    @endif
    </section>
    </div></div>
    @if($booking->cancellation_request_status === 'requested' && $booking->status !== 'cancelled')
        <section><h3>Guest requested cancellation</h3>
        <form method="POST" action="{{ route('admin.bookings.cancellation-request.resolve', $booking) }}">@csrf
            <button class="bk-button bk-danger" name="decision" value="confirm">Approve cancellation request</button>
            <button class="bk-button" name="decision" value="decline">Decline request</button>
        </form></section>
    @endif
    @if($booking->early_checkout_status === 'requested' && $item['status'] === 'in-house')
        <section><h3>Early check-out requested</h3>
        <form method="POST" action="{{ route('admin.bookings.early-checkout.resolve', $booking) }}">@csrf
            <button class="bk-button bk-primary" name="decision" value="confirm" @disabled($financial['outstanding'] > .001)>Approve early check-out</button>
            <button class="bk-button" name="decision" value="decline">Decline request</button>
        </form></section>
    @endif
    <footer>
        <span class="bk-detail-status">{{ ucfirst(str_replace('-', ' ', $item['status'])) }} · {{ $item['starts']->diffForHumans($propertyNow) }}</span>
        <div class="bk-actions">
        @if($item['primary'] === 'review')
            <button class="bk-button bk-primary" type="button" data-bk-action="status">Review</button>
        @else
            @include('admin.partials.bookings-primary')
        @endif
        @if($item['canCancel'])<button class="bk-button bk-danger" type="button" data-bk-action="cancelled">Cancel booking</button>@endif
        <a class="bk-button" href="{{ $detail }}">View full reservation</a>
        </div>
    </footer>
</article>
