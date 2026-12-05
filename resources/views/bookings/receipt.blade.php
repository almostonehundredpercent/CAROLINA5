@extends('layouts.app')

@section('content')
@php
    $expiredHold = $booking->hasExpiredHold() || $booking->isExpiredHoldRecord();
    $unavailable = $expiredHold || $booking->status === 'cancelled';
    $paymentComplete = in_array($booking->payment_status, ['paid', 'refunded'], true);
    $depositTarget = (float) $booking->deposit_amount > 0 ? min((float) $booking->deposit_amount, (float) $booking->total_amount) : (float) $booking->total_amount;
    $hasDeposit = (float) $booking->deposit_amount > 0;
    $depositVerified = $booking->deposit_status === 'verified' || (bool) $booking->deposit_verified_at;
    $amountPaid = max(0, round((float) $financial['net_collected'], 2));
    if ($amountPaid < 0.01 && $booking->payment_status === 'paid') $amountPaid = (float) $booking->total_amount;
    elseif ($amountPaid < 0.01 && $depositVerified) $amountPaid = $depositTarget;
    $paidInFull = $booking->payment_status === 'paid' || $amountPaid + 0.01 >= (float) $booking->total_amount;
    $remainingBalance = $paidInFull ? 0 : round(max(0, (float) $financial['outstanding']), 2);
    $amountDueNow = $depositVerified ? 0 : round(min($financial['outstanding'], max(0, $depositTarget - $financial['net_collected'])), 2);
    $fullPaymentAmount = round((float) $financial['outstanding'], 2);
    $selectedPaymentOption = $activePayMongoCheckout && abs((float) $activePayMongoCheckout->amount - $fullPaymentAmount) < 0.01 ? 'full' : 'deposit';
    $canPayOnline = ! $unavailable && ! $paymentComplete && ! $depositVerified && $amountDueNow > 0;
    $latestPayment = $booking->payments->whereIn('status', ['paid', 'refunded'])->sortByDesc('id')->first();
    $paymentMethod = $latestPayment?->method ?? ($amountPaid > 0 ? $booking->payment_method : null);
    $paymentMethodLabel = match ($paymentMethod) {
        'gcash' => 'GCash via PayMongo',
        'cash' => 'Cash',
        null => $activePayMongoCheckout ? 'GCash via PayMongo · pending' : 'Not paid yet',
        default => strtoupper((string) $paymentMethod),
    };
    $paymentModeLabel = $booking->payment_status === 'refunded'
        ? 'Refund recorded'
        : ($amountPaid > 0
            ? ($paidInFull ? 'Full payment' : ($hasDeposit ? 'Downpayment' : 'Partial payment'))
            : ($hasDeposit ? ($selectedPaymentOption === 'full' ? 'Full payment selected' : 'Downpayment selected') : 'Full payment selected'));
    $temporaryHold = ! $unavailable && $booking->status === 'pending' && ! $booking->hasProtectedInventory();
    $holdDeadline = $temporaryHold ? $booking->holdDeadline() : null;
    $remainingHoldSeconds = $holdDeadline ? max(0, $holdDeadline->timestamp - now()->timestamp) : 0;
    $extraHours = (int) data_get($booking->add_ons, 'extra_hours', 0);
    $baseHours = max(0, (int) ($booking->hours ?? 0) - $extraHours);
    $stayTypeLabel = $baseHours === 720 ? '1 month' : ($baseHours > 0 ? $baseHours . ' hours' : 'Hourly stay');
    if ($extraHours > 0) $stayTypeLabel .= ' + ' . $extraHours . ' extra hour' . ($extraHours === 1 ? '' : 's');
    $extraGuests = max(0, (int) $booking->guests - 2);
