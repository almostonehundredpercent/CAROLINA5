@php($footerContact = \App\Models\BusinessContact::current())
@php($footerPhone = $footerContact?->phone ?: '0994 995 2174')
<footer id="contact" class="site-footer footer-spotlight">
    <div class="footer-atmosphere" aria-hidden="true">
        <div class="footer-beam"></div>
        <div class="footer-dust">
            @for($mote = 0; $mote < 14; $mote++)
                <i style="--mote-x: {{ ($mote * 19 + 7) % 97 }}%; --mote-y: {{ ($mote * 31 + 21) % 83 }}%; --mote-time: {{ 8 + ($mote * 7) % 11 }}s; --mote-delay: -{{ ($mote * 11) % 17 }}s; --mote-alpha: {{ (15 + ($mote * 13) % 36) / 100 }}"></i>
            @endfor
        </div>
        <div class="footer-grain"></div>
    </div>
    <div class="footer-content">
        <section class="footer-brand">
            <small>&copy; {{ date('Y') }} Carolina Transient House</small>
            <a class="footer-social" href="{{ $footerContact?->facebook_url ?: 'https://www.facebook.com/profile.php?id=61556306344437' }}" target="_blank" rel="noopener noreferrer"><span class="footer-social-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 8h3V4.4c-.5-.1-1.8-.2-3.3-.2-3.4 0-5.7 2.1-5.7 5.9V13H4.3v4h3.8v5h4.7v-5h3.7l.6-4h-4.3v-2.5c0-1.2.3-2.5 2.2-2.5Z"></path></svg></span><span>Message us on Facebook</span></a>
            <a class="brand" href="{{ route('home') }}"><picture class="brand-logo-picture"><source type="image/webp" srcset="{{ asset('images/carolina-logo-256.webp') }}"><img class="brand-logo" src="{{ asset('images/carolina-logo.jpg') }}" alt="Carolina logo"></picture><span>Carolina <small>TRANSIENT HOUSE</small></span></a>
            <p>A thoughtful, comfortable stay in the heart of Tabaco City.</p>
        </section>
        <nav class="footer-column footer-quick" aria-label="Footer navigation">
            <h2>Explore</h2>
            <a href="{{ route('rooms.index') }}">Rooms</a>
            <a href="{{ route('contact') }}">Contact</a>
            <a href="{{ route('about') }}">About</a>
        </nav>
        <section class="footer-column footer-contact">
            <h2>Get in touch</h2>
            @auth<a href="{{ route('bookings.index') }}">My bookings</a>@else<a href="{{ route('bookings.lookup') }}">Find booking</a>@endauth
            <p class="footer-location"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-5.1 7-12a7 7 0 1 0-14 0c0 6.9 7 12 7 12Z"></path><circle cx="12" cy="9" r="2.25"></circle></svg>Tabaco City, Albay</p>
            <a href="tel:{{ preg_replace('/[^+0-9]/', '', $footerPhone) }}">{{ $footerPhone }}</a>
            @if($footerContact?->email)<a href="mailto:{{ $footerContact->email }}">{{ $footerContact->email }}</a>@endif
        </section>
    </div>
    <div class="footer-bottom">
        <div class="footer-bottom-actions">
            <a href="{{ route('privacy') }}">Privacy Policy</a><a href="{{ route('terms') }}">Terms of Service</a>
        </div>
    </div>
    <div class="footer-wordmark" aria-hidden="true">
        @foreach(['base', 'lit'] as $layer)
            <div class="footer-wordmark-layer footer-wordmark-{{ $layer }}">
                @foreach(str_split('Carolina') as $letter)<span style="--letter: {{ $loop->index }}">{{ $letter }}</span>@endforeach
            </div>
        @endforeach
    </div>
</footer>
<script type="module" src="{{ asset('js/footer-spotlight.js') }}?v={{ filemtime(public_path('js/footer-spotlight.js')) }}"></script>
