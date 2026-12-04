@extends('layouts.app')

@php
    [$heroImage, $heroMobileImage, $heroImageBackground] = ['images/home-hero/carolina-logo-1200.webp', 'images/home-hero/carolina-logo-700.webp', ''];
    $heroSecondaryLabel = auth()->check() ? 'My bookings' : 'Already booked?';
    $heroSecondaryHref = auth()->check() ? route('bookings.index') : '#find-booking';
@endphp

@push('styles')
<link rel="preload" as="image" href="{{ asset($heroImage) }}" @if($heroImage !== $heroMobileImage) imagesrcset="{{ asset($heroMobileImage) }} 700w, {{ asset($heroImage) }} 1200w" imagesizes="(max-width: 639px) 90vw, 45vw" @endif>
@if(is_file(public_path('build/manifest.json')) || is_file(public_path('hot')))
    @viteReactRefresh
    @vite(['resources/js/hero.jsx'])
@endif
<link rel="stylesheet" href="{{ asset('css/home-premium.css') }}?v={{ filemtime(public_path('css/home-premium.css')) }}">
<link rel="stylesheet" href="{{ asset('css/promo-campaign.css') }}?v={{ filemtime(public_path('css/promo-campaign.css')) }}">
<style>
    #sculpture-hero-root {
        --carolina-hero-height: calc(max(600px, 100svh) - 16px);
        --lobby-photo: url('{{ asset('images/home-hero/lobby-bg-2400.jpg') }}');
        position: relative; isolation: isolate; overflow: hidden; height: 100svh; min-height: 600px; background: #201812;
    }
    #sculpture-hero-root::before, #sculpture-hero-root::after { content: ""; position: absolute; inset: 0; z-index: -1; }
    #sculpture-hero-root::before { background: var(--lobby-photo) right center / cover no-repeat; filter: brightness(.7); }
    #sculpture-hero-root::after { background: linear-gradient(90deg, rgba(10,8,6,.78), rgba(10,8,6,.55) 45%, rgba(10,8,6,.30)); }
    #sculpture-hero-root ~ .home-booking-wrap { margin-top: -24px; }
    #sculpture-hero-root .sh-btn { color: #21160e; }
    #sculpture-hero-root :is(.sh-credit, .sh-eyebrow, .sh-body) { color: #fff; opacity: .92; }
    #sculpture-hero-root .sh-credit { bottom: 27px; }
    .carolina-hero-static { box-sizing: border-box; height: var(--carolina-hero-height); display: grid; grid-template-rows: minmax(0, 1fr) auto; gap: 16px; padding: 100px clamp(20px, 3.2vw, 48px) 52px; color: #fff; }
    .carolina-hero-static picture { min-height: 0; display: flex; justify-content: center; }
    .carolina-hero-static img { display: block; max-width: 80%; max-height: 100%; object-fit: contain; }
    .carolina-hero-static h1 { margin: 6px 0 12px; font-size: clamp(36px, 6.6vw, 96px); line-height: .94; }
    .carolina-hero-static em, .carolina-hero-static .eyebrow { color: #f5a524; }
    .carolina-hero-static p { color: inherit; }
    .carolina-hero-static-links { display: flex; align-items: center; flex-wrap: wrap; gap: 18px; }
    .carolina-hero-static-links a:not(.button) { color: inherit; }
    @media (min-width: 1024px) {
        .carolina-hero-static picture { width: 56%; }
        .carolina-hero-static > div { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(0, 1fr); align-items: end; column-gap: 4vw; }
        .carolina-hero-static .eyebrow { grid-column: 1 / -1; }
        .carolina-hero-static-links { grid-column: 2; }
    }
    @media (max-width: 639px) {
        #sculpture-hero-root { --lobby-photo: url('{{ asset('images/home-hero/lobby-bg-1200.webp') }}'); }
        #sculpture-hero-root::before { background-position: 57% center; }
        .carolina-hero-static picture { max-width: 176px; margin-inline: auto; }
        .carolina-hero-static { gap: 12px; padding-bottom: 40px; }
    }
</style>
@endpush

@section('content')
<div id="sculpture-hero-root"
    data-primary-href="{{ route('booking.start') }}"
    data-secondary-label="{{ $heroSecondaryLabel }}"
    data-secondary-href="{{ $heroSecondaryHref }}"
    data-sculpture-src="{{ asset($heroImage) }}"
    data-mobile-src="{{ asset($heroMobileImage) }}"
    data-image-background="{{ $heroImageBackground }}">
    <section class="carolina-hero-static">
        <picture>
            @if($heroImage !== $heroMobileImage)<source media="(max-width: 639px)" srcset="{{ asset($heroMobileImage) }}">@endif
            <img src="{{ asset($heroImage) }}" alt="Carolina Transient House round logo" fetchpriority="high">
        </picture>
        <div>
            <p class="eyebrow">CAROLINA · TABACO CITY</p>
            <h1>Stay well.<br><em>Spend less.</em></h1>
            <p>Affordable bed &amp; breakfast and boarding-house stays in Tabaco City.</p>
            <div class="carolina-hero-static-links">
                <a class="button" href="{{ route('booking.start') }}">Book now</a>
                <a href="{{ $heroSecondaryHref }}">{{ $heroSecondaryLabel }}</a>
            </div>
        </div>
    </section>
</div>

<style>.home-room-carousel{display:flex;gap:25px;overflow-x:auto;padding:2px 2px 16px;scroll-snap-type:x mandatory;scrollbar-width:none}.home-room-carousel::-webkit-scrollbar{display:none}.home-room-carousel .room-card{flex:0 0 calc((100% - 50px)/3);min-width:0;scroll-snap-align:start}@media(max-width:800px){.home-room-carousel{gap:16px;padding-bottom:13px}.home-room-carousel .room-card{flex-basis:84%}}</style>
<section class="home-booking-wrap" aria-label="Find available rooms">
    <form class="home-booking-search" method="GET" action="{{ route('booking.start') }}">
        <input type="hidden" name="mode" value="hourly">
        <div class="home-search-field home-search-date" data-home-date-picker>
            <label id="home-date-label" for="home-date-trigger">Check-in date</label>
            <input id="home-date" type="hidden" name="check_in" min="{{ now('Asia/Manila')->toDateString() }}" data-home-date>
            <button id="home-date-trigger" type="button" class="home-search-trigger home-date-trigger" data-home-date-trigger aria-haspopup="dialog" aria-expanded="false" aria-labelledby="home-date-label home-date-value"><span id="home-date-value" data-home-date-value>Choose date</span><svg viewBox="0 0 20 20" aria-hidden="true"><rect x="3" y="4.5" width="14" height="13" rx="2"/><path d="M6.5 2.5v4M13.5 2.5v4M3 8.5h14"/></svg></button>
            <div class="home-date-calendar" data-home-date-calendar role="dialog" aria-label="Choose check-in date" hidden></div>
        </div>
        <div class="home-search-field home-custom-select" data-home-select>
            <label id="home-stay-label" for="home-stay-trigger">Stay length</label>
            <select class="home-native-select" id="home-stay-native" name="stay" data-home-stay aria-hidden="true" tabindex="-1">
                <option value="3" data-mode="hourly" data-display="3 hours" selected>3 hours · air-conditioned</option>
                <option value="6" data-mode="hourly" data-display="6 hours">6 hours · air-conditioned</option>
                <option value="8" data-mode="hourly" data-display="8 hours">8 hours · air-conditioned</option>
                <option value="12" data-mode="hourly" data-display="12 hours">12 hours · air-conditioned</option>
                <option value="22" data-mode="hourly" data-display="22 hours" data-detail="Fan ₱450 · Air-conditioned ₱850">22 hours · Fan ₱450 / Air-conditioned ₱850</option>
                <option value="month" data-mode="hourly" data-display="1 month">1 month · air-conditioned</option>
            </select>
            <button id="home-stay-trigger" type="button" class="home-search-trigger" data-home-select-trigger aria-haspopup="listbox" aria-expanded="false" aria-labelledby="home-stay-label home-stay-value"><span id="home-stay-value" data-home-select-value></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5.5 7.5 4.5 4.5 4.5-4.5"/></svg></button>
            <div class="home-select-list" data-home-select-list role="listbox" aria-labelledby="home-stay-label" hidden></div>
        </div>
        <div class="home-search-field home-custom-select" data-home-select>
            <label id="home-time-label" for="home-time-trigger">Check-in time</label>
            <select class="home-native-select" id="home-time-native" name="check_in_time" aria-hidden="true" tabindex="-1">
                @for($hour = 6; $hour < 24; $hour++)
                    <option value="{{ str_pad($hour, 2, '0', STR_PAD_LEFT) }}:00" data-display="{{ \Carbon\Carbon::createFromTime($hour)->format('g:i A') }}" @selected($hour === 12)>{{ \Carbon\Carbon::createFromTime($hour)->format('g:i A') }}</option>
                @endfor
            </select>
            <button id="home-time-trigger" type="button" class="home-search-trigger" data-home-select-trigger aria-haspopup="listbox" aria-expanded="false" aria-labelledby="home-time-label home-time-value"><span id="home-time-value" data-home-select-value></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5.5 7.5 4.5 4.5 4.5-4.5"/></svg></button>
            <div class="home-select-list" data-home-select-list role="listbox" aria-labelledby="home-time-label" hidden></div>
        </div>
        <div class="home-search-field home-custom-select" data-home-select>
            <label id="home-guests-label" for="home-guests-trigger">Guests</label>
            <select class="home-native-select" id="home-guests-native" name="guests" aria-hidden="true" tabindex="-1">
                <option value="" data-display="Any guests">Any guests</option>
                @foreach(range(1, 6) as $guests)
                    <option value="{{ $guests }}" data-display="{{ $guests }}+ guests">{{ $guests }}+ guest{{ $guests > 1 ? 's' : '' }}</option>
                @endforeach
            </select>
            <button id="home-guests-trigger" type="button" class="home-search-trigger" data-home-select-trigger aria-haspopup="listbox" aria-expanded="false" aria-labelledby="home-guests-label home-guests-value"><span id="home-guests-value" data-home-select-value></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5.5 7.5 4.5 4.5 4.5-4.5"/></svg></button>
            <div class="home-select-list" data-home-select-list role="listbox" aria-labelledby="home-guests-label" hidden></div>
        </div>
        <div class="home-search-field home-custom-select" data-home-select>
            <label id="home-sort-label" for="home-sort-trigger">Sort by price</label>
            <select class="home-native-select" id="home-sort-native" name="sort" aria-hidden="true" tabindex="-1">
                <option value="recommended" data-display="Recommended">Recommended</option>
                <option value="price_asc" data-display="Lowest price">Lowest price first</option>
                <option value="price_desc" data-display="Highest price">Highest price first</option>
            </select>
            <button id="home-sort-trigger" type="button" class="home-search-trigger" data-home-select-trigger aria-haspopup="listbox" aria-expanded="false" aria-labelledby="home-sort-label home-sort-value"><span id="home-sort-value" data-home-select-value></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5.5 7.5 4.5 4.5 4.5-4.5"/></svg></button>
            <div class="home-select-list" data-home-select-list role="listbox" aria-labelledby="home-sort-label" hidden></div>
        </div>
        <button type="submit" class="home-search-submit">Check availability <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"></circle><path d="m16 16 4.5 4.5M8 10.5h5M10.5 8v5"></path></svg></button>
    </form>
</section>
<script src="{{ asset('js/home-booking-search.js') }}?v={{ filemtime(public_path('js/home-booking-search.js')) }}" defer></script>

<section class="ber-promo ber-promo-home" aria-labelledby="home-ber-promo-title"><div class="ber-promo-layout"><div class="ber-promo-copy"><span class="ber-promo-kicker">22-hour package · Code CAROLINA</span><h2 id="home-ber-promo-title">Free breakfast with our 22-hour stay package.</h2><p>Choose the <strong>₱850 package</strong> for 22 hours to receive complimentary breakfast. Use code <strong>CAROLINA</strong> for 10% off, subject to the promo terms.</p><div class="ber-promo-highlights"><span>22-hour stay</span><span>₱850 for up to 2 guests</span><span>Breakfast included</span></div></div><a class="button" href="{{ route('rooms.index') }}">Choose a room <span aria-hidden="true">→</span></a></div></section>

<section class="section home-rooms" id="rooms"><div class="section-heading"><div><span class="eyebrow">STAY YOUR WAY</span><h2>Rooms that feel easy to settle into.</h2></div><div class="home-room-heading-actions">@if($featuredRooms->count() > 1)<div class="home-room-navigation" aria-label="Featured room navigation"><button type="button" data-room-previous aria-label="Previous rooms" aria-controls="featured-rooms">‹</button><button type="button" data-room-next aria-label="Next rooms" aria-controls="featured-rooms">›</button></div>@endif<a href="{{ route('rooms.index') }}" class="text-link">View every room <span aria-hidden="true">→</span></a></div></div><div class="home-room-carousel" id="featured-rooms" role="region" aria-roledescription="carousel" aria-label="Featured rooms" tabindex="0">@forelse($featuredRooms as $room)<article class="room-card"><picture>@if($roomWebpSrcset = $room->responsiveWebpSrcset())<source type="image/webp" srcset="{{ $roomWebpSrcset }}" sizes="(max-width: 800px) 84vw, 33vw">@endif<img src="{{ $room->versionedImageUrl() }}" alt="{{ $room->name }}" @if($roomSrcset = $room->responsiveImageSrcset()) srcset="{{ $roomSrcset }}" sizes="(max-width: 800px) 84vw, 33vw" @endif loading="lazy" decoding="async"></picture><div class="room-card-body"><span>{{ $room->room_type }} · Up to {{ $room->booking_guest_limit }} guests</span><h3>{{ $room->name }}</h3><div class="room-availability-line"><span class="room-availability-badge {{ $room->availability_reason ? 'is-unavailable' : 'is-available' }}">{{ $room->availability_reason ? 'Unavailable now' : 'Available now' }}</span>@if($room->availability_reason)<small>{{ $room->availability_reason }}</small>@endif</div>@include('rooms.partials.card-rating', ['room' => $room])<p>₱{{ number_format(\App\Support\StayPricing::startingPrice($room)) }} <small>Starting price · {{ \App\Support\StayPricing::startingPackageLabel($room) }}</small></p><a href="{{ route('rooms.show', $room) }}">{{ $room->availability_reason ? 'Check dates' : 'View room' }} <span aria-hidden="true">→</span></a></div></article>@empty<p>Rooms will appear here after the first database seed.</p>@endforelse</div></section>
@guest<section class="section home-lookup" id="find-booking"><div class="empty-state"><div><span class="eyebrow">ALREADY BOOKED?</span><h2>Find your stay in seconds.</h2><p>Use your email address and booking reference to view your reservation anytime—no account required.</p></div><a class="button" href="{{ route('bookings.lookup') }}">Find booking <span aria-hidden="true">→</span></a></div></section>@endguest
<section class="benefits section home-benefits" id="about"><div class="section-heading center"><div><span class="eyebrow">A LITTLE MORE COMFORT</span><h2>Comforts for your stay.</h2><p>Amenities vary by room. Check the room listing for what’s included.</p></div></div><div class="benefit-grid"><div><b aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 3v8M7 3v8M4 7h3M5.5 11v10M15 3v7c0 2 1.3 3 3 3h1v8M19 3v10"/></svg></b><h3>Free breakfast</h3><p>Included with the 22-hour package at ₱850 for up to two guests.</p></div><div><b aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 4h6M11 4V2h2v2M8 7h8v13H8zM6 10h2M16 10h2M11 11h2M11 15h2"/></svg></b><h3>Hygiene kits</h3><p>Essential personal-care items for your stay.</p></div><div><b aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 9.5a13 13 0 0 1 18 0M6.5 13a8 8 0 0 1 11 0M10 16.5a3 3 0 0 1 4 0M12 20h.01"/></svg></b><h3>Free Wi-Fi</h3><p>Stay connected throughout your visit.</p></div><div><b aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="m10 8 5 3.5-5 3.5zM8 21h8"/></svg></b><h3>Free Netflix</h3><p>Relax and stream your favorite shows.</p></div><div><b aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 21V3h11v18M8 21h11M13 12h.01"/></svg></b><h3>Private CR</h3><p>Enjoy the privacy and comfort of your own bathroom.</p></div></div></section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const carousel = document.querySelector('.home-room-carousel');
    if (!carousel) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (carousel.children.length < 2) return;
    carousel.scrollLeft = 0;

    const gap = () => Number.parseFloat(getComputedStyle(carousel).gap) || 0;
    const step = () => carousel.querySelector('.room-card')?.getBoundingClientRect().width + gap() || carousel.clientWidth;
    const moveByControl = direction => {
        const maxScroll = carousel.scrollWidth - carousel.clientWidth;
        const left = carousel.scrollLeft;
        const behavior = reducedMotion.matches ? 'auto' : 'smooth';

        if (direction < 0 && left <= 2) {
            carousel.scrollTo({ left: maxScroll, behavior });
            return;
        }
        if (direction > 0 && left >= maxScroll - 2) {
            carousel.scrollTo({ left: 0, behavior });
            return;
        }
        carousel.scrollTo({ left: Math.max(0, Math.min(maxScroll, left + direction * step())), behavior });
    };
    document.querySelector('[data-room-previous]')?.addEventListener('click', () => moveByControl(-1));
    document.querySelector('[data-room-next]')?.addEventListener('click', () => moveByControl(1));
});
</script>
<script>document.addEventListener('DOMContentLoaded',()=>{const roomCalendar=document.getElementById('home-room-calendar');if(!roomCalendar)return;const refresh=()=>{if(!document.hidden&&roomCalendar.value)roomCalendar.dispatchEvent(new Event('change'))};setInterval(refresh,15000);document.addEventListener('visibilitychange',refresh)});</script>
<script src="{{ asset('js/home-touch-cards.js') }}?v={{ filemtime(public_path('js/home-touch-cards.js')) }}" defer></script>
<section class="section home-location" aria-labelledby="booking-location-title">
    @include('bookings.partials.location-map', ['locationEyebrow' => 'HOW TO FIND US'])
