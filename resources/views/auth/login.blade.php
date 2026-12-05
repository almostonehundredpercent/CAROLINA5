@extends('layouts.app')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/find-booking.css') }}?v={{ filemtime(public_path('css/find-booking.css')) }}">
<script type="module" src="{{ asset('js/find-booking.js') }}?v={{ filemtime(public_path('js/find-booking.js')) }}"></script>
@endpush
@include('partials.public-lobby-assets', ['lobbyImage' => 'signin-bg'])
@section('content')
@php
    $signinGeneric = $errors->first('email') === 'That email and password do not match an account.'
        || ($errors->any() && !$errors->has('email') && !$errors->has('password'));
    $signinEmailError = $signinGeneric || $errors->has('email');
    $signinPasswordError = $signinGeneric || $errors->has('password');
@endphp
<section class="auth-page sign-in-page lookup-lobby">
    <form class="auth-card" method="POST" action="{{ route('login.submit') }}">
        @csrf
        <span class="eyebrow">WELCOME BACK</span>
        <h1>Sign in to <em>Carolina.</em></h1>
        <p>Manage bookings and reserve your next stay.</p>
        <label @class(['lookup-invalid' => $signinEmailError])>Email address<input @if($signinEmailError) aria-invalid="true" aria-describedby="signin-error" @endif type="email" name="email" value="{{ old('email') }}" required autofocus></label>
        <label @class(['lookup-invalid' => $signinPasswordError])>Password<span class="password-field"><input @if($signinPasswordError) aria-invalid="true" aria-describedby="signin-error" @endif type="password" name="password" required><button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false">Show</button></span></label>
        <button class="button"><span>Sign in</span><span aria-hidden="true">→</span></button>
        <p class="auth-switch"><a href="{{ route('password.request') }}">Forgot password?</a></p>
        <p class="auth-switch">New here? <a href="{{ route('register') }}">Create an account</a></p>
    </form>
    <div class="lookup-photo" aria-hidden="true"></div>
</section>
@endsection
