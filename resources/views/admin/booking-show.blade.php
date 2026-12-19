@extends('layouts.admin')

@section('pageTitle')
Booking {{ $booking->reference }}
@endsection
@section('documentTitle')
Booking {{ $booking->reference }} · Carolina
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-booking-show-inline-1.css') }}?v={{ filemtime(public_path('css/admin-booking-show-inline-1.css')) }}">
@endpush

@section('content')
<x-admin.page-header class="admin-topbar"><div><h1>{{ $booking->reference }}</h1><p class="admin-subtitle">Created {{ $booking->created_at->format('M j, Y g:i A') }} · <span class="mini-status {{ $booking->status }}">{{ ucfirst($booking->status) }}</span></p></div></x-admin.page-header>@include('admin.partials.flash')<p><a class="booking-back-link" href="{{ $backUrl }}">← Back to {{ request()->query('from') === 'today' ? 'Today' : 'bookings' }}</a></p><section class="detail-grid"><article class="panel detail-card"><div class="panel-heading"><div><p class="admin-kicker">STAY</p><h2>Reservation</h2></div></div><dl><div><dt>Room</dt><dd>{{ $booking->room?->name ?? 'Room removed' }}</dd></div><div><dt>Guests</dt><dd>{{ $booking->guests }}</dd></div><div><dt>Check-in</dt><dd>{{ $booking->check_in_at?->format('M j, Y g:i A') ?? $booking->check_in->format('M j, Y') }}</dd></div><div><dt>Check-out</dt><dd>{{ $booking->check_out_at?->format('M j, Y g:i A') ?? $booking->check_out->format('M j, Y') }}</dd></div><div><dt>Check-in status</dt><dd>{{ $booking->checked_in_at ? 'Checked in ' . $booking->checked_in_at->format('M j, g:i A') : 'Not checked in' }}</dd></div><div><dt>Check-out status</dt><dd>{{ $booking->checked_out_at ? 'Checked out ' . $booking->checked_out_at->format('M j, g:i A') : 'Not checked out' }}</dd></div></dl></article><article class="panel detail-card"><div class="panel-heading"><div><p class="admin-kicker">GUEST</p><h2>Contact</h2></div></div><dl><div><dt>Name</dt><dd>{{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</dd></div><div><dt>Email</dt><dd>{{ $booking->guest_email ?? $booking->user?->email ?? 'Not provided' }}</dd></div><div><dt>Phone</dt><dd>@if($booking->guest_phone)<a class="admin-phone-link" href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $booking->guest_phone) }}">{{ $booking->guest_phone }}</a>@else Not provided @endif</dd></div><div><dt>Special request</dt><dd>{{ $booking->special_request ?: 'None' }}</dd></div></dl></article><article class="panel detail-card" id="payment-details"><div class="panel-heading"><div><p class="admin-kicker">FINANCE</p><h2>Recorded payments</h2></div></div><dl><div><dt>Booking value</dt><dd>₱{{ number_format($financial['booking_value'], 2) }}</dd></div><div><dt>30% downpayment</dt><dd>@if((float) $booking->deposit_amount > 0)₱{{ number_format((float) $booking->deposit_amount, 2) }} · {{ $booking->deposit_status === 'verified' || $booking->deposit_verified_at ? 'Verified' : 'Awaiting' }}@else Not required @endif</dd></div><div><dt>Payments collected</dt><dd>₱{{ number_format($financial['paid'], 2) }}</dd></div>
@if($checkoutExtraTotal > 0)
    <div><dt>Extra payments at checkout (included above)</dt><dd>₱{{ number_format($checkoutExtraTotal, 2) }}</dd></div>
