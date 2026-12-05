<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Access denied · Carolina</title><link rel="stylesheet" href="{{ asset('css/site.css') }}"></head><body><main style="max-width:680px;margin:12vh auto;padding:28px;text-align:center"><p class="eyebrow">ACCESS DENIED</p>
@if(request()->routeIs('bookings.receipt'))
<h1>We couldn’t open this receipt.</h1>
<p>If you already submitted a reservation, check for a confirmation email before booking again. Use the email address and reference from that message to find your booking.</p>
<a class="button" href="{{ route('bookings.lookup') }}">Find booking</a>
@else
<h1>This page is not available to your account.</h1><p>Please return home or sign in with an account that has permission to use this area.</p>
@endif
<a class="button" href="{{ route('home') }}">Back to home</a></main></body></html>
