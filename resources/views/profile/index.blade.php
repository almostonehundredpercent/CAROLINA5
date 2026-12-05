@extends('layouts.app')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/customer-profile.css') }}?v={{ filemtime(public_path('css/customer-profile.css')) }}">
<link rel="stylesheet" href="{{ asset('css/profile-lobby.css') }}?v={{ filemtime(public_path('css/profile-lobby.css')) }}">
<script type="module" src="{{ asset('js/profile-lobby.js') }}?v={{ filemtime(public_path('js/profile-lobby.js')) }}"></script>
@endpush
@section('content')
@php
    $profileNameParts = preg_split('/\s+/', trim((string) auth()->user()->name), 2) ?: [];
    $profileFirstName = $profileNameParts[0] ?? '';
    $profileLastName = $profileNameParts[1] ?? '';
@endphp
<div class="profile-lobby">
<section class="page-hero slim customer-profile-hero">
    <div class="customer-profile-head">
        <div class="profile-avatar" aria-hidden="true">
            <svg viewBox="0 0 88 88" focusable="false">
                <circle class="profile-avatar-track" cx="44" cy="44" r="41"/>
                <circle class="profile-avatar-arc" cx="44" cy="44" r="35" pathLength="1"/>
                <g class="profile-avatar-dots"><circle cx="44" cy="3" r="2"/><circle cx="85" cy="44" r="2"/><circle cx="44" cy="85" r="2"/><circle cx="3" cy="44" r="2"/></g>
            </svg>
            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($profileFirstName ?: (string) auth()->user()->email, 0, 1)) }}
        </div>
        <div class="profile-hero-copy">
        <span class="eyebrow">YOUR ACCOUNT</span>
        <h1>Welcome back, <em>{{ $profileFirstName }}</em>!</h1>
        <p>Update your account details and keep your Carolina stays organized.</p>
        </div>
        <svg class="profile-gold-vein" aria-hidden="true" viewBox="0 0 1000 18" preserveAspectRatio="none"><path pathLength="1" d="M0 11 98 9 162 12 231 6 289 10 391 7 478 11 563 8 651 12 743 7 829 10 902 6 1000 9"/></svg>
    </div>
</section>
<section class="section compact customer-profile">
    @if(session('profile_success'))<p class="customer-profile-alert" role="status">{{ session('profile_success') }}</p>@endif
    <div class="customer-profile-actions" aria-label="Quick actions">
        <a class="customer-profile-action" href="{{ route('booking.start') }}"><span aria-hidden="true">＋</span><strong>New booking</strong><small>Find your next stay</small></a>
        <a class="customer-profile-action" href="{{ route('contact') }}"><span aria-hidden="true">✉</span><strong>Contact Carolina</strong><small>Get help with your stay</small></a>
    </div>
    <nav class="customer-profile-tabs" aria-label="Account pages">
        <span class="profile-tab-indicator" aria-hidden="true"></span>
        <a href="{{ route('profile.show') }}" aria-current="page">Profile information</a>
        <a href="{{ route('bookings.index') }}">My bookings</a>
    </nav>
    <article class="customer-profile-information" id="profile-information">
        <div class="customer-profile-card-heading"><div><span class="profile-kicker">ACCOUNT DETAILS</span><h2>Personal information</h2></div><span class="profile-member-badge">Member since {{ auth()->user()->created_at->format('Y') }}</span></div>
        <form class="customer-profile-form" method="POST" action="{{ route('profile.update') }}">
            @csrf @method('PATCH')
            <div class="customer-profile-form-grid">
                <label>First name<input id="profile-first-name" name="first_name" type="text" value="{{ old('first_name', $profileFirstName) }}" autocomplete="given-name" maxlength="120" required @error('first_name') aria-invalid="true" aria-describedby="profile-first-name-error" @enderror>@error('first_name')<small class="customer-profile-field-error" id="profile-first-name-error">{{ $message }}</small>@enderror</label>
                <label>Last name<input id="profile-last-name" name="last_name" type="text" value="{{ old('last_name', $profileLastName) }}" autocomplete="family-name" maxlength="120" required @error('last_name') aria-invalid="true" aria-describedby="profile-last-name-error" @enderror>@error('last_name')<small class="customer-profile-field-error" id="profile-last-name-error">{{ $message }}</small>@enderror</label>
                <label>Contact number (optional)<input name="contact_number" type="tel" value="{{ old('contact_number', auth()->user()->contact_number) }}" autocomplete="tel" inputmode="tel" maxlength="20" placeholder="09XX XXX XXXX" @error('contact_number') aria-invalid="true" aria-describedby="profile-contact-number-error" @else aria-describedby="profile-contact-number-hint" @enderror>@error('contact_number')<small class="customer-profile-field-error" id="profile-contact-number-error">{{ $message }}</small>@else<small class="customer-profile-field-hint" id="profile-contact-number-hint">Use a Philippine mobile number, such as 09XX XXX XXXX.</small>@enderror</label>
                <label>Email address<input id="profile-email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" autocomplete="email" maxlength="255" required @error('email') aria-invalid="true" aria-describedby="profile-email-error" @enderror>@error('email')<small class="customer-profile-field-error" id="profile-email-error">{{ $message }}</small>@enderror</label>
            </div>
            <div class="customer-profile-form-footer">
                <p>Email status: <strong class="{{ auth()->user()->hasVerifiedEmail() ? 'profile-email-verified' : 'profile-email-unverified' }}">{{ auth()->user()->hasVerifiedEmail() ? 'Verified' : 'Not verified' }}</strong>. Account created {{ auth()->user()->created_at->format('F j, Y') }}.</p>
                @unless(auth()->user()->hasVerifiedEmail())<a href="{{ route('verification.notice') }}">Verify your email</a>@endunless
                <button class="button" type="submit">Save changes</button>
            </div>
        </form>
    </article>
    <article class="customer-profile-information" aria-labelledby="profile-password-heading">
        <div class="customer-profile-card-heading"><div><span class="profile-kicker">ACCOUNT SECURITY</span><h2 id="profile-password-heading">Reset password</h2></div></div>
        <p>We will email a secure reset link to your account address. You do not need to enter your current password.</p>
        <form method="POST" action="{{ route('profile.password.reset-link') }}">@csrf<button class="button" type="submit">Email me a reset link</button></form>
    </article>
</section>
</div>
@endsection