@endif
<div><dt>Refunds recorded</dt><dd>₱{{ number_format($financial['refunds'], 2) }}</dd></div><div><dt>Net collected</dt><dd>₱{{ number_format($financial['net_collected'], 2) }}</dd></div><div><dt>Outstanding balance</dt><dd>₱{{ number_format($financial['outstanding'], 2) }}</dd></div></dl></article><article class="panel detail-card"><div class="panel-heading"><div><p class="admin-kicker">PAYMENT ENTRY</p><h2>Record a payment</h2></div></div>
@if($booking->status !== 'cancelled' && $financial['outstanding'] > 0)
    @php($depositTarget = (float) $booking->deposit_amount > 0 ? min((float) $booking->deposit_amount, (float) $booking->total_amount) : (float) $booking->total_amount)
    @php($minimumDue = $booking->deposit_status === 'verified' || $booking->deposit_verified_at ? $financial['outstanding'] : min($financial['outstanding'], max(0, $depositTarget - $financial['net_collected'])))
    @if((float) $booking->deposit_amount > 0 && $booking->deposit_status !== 'verified' && ! $booking->deposit_verified_at)
        <p class="booking-note">Record at least the remaining downpayment of ₱{{ number_format($minimumDue, 2) }}. The booking will be confirmed automatically after the payment is recorded if the room is still available.</p>
    @else
        <p class="booking-note">Outstanding balance: ₱{{ number_format($financial['outstanding'], 2) }}. Record each cash or GCash amount received at the property.</p>
    @endif
    <form id="record-payment" method="POST" action="{{ route('admin.bookings.payment', $booking) }}" class="detail-payment-form">
        @csrf @method('PATCH')
        <label>Payment method<select name="payment_method" required><option value="cash">Cash</option><option value="gcash">GCash received at property</option></select></label>
        <label>Amount received<input type="number" name="amount" min="0.01" max="{{ number_format($financial['outstanding'], 2, '.', '') }}" step="0.01" value="{{ number_format($minimumDue, 2, '.', '') }}" required></label>
        <label>Reference (optional)<input name="payment_reference" maxlength="100" placeholder="Receipt or transaction number"></label>
        <label>Staff note (optional)<textarea name="notes" maxlength="500" rows="2" placeholder="Payment details"></textarea></label>
        <button class="status-select confirmed" type="submit">Record payment</button>
    </form>
@elseif($booking->status === 'cancelled')
    <p class="empty-copy">Cancelled reservations cannot receive new payments.</p>
@else
    <p class="empty-copy">The booking has no outstanding balance.</p>
@endif
<div class="payment-ledger">@forelse($booking->payments->sortByDesc('id') as $payment)<p class="booking-note"><b>₱{{ number_format((float) $payment->amount, 2) }} · {{ strtoupper($payment->method) }} · {{ ucfirst($payment->status) }}</b><br>{{ $payment->paid_at?->format('M j, Y g:i A') ?? 'Not paid yet' }} · {{ $payment->recordedBy?->name ?? (str_starts_with((string) $payment->reference, 'paymongo:') ? 'PayMongo' : 'System') }}@if($payment->reference && ! str_starts_with((string) $payment->reference, 'paymongo:'))<br>Reference: {{ $payment->reference }}@endif @if($payment->notes)<br>{{ $payment->notes }}@endif</p>@empty<p class="empty-copy">No payment records yet.</p>@endforelse</div></article>
@if($booking->status === 'confirmed' && $booking->checked_in_at && ! $booking->checked_out_at)
<article class="panel detail-card" id="stay-extension"><div class="panel-heading"><div><p class="admin-kicker">STAY TIME</p><h2>Extend stay hours</h2></div></div><p class="booking-note">₱{{ number_format(\App\Support\StayPricing::EXTRA_HOUR_RATE, 0) }} per additional hour. Availability and the two-hour cleaning period are checked before saving. Record payment separately.</p><form method="POST" action="{{ route('admin.bookings.extend', $booking) }}" class="detail-payment-form">@csrf<label>Additional hours<input type="number" name="hours" min="1" max="168" step="1" value="{{ old('hours', 1) }}" required></label>@error('extension')<p class="booking-note" role="alert">{{ $message }}</p>@enderror @error('hours')<p class="booking-note" role="alert">{{ $message }}</p>@enderror<button class="status-select confirmed" type="submit">Add hours</button></form></article>
@endif</section>
@endsection
