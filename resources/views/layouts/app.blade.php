<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Carolina Transient House | Tabaco City')</title>
    <meta name="description" content="Reserve short and overnight stays with Carolina Transient House in Tabaco City, Albay.">
    <link rel="icon" type="image/png" href="{{ asset('images/carolina-favicon.png') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website"><meta property="og:title" content="@yield('title', 'Carolina Transient House | Tabaco City')"><meta property="og:description" content="Reserve short and overnight stays in Tabaco City, Albay."><meta property="og:url" content="{{ url()->current() }}"><meta property="og:image" content="{{ asset('images/carolina-logo.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'LodgingBusiness', 'name' => 'Carolina Transient House', 'url' => url('/'), 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Tabaco City', 'addressRegion' => 'Albay', 'addressCountry' => 'PH'] ], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
    @stack('home-image-preloads')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if(request()->routeIs('home'))
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
        <noscript><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet"></noscript>
    @else
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    @endif
    @if(request()->routeIs('home', 'rooms.index'))
        <script src="{{ asset('js/scroll-reveal.js') }}?v={{ filemtime(public_path('js/scroll-reveal.js')) }}" defer></script>
    @endif
    <script>
        if (localStorage.getItem('carolina-theme') === 'dark' || (!localStorage.getItem('carolina-theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark-mode');
        }
    </script>
    @if(request()->routeIs('home') && (\Illuminate\Support\Facades\Vite::isRunningHot() || is_file(public_path('build/manifest.json'))))
        @vite('resources/css/home.css')
    @else
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('css/room-photo-orientation.css') }}?v={{ filemtime(public_path('css/room-photo-orientation.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/booking-context.css') }}?v={{ filemtime(public_path('css/booking-context.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/palette.css') }}?v={{ filemtime(public_path('css/palette.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/password-toggle.css') }}">
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v={{ filemtime(public_path('css/responsive.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/loading.css') }}?v={{ filemtime(public_path('css/loading.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/footer-apple.css') }}?v={{ filemtime(public_path('css/footer-apple.css')) }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/motion.css') }}?v={{ filemtime(public_path('css/motion.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/navigation-glass.css') }}?v={{ filemtime(public_path('css/navigation-glass.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/button-refinement.css') }}?v={{ filemtime(public_path('css/button-refinement.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/site-back-button.css') }}?v={{ filemtime(public_path('css/site-back-button.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}?v={{ filemtime(public_path('css/theme-switch.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/navigation-floating.css') }}?v={{ filemtime(public_path('css/navigation-floating.css')) }}">
    @endif
    <script src="{{ asset('js/theme-switch.js') }}?v={{ filemtime(public_path('js/theme-switch.js')) }}" defer></script>
</head>
<body>
    <div class="page-loader" id="page-loader" role="status" aria-live="polite" aria-label="Loading">
        <div class="page-loader-card"><div class="loader-mark" aria-hidden="true"></div><b id="page-loader-title">Preparing your stay</b><p id="page-loader-message">Just a moment…</p></div>
    </div>
    <div class="network-loader" id="network-loader" role="status" aria-live="polite">
        <span class="network-loader-label">Updating availability…</span>
        <span class="network-loader-track" aria-hidden="true"><i></i></span>
    </div>
    <header class="nav nav--floating{{ request()->routeIs('home') ? ' nav--over-hero' : '' }}">
        <a class="brand brand--heritage" href="{{ route('home') }}">
            <picture class="brand-logo-picture"><source type="image/webp" srcset="{{ asset('images/carolina-logo-256.webp') }}"><img class="brand-logo" src="{{ asset('images/carolina-logo.jpg') }}" alt=""></picture><span class="brand-wordmark">Carolina <small>TRANSIENT HOUSE</small></span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation">
            <span class="sr-only">Open navigation menu</span>
            <span></span><span></span><span></span>
        </button>
        <nav id="primary-navigation">
            <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a>
            <a href="{{ route('rooms.index') }}" @if(request()->routeIs('rooms.*')) aria-current="page" @endif>Rooms</a>
            @guest<a href="{{ route('bookings.lookup') }}" @if(request()->routeIs('bookings.lookup*')) aria-current="page" @endif>Find booking</a>@endguest
            <a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif>About</a>
            <a href="{{ route('contact') }}" @if(request()->routeIs('contact')) aria-current="page" @endif>Contact</a>
            @auth
                @if(auth()->user()->is_admin)
                    <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.*')) aria-current="page" @endif>Admin</a>
                @endif
                <a class="nav-button nav-book-now" href="{{ route('booking.start') }}" @if(request()->routeIs('booking.start', 'bookings.create', 'bookings.receipt', 'bookings.confirmation', 'bookings.paymongo.return')) aria-current="page" @endif>Book now</a>
                <button class="theme-toggle nav-theme-toggle" type="button" role="switch" aria-label="Dark mode" aria-checked="false">
                    <span class="sr-only">Dark mode</span>
                    <svg class="nav-theme-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <g class="nav-theme-sun"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></g>
                        <path class="nav-theme-moon" d="M20.8 15A9 9 0 0 1 9 3.2 9 9 0 1 0 20.8 15Z"/>
                    </svg>
                </button>
                @unless(request()->routeIs('profile.show', 'bookings.index'))<a class="nav-button nav-profile" href="{{ route('profile.show') }}">Profile</a>@endunless
                @if(request()->routeIs('profile.show', 'bookings.index'))
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="nav-button" type="submit">Sign out</button>
                    </form>
                @endif
            @else
                <a class="nav-button nav-book-now" href="{{ route('booking.start') }}" @if(request()->routeIs('booking.start', 'bookings.create', 'bookings.receipt', 'bookings.confirmation', 'bookings.paymongo.return')) aria-current="page" @endif>Book now</a>
                <button class="theme-toggle nav-theme-toggle" type="button" role="switch" aria-label="Dark mode" aria-checked="false">
                    <span class="sr-only">Dark mode</span>
                    <svg class="nav-theme-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <g class="nav-theme-sun"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></g>
                        <path class="nav-theme-moon" d="M20.8 15A9 9 0 0 1 9 3.2 9 9 0 1 0 20.8 15Z"/>
                    </svg>
                </button>
                <a class="nav-button" href="{{ route('login') }}">Sign in</a>
            @endauth
        </nav>
    </header>
    <main>
        @if(session('success'))
            <div class="flash success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="flash error">{{ $errors->first() }}</div>
        @endif

        @yield('content')
    </main>
    @stack('late-styles')
    @php($footerContact = \App\Models\BusinessContact::current())
    @php($footerPhone = $footerContact?->phone ?: '0994 995 2174')
    <footer id="contact" class="site-footer">
        <div class="footer-content">
            <section class="footer-brand">
                <a class="brand" href="{{ route('home') }}"><picture class="brand-logo-picture"><source type="image/webp" srcset="{{ asset('images/carolina-logo-256.webp') }}"><img class="brand-logo" src="{{ asset('images/carolina-logo.jpg') }}" alt="Carolina logo"></picture><span>Carolina <small>TRANSIENT HOUSE</small></span></a>
                <p>A thoughtful, comfortable stay in the heart of Tabaco City.</p>
            </section>

            <nav class="footer-column footer-quick" aria-label="Footer navigation">
                <h2>Explore</h2>
                <a href="{{ route('rooms.index') }}">Rooms</a>
                <a href="{{ route('contact') }}">Contact</a>
                @auth<a href="{{ route('bookings.index') }}">My bookings</a>@else<a href="{{ route('bookings.lookup') }}">Find booking</a>@endauth
                <a href="{{ route('about') }}">About</a>
            </nav>

            <section class="footer-column footer-contact">
                <h2>Get in touch</h2>
                <p class="footer-location"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-5.1 7-12a7 7 0 1 0-14 0c0 6.9 7 12 7 12Z"></path><circle cx="12" cy="9" r="2.25"></circle></svg>Tabaco City, Albay</p>
                <a href="tel:{{ preg_replace('/[^+0-9]/', '', $footerPhone) }}">{{ $footerPhone }}</a>
                @if($footerContact?->email)<a href="mailto:{{ $footerContact->email }}">{{ $footerContact->email }}</a>@endif
                <a class="footer-social" href="{{ $footerContact?->facebook_url ?: 'https://www.facebook.com/profile.php?id=61556306344437' }}" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 8h3V4.4c-.5-.1-1.8-.2-3.3-.2-3.4 0-5.7 2.1-5.7 5.9V13H4.3v4h3.8v5h4.7v-5h3.7l.6-4h-4.3v-2.5c0-1.2.3-2.5 2.2-2.5Z"></path></svg><span>Message us on Facebook</span></a>
            </section>
        </div>
        <div class="footer-bottom">
            <small>&copy; {{ date('Y') }} Carolina Transient House</small>
            <div class="footer-bottom-actions">
                <a href="{{ route('privacy') }}">Privacy Policy</a><a href="{{ route('terms') }}">Terms of Service</a>
            </div>
        </div>
    </footer>
    <script>
        (() => {
            const loader = document.getElementById('page-loader');
            const title = document.getElementById('page-loader-title');
            const message = document.getElementById('page-loader-message');
            const network = document.getElementById('network-loader');
            let networkRequests = 0;
            let networkTimer;
            let networkHideTimer;
            let networkFailed = false;
            const show = (heading = 'Preparing your stay', detail = 'Just a moment…') => { title.textContent = heading; message.textContent = detail; loader.classList.add('is-visible'); };
            const hide = () => loader.classList.remove('is-visible');
            window.CarolinaLoading = { show, hide };
            document.addEventListener('click', (event) => {
                if (event.defaultPrevented) return;
                const link = event.target.closest('a[href]');
                if (!link || link.target === '_blank' || link.hasAttribute('download') || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                const destination = new URL(link.href, window.location.href);
                if (destination.origin !== window.location.origin || destination.href === window.location.href || destination.hash && destination.pathname === window.location.pathname) return;
                show('Opening your next step', 'Getting everything ready…');
            });
            document.addEventListener('submit', (event) => {
                if (event.defaultPrevented) return;
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || form.dataset.noLoading !== undefined) return;
                const submitter = event.submitter;
                if ((submitter?.getAttribute('formmethod')?.toLowerCase() ?? form.method) === 'dialog') return;
                const copy = submitter?.dataset.loadingText || (form.matches('.booking-form form') ? 'Saving your reservation…' : 'Saving your changes…');
                show('Please wait', copy);
            });
            const originalFetch = window.fetch.bind(window);
            window.fetch = (...args) => {
                if (args[0] === '/deployment-version') return originalFetch(...args);
                if (!networkRequests) {
                    clearTimeout(networkHideTimer);
                    network.classList.remove('is-complete');
                    networkFailed = false;
                    networkTimer = setTimeout(() => network.classList.add('is-visible'), 220);
                }
                networkRequests += 1;
                return originalFetch(...args).then(response => {
                    networkFailed ||= !response.ok;
                    return response;
                }, error => {
                    networkFailed = true;
                    throw error;
                }).finally(() => {
                    if (--networkRequests) return;
                    clearTimeout(networkTimer);
                    if (networkFailed || !network.classList.contains('is-visible')) {
                        network.classList.remove('is-visible');
                        return;
                    }
                    network.classList.add('is-complete');
                    networkHideTimer = setTimeout(() => {
                        network.classList.remove('is-visible');
                        networkHideTimer = setTimeout(() => network.classList.remove('is-complete'), 180);
                    }, 550);
                });
            };
            window.addEventListener('pageshow', hide);
        })();

        document.addEventListener('DOMContentLoaded', () => {
            const toggle = document.querySelector('.menu-toggle');
            const navigation = document.querySelector('#primary-navigation');
            const glassHeader = document.querySelector('.nav--over-hero');
            const homeHero = document.getElementById('carolina-home-hero');
            if (glassHeader && homeHero) {
                const updateGlassHeader = () => glassHeader.classList.toggle('is-scrolled', window.scrollY > 24 || homeHero.getBoundingClientRect().bottom <= glassHeader.offsetHeight);
                updateGlassHeader();
                window.addEventListener('scroll', updateGlassHeader, { passive: true });
            }
            document.querySelectorAll('.password-toggle').forEach((button) => {
                button.addEventListener('click', () => {
                    const input = button.closest('.password-field')?.querySelector('input');
                    if (!input) return;
                    const visible = input.type === 'text';
                    input.type = visible ? 'password' : 'text';
                    button.textContent = visible ? 'Show' : 'Hide';
                    button.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
                    button.setAttribute('aria-pressed', String(!visible));
                });
            });

            // Keep addresses copied from Markdown or chat apps usable. Those
            // apps sometimes insert a literal backslash before the @ symbol.
            document.querySelectorAll('input[type="email"]').forEach((input) => {
                input.addEventListener('input', () => {
                    if (input.value.includes('\\@')) input.value = input.value.replaceAll('\\@', '@');
                });
            });

            if (!toggle || !navigation) return;

            toggle.addEventListener('click', () => {
                const open = toggle.getAttribute('aria-expanded') === 'true';
                toggle.setAttribute('aria-expanded', String(!open));
                navigation.classList.toggle('is-open', !open);
            });

            navigation.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
                toggle.setAttribute('aria-expanded', 'false');
                navigation.classList.remove('is-open');
            }));
        });
    </script>
    <script src="{{ asset('js/site-back.js') }}?v={{ filemtime(public_path('js/site-back.js')) }}" defer></script>
    @if(config('app.deployment_version') && request()->routeIs('home', 'about', 'rooms.index', 'rooms.show'))
        <script src="{{ asset('js/deployment-refresh.js') }}?v={{ filemtime(public_path('js/deployment-refresh.js')) }}"
                data-version="{{ config('app.deployment_version') }}" data-endpoint="{{ route('deployment.version', [], false) }}" defer></script>
    @endif
</body>
</html>