</section>
<section class="section home-reviews" aria-labelledby="home-reviews-title">
    <div class="section-heading">
        <div>
            <span class="eyebrow">GUEST REVIEWS</span>
            <h2 id="home-reviews-title">Experiences shared by our guests.</h2>
            <p>Recent reviews from completed Carolina stays.</p>
        </div>
    </div>
    <div class="review-list">
        @forelse($publishedReviews as $review)
            <article class="public-review home-review-card">
                <div class="home-review-rating">
                    <span class="review-stars" role="img" aria-label="{{ $review->rating }} out of 5 stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                    <small>Verified stay</small>
                </div>
                @if(filled($review->comment))
                    <p class="home-review-comment">{{ $review->comment }}</p>
                @else
                    <p class="home-review-comment home-review-no-comment">Guest shared a {{ $review->rating }}-star rating.</p>
                @endif
                <div class="home-review-author">
                    <div><b>{{ $review->guest_name ?: 'Verified guest' }}</b><small>{{ $review->room?->name ?? 'Carolina stay' }}</small></div>
                    @if($review->approved_at)<time datetime="{{ $review->approved_at->toDateString() }}">{{ $review->approved_at->format('M Y') }}</time>@endif
                </div>
            </article>
        @empty
            <p class="empty-review home-review-empty">Guest reviews will appear here after they are approved.</p>
        @endforelse
    </div>
</section>
@endsection