@endphp
<style>
    .receipt-page>.booking-context-box{max-width:1120px;margin:0 auto 18px;text-align:left}
    .confirmation.receipt-page{width:min(100%,1260px);max-width:1260px;padding:24px 28px 42px;text-align:center}
    .receipt-page>.eyebrow{margin-bottom:6px}
    .receipt-page>h1{max-width:1120px;margin:0 auto 6px;font-size:clamp(2.2rem,3.5vw,3.25rem);line-height:1.02}
    .receipt-page>h1+p{max-width:900px;margin:0 auto 18px;font-size:.95rem;line-height:1.45}
    .receipt-layout{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(320px,.8fr);align-items:start;gap:16px;max-width:1120px;margin:0 auto 18px;text-align:left}
    .receipt-card,.receipt-summary{width:100%;max-width:none;margin:0;text-align:left}
    .receipt-card{grid-template-columns:repeat(2,minmax(0,1fr));align-content:start;gap:13px 16px;padding:18px;border:2px solid #d99223;border-radius:14px;background:linear-gradient(135deg,#fff8eb,#fffdf9);box-shadow:0 12px 30px rgba(104,64,16,.1)}
    .receipt-card .receipt-details-title{grid-column:1/-1;margin:0 0 2px;font:700 1.05rem 'DM Sans',sans-serif;color:var(--ink)}
    .receipt-card .receipt-reference{grid-column:1/-1;padding-bottom:10px;border-bottom:1px solid var(--line)}
    .receipt-card>div:not(.receipt-reference){padding-bottom:8px;border-bottom:1px solid var(--line)}
    .receipt-card small{margin-bottom:3px;font-size:.75rem}
    .receipt-card b{font-size:.9rem;line-height:1.4}
    .receipt-summary{padding:20px;border:1px solid #e3b35d;border-radius:14px;background:linear-gradient(135deg,#fff8eb,#fffdf9);box-shadow:0 12px 30px rgba(104,64,16,.08)}
    .receipt-payment-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}
    .receipt-payment-heading>span:first-child{color:#935300;font-size:.72rem;font-weight:800;letter-spacing:.12em}
    .receipt-payment-title{margin:0 0 14px;color:var(--ink);font-size:1.25rem}
    .receipt-payment-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 16px;margin:0 0 12px}
    .receipt-payment-facts>div{display:grid;align-content:start;gap:3px;min-width:0;padding:8px 0;border-bottom:1px solid rgba(116,81,42,.16)}
    .receipt-payment-facts small{color:var(--muted);font-size:.72rem}
    .receipt-payment-facts b{color:var(--ink);font-size:.86rem;overflow-wrap:anywhere}
    .receipt-status{display:inline-flex;padding:7px 11px;border-radius:999px;background:#fff0d4;color:#805000;font-size:.78rem;font-weight:800}
    .receipt-status.paid{background:#dcfce7;color:#166534}
    .receipt-note{margin:0;color:var(--muted);line-height:1.55}
    .receipt-hold-alert{margin:12px 0 0;padding:12px 14px;border:1px solid #e9c17e;border-radius:9px;background:#fff3d9;color:#65400d}
    .receipt-hold-alert>p{margin:5px 0 0;font-size:.9rem;line-height:1.5}
    .receipt-hold-alert strong{color:#50320b}
    .paymongo-submit{display:flex;align-items:center;justify-content:center;gap:9px;width:100%;min-height:52px;margin-top:12px;padding:12px 18px;border-color:#9b5700;background:#9b5700;color:#f6f1e9;font-size:1rem;font-weight:800}
    .paymongo-submit:hover{border-color:#874b00;background:#874b00;color:#f6f1e9}
    .paymongo-submit:disabled{cursor:wait;opacity:.82}
    .payment-options{display:grid;gap:9px;margin:14px 0 4px}
    .payment-option{display:flex;align-items:flex-start;gap:10px;padding:12px;border:1px solid var(--line);border-radius:10px;background:rgba(255,255,255,.55);cursor:pointer}
    .payment-option:has(input:checked){border-color:#c98216;box-shadow:0 0 0 1px #c98216}
    .payment-option input{margin:3px 0 0;accent-color:#bd7100}
    .payment-option span{display:grid;gap:3px;min-width:0}
    .payment-option strong{color:var(--ink)}
    .payment-option small{color:var(--muted);line-height:1.4}
    .pending-checkout-note{margin:10px 0 0;padding:10px 12px;border:1px solid #dfbd81;border-radius:9px;background:#fff5df;color:#684512;font-size:.88rem;line-height:1.45}
    .paymongo-spinner{display:none;width:17px;height:17px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:paymongo-spin .7s linear infinite}
    .paymongo-submit[aria-busy="true"] .paymongo-spinner{display:inline-block}
    .paymongo-loading-message{display:none;margin:9px 0 0;color:var(--muted);font-size:.9rem}
    .paymongo-loading-message.visible{display:block}
    .paymongo-loading-message.error{color:#b42318;font-weight:600}
    .dark-mode .receipt-summary{border-color:#80602e;background:linear-gradient(145deg,#33271c,#251d17);box-shadow:0 16px 32px rgba(0,0,0,.24)}
    .dark-mode .receipt-payment-heading>span:first-child{color:#ffc16b}
    .dark-mode .receipt-note{color:#d4c3b2}
    .dark-mode .receipt-payment-facts b{color:#fff4e8}
    .dark-mode .receipt-status.paid{background:#17432b;color:#b7f7c5}
    .dark-mode .receipt-card{border-color:#80602e;background:linear-gradient(145deg,#33271c,#251d17);box-shadow:0 16px 32px rgba(0,0,0,.24)}
    .dark-mode .receipt-hold-alert{border-color:#8b622b;background:#3c2d1a;color:#f3d8a7}
    .dark-mode .receipt-hold-alert strong{color:#ffe1a9}
    .dark-mode .payment-option{border-color:#574638;background:#211a15}
    .dark-mode .payment-option:has(input:checked){border-color:#d99223;box-shadow:0 0 0 1px #d99223}
    .dark-mode .payment-option strong{color:#fff4e8}
    .dark-mode .payment-option small{color:#d4c3b2}
    .dark-mode .pending-checkout-note{border-color:#805d2d;background:#382b1c;color:#f6dcae}
    @keyframes paymongo-spin{to{transform:rotate(360deg)}}
    @media(prefers-reduced-motion:reduce){.paymongo-spinner{animation-duration:1.8s}}
    .receipt-actions{margin:14px auto 0}
    .receipt-success-modal{width:min(470px,calc(100% - 32px));max-width:none;max-height:min(90dvh,760px);margin:auto;padding:30px;border:1px solid #e3b35d;border-radius:20px;background:var(--paper);color:var(--ink);text-align:center;box-shadow:0 28px 90px rgba(0,0,0,.48)}
    .receipt-success-modal::backdrop{background:rgba(15,11,8,.76);backdrop-filter:blur(4px)}
    .receipt-success-dismiss{display:flex;justify-content:flex-end;margin:-13px -13px 3px}
    .receipt-success-dismiss button{width:34px;height:34px;border:1px solid var(--line);border-radius:50%;background:transparent;color:var(--muted);font-size:1.3rem;cursor:pointer}
    .receipt-success-icon{display:grid;place-items:center;width:54px;height:54px;margin:0 auto 14px;border-radius:50%;background:#bd7100;color:#fff;font-size:1.8rem;font-weight:800}
    .receipt-success-modal h2{margin:0 0 9px;color:var(--ink);font:700 1.65rem/1.15 'DM Sans',sans-serif}
    .receipt-success-modal p{margin:0;color:var(--muted);font-size:.96rem;line-height:1.55}
    .receipt-success-reference{display:flex;align-items:center;justify-content:center;flex-wrap:wrap;gap:8px;margin-top:14px!important;font-size:.82rem!important}
    .receipt-success-reference strong{color:var(--ink);letter-spacing:.04em}
    .receipt-copy-reference{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:36px;padding:6px 10px;border:1px solid var(--line);border-radius:8px;background:var(--sand);color:var(--ink);font:700 .78rem/1 'DM Sans',sans-serif;cursor:pointer;transition:background-color .16s ease,border-color .16s ease}
    .receipt-copy-reference:hover{background:var(--surface)}
    .receipt-copy-reference:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
    .receipt-copy-reference svg{width:15px;height:15px;flex:0 0 auto}
    .receipt-copy-status{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
    .receipt-success-actions{display:grid;gap:9px;margin-top:22px}
    .receipt-success-actions .button{width:100%;min-height:48px;justify-content:center;margin:0}
    .dark-mode .receipt-success-modal{border-color:#80602e;background:#211a15;color:#fff4e8}
    .dark-mode .receipt-success-icon{background:#d99223;color:#21170e}
    .dark-mode .receipt-success-dismiss button{border-color:#574638;color:#d4c3b2}
    .dark-mode .receipt-success-modal h2,.dark-mode .receipt-success-reference strong{color:#fff4e8}
    .dark-mode .receipt-copy-reference{border-color:#80602e;background:#33271c;color:#fff4e8}
    .dark-mode .receipt-copy-reference:hover{background:#463627}
    @media(max-width:900px){.receipt-layout{grid-template-columns:minmax(0,1fr) minmax(280px,.85fr);gap:12px}}
    @media(max-width:800px){.confirmation.receipt-page{padding:34px 20px 42px}.receipt-page>h1{font-size:clamp(2.15rem,6vw,3rem)}.receipt-layout{grid-template-columns:1fr;max-width:700px}.receipt-card{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:600px){.confirmation.receipt-page{padding:24px 16px 34px}.receipt-page>h1{font-size:clamp(2rem,9vw,2.6rem)}.receipt-summary{padding:17px}.receipt-summary-grid,.receipt-payment-facts{grid-template-columns:1fr}.receipt-payment-heading{align-items:flex-start}.receipt-hold-alert{padding:11px 12px}.receipt-card{padding:16px;gap:11px 12px}.receipt-card b{overflow-wrap:anywhere}}
    .confirmation.receipt-page{width:min(100%,1160px);max-width:1160px;margin:0 auto;padding:34px clamp(16px,3vw,36px) 52px;text-align:left}
    .receipt-page>.eyebrow,.receipt-page>h1,.receipt-page>h1+p{display:block;max-width:1080px;margin-left:auto;margin-right:auto;text-align:left}
    .receipt-page>.eyebrow{margin-bottom:8px}
    .receipt-page>h1{margin-bottom:8px;font-size:clamp(2.2rem,4.6vw,3.5rem);line-height:1.04}
    .receipt-page>h1+p{margin-bottom:22px;font-size:1rem;line-height:1.55}
    .receipt-unified-card{width:min(100%,1080px);margin:0 auto 18px;overflow:hidden;border:1px solid #6c4c27;border-radius:20px;background:linear-gradient(145deg,#fff9ef,#fffdf9);box-shadow:0 16px 38px rgba(54,34,15,.12);color:var(--ink)}
    .receipt-booking-context{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:15px 22px;border-bottom:1px solid rgba(116,81,42,.2);background:linear-gradient(100deg,#f4e6d0,#fff8eb)}
    .receipt-back-link{display:inline-flex;align-items:center;gap:8px;flex:0 0 auto;color:#4e3822;font-size:.88rem;font-weight:750;text-decoration:none}
    .receipt-back-link:hover{text-decoration:underline;text-underline-offset:3px}
    .receipt-context-identifiers{display:flex;justify-content:flex-end;gap:22px}
    .receipt-context-identifiers>div{display:grid;gap:3px;min-width:0}
    .receipt-context-identifiers small{color:#80684b;font-size:.65rem;font-weight:800;letter-spacing:.1em}
    .receipt-context-identifiers b{color:#302317;font-size:.85rem;overflow-wrap:anywhere}
    .receipt-layout{grid-template-columns:minmax(0,1.35fr) minmax(250px,.75fr);gap:0;max-width:none;margin:0;text-align:left}
    .receipt-summary{padding:24px;border:0;border-radius:0;background:transparent;box-shadow:none}
    .receipt-pay-now{display:flex;align-items:center;justify-content:space-between;gap:14px;margin:0 0 12px;padding:13px 15px;border:1px solid #dfb16b;border-radius:11px;background:#fff2dc}
    .receipt-pay-now>div{display:grid;gap:3px;min-width:0}
    .receipt-pay-now small{color:#765e41;font-size:.76rem;line-height:1.35}
    .receipt-pay-now b{color:#7d4300;font-size:clamp(1.7rem,3vw,2.1rem);line-height:1.05;letter-spacing:-.025em;overflow-wrap:anywhere}
    .receipt-financial-breakdown{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 18px;margin:0 0 10px}
    .receipt-financial-item{display:grid;align-content:start;gap:3px;min-width:0;padding:9px 0;border-bottom:1px solid rgba(116,81,42,.16)}
    .receipt-financial-item small{color:var(--muted);font-size:.72rem;line-height:1.35}
    .receipt-financial-item b{color:var(--ink);font-size:.9rem;line-height:1.3;overflow-wrap:anywhere}
    .receipt-financial-item .receipt-financial-note{font-size:.7rem}
    .payment-options{grid-template-columns:repeat(2,minmax(0,1fr));margin:12px 0 4px}
    .receipt-stay-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-content:start;gap:13px 16px;margin:0;padding:24px;border:0;border-left:1px solid rgba(116,81,42,.2);border-radius:0;background:rgba(245,232,212,.42);box-shadow:none;text-align:left}
    .receipt-stay-details .receipt-details-title{grid-column:1/-1;margin:0 0 2px;color:var(--ink);font:700 1.15rem 'DM Sans',sans-serif}
    .receipt-stay-details>div{min-width:0;padding:0 0 10px;border-bottom:1px solid rgba(116,81,42,.16)}
    .receipt-stay-details small{display:block;margin-bottom:4px;color:var(--muted);font-size:.73rem}
    .receipt-stay-details b{display:block;color:var(--ink);font-size:.88rem;line-height:1.45;overflow-wrap:anywhere}
    .receipt-actions{width:min(100%,1080px);margin:0 auto;justify-content:flex-start}
    .receipt-actions .receipt-home-link{border:1px solid #773c12;background:#773c12;color:#f6f1e9}
    .receipt-actions .receipt-home-link:hover{border-color:#63310e;background:#63310e;color:#fffaf3}
    .receipt-actions .receipt-home-link:focus-visible{outline:3px solid #c97900;outline-offset:3px}
    .dark-mode .receipt-unified-card{border-color:#60472f;background:linear-gradient(145deg,#261e18,#1d1713);color:#fff4e8;box-shadow:0 18px 42px rgba(0,0,0,.24)}
    .dark-mode .receipt-booking-context{border-color:#4b3930;background:linear-gradient(100deg,#30251f,#261e18)}
    .dark-mode .receipt-back-link,.dark-mode .receipt-context-identifiers b,.dark-mode .receipt-stay-details .receipt-details-title,.dark-mode .receipt-stay-details b{color:#fff4e8}
    .dark-mode .receipt-context-identifiers small{color:#d0ae7b}
    .dark-mode .receipt-summary{background:transparent}
    .dark-mode .receipt-pay-now{border-color:#80602e;background:#382b1c}
    .dark-mode .receipt-pay-now small,.dark-mode .receipt-financial-item small,.dark-mode .receipt-payment-facts small,.dark-mode .receipt-stay-details small{color:#d4c3b2}
    .dark-mode .receipt-pay-now b{color:#ffd18a}
    .dark-mode .receipt-financial-item{border-color:#4b3930}
    .dark-mode .receipt-financial-item b,.dark-mode .receipt-payment-facts b{color:#fff4e8}
    .dark-mode .receipt-stay-details{border-color:#4b3930;background:rgba(255,255,255,.025)}
    .dark-mode .receipt-stay-details>div{border-color:#4b3930}
    @media(max-width:900px){.receipt-layout{grid-template-columns:1fr}.receipt-stay-details{border-top:1px solid rgba(116,81,42,.2);border-left:0}.dark-mode .receipt-stay-details{border-top-color:#4b3930}}
    @media(max-width:600px){.confirmation.receipt-page{padding:26px 14px 36px}.receipt-page>h1{font-size:clamp(2rem,9vw,2.65rem)}.receipt-page>h1+p{margin-bottom:16px}.receipt-unified-card{border-radius:15px}.receipt-booking-context{align-items:stretch;flex-direction:column;gap:12px;padding:15px}.receipt-context-identifiers{justify-content:flex-start;gap:16px}.receipt-context-identifiers>div{flex:1}.receipt-summary{padding:17px}.receipt-financial-breakdown{grid-template-columns:repeat(2,minmax(0,1fr));gap:0 14px}.receipt-financial-item{padding:8px 0}.receipt-stay-details{grid-template-columns:1fr 1fr;padding:17px}.payment-options{grid-template-columns:1fr}.receipt-actions{justify-content:stretch}.receipt-actions .button{flex:1 1 100%}}
</style>
<section class="confirmation receipt-page">
    <span class="eyebrow">{{ $booking->payment_status === 'refunded' ? 'REFUND RECORD' : ($booking->payment_status === 'paid' ? 'PAYMENT RECEIPT' : ($booking->status === 'confirmed' ? 'BOOKING CONFIRMED' : 'REQUEST RECEIVED')) }}</span>
    <h1>{{ $expiredHold ? 'Reservation hold expired' : ($booking->status === 'confirmed' ? 'Your reservation is confirmed.' : ($booking->status === 'cancelled' ? 'This reservation was cancelled.' : 'Your reservation request is in.')) }}</h1>
    <p>@if($unavailable)This request no longer reserves the room. Choose another available stay or contact Carolina for help. This page keeps your booking and payment details for your records.@elseif($booking->status === 'confirmed')Carolina has confirmed your reservation.@else Keep your reference below. A verified downpayment or full payment automatically confirms your booking if the room remains available. Unpaid requests may still need staff approval.@endif</p>

    <article class="receipt-unified-card">
    <header class="receipt-booking-context">
        <x-site-back-link :href="auth()->check() && auth()->id() === $booking->user_id ? route('bookings.index', ['section' => 'bookings']) : (session('guest_booking_reference') === $booking->reference ? route('bookings.confirmation', $booking) : route('bookings.lookup') )" :label="auth()->check() && auth()->id() === $booking->user_id ? 'Back to my bookings' : (session('guest_booking_reference') === $booking->reference ? 'Back to booking details' : 'Back to find booking')" class="receipt-back-link" />
        <div class="receipt-context-identifiers">
            <div><small>ROOM</small><b>{{ $booking->room?->name ?? 'Room unavailable' }}</b></div>
            <div><small>BOOKING REFERENCE</small><b>{{ $booking->reference }}</b></div>
        </div>
    </header>
    <div class="receipt-layout">
    <section class="receipt-summary receipt-payment-primary">
        <div class="receipt-payment-heading">
            <span>PAYMENT</span>
            <span class="receipt-status {{ $booking->payment_status ?? 'pending' }}">{{ $expiredHold ? 'Hold expired' : 'Payment ' . ucfirst($booking->payment_status ?? 'pending') }}</span>
        </div>
        <h2 class="receipt-payment-title">{{ $booking->payment_status === 'paid' ? 'Payment recorded' : ($booking->payment_status === 'refunded' ? 'Refund recorded' : ($depositVerified ? 'Downpayment received' : ($unavailable ? 'Payment summary' : ($hasDeposit ? 'Complete your downpayment' : 'Complete your payment')))) }}</h2>
        @if($canPayOnline)
            <div class="receipt-pay-now" aria-label="Selected payment amount">
                <div><small>Amount to pay now</small><b id="selected-payment-amount" aria-live="polite">₱{{ number_format($hasDeposit && $selectedPaymentOption === 'full' ? $fullPaymentAmount : $amountDueNow, 2) }}</b></div>
            </div>
        @endif
        <div class="receipt-financial-breakdown" aria-label="Payment summary">
            <div class="receipt-financial-item"><small>Booking total</small><b>₱{{ number_format($booking->total_amount, 2) }}</b>@if($booking->discount_amount > 0)<small class="receipt-financial-note"><s>₱{{ number_format($booking->original_amount, 2) }}</s> · {{ $booking->promo_code }} saved ₱{{ number_format($booking->discount_amount, 2) }}</small>@endif</div>
            <div class="receipt-financial-item"><small>Package rate when booked</small><b>{{ $booking->room_rate_at_booking !== null ? '₱'.number_format((float) $booking->room_rate_at_booking, 2) : 'Not recorded' }}</b><small class="receipt-financial-note">{{ $booking->booking_type === 'hourly' ? $stayTypeLabel . ' · ' . ($booking->cooling_type === 'fan' ? 'fan' : 'air-conditioned') : ($booking->room?->rate_label ?? 'Rate') }}</small></div>
            @if($extraGuests > 0)<div class="receipt-financial-item"><small>Additional guests</small><b>₱{{ number_format($extraGuests * \App\Support\StayPricing::EXTRA_GUEST_RATE, 2) }}</b><small class="receipt-financial-note">{{ $extraGuests }} extra guest{{ $extraGuests === 1 ? '' : 's' }} · ₱300 each</small></div>@endif
            @if($extraHours > 0)<div class="receipt-financial-item"><small>Added stay time</small><b>₱{{ number_format($extraHours * \App\Support\StayPricing::EXTRA_HOUR_RATE, 2) }}</b><small class="receipt-financial-note">{{ $extraHours }} extra hour{{ $extraHours === 1 ? '' : 's' }} · ₱100 each</small></div>@endif
            <div class="receipt-financial-item">
                @if($booking->payment_status === 'refunded')
                    <small>Refund recorded</small><b>₱{{ number_format((float) $financial['refunds'], 2) }}</b><small class="receipt-financial-note">{{ strtoupper($booking->payment_method ?? 'payment') }} refund</small>
                @else
                    <small>Amount paid</small><b>₱{{ number_format($amountPaid, 2) }}</b><small class="receipt-financial-note">{{ $paidInFull ? 'Paid in full' : ($amountPaid > 0 ? 'Payment received' : 'No payment received yet') }}</small>
                @endif
            </div>
            <div class="receipt-financial-item"><small>{{ $booking->payment_status === 'refunded' ? 'Balance after refund' : 'Remaining balance' }}</small><b>₱{{ number_format($remainingBalance, 2) }}</b><small class="receipt-financial-note">@if($paidInFull)Paid in full.@elseif($booking->payment_status === 'refunded')Refund recorded.@elseif($booking->status === 'cancelled')No balance is due on this cancelled reservation.@elseif($unavailable)This expired reservation is inactive; contact Carolina before making another payment.@elseif($depositVerified)Due at the property after the booking is confirmed.@else Remaining amount for this reservation.@endif</small></div>
        </div>
        <div class="receipt-payment-facts" aria-label="Payment details">
            <div><small>Payment option</small><b id="payment-option-label">{{ $paymentModeLabel }}</b></div>
            <div><small>Payment method</small><b>{{ $paymentMethodLabel }}</b></div>
        </div>
        @if($temporaryHold)
            <div class="receipt-hold-alert" role="note">
                <strong>{{ \App\Models\Booking::holdMinutes() }}-minute payment window</strong>
                <p>Your room is held for up to {{ \App\Models\Booking::holdMinutes() }} minutes, until <strong>{{ $holdDeadline->copy()->timezone('Asia/Manila')->format('M j, Y, g:i A') }} Philippine time</strong>. If payment is not recorded by then, the room will be released.</p>
                <p data-hold-countdown data-deadline="{{ $holdDeadline->timestamp }}" data-server-now="{{ now()->timestamp }}" data-remaining-seconds="{{ $remainingHoldSeconds }}" role="status" aria-live="polite">Time remaining: <strong data-countdown-value>{{ intdiv($remainingHoldSeconds, 60) }}m {{ str_pad((string) ($remainingHoldSeconds % 60), 2, '0', STR_PAD_LEFT) }}s</strong>.</p>
            </div>
        @elseif($canPayOnline && $booking->status === 'confirmed')
            <div class="receipt-hold-alert receipt-payment-window-info" role="note">
                <strong>{{ $depositVerified ? 'Your booking is confirmed after downpayment verification' : 'The 30-minute hold does not apply to this confirmed booking' }}</strong>
                <p>{{ $depositVerified ? 'The remaining balance is due at the property.' : 'This limit applies only to unpaid requests awaiting confirmation.' }}</p>
            </div>
        @endif
        @if($canPayOnline && $activePayMongoCheckout)
            <p class="pending-checkout-note" role="status">A PayMongo checkout for <strong>₱{{ number_format((float) $activePayMongoCheckout->amount, 2) }}</strong> is already active. Continue that checkout, or wait for it to expire before starting a checkout for a different amount.</p>
        @endif
        @if($canPayOnline)
            <form id="paymongo-checkout-form" method="POST" action="{{ route('bookings.paymongo.start', $booking) }}" data-no-loading>
                @csrf
                @if($hasDeposit)
                    <div class="payment-options" role="radiogroup" aria-label="Choose how much to pay now">
                        <label class="payment-option">
                            <input type="radio" name="payment_option" value="deposit" {{ $selectedPaymentOption === 'deposit' ? 'checked' : '' }}>
                            <span><strong>Pay 30% downpayment · ₱{{ number_format($amountDueNow, 2) }}</strong><small>A verified downpayment automatically confirms your booking if the room is available. Pay the remaining balance at the property.</small></span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_option" value="full" {{ $selectedPaymentOption === 'full' ? 'checked' : '' }}>
                            <span><strong>Pay in full · ₱{{ number_format($fullPaymentAmount, 2) }}</strong><small>After PayMongo verifies the full amount, the booking is confirmed automatically if the room is still available.</small></span>
                        </label>
                    </div>
                @endif
                <button class="button paymongo-submit" type="submit" aria-busy="false" data-loading-text="Opening the secure PayMongo checkout…">
                    <span class="paymongo-spinner" aria-hidden="true"></span>
                    <span class="paymongo-submit-label">{{ $hasDeposit ? ($selectedPaymentOption === 'full' ? 'Pay in full' : 'Pay downpayment') : 'Pay' }} ₱{{ number_format($hasDeposit && $selectedPaymentOption === 'full' ? $fullPaymentAmount : $amountDueNow, 2) }} with GCash</span>
                    <span class="paymongo-submit-arrow" aria-hidden="true">→</span>
                </button>
                <p id="paymongo-loading-message" class="paymongo-loading-message" role="status" aria-live="polite">Connecting to PayMongo securely… Keep this page open.</p>
                <small style="display:block;margin-top:9px;color:var(--muted)">For thesis testing only. No real money is collected.</small>
            </form>
        @endif
        @if($booking->payment_status === 'partial' || ($depositVerified && ! $paymentComplete))
            @if($unavailable)
                <p class="receipt-note"><strong>Reservation is no longer active.</strong> Contact Carolina to resolve this payment before making another.</p>
            @else
                <p class="receipt-note"><strong>{{ $depositVerified ? 'Downpayment received.' : 'Partial payment recorded.' }}</strong> @if($booking->status === 'confirmed')Your booking is confirmed automatically after the downpayment clears.@elseif($depositVerified)Your downpayment is verified. Contact Carolina if your booking still shows as pending.@else The payment has not reached the required downpayment amount, so the booking is still pending.@endif @if($depositVerified)The remaining balance shown above is due at the property.@endif</p>
            @endif
        @elseif($booking->payment_status === 'paid')
            <p class="receipt-note"><strong>Payment recorded.</strong> {{ $unavailable ? 'The room was not re-reserved. Contact staff to resolve this payment before making another one.' : ($booking->status === 'confirmed' ? 'Your reservation is confirmed.' : 'Your slot remains reserved while staff reviews your request.') }}</p>
            <p class="receipt-note">Paid via {{ strtoupper($booking->payment_method ?? 'payment') }}@if($booking->paid_at) on {{ $booking->paid_at->format('M j, Y g:i A') }}@endif.</p>
        @elseif($booking->payment_status === 'refunded')
            <p class="receipt-note">This page keeps your booking and payment details for your records.</p>
            <p class="receipt-note" style="margin-top:16px"><strong>Refund recorded.</strong> Your {{ strtoupper($booking->payment_method ?? 'payment') }} refund was recorded @if($booking->paid_at) on {{ $booking->paid_at->format('M j, Y g:i A') }}@endif.</p>
        @elseif($unavailable)
            <p class="receipt-note">Contact staff before making another payment for this request.</p>
        @else
            <p class="receipt-note">Please keep your reference number. Carolina will review your reservation and contact you with any next steps.</p>
        @endif
    </section>

    <section class="receipt-stay-details" aria-labelledby="receipt-stay-title">
        <h2 class="receipt-details-title" id="receipt-stay-title">Stay details</h2>
        <div><small>Stay type</small><b>{{ $booking->booking_type === 'hourly' ? $stayTypeLabel : $booking->nights . ' night' . ($booking->nights === 1 ? '' : 's') }}</b></div>
        @if($booking->booking_type === 'hourly' && $booking->cooling_type)<div><small>Cooling</small><b>{{ $booking->cooling_type === 'fan' ? 'Fan' : 'Air-conditioned' }}</b></div>@endif
        <div><small>Stay</small><b>{{ $booking->check_in_at && $booking->check_out_at ? $booking->check_in_at->format('M j, g A') . ' – ' . $booking->check_out_at->format('M j, g A') : $booking->check_in->format('M j') . ' – ' . $booking->check_out->format('M j, Y') }}</b></div>
        <div><small>Guests</small><b>{{ $booking->guests }} total{{ $booking->children_count ? ' · ' . $booking->children_count . ' child' . ($booking->children_count > 1 ? 'ren' : '') : '' }}</b></div>
        <div><small>Pets</small><b>{{ $booking->pets_count ? $booking->pets_count . ' pet' . ($booking->pets_count > 1 ? 's' : '') : 'None' }}</b></div>
    </section>
    </div>
    </article>
    <div class="receipt-actions">
        <a class="button receipt-home-link" href="{{ route('home') }}">Back to home</a>
    </div>
</section>
@if(session('booking_payment_success'))
<dialog class="receipt-success-modal" id="receipt-success-modal" aria-labelledby="receipt-success-title" aria-describedby="receipt-success-copy">
    <form method="dialog" class="receipt-success-dismiss"><button type="submit" aria-label="Close confirmation">×</button></form>
    <div class="receipt-success-icon" aria-hidden="true">✓</div>
    <h2 id="receipt-success-title">Booking received!</h2>
    <p id="receipt-success-copy">
        @if($booking->payment_status === 'refunded')
            A refund of ₱{{ number_format((float) $financial['refunds'], 2) }} was recorded for this reservation.
        @elseif($booking->status === 'cancelled' || $unavailable)
            Your payment was recorded, but this reservation could not be confirmed. Carolina will contact you to resolve it.
        @elseif($paidInFull)
            Full payment of ₱{{ number_format($amountPaid, 2) }} was recorded. Remaining balance: ₱0.00.
        @elseif($depositVerified && $booking->status === 'confirmed')
            Your downpayment of ₱{{ number_format($amountPaid, 2) }} was received and your booking was automatically confirmed. Remaining balance: ₱{{ number_format($remainingBalance, 2) }}, due at the property.
        @elseif($amountPaid > 0)
            ₱{{ number_format($amountPaid, 2) }} was received. The booking will be confirmed automatically after the required downpayment is verified and availability is checked.
        @elseif($booking->payment_status === 'partial')
            Your partial payment was processed. Remaining balance: ₱{{ number_format($remainingBalance, 2) }}. Carolina will review your reservation and email you about the next steps.
        @elseif($booking->status === 'confirmed')
            Your payment was processed and your reservation is confirmed. Check your email for booking updates.
        @else
            Your payment was processed. Carolina will review your reservation and email you about the next steps.
        @endif
    </p>
    <p class="receipt-success-reference">
        <span>Reference: <strong>{{ $booking->reference }}</strong></span>
        <button type="button" class="receipt-copy-reference" data-copy-reference="{{ $booking->reference }}" aria-label="Copy booking reference">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg>
            <span data-copy-label>Copy</span>
        </button>
        <span class="receipt-copy-status" data-copy-status role="status" aria-live="polite"></span>
    </p>
    <div class="receipt-success-actions">
        @if($booking->user_id && auth()->id() === $booking->user_id)
            <a class="button" href="{{ route('bookings.index', ['section' => 'bookings']) }}">View Bookings</a>
        @else
            <a class="button" href="{{ \App\Http\Controllers\StayController::link($booking) }}">View Bookings</a>
        @endif
        <a class="button button-outline" href="{{ route('home') }}">Back to Home</a>
    </div>
</dialog>
<script data-receipt-reference-copy>
    (() => {
        const button = document.querySelector('[data-copy-reference]');
        if (!button) return;
        const reference = button.dataset.copyReference;
        const label = button.querySelector('[data-copy-label]');
        const status = button.parentElement.querySelector('[data-copy-status]');
        let resetTimer;

        button.addEventListener('click', async () => {
            try {
                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(reference);
                } else {
                    const field = document.createElement('textarea');
                    field.value = reference;
                    field.setAttribute('readonly', '');
                    field.style.position = 'fixed';
                    field.style.opacity = '0';
                    document.body.appendChild(field);
                    field.select();
                    const copied = document.execCommand('copy');
                    field.remove();
                    if (!copied) throw new Error('Clipboard unavailable');
                }

                label.textContent = 'Copied!';
                button.setAttribute('aria-label', 'Booking reference copied');
                status.textContent = 'Booking reference copied.';
                window.clearTimeout(resetTimer);
                resetTimer = window.setTimeout(() => {
                    label.textContent = 'Copy';
                    button.setAttribute('aria-label', 'Copy booking reference');
                    status.textContent = '';
                }, 2200);
            } catch {
                label.textContent = 'Try again';
                status.textContent = 'Could not copy. Select the reference code to copy it manually.';
            }
        });
    })();
</script>
<script>
    (() => {
        const dialog = document.getElementById('receipt-success-modal');
        if (!dialog || typeof dialog.showModal !== 'function') return;
        dialog.showModal();
    })();
</script>
@endif
<script>
    const checkoutForm = document.getElementById('paymongo-checkout-form');
    checkoutForm?.querySelectorAll('input[name="payment_option"]').forEach(option => option.addEventListener('change', () => {
        const label = checkoutForm.querySelector('.paymongo-submit-label');
        const amount = option.value === 'full' ? @json(number_format($fullPaymentAmount, 2)) : @json(number_format($amountDueNow, 2));
        if (label) label.textContent = `${option.value === 'full' ? 'Pay in full' : 'Pay downpayment'} ₱${amount} with GCash`;
        const summaryAmount = document.getElementById('selected-payment-amount');
        if (summaryAmount) summaryAmount.textContent = `₱${amount}`;
        const paymentOptionLabel = document.getElementById('payment-option-label');
        if (paymentOptionLabel) paymentOptionLabel.textContent = option.value === 'full' ? 'Full payment selected' : 'Downpayment selected';
    }));

    checkoutForm?.addEventListener('submit', async function (event) {
        event.preventDefault();

        const form = this;
        const button = form.querySelector('.paymongo-submit');
        const message = document.getElementById('paymongo-loading-message');
        if (!button || button.disabled) return;

        const label = button.querySelector('.paymongo-submit-label');
        const arrow = button.querySelector('.paymongo-submit-arrow');
        const originalLabel = label.textContent;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        label.textContent = 'Opening secure checkout…';
        arrow.hidden = true;
        message.textContent = 'Connecting to PayMongo securely…';
        message.classList.remove('error');
        message.classList.add('visible');

        const controller = new AbortController();
        // Laravel may check an existing provider session before creating one.
        // Allow both upstream calls and the booking database work to finish.
        const slow = window.setTimeout(() => {
            message.textContent = 'Still waiting for secure checkout. Please keep this receipt open.';
        }, 10000);
        const timeout = window.setTimeout(() => controller.abort(), 65000);
        let submitted = false;

        try {
            submitted = true;
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal,
            });
            const result = await response.json();
            submitted = response.status >= 500;

            const checkoutUrl = typeof result.checkout_url === 'string' ? new URL(result.checkout_url) : null;
            if (!response.ok || !checkoutUrl || checkoutUrl.protocol !== 'https:' || !/(^|\.)paymongo\.com$/i.test(checkoutUrl.hostname)) {
                throw new Error(result.message || 'We could not open the GCash checkout. Please try again.');
            }

            message.textContent = 'Checkout is ready. Redirecting securely…';
            window.location.assign(checkoutUrl.href);
            window.setTimeout(() => {
                if (window.location.href === form.action || window.location.pathname.endsWith('/receipt')) {
                    message.textContent = 'Checkout did not open automatically.';
                    const link = document.createElement('a');
                    link.href = checkoutUrl.href;
                    link.className = 'button button-outline';
                    link.textContent = 'Open secure checkout';
                    message.append(' ', link);
                    message.classList.add('error');
                    label.textContent = 'Checkout ready';
                    arrow.hidden = true;
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'false');
                }
            }, 8000);
        } catch (error) {
            const uncertain = submitted || error.name === 'AbortError';
            message.textContent = uncertain
                ? 'We couldn’t confirm whether secure checkout opened. Refresh this receipt to check the latest status.'
                : (error.message || 'We could not open the GCash checkout. Please try again.');
            if (uncertain) {
                const refresh = document.createElement('a');
                refresh.href = window.location.href;
                refresh.className = 'button button-outline';
                refresh.textContent = 'Refresh receipt';
                message.append(' ', refresh);
            }
            message.classList.add('error');
            label.textContent = uncertain ? 'Refresh receipt before retrying' : originalLabel;
            arrow.hidden = uncertain;
            button.disabled = uncertain;
            button.setAttribute('aria-busy', 'false');
        } finally {
            window.clearTimeout(timeout);
            window.clearTimeout(slow);
        }
    });
</script>
@if($temporaryHold)
<script>
    (() => {
        const countdown = document.querySelector('[data-hold-countdown]');
        const value = countdown?.querySelector('[data-countdown-value]');
        if (!countdown || !value) return;

        const deadline = Number(countdown.dataset.deadline);
        const serverNow = Number(countdown.dataset.serverNow);
        const browserStart = Date.now();
        const button = document.querySelector('#paymongo-checkout-form .paymongo-submit');
        let refreshing = false;

        const updateCountdown = () => {
            const elapsed = Math.floor((Date.now() - browserStart) / 1000);
            const remaining = Math.max(0, deadline - serverNow - elapsed);
            if (remaining === 0) {
                value.textContent = 'Time ended';
                countdown.append(' The server is checking the hold and payment status…');
                if (button) button.disabled = true;
                if (!refreshing) {
                    refreshing = true;
                    window.setTimeout(() => window.location.reload(), 1000);
                }
                return;
            }

            value.textContent = `${Math.floor(remaining / 60)}m ${String(remaining % 60).padStart(2, '0')}s`;
        };

        updateCountdown();
        window.setInterval(updateCountdown, 1000);
    })();
</script>
@endif
@endsection
