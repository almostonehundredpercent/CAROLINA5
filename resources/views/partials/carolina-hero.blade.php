@php
    $heroSecondaryLabel = auth()->check() ? 'My bookings' : 'Already booked?';
    $heroSecondaryHref = auth()->check() ? route('bookings.index') : '#find-booking';
@endphp

<section id="carolina-home-hero" aria-labelledby="carolina-hero-title">
    <div class="carolina-hero-stage" aria-hidden="true">
        @foreach([1, 2, 3] as $slide)
            @unless($loop->first)<template data-hero-template="{{ $slide - 1 }}">@endunless
            <div class="carolina-hero-slide{{ $loop->first ? ' is-current' : '' }}" data-hero-slide="{{ $slide - 1 }}">
                <picture>
                    <source media="(max-width: 768px)" type="image/webp" srcset="{{ asset("images/hero/hero-{$slide}-mobile.webp") }}">
                    <source media="(max-width: 768px)" srcset="{{ asset("images/hero/hero-{$slide}-mobile.jpg") }}">
                    <source type="image/webp" srcset="{{ asset("images/hero/hero-{$slide}-desktop.webp") }}">
                    <img src="{{ asset("images/hero/hero-{$slide}-desktop.jpg") }}" alt="" decoding="async" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                </picture>
                <span class="carolina-hero-light carolina-hero-light--sign"></span>
                <span class="carolina-hero-light carolina-hero-light--chandelier"></span>
            </div>
            @unless($loop->first)</template>@endunless
        @endforeach
    </div>
    <div class="carolina-hero-copy">
        <div>
            <p class="eyebrow">CAROLINA · TABACO CITY</p>
            <h1 id="carolina-hero-title">
                <span class="carolina-hero-mask"><span>Stay</span> <span>well.</span></span>
                <span class="carolina-hero-mask"><em>Spend less.<span class="carolina-hero-shimmer" aria-hidden="true">Spend less.</span></em></span>
            </h1>
            <p class="carolina-hero-description">Affordable bed &amp; breakfast and boarding-house stays in Tabaco City.</p>
            <div class="carolina-hero-actions">
                <a class="button carolina-hero-book" href="{{ route('booking.start') }}"><span>Book now</span> <svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M4 10h12m-5-5 5 5-5 5"/></svg></a>
                <a href="{{ $heroSecondaryHref }}">{{ $heroSecondaryLabel }}</a>
            </div>
            <div class="home-hero-details" role="group" aria-label="Carolina stay highlights">
                <span><b data-hero-count="18">18</b> stay options</span>
                <span><b data-hero-count="4.8">4.8</b> guest rating</span>
                <span><b>24/7</b> booking access</span>
            </div>
        </div>
    </div>
    <div class="carolina-hero-controls" role="group" aria-label="Lobby photos" hidden>
        @foreach([1, 2, 3] as $slide)
            <button type="button" data-hero-dot="{{ $slide - 1 }}" aria-label="Show lobby photo {{ $slide }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" pathLength="1"/></svg>
            </button>
        @endforeach
        <button type="button" data-hero-pause aria-label="Pause slideshow" aria-pressed="false"><span aria-hidden="true">Ⅱ</span></button>
    </div>
</section>
