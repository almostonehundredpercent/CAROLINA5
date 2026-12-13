@php
    $item = \App\Support\BookingListItem::display($booking, $propertyNow);
    $detail = route('admin.bookings.show', $booking);
    $phone = $booking->guest_phone;
    $refund = max(0, $financial['net_collected']);
@endphp
<article class="bk-record">
    <header><h2>{{ $item['guest'] }}</h2><button class="bk-chip bk-reference" type="button" data-bk-copy="{{ $booking->reference }}">{{ $booking->reference }}</button>
        <div class="bk-badges"><x-admin.booking-badge :status="$item['status']" /><x-admin.booking-badge :status="$item['payment']" /></div>
    </header>
    <section><h3>Stay</h3><dl>
        <div><dt>Arrival</dt><dd>{{ $item['starts']->format('M j, Y · g:i A') }}</dd></div>
        <div><dt>Departure</dt><dd>{{ $item['ends']->format('M j, Y · g:i A') }}</dd></div>
        <div><dt>Duration</dt><dd>{{ $booking->booking_type === 'hourly' ? round($item['starts']->diffInMinutes($item['ends'], true) / 60, 1).' hrs' : (int) $booking->check_in->diffInDays($booking->check_out, true).' nights' }}</dd></div>
        <div><dt>Room</dt><dd>{{ $booking->room?->name ?? 'Room removed' }}</dd></div>
        <div><dt>Guests</dt><dd>{{ $booking->guests }}</dd></div>
        @if($booking->room?->amenities)<div><dt>Amenities</dt><dd>{{ implode(', ', $booking->room->amenities) }}</dd></div>@endif
    </dl>
    @if($booking->special_request)<p>{{ $booking->special_request }}</p>@endif
    </section>
    <section><h3>Contact</h3><dl>
        <div><dt>Email</dt><dd>@if($item['email'])<a class="bk-inline" href="mailto:{{ $item['email'] }}">{{ $item['email'] }}</a> <button class="bk-chip" data-bk-copy="{{ $item['email'] }}" type="button">Copy</button>@else Not provided @endif</dd></div>
        <div><dt>Phone</dt><dd>@if($phone)<a class="bk-inline" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a> <button class="bk-chip" data-bk-copy="{{ $phone }}" type="button">Copy</button>@else Not provided @endif</dd></div>
    </dl></section>
    <section id="bk-drawer-payment" tabindex="-1"><h3>Payment</h3><dl>
        <div><dt>Method</dt><dd>{{ $booking->payment_method ? strtoupper($booking->payment_method) : 'Not recorded' }}</dd></div>
        <div><dt>Downpayment</dt><dd>₱{{ number_format((float) $booking->deposit_amount, 2) }} · {{ $item['verified'] ? 'Verified' : ((float) $booking->deposit_amount > 0 ? 'Awaiting verification' : 'Not required') }}</dd></div>
        <div><dt>Paid</dt><dd>₱{{ number_format($financial['paid'], 2) }}</dd></div>
        <div><dt>Refunded</dt><dd>₱{{ number_format($financial['refunds'], 2) }}</dd></div>
        <div><dt>Balance</dt><dd>₱{{ number_format($financial['outstanding'], 2) }}</dd></div>
    </dl>
    @foreach($booking->payments as $payment)
        <p>{{ strtoupper($payment->method ?? 'Payment') }} · ₱{{ number_format((float) $payment->amount, 2) }} · {{ ucfirst($payment->status) }} @if($payment->reference) · {{ $payment->reference }} @endif</p>
    @endforeach
    <a class="bk-button" href="{{ $detail }}#payment-details">Open payment record</a>
    @if($booking->payments->contains(fn ($payment) => $payment->status === 'pending' && str_contains(strtolower($payment->method ?? ''), 'gcash')))
        <form method="POST" action="{{ route('admin.bookings.payment.recheck-paymongo', $booking) }}">@csrf<button class="bk-button" type="submit">Verify with PayMongo</button></form>
    @endif
    @if($booking->status === 'cancelled' && $refund > 0 && $booking->isRefundEligible())
        <details><summary>Record refund</summary><form class="bk-refund" method="POST" action="{{ route('admin.bookings.refunds.store', $booking) }}">
            @csrf
            <p>Record this refund after completing any cash or GCash transfer separately.</p>
            <label>Amount <input name="amount" type="number" min="0.01" max="{{ number_format($refund, 2, '.', '') }}" step="0.01" required></label>
            <label>Reason <input name="reason" maxlength="500" required></label>
            <button class="bk-button bk-danger" type="submit">Record refund</button>
        </form></details>
    @endif
    </section>
    <section><h3>Timeline</h3><dl>
        @foreach(['Created'=>$booking->created_at,'Paid'=>$booking->paid_at,'Checked in'=>$booking->checked_in_at,'Checked out'=>$booking->checked_out_at] as $label=>$time)
            @if($time)<div><dt>{{ $label }}</dt><dd>{{ $time->copy()->timezone('Asia/Manila')->format('M j, Y · g:i A') }}</dd></div>@endif
        @endforeach
        @foreach($booking->activityLogs->where('event','booking_confirmed')->take(1) as $log)<div><dt>Confirmed</dt><dd>{{ $log->created_at->copy()->timezone('Asia/Manila')->format('M j, Y · g:i A') }}</dd></div>@endforeach
    </dl></section>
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
    <footer class="bk-actions">
        @if($item['primary'] === 'review')
            <button class="bk-button bk-primary" type="button" data-bk-action="status">Review status</button>
        @else
            @include('admin.partials.bookings-primary')
        @endif
        @if($item['canCancel'])<button class="bk-button bk-danger" type="button" data-bk-action="cancelled">Cancel booking</button>@endif
        <a class="bk-button" href="{{ $detail }}">Full reservation</a>
    </footer>
</article>
