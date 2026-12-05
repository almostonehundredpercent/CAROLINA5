@extends('layouts.app')
@push('styles')
<link rel="preload" as="image" href="{{ asset('images/hero/find-booking-bg.webp') }}" media="(min-width: 761px)" fetchpriority="high">
<link rel="preload" as="image" href="{{ asset('images/hero/find-booking-mobile.webp') }}" media="(max-width: 760px)" fetchpriority="high">
<link rel="stylesheet" href="{{ asset('css/carolina-home-sections.css') }}?v={{ filemtime(public_path('css/carolina-home-sections.css')) }}">
<link rel="stylesheet" href="{{ asset('css/find-booking.css') }}?v={{ filemtime(public_path('css/find-booking.css')) }}">
<script type="module" src="{{ asset('js/find-booking.js') }}?v={{ filemtime(public_path('js/find-booking.js')) }}"></script>
@endpush
@section('content')
@php
    $lookupGenericError = $errors->any() && !$errors->has('email') && !$errors->has('reference');
    $lookupEmailError = $lookupGenericError || $errors->has('email');
    $lookupReferenceError = $lookupGenericError || $errors->has('reference');
@endphp
<section class="auth-page booking-lookup-page lookup-lobby">
    <form class="auth-card" method="POST" action="{{ route('bookings.lookup.submit') }}">
        @csrf
        <x-site-back-link :href="route('home')" label="Back to home" class="booking-context-back lookup-back-link" />
        <span class="eyebrow">GUEST BOOKING</span>
        <h1>Find your <em>booking.</em></h1>
        <p>Enter the email address and reference code from your confirmation email.</p>
        <label @class(['lookup-invalid' => $lookupEmailError])>Email address<input @if($lookupEmailError) aria-invalid="true" aria-describedby="lookup-error" @endif type="email" name="email" required></label>
        <label @class(['lookup-invalid' => $lookupReferenceError])>Booking reference<input @if($lookupReferenceError) aria-invalid="true" aria-describedby="lookup-error" @endif name="reference" placeholder="CAR-XXXXXXXX" value="{{ old('reference', request()->query('reference')) }}" required></label>
        <p class="lookup-help">Can't find your reference? <a href="https://www.facebook.com/profile.php?id=61556306344437" target="_blank" rel="noopener noreferrer">Message Carolina on Facebook</a> and include the email used for your reservation.</p>
        <button class="button"><span>View booking</span><span aria-hidden="true">→</span></button>
    </form>
    <div class="lookup-photo" aria-hidden="true"></div>
</section>
@endsection
