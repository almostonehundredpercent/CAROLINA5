<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Today · Carolina</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/frontdesk.css') }}?v={{ filemtime(public_path('css/frontdesk.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/today-payment-card.css') }}?v={{ filemtime(public_path('css/today-payment-card.css')) }}">
    <script src="{{ asset('js/cleaning-countdown.js') }}?v={{ filemtime(public_path('js/cleaning-countdown.js')) }}" defer></script>
    <script src="{{ asset('js/room-work-countdown.js') }}?v={{ filemtime(public_path('js/room-work-countdown.js')) }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/frontdesk-today-layout.css') }}?v={{ filemtime(public_path('css/frontdesk-today-layout.css')) }}">
    <style>
        .today-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;align-items:start}
        .today-grid>.panel{height:max-content}
        .today-list{display:grid;gap:9px}
        .today-item{border:1px solid var(--line);border-radius:8px;padding:12px;display:grid;gap:8px}
        .today-item small{color:var(--muted)}
        .today-schedule{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0}
        .today-schedule>div{min-width:0;padding:9px 10px;border:1px solid var(--line);border-radius:7px;background:rgba(255,255,255,.035)}
        .today-schedule dt{margin-bottom:4px;color:#efaa4c;font-size:.68rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase}
        .today-schedule dd{margin:0;color:var(--ink);font-size:.88rem;font-weight:700;line-height:1.35}
        .today-schedule dd+dd{margin-top:2px}
        .today-actions{display:flex;gap:7px;flex-wrap:wrap;margin-top:2px}
        .today-actions form{margin:0}
        .today-panel-note{margin:0 0 10px;color:var(--muted);font-size:.78rem;line-height:1.45}
        .today-arrival-status{display:inline-flex;width:max-content;padding:4px 7px;border-radius:99px;background:rgba(63,143,91,.14);color:#7bc293;font-size:.66rem;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
        .today-arrival-status.is-overdue{background:rgba(201,75,60,.14);color:#f08d80}
        .today-maintenance-item{background:rgba(215,132,25,.07)}
        .today-maintenance-label{display:inline-flex;width:max-content;padding:4px 7px;border-radius:99px;background:rgba(215,132,25,.14);color:#efaa4c;font-size:.66rem;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
        .today-maintenance-note{margin:0;color:var(--muted);font-size:.82rem;line-height:1.4}
        .frontdesk-carol-recommendation{border:1px solid var(--line);border-radius:10px;background:rgba(255,255,255,.24)}
        .frontdesk-carol-recommendation summary{display:block;padding:12px;list-style:none;cursor:pointer}
        .frontdesk-carol-recommendation summary::-webkit-details-marker{display:none}
        .frontdesk-carol-recommendation summary h3{margin:0 0 6px;color:var(--frontdesk-ink);font-size:1rem}
        .frontdesk-carol-recommendation summary p{margin:0;color:var(--frontdesk-muted);font-size:.84rem;line-height:1.45}
        .frontdesk-carol-recommendation summary span{display:inline-flex;margin-top:9px;color:#995006;font-size:.8rem;font-weight:800}
        .frontdesk-carol-detail{padding:0 12px 12px}
        .frontdesk-carol-detail p{margin:0;color:var(--frontdesk-ink);font-size:.84rem;line-height:1.5}
        .frontdesk-carol-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
        .frontdesk-carol-actions form{margin:0}
        .frontdesk-carol-button{min-height:38px;padding:8px 12px;border:1px solid var(--line);border-radius:8px;background:var(--paper);color:var(--frontdesk-ink);font:inherit;font-size:.78rem;font-weight:800}
        .frontdesk-carol-button.is-primary{border-color:#a1500a;background:#a1500a;color:#fff}
        .frontdesk-carol-active{display:grid;gap:10px}
        .frontdesk-carol-active p{margin:0;color:var(--frontdesk-muted);font-size:.87rem;line-height:1.5}
        .frontdesk-carol-active form{margin:0}
        html.dark-mode .frontdesk-carol-recommendation{background:rgba(255,255,255,.035)}
        html.dark-mode .frontdesk-carol-recommendation summary span{color:#ffc17d}
        html.dark-mode .frontdesk-carol-button.is-primary{border-color:#a1500a;background:#a1500a}
        @media(max-width:1250px){.today-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:700px){.today-grid{grid-template-columns:1fr;gap:12px}.today-schedule{gap:6px}.today-schedule>div{padding:8px}}
        .frontdesk-page .frontdesk-summary.today-layout{grid-template-columns:minmax(0,1fr);gap:16px}
        .today-layout-column{display:grid;gap:16px;min-width:0;align-items:start}
        .frontdesk-page .today-layout .today-layout-priorities{grid-template-columns:minmax(0,3fr) minmax(0,2fr)}
        .frontdesk-page .today-layout .today-layout-secondary{grid-template-columns:minmax(0,1fr)}
        .frontdesk-page .today-layout .today-layout-column > *{grid-area:auto;order:0;min-width:0}
        .frontdesk-page .today-layout .frontdesk-metrics{grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:0}
        .frontdesk-page .today-layout .frontdesk-metric{min-height:88px;padding:8px 12px 8px clamp(34px,4vw,54px)!important;border:1px solid var(--today-border);box-shadow:none!important}
        .frontdesk-page .today-layout .frontdesk-metric-icon{top:8px;left:8px;width:clamp(22px,3vw,32px);height:clamp(22px,3vw,32px)}
        .frontdesk-page .today-layout .frontdesk-metric strong{font-size:28px}
        .frontdesk-page .today-layout .frontdesk-metric small{font-size:12px}

        .frontdesk-page .today-layout :is(.frontdesk-priority-row,.frontdesk-rooms-open,.frontdesk-primary-link){min-height:44px}
        .frontdesk-page .today-layout .frontdesk-metric strong{margin:4px 0}
        .frontdesk-page .today-layout .frontdesk-recent-grid{display:grid;grid-template-columns:minmax(0,1fr);align-items:stretch}
        .frontdesk-page .today-layout .frontdesk-recent-grid .frontdesk-payments{grid-area:1 / 1;aspect-ratio:auto;justify-self:stretch;align-self:stretch;max-width:none;min-width:0;min-height:0;padding:16px!important;grid-template-columns:minmax(max-content,1.1fr) minmax(0,1fr) 52px;grid-template-rows:auto auto auto minmax(100px,1fr) auto}
        .frontdesk-page .today-layout .frontdesk-payments .frontdesk-payment-total{white-space:nowrap;font-size:clamp(1.25rem,2.25vw,2rem)}
        .frontdesk-page .today-layout .frontdesk-payments .frontdesk-feature-title{margin-bottom:2px}
        .frontdesk-page .today-layout .frontdesk-payments .today-payment-sparkline{height:104px;margin-top:0}
        .frontdesk-page .today-layout-column > :is(.frontdesk-attention,.frontdesk-status,.today-attention-activity,.frontdesk-carol){padding:14px 16px!important}
        .frontdesk-page .today-attention-activity .frontdesk-activity-row strong{font-size:14px;line-height:18px}
        .frontdesk-page .today-attention-activity .frontdesk-activity-row small{font-size:12px;line-height:16px}
        .frontdesk-page .today-layout-column > :is(.frontdesk-attention,.frontdesk-status) .frontdesk-feature-title{margin-bottom:8px}
        .frontdesk-page .today-layout .frontdesk-priority-row,.frontdesk-page .today-layout .frontdesk-status .frontdesk-status-list>div{min-height:44px;padding-block:5px}
        .frontdesk-page .today-layout .frontdesk-status>.today-panel-note{margin-bottom:8px}
        .frontdesk-page .today-layout .frontdesk-attention>p{margin:7px 0}
        .frontdesk-page .today-layout .frontdesk-attention>.frontdesk-primary-link{align-self:flex-start;min-height:40px}
        @container (min-width:760px){
            .frontdesk-page .today-layout .today-layout-secondary{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @container (min-width:1060px){
            .frontdesk-page .today-layout .today-layout-secondary:has(.frontdesk-carol):has(.frontdesk-recent-grid){grid-template-columns:minmax(0,1.4fr) repeat(2,minmax(0,1fr))}
        }
        @container (max-width:759px){
            .frontdesk-page .today-layout .frontdesk-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}
            .frontdesk-page .today-layout .today-layout-priorities{grid-template-columns:minmax(0,1fr)}
        }
    </style>
</head>
<body class="frontdesk-page">
<header class="frontdesk-mobile-header">
    <a class="frontdesk-mobile-brand" href="{{ route('admin.frontdesk') }}"><img src="{{ asset('images/carolina-logo.jpg') }}" alt=""><span><b>Carolina</b><small>STAFF WORKSPACE</small></span></a>
    <details class="frontdesk-mobile-menu">
        <summary aria-label="Open staff menu"><span></span><span></span><span></span></summary>
        <div class="frontdesk-mobile-menu-content">
            <nav aria-label="All staff pages">
                @foreach(\App\Support\AdminPermissions::navigation(auth()->user()) as $item)
                    @if(\App\Support\AdminPermissions::allows(auth()->user(), $item['ability']))
                        <a href="{{ route($item['route']) }}" @if(request()->routeIs($item['route'])) aria-current="page" @endif>{{ $item['label'] }}</a>
                    @endif
                @endforeach
            </nav>
            <button class="admin-theme-toggle frontdesk-mobile-theme" type="button" data-admin-theme-toggle role="switch" aria-label="Dark mode" aria-checked="false"><span data-admin-theme-label>Dark mode</span><span class="theme-switch-track" aria-hidden="true"><span class="theme-switch-thumb"><svg viewBox="0 0 24 24"></svg></span></span></button>
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Log out</button></form>
        </div>
    </details>
</header>
<div class="admin-shell">
    @include('admin.partials.sidebar')
    <main class="admin-main">
        <header class="admin-topbar">
            <div>
                <p class="admin-kicker">FRONT DESK</p>
                <h1>Today</h1>
                <p class="admin-subtitle">Front desk overview · {{ $propertyNow->format('l, F j, Y') }} <time class="today-updated" datetime="{{ $propertyNow->toIso8601String() }}">Updated {{ $propertyNow->format('g:i A') }}</time></p>
            </div>
            <a class="frontdesk-walkin" href="{{ route('admin.walk-ins.create') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
                New walk-in
            </a>
        </header>
        @include('admin.partials.flash')

        <section class="frontdesk-summary today-layout" aria-label="Today's overview">
            <section class="carol-room-readiness" aria-labelledby="carol-room-readiness-heading" data-carol-room-readiness="{{ route('admin.frontdesk.room-readiness', [], false) }}" @if($roomReadinessAlerts->isEmpty()) hidden @endif>
                <header class="carol-readiness-header">
                    <span class="frontdesk-feature-icon" aria-hidden="true">✦</span>
                    <h2 id="carol-room-readiness-heading">CAROL · Arrivals at risk</h2>
                </header>
                <div data-carol-readiness-list>
                    @include('admin.partials.carol-room-readiness')
                </div>
            </section>
            <div class="frontdesk-metrics">
                <div class="today-arrivals-tile"><button class="frontdesk-metric" type="button" data-frontdesk-metric-panel="shift-arrivals" data-today-tab-shortcut="shift-arrivals" aria-controls="shift-arrivals"><span class="frontdesk-metric-icon" aria-hidden="true">↗</span><span class="frontdesk-metric-label">Arrivals</span><strong>{{ $arrivals->count() }}</strong><small>Awaiting check-in</small></button>
                    @include('admin.partials.frontdesk-upcoming-arrivals')
                </div>
                <button class="frontdesk-metric" type="button" data-frontdesk-metric-panel="shift-in-house" data-today-tab-shortcut="shift-in-house" aria-controls="shift-in-house"><span class="frontdesk-metric-icon" aria-hidden="true">⌂</span><span class="frontdesk-metric-label">In house</span><strong>{{ $activeStays->count() }}</strong><small>Active stays</small></button>
                <button class="frontdesk-metric" type="button" data-frontdesk-metric-panel="shift-departures" data-today-tab-shortcut="shift-departures" aria-controls="shift-departures"><span class="frontdesk-metric-icon" aria-hidden="true">↗</span><span class="frontdesk-metric-label">Departures</span><strong>{{ $departures->count() }}</strong><small>Due today</small></button>
                <button class="frontdesk-metric" type="button" data-frontdesk-metric-panel="ready-rooms" aria-haspopup="dialog" aria-controls="frontdesk-metric-dialog"><span class="frontdesk-metric-icon" aria-hidden="true">✓</span><span class="frontdesk-metric-label">Rooms ready</span><strong>{{ $roomStatusCounts['available'] }}</strong><small>Available right now</small></button>
            </div>
        </section>
        <div class="today-main-grid">
            <div class="today-shift-card">
        <div class="frontdesk-details-heading"><div><p class="admin-kicker">FRONT DESK</p><h2>Shift details</h2></div>
            <nav class="shift-jump" aria-label="Shift details" data-shift-tabs>
                <a class="shift-tab" href="#shift-arrivals">Arrivals <b>{{ $arrivals->count() }}</b></a>
                <a class="shift-tab" href="#shift-in-house">In house <b>{{ $activeStays->count() }}</b></a>
                <a class="shift-tab" href="#shift-departures">Departures <b>{{ $departures->count() }}</b></a>
                <a class="shift-tab" href="#shift-operations">Room operations <b>{{ $roomOperationBlocks->count() }}</b></a>
            </nav>
        </div>

        <section class="today-grid">
            @if($cancellationRequests->isNotEmpty())
                <section class="panel" aria-labelledby="cancellation-requests-title">
                    <div class="panel-heading"><div><p class="admin-kicker">LEGACY REQUESTS</p><h2 id="cancellation-requests-title">{{ $cancellationRequests->count() }} cancellation request{{ $cancellationRequests->count() === 1 ? '' : 's' }}</h2></div></div>
                    <p class="today-panel-note">The booking stays active and the room stays reserved until you confirm.</p>
                    <div class="today-list">
                        @foreach($cancellationRequests as $booking)
                            <article class="today-item">
                                <b>{{ $booking->reference }} · {{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</b>
                                <small>{{ $booking->room?->name }} · Requested {{ $booking->cancellation_requested_at?->format('M j, g:i A') }}</small>
                                <div class="today-actions">
                                    <form method="POST" action="{{ route('admin.bookings.cancellation-request.resolve', $booking) }}" data-admin-confirm data-confirm-title="Confirm cancellation?" data-confirm-message="Confirm this guest’s request? This cancels the booking and releases the room dates." data-confirm-action="Confirm cancellation" data-confirm-style="cancellation">
                                        @csrf<input type="hidden" name="decision" value="confirm"><button class="status-select cancelled" type="submit">Confirm cancellation</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.bookings.cancellation-request.resolve', $booking) }}" data-admin-confirm data-confirm-title="Decline cancellation?" data-confirm-message="Decline this request? The booking will remain active and the room will stay reserved." data-confirm-action="Decline request">
                                        @csrf<input type="hidden" name="decision" value="decline"><button class="status-select" type="submit">Decline</button>
                                    </form>
                                    <button class="status-select" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">View booking</button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($earlyCheckoutRequests->isNotEmpty())
                <section class="panel" aria-labelledby="early-checkout-requests-title">
                    <div class="panel-heading"><div><p class="admin-kicker">GUEST REQUESTS</p><h2 id="early-checkout-requests-title">{{ $earlyCheckoutRequests->count() }} early check-out request{{ $earlyCheckoutRequests->count() === 1 ? '' : 's' }}</h2></div></div>
                    <p class="today-panel-note">The guest remains checked in until you confirm the departure.</p>
                    <div class="today-list">
                        @foreach($earlyCheckoutRequests as $booking)
                            <article class="today-item">
                                <b>{{ $booking->reference }} · {{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</b>
                                <small>{{ $booking->room?->name }} · Requested {{ $booking->early_checkout_requested_at?->format('M j, g:i A') }}</small>
                                @php $earlyCheckoutBalance = \App\Support\FinancialSummary::forBooking($booking)['outstanding']; @endphp
                                <div class="today-actions">
                                    <form method="POST" action="{{ route('admin.bookings.early-checkout.resolve', $booking) }}" data-admin-confirm data-confirm-title="Confirm early check-out?" data-confirm-message="Confirm {{ $booking->guest_name ?? $booking->user?->name ?? 'this guest' }}’s departure now? This marks the booking checked out and starts room cleaning. The booking total stays the same; refunds are handled separately." data-confirm-action="Confirm check-out">
                                        @csrf<input type="hidden" name="decision" value="confirm"><button class="checkout-action-button" type="submit" @disabled($earlyCheckoutBalance > 0.001)>Confirm check-out</button>
                                    </form>
                                    @if($earlyCheckoutBalance > 0.001)
                                        @include('admin.partials.balance-dialog', ['booking' => $booking, 'balance' => $earlyCheckoutBalance, 'dialogContext' => 'early-request'])
                                    @endif
                                    <form method="POST" action="{{ route('admin.bookings.early-checkout.resolve', $booking) }}" data-admin-confirm data-confirm-title="Decline this request?" data-confirm-message="Decline this early check-out request? The guest will remain checked in." data-confirm-action="Decline request" data-confirm-style="cancellation">
                                        @csrf<input type="hidden" name="decision" value="decline"><button class="status-select cancelled" type="submit">Decline</button>
                                    </form>
                                    <button class="status-select" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">View booking</button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="panel" id="shift-arrivals" tabindex="-1">
                <div class="panel-heading"><div><p class="admin-kicker">ARRIVALS</p><h2>{{ $arrivals->count() }} awaiting check-in</h2></div></div>
                <p class="today-panel-note">A guest appears under In house after staff records their actual arrival.</p>
                <div class="shift-table-scroll">
                <table class="shift-details-table"><thead><tr><th scope="col">Guest &amp; status</th><th scope="col">Room &amp; payment</th><th scope="col">Stay schedule</th><th scope="col">Actions</th></tr></thead><tbody>
                    @forelse($arrivals as $booking)
                        <tr><td>
                            <b>{{ $booking->reference }} · {{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</b>
                            @if($booking->check_in_at && $booking->check_in_at->lte($propertyNow))
                                <span class="today-arrival-status is-overdue">Check-in time passed · confirm arrival</span>
                            @else
                                <span class="today-arrival-status">Expected today</span>
                            @endif
                            </td><td><div class="shift-room-payment"><span>{{ $booking->room?->name }}</span><span class="shift-payment-status {{ $booking->payment_status === 'paid' ? 'is-paid' : 'is-pending' }}">Payment: {{ ucfirst((string) ($booking->payment_status ?: 'Not recorded')) }}</span></div></td><td>
                            <dl class="today-schedule">
                                <div><dt>Check-in</dt><dd><time datetime="{{ $booking->check_in_at?->toIso8601String() }}">{{ $booking->check_in_at?->format('M j, Y') ?? $booking->check_in?->format('M j, Y') }}</time></dd><dd>{{ $booking->check_in_at?->format('g:i A') ?? 'Time not recorded' }}</dd></div>
                                <div><dt>Check-out</dt><dd><time datetime="{{ $booking->check_out_at?->toIso8601String() }}">{{ $booking->check_out_at?->format('M j, Y') ?? $booking->check_out?->format('M j, Y') }}</time></dd><dd>{{ $booking->check_out_at?->format('g:i A') ?? 'Time not recorded' }}</dd></div>
                            </dl>
                            </td><td><div class="today-actions">
                                <button class="status-select" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">View booking</button>
                                @if($arrivalConflicts->get($booking->id))
                                    <span class="today-arrival-status is-overdue shift-arrival-conflict">Check-in blocked · {{ $arrivalConflicts->get($booking->id) }}</span>
                                @elseif($booking->check_in_at?->lte($propertyNow))
                                    <form method="POST" action="{{ route('admin.bookings.check-in', $booking) }}" data-admin-confirm data-confirm-title="Check in this guest?" data-confirm-message="Check in {{ $booking->guest_name ?? $booking->user?->name ?? 'this guest' }} now? This marks the reservation as checked in." data-confirm-action="Check in guest">
                                        @csrf<input type="hidden" name="action" value="check_in"><button class="status-select confirmed">Check in</button>
                                    </form>
                                @endif
                                @if(\App\Support\FinancialSummary::forBooking($booking)['outstanding'] > 0)
                                    <button class="status-select" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" data-booking-details-target="record-payment" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">Record payment</button>
                                @endif
                            </div>
                        </td></tr>
                    @empty
                        <tr><td colspan="4" class="empty-copy">No arrivals need check-in today.</td></tr>
                    @endforelse
                </tbody></table>
                </div>
            </section>

<section class="panel" id="shift-in-house" tabindex="-1">
                <div class="panel-heading"><div><p class="admin-kicker">IN HOUSE</p><h2>{{ $activeStays->count() }} active stay{{ $activeStays->count() === 1 ? '' : 's' }}</h2></div></div>
                <div class="today-list">
                    <table class="shift-details-table"><thead><tr><th scope="col">Guest &amp; status</th><th scope="col">Room &amp; payment</th><th scope="col">Stay schedule</th><th scope="col">Actions</th></tr></thead><tbody>
                    @forelse($activeStays as $booking)
                        <tr><td>
                            @php $activeStayBalance = \App\Support\FinancialSummary::forBooking($booking)['outstanding']; @endphp
                            <b>{{ $booking->reference }} · {{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</b><span class="today-arrival-status">Checked in</span></td><td><div class="shift-room-payment"><span>{{ $booking->room?->name }}</span><span class="shift-payment-status {{ $booking->payment_status === 'paid' ? 'is-paid' : 'is-pending' }}">Payment: {{ ucfirst((string) ($booking->payment_status ?: 'Not recorded')) }}</span></div>
                            </td><td>
                            <dl class="today-schedule">
                                <div><dt>Check-in</dt><dd><time datetime="{{ $booking->check_in_at?->toIso8601String() }}">{{ $booking->check_in_at?->format('M j, Y') ?? $booking->check_in?->format('M j, Y') }}</time></dd><dd>{{ $booking->check_in_at?->format('g:i A') ?? 'Time not recorded' }}</dd></div>
                                <div><dt>Check-out</dt><dd><time datetime="{{ $booking->check_out_at?->toIso8601String() }}">{{ $booking->check_out_at?->format('M j, Y') ?? $booking->check_out?->format('M j, Y') }}</time></dd><dd>{{ $booking->check_out_at?->format('g:i A') ?? 'Time not recorded' }}</dd></div>
                            </dl>
                            </td><td><div class="today-actions">
                                <button class="status-select" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">View booking</button>
                                <button class="status-select confirmed" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" data-booking-details-target="stay-extension" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">Extend hours</button>
                                <form method="POST" action="{{ route('admin.bookings.check-out', $booking) }}" data-admin-confirm data-confirm-kicker="GUEST DEPARTURE" data-confirm-title="{{ $booking->early_checkout_status === 'requested' ? 'Confirm early check-out?' : 'Check out this guest?' }}" data-confirm-message="{{ $booking->early_checkout_status === 'requested' ? 'Confirm this guest’s requested departure now? This records check-out and starts room cleaning.' : 'Check out ' . ($booking->guest_name ?? $booking->user?->name ?? 'this guest') . ' now? This records the departure and starts room cleaning.' }}" data-confirm-action="Check out guest">
                                    @csrf<input type="hidden" name="action" value="check_out"><button class="checkout-action-button" type="submit" @disabled($activeStayBalance > 0.001)>Check out</button>
                                </form>
                                @if($activeStayBalance > 0.001)
                                    @include('admin.partials.balance-dialog', ['booking' => $booking, 'balance' => $activeStayBalance, 'dialogContext' => 'active-stay'])
                                @endif
                            </div>
                        </td></tr>
                    @empty
                        <tr><td colspan="4" class="empty-copy">No guests are currently checked in.</td></tr>
                    @endforelse
                    </tbody></table>
                </div>
            </section>

            <section class="panel" id="shift-departures" tabindex="-1">
                <div class="panel-heading"><div><p class="admin-kicker">DEPARTURES</p><h2>{{ $departures->count() }} due today</h2></div></div>
                <div class="today-list">
                    <table class="shift-details-table"><thead><tr><th scope="col">Guest &amp; status</th><th scope="col">Room &amp; payment</th><th scope="col">Stay schedule</th><th scope="col">Actions</th></tr></thead><tbody>
                    @forelse($departures as $booking)
                        <tr><td>
                            @php $departureBalance = \App\Support\FinancialSummary::forBooking($booking)['outstanding']; @endphp
                            <b>{{ $booking->reference }} · {{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</b><span class="today-arrival-status">Checked in</span></td><td><div class="shift-room-payment"><span>{{ $booking->room?->name }}</span><span class="shift-payment-status {{ $booking->payment_status === 'paid' ? 'is-paid' : 'is-pending' }}">Payment: {{ ucfirst((string) ($booking->payment_status ?: 'Not recorded')) }}</span></div>
                            </td><td>
                            <dl class="today-schedule">
                                <div><dt>Check-in</dt><dd><time datetime="{{ $booking->check_in_at?->toIso8601String() }}">{{ $booking->check_in_at?->format('M j, Y') ?? $booking->check_in?->format('M j, Y') }}</time></dd><dd>{{ $booking->check_in_at?->format('g:i A') ?? 'Time not recorded' }}</dd></div>
                                <div><dt>Check-out</dt><dd><time datetime="{{ $booking->check_out_at?->toIso8601String() }}">{{ $booking->check_out_at?->format('M j, Y') ?? $booking->check_out?->format('M j, Y') }}</time></dd><dd>{{ $booking->check_out_at?->format('g:i A') ?? 'Time not recorded' }}</dd></div>
                            </dl>
                            </td><td><div class="today-actions">
                                <form method="POST" action="{{ route('admin.bookings.check-out', $booking) }}" data-admin-confirm data-confirm-kicker="GUEST DEPARTURE" data-confirm-title="{{ $booking->early_checkout_status === 'requested' ? 'Confirm early check-out?' : 'Check out this guest?' }}" data-confirm-message="{{ $booking->early_checkout_status === 'requested' ? 'Confirm this guest’s requested departure now? This records check-out and starts room cleaning.' : 'Check out ' . ($booking->guest_name ?? $booking->user?->name ?? 'this guest') . ' now? This records the departure and marks the room for cleaning.' }}" data-confirm-action="Check out guest">
                                    @csrf<input type="hidden" name="action" value="check_out"><button class="checkout-action-button" type="submit" @disabled($departureBalance > 0.001)>{{ $booking->early_checkout_status === 'requested' ? 'Confirm request' : 'Check out' }}</button>
                                </form>
                                @if($departureBalance > 0.001)
                                    @include('admin.partials.balance-dialog', ['booking' => $booking, 'balance' => $departureBalance, 'dialogContext' => 'departure'])
                                @endif
                                <button class="status-select" type="button" data-frontdesk-booking-details="{{ route('admin.bookings.show', ['booking' => $booking, 'from' => 'today']) }}" data-booking-reference="{{ $booking->reference }}" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">View booking</button>
                            </div>
                        </td></tr>
                    @empty
                        <tr><td colspan="4" class="empty-copy">No departures are waiting today.</td></tr>
                    @endforelse
                    </tbody></table>
                </div>
            </section>

            <section class="panel" id="shift-operations" tabindex="-1">
                <div class="panel-heading"><div><p class="admin-kicker">ROOM OPERATIONS</p><h2>{{ $roomOperationBlocks->count() }} item{{ $roomOperationBlocks->count() === 1 ? '' : 's' }} today</h2></div></div>
                <a class="frontdesk-text-link shift-operations-link" href="{{ route('admin.room-operations') }}">Open work queue <span aria-hidden="true">→</span></a>
                <div class="today-list">
                    <table class="shift-details-table"><thead><tr><th scope="col">Room &amp; status</th><th scope="col">Schedule &amp; notes</th><th scope="col">Checkup &amp; countdown</th></tr></thead><tbody>
                    @forelse($roomOperationBlocks as $block)
                        <tr><td>
                            <b>{{ $block->room?->name ?? 'Room' }}</b>
                            <span class="today-maintenance-label {{ $block->starts_at->lte($propertyNow) && $block->ends_at->gt($propertyNow) ? 'is-active-work' : '' }}">{{ ucfirst($block->status) }} · {{ $block->starts_at->lte($propertyNow) && $block->ends_at->gt($propertyNow) ? 'In progress' : 'Scheduled today' }}</span>
                            </td><td>
                            <small>{{ $block->starts_at->format('M j · g:i A') }} – {{ $block->ends_at->format('M j · g:i A') }}</small>
                            @if($block->notes)<p class="today-maintenance-note">{{ $block->notes }}</p>@endif
                            </td><td>
                            @if($block->checkoutCheckup)<a class="status-select" href="{{ route('admin.room-operations', ['view' => 'checklists', 'room_id' => $block->room_id]) }}#room-inspection">Room checkup</a>@endif
                            <strong class="today-work-countdown" role="timer" data-work-window data-start="{{ $block->starts_at->timestamp - $propertyNow->timestamp }}" data-end="{{ $block->ends_at->timestamp - $propertyNow->timestamp }}">{{ $block->starts_at->gt($propertyNow) ? 'Scheduled' : ($block->ends_at->gt($propertyNow) ? 'Work in progress' : 'Work window ended') }}</strong>
                        </td></tr>
                    @empty
                        <tr><td colspan="3" class="empty-copy">No cleaning or maintenance items overlap today.</td></tr>
                    @endforelse
                    </tbody></table>
                </div>
            </section>
        </section>
            </div>
            <div class="today-layout-column today-layout-priorities">
                <section class="frontdesk-feature frontdesk-attention">
                    <div class="frontdesk-feature-title"><span class="frontdesk-feature-icon" aria-hidden="true">!</span><div><p class="admin-kicker">SHIFT PRIORITIES</p><h2>Needs attention</h2></div></div>
                    <div class="today-request-note">
                    @if($pastPendingBookings->isNotEmpty())<p><strong>{{ $pastPendingBookings->count() }}</strong> past booking{{ $pastPendingBookings->count() === 1 ? '' : 's' }} still marked pending</p>@endif
                    @if($pendingRequests || $pastPendingBookings->isNotEmpty() || $cancellationRequests->isNotEmpty() || $earlyCheckoutRequests->isNotEmpty())
                        <button class="frontdesk-primary-link" type="button" data-frontdesk-request-dialog-open>View request details <span aria-hidden="true">→</span></button>
                    @endif
                    </div>
                    <div class="frontdesk-priority-list">
                        <div class="frontdesk-priority-row"><span>Bookings waiting for confirmation</span><strong>{{ $pendingRequests }}</strong></div>
                        <a class="frontdesk-priority-row" href="#shift-arrivals"><span>Arrivals awaiting check-in</span><strong>{{ $arrivals->count() }}</strong></a>
                        <a class="frontdesk-priority-row" href="#shift-departures"><span>Departures due today</span><strong>{{ $departures->count() }}</strong></a>
                        <a class="frontdesk-priority-row" href="#shift-operations"><span>Room operations today</span><strong>{{ $roomOperationBlocks->count() }}</strong></a>
                        <button class="frontdesk-priority-row frontdesk-guest-issue-row" type="button" data-guest-issues-open aria-haspopup="dialog" aria-controls="frontdesk-guest-issues-dialog"><span>Guest issues waiting</span><strong data-guest-issue-open-count>{{ $guestIssueUnreadCount }}</strong></button>
                    </div>
                    @if($cancellationRequests->isNotEmpty())<p><strong>{{ $cancellationRequests->count() }}</strong> cancellation request{{ $cancellationRequests->count() === 1 ? '' : 's' }} from the previous approval workflow</p>@endif
                    @if($earlyCheckoutRequests->isNotEmpty())<p><strong>{{ $earlyCheckoutRequests->count() }}</strong> early check-out request{{ $earlyCheckoutRequests->count() === 1 ? '' : 's' }} waiting for confirmation</p>@endif
                </section>
                <section class="frontdesk-feature frontdesk-status">
                    <div class="frontdesk-feature-title"><span class="frontdesk-feature-icon" aria-hidden="true">⌂</span><div><p class="admin-kicker">LIVE INVENTORY</p><h2>Room status</h2></div></div>
                    @php
                        $cleaningCount = $roomStatusCounts['cleaning'] + $roomStatusCounts['maintenance'];
                    @endphp
                    @if($roomStatusCounts['available'] + $roomStatusCounts['occupied'] + $cleaningCount > 0)
                        <div class="today-status-meter" aria-hidden="true">
                            <span style="flex-grow: {{ (int) $roomStatusCounts['available'] }}"></span>
                            <span style="flex-grow: {{ (int) $roomStatusCounts['occupied'] }}"></span>
                            <span style="flex-grow: {{ (int) $cleaningCount }}"></span>
                        </div>
                    @endif
                    <div class="frontdesk-status-list">
                        <div><span><i class="is-available"></i>Available</span><strong>{{ $roomStatusCounts['available'] }}</strong></div>
                        <div class="today-reserved"><span><i class="is-reserved"></i>Of available, reserved later</span><strong>{{ $roomStatusCounts['reserved'] }}</strong></div>
                        <div><span><i class="is-occupied"></i>Occupied or held now</span><strong>{{ $roomStatusCounts['occupied'] }}</strong></div>
                        <div><span><i class="is-cleaning"></i>Cleaning / maintenance</span><strong>{{ $roomStatusCounts['cleaning'] + $roomStatusCounts['maintenance'] }}</strong></div>
                    </div>
                    <p class="today-panel-note">Held arrivals count here before staff records the guest’s check-in.</p>
                    <button class="frontdesk-text-link frontdesk-rooms-open" type="button" data-frontdesk-rooms-open aria-haspopup="dialog" aria-controls="frontdesk-rooms-dialog">View all rooms <span aria-hidden="true">→</span></button>
                </section>
            </div>
        </div>
        <div class="frontdesk-summary today-layout today-support">
            @if($canSeeDecisionSupport || ($canManageMaintenanceRecommendations ?? false))
            <div class="today-layout-column today-layout-secondary">
                <section class="frontdesk-feature frontdesk-carol">
                    <div class="frontdesk-feature-title"><span class="frontdesk-feature-icon" aria-hidden="true">✦</span><div><p class="admin-kicker">CAROL · DECISION SUPPORT</p><h2>Recommendation</h2></div></div>
                    @include('admin.partials.carol-recommendation-deck', ['signals' => $carolSignals ?? collect(), 'compactToday' => true])
                </section>
                @if($canSeeDecisionSupport)
                    <section class="frontdesk-feature today-attention-activity" aria-label="Recent activity" data-frontdesk-recent-activity>
                        <div class="frontdesk-feature-title"><span class="frontdesk-feature-icon" aria-hidden="true">◷</span><h2>Recent activity</h2></div>
                        @forelse($recentActivity as $activity)
                            <div class="frontdesk-activity-row"><span class="frontdesk-activity-dot" aria-hidden="true"></span><div><strong>{{ preg_replace_callback('/(?<![₱\\d.])([\\d,]+\\.\\d{2})(?= from Business Funds\\b)/u', static fn ($match) => '₱'.number_format((float) str_replace(',', '', $match[1]), 2), $activity->description ?: str_replace('_', ' ', ucfirst($activity->event))) }}</strong><small>{{ $activity->created_at?->diffForHumans() }}</small></div></div>
                        @empty
                            <p class="frontdesk-empty">No recent activity recorded.</p>
                        @endforelse
                    </section>
                    <div class="frontdesk-recent-grid">
                        <a class="frontdesk-feature frontdesk-payments frontdesk-payment-trigger" id="payments-collected-today" href="#payments-collected-today" data-today-payments="{{ route('admin.frontdesk.payments-total') }}" data-frontdesk-payments-open aria-haspopup="dialog" aria-controls="frontdesk-payments-dialog">
                            <div class="frontdesk-feature-title"><span class="frontdesk-feature-icon" aria-hidden="true">₱</span><div><p class="admin-kicker">CONFIRMED PAYMENTS</p><h2>Payments collected today</h2></div></div>
                            <strong class="frontdesk-payment-total" data-today-payments-total>{{ $todayPaymentsLabel }}</strong>
                            <span class="today-payment-balance-label">Total collected</span>
                            <svg class="today-payment-sparkline" data-today-payment-chart viewBox="0 0 160 70" preserveAspectRatio="none" role="img" aria-label="Payments collected each hour today"></svg>
                            <small class="today-payment-comparison" data-today-payment-comparison>Loading comparison…</small>
                            <small class="today-payment-legend"><span>Today</span><span>Yesterday (same time)</span></small>
                            <p class="frontdesk-empty">Gross payments confirmed today, before refunds.</p>
                            <small class="frontdesk-payment-cue">View payment breakdown <span aria-hidden="true">→</span></small>
                        </a>
                    </div>
                @endif
            </div>
            @endif
            @if($canSeeDecisionSupport)
                <dialog class="dashboard-detail-dialog frontdesk-payments-dialog" id="frontdesk-payments-dialog" aria-labelledby="frontdesk-payments-dialog-title">
                    <div class="dashboard-detail-shell">
                        <header class="dashboard-detail-header"><div><p class="admin-kicker">CONFIRMED PAYMENTS</p><h2 id="frontdesk-payments-dialog-title">Payments collected today</h2><p>Each paid transaction included in today’s gross total.</p></div><button class="dashboard-detail-close" type="button" data-frontdesk-payments-close aria-label="Close payment breakdown">×</button></header>
                        <div class="dashboard-detail-body" data-frontdesk-payments-content aria-live="polite">Loading payment breakdown…</div>
                    </div>
                </dialog>
            @endif
        </div>

        <div hidden data-guest-issue-center data-summary-url="{{ route('admin.today.guest-issues.summary') }}" data-index-url="{{ route('admin.today.guest-issues.index') }}" data-work-orders-url="{{ route('admin.room-operations') }}#work-table-all" data-can-create-work-orders="{{ \App\Support\AdminPermissions::allows(auth()->user(), 'room_operations') ? 'true' : 'false' }}" data-initial-latest-id="{{ $latestGuestIssueMessageId }}"></div>
        <dialog class="dashboard-detail-dialog frontdesk-guest-issues-dialog" id="frontdesk-guest-issues-dialog" aria-labelledby="frontdesk-guest-issues-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header">
                    <div><p class="admin-kicker">ACTIVE-STAY GUEST MESSAGES</p><h2 id="frontdesk-guest-issues-title">Guest help chats</h2><p>Messages are linked to the guest’s active stay and room.</p></div>
                    <button class="dashboard-detail-close" type="button" data-guest-issues-close aria-label="Close guest help chats">×</button>
                </header>
                <div class="frontdesk-guest-issues-layout">
                    <nav class="frontdesk-guest-issue-list" data-guest-issue-thread-list aria-label="Open guest chats"></nav>
                    <section class="frontdesk-guest-issue-conversation" aria-label="Selected guest chat">
                        <div class="frontdesk-guest-issue-conversation-head"><div><h3 data-guest-issue-thread-title>Select a guest chat</h3><small data-guest-issue-thread-meta></small></div><button class="frontdesk-guest-issue-close" type="button" data-guest-issue-close-thread hidden>Close chat</button></div>
                        <p class="frontdesk-guest-issue-suggestion" data-guest-issue-suggestion hidden></p>
                        <div class="frontdesk-guest-issue-messages" data-guest-issue-messages aria-live="polite" aria-relevant="additions text"><p class="frontdesk-empty">Choose a guest chat to review its messages.</p></div>
                        <form class="frontdesk-guest-issue-reply" data-guest-issue-reply hidden>
                            @csrf
                            <textarea id="frontdesk-guest-issue-reply-message" name="message" rows="2" maxlength="1500" placeholder="Reply to the guest…" required></textarea>
                            <div class="frontdesk-guest-issue-reply-actions">
                                <label for="frontdesk-guest-issue-reply-message">Reply to the guest</label>
                                <button class="frontdesk-carol-button is-primary" type="submit">Send reply</button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </dialog>
        <button class="frontdesk-guest-issue-toast" type="button" data-guest-issue-toast hidden aria-live="polite"></button>

        @if($pendingRequests || $pastPendingBookings->isNotEmpty() || $cancellationRequests->isNotEmpty() || $earlyCheckoutRequests->isNotEmpty())
            <dialog class="dashboard-detail-dialog" id="frontdesk-request-dialog" aria-labelledby="frontdesk-request-dialog-title">
                <div class="dashboard-detail-shell">
                    <header class="dashboard-detail-header">
                        <div><p class="admin-kicker">SHIFT PRIORITIES</p><h2 id="frontdesk-request-dialog-title">Requests needing action</h2><p>Pending bookings are not confirmed yet. Past stays are listed separately.</p></div>
                        <button class="dashboard-detail-close" type="button" data-frontdesk-request-dialog-close aria-label="Close request details">×</button>
                    </header>
                    <div class="dashboard-detail-body">
                        @if($pendingBookingRequests->isNotEmpty())
                        <section class="dashboard-detail-section">
                            <h3>Unconfirmed bookings · {{ $pendingBookingRequests->count() }}</h3>
                            <div class="dashboard-detail-table-wrap" role="region" aria-label="Booking requests waiting for review" tabindex="0">
                                <table class="dashboard-detail-table"><thead><tr><th>Guest / reference</th><th>Room</th><th>Stay</th><th>Guests</th><th>Payment</th><th>Action</th></tr></thead><tbody>
                                    @foreach($pendingBookingRequests as $requestBooking)
                                        <tr>
                                            <td><strong>{{ $requestBooking->guest_name ?? $requestBooking->user?->name ?? 'Guest' }}</strong><small>{{ $requestBooking->reference }}</small></td>
                                            <td>{{ $requestBooking->room?->name ?? 'Room removed' }}</td>
                                            <td>{{ $requestBooking->check_in_at?->format('M j, Y · g:i A') ?? $requestBooking->check_in?->format('M j, Y') }}<br>{{ $requestBooking->check_out_at?->format('M j, Y · g:i A') ?? $requestBooking->check_out?->format('M j, Y') }}</td>
                                            <td>{{ $requestBooking->guests ?? 1 }}</td>
                                            <td>₱{{ number_format((float) $requestBooking->total_amount, 2) }}<small>{{ $requestBooking->payment_method ? strtoupper($requestBooking->payment_method).' · ' : '' }}{{ ucfirst(str_replace('_', ' ', (string) $requestBooking->payment_status)) }}</small>
                                                @if((float) $requestBooking->deposit_amount > 0)<small>Downpayment ₱{{ number_format((float) $requestBooking->deposit_amount, 2) }} · {{ $requestBooking->deposit_status === 'verified' || $requestBooking->deposit_verified_at ? 'verified' : 'awaiting verification' }}</small>@endif
                                            </td>
                                            <td><div class="frontdesk-request-actions">
                                                @if((float) $requestBooking->deposit_amount <= 0 || $requestBooking->deposit_status === 'verified' || $requestBooking->deposit_verified_at)
                                                    <form method="POST" action="{{ route('admin.bookings.update', $requestBooking) }}" data-admin-confirm data-confirm-title="Confirm this booking?" data-confirm-message="Confirm {{ $requestBooking->guest_name ?? $requestBooking->user?->name ?? 'this guest' }}’s booking for {{ $requestBooking->room?->name ?? 'this room' }}? This reserves the room for the listed stay dates." data-confirm-action="Confirm booking">
                                                        @csrf @method('PATCH')<input type="hidden" name="status" value="confirmed"><button class="status-select confirmed" type="submit">Confirm</button>
                                                    </form>
                                                @else
                                                    <button class="status-select" type="button" disabled title="Verify the required downpayment before confirming">Verify payment first</button>
                                                @endif
                                                <form method="POST" action="{{ route('admin.bookings.update', $requestBooking) }}" data-admin-confirm data-confirm-title="Cancel this booking?" data-confirm-message="Cancel {{ $requestBooking->reference }}? The room dates will be released." data-confirm-action="Cancel booking" data-confirm-style="cancellation">
                                                    @csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><button class="status-select cancelled" type="submit">Cancel</button>
                                                </form>
                                            </div></td>
                                        </tr>
                                    @endforeach
                                </tbody></table>
                            </div>
                        </section>
                        @endif

                        @if($pastPendingBookings->isNotEmpty())
                        <section class="dashboard-detail-section">
                            <h3>Past stays still marked pending · {{ $pastPendingBookings->count() }}</h3>
                            <p class="dashboard-detail-empty">These stay dates have ended, but the booking status was never finalized.</p>
                            <div class="dashboard-detail-table-wrap" role="region" aria-label="Past stays still marked pending" tabindex="0">
                                <table class="dashboard-detail-table"><thead><tr><th>Guest / reference</th><th>Room</th><th>Stay</th><th>Guests</th><th>Payment</th></tr></thead><tbody>
                                    @foreach($pastPendingBookings as $requestBooking)
                                        <tr>
                                            <td><strong>{{ $requestBooking->guest_name ?? $requestBooking->user?->name ?? 'Guest' }}</strong><small>{{ $requestBooking->reference }}</small></td>
                                            <td>{{ $requestBooking->room?->name ?? 'Room removed' }}</td>
                                            <td>{{ $requestBooking->check_in_at?->format('M j, Y · g:i A') ?? $requestBooking->check_in?->format('M j, Y') }}<br>{{ $requestBooking->check_out_at?->format('M j, Y · g:i A') ?? $requestBooking->check_out?->format('M j, Y') }}</td>
                                            <td>{{ $requestBooking->guests ?? 1 }}</td>
                                            <td>₱{{ number_format((float) $requestBooking->total_amount, 2) }}<small>{{ $requestBooking->payment_method ? strtoupper($requestBooking->payment_method).' · ' : '' }}{{ ucfirst(str_replace('_', ' ', (string) $requestBooking->payment_status)) }}</small>
                                                @if((float) $requestBooking->deposit_amount > 0)<small>Downpayment ₱{{ number_format((float) $requestBooking->deposit_amount, 2) }} · {{ $requestBooking->deposit_status === 'verified' || $requestBooking->deposit_verified_at ? 'verified' : 'awaiting verification' }}</small>@endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody></table>
                            </div>
                        </section>
                        @endif

                        @if($cancellationRequests->isNotEmpty())
                        <section class="dashboard-detail-section">
                            <h3>Cancellation requests · {{ $cancellationRequests->count() }}</h3>
                            <div class="dashboard-detail-table-wrap" role="region" aria-label="Cancellation requests from the previous approval workflow" tabindex="0">
                                <table class="dashboard-detail-table"><thead><tr><th>Guest / reference</th><th>Room</th><th>Check-in</th><th>Requested</th><th>Reason</th><th>Action</th></tr></thead><tbody>
                                    @foreach($cancellationRequests as $cancellationRequest)
                                        <tr>
                                            <td><strong>{{ $cancellationRequest->guest_name ?? $cancellationRequest->user?->name ?? 'Guest' }}</strong><small>{{ $cancellationRequest->reference }}</small></td><td>{{ $cancellationRequest->room?->name ?? 'Room removed' }}</td><td>{{ $cancellationRequest->check_in_at?->format('M j, Y · g:i A') ?? $cancellationRequest->check_in?->format('M j, Y') }}</td><td>{{ $cancellationRequest->cancellation_requested_at?->format('M j · g:i A') ?? '—' }}</td><td>{{ $cancellationRequest->cancellation_reason ?: 'No reason provided' }}</td>
                                            <td><div class="frontdesk-request-actions">
                                                <form method="POST" action="{{ route('admin.bookings.cancellation-request.resolve', $cancellationRequest) }}" data-admin-confirm data-confirm-title="Confirm cancellation?" data-confirm-message="Confirm {{ $cancellationRequest->guest_name ?? $cancellationRequest->user?->name ?? 'this guest' }}’s request? This cancels the booking and releases the room dates." data-confirm-action="Confirm cancellation" data-confirm-style="cancellation">
                                                    @csrf<input type="hidden" name="decision" value="confirm"><button class="status-select cancelled" type="submit">Confirm</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.bookings.cancellation-request.resolve', $cancellationRequest) }}" data-admin-confirm data-confirm-title="Decline cancellation?" data-confirm-message="Decline this request? The booking will remain active and the room will stay reserved." data-confirm-action="Decline request">
                                                    @csrf<input type="hidden" name="decision" value="decline"><button class="status-select" type="submit">Decline</button>
                                                </form>
                                            </div></td>
                                        </tr>
                                    @endforeach
                                </tbody></table>
                            </div>
                        </section>
                        @endif

                        @if($earlyCheckoutRequests->isNotEmpty())
                        <section class="dashboard-detail-section">
                            <h3>Early check-out requests · {{ $earlyCheckoutRequests->count() }}</h3>
                            <div class="dashboard-detail-table-wrap" role="region" aria-label="Early check-out requests waiting for confirmation" tabindex="0">
                                <table class="dashboard-detail-table"><thead><tr><th>Guest / reference</th><th>Room</th><th>Scheduled check-out</th><th>Requested</th><th>Balance</th><th>Action</th></tr></thead><tbody>
                                    @foreach($earlyCheckoutRequests as $earlyCheckoutRequest)
                                        @php $earlyCheckoutBalance = \App\Support\FinancialSummary::forBooking($earlyCheckoutRequest)['outstanding']; @endphp
                                        <tr>
                                            <td><strong>{{ $earlyCheckoutRequest->guest_name ?? $earlyCheckoutRequest->user?->name ?? 'Guest' }}</strong><small>{{ $earlyCheckoutRequest->reference }}</small></td><td>{{ $earlyCheckoutRequest->room?->name ?? 'Room removed' }}</td><td>{{ $earlyCheckoutRequest->check_out_at?->format('M j, Y · g:i A') ?? $earlyCheckoutRequest->check_out?->format('M j, Y') }}</td><td>{{ $earlyCheckoutRequest->early_checkout_requested_at?->format('M j · g:i A') ?? '—' }}</td><td>₱{{ number_format($earlyCheckoutBalance, 2) }}@if($earlyCheckoutBalance > 0.001)<small>Pay before check-out</small>@endif</td>
                                            <td><div class="frontdesk-request-actions">
                                                <form method="POST" action="{{ route('admin.bookings.early-checkout.resolve', $earlyCheckoutRequest) }}" data-admin-confirm data-confirm-title="Confirm early check-out?" data-confirm-message="Confirm {{ $earlyCheckoutRequest->guest_name ?? $earlyCheckoutRequest->user?->name ?? 'this guest' }}’s departure now? This marks the booking checked out and starts room cleaning. The booking total stays the same; refunds are handled separately." data-confirm-action="Confirm check-out">
                                                    @csrf<input type="hidden" name="decision" value="confirm"><button class="status-select confirmed" type="submit" @disabled($earlyCheckoutBalance > 0.001) title="{{ $earlyCheckoutBalance > 0.001 ? 'Pay the remaining balance before confirming' : 'Confirm early check-out' }}">Confirm check-out</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.bookings.early-checkout.resolve', $earlyCheckoutRequest) }}" data-admin-confirm data-confirm-title="Decline early check-out?" data-confirm-message="Decline this request? The guest will remain checked in." data-confirm-action="Decline request" data-confirm-style="cancellation">
                                                    @csrf<input type="hidden" name="decision" value="decline"><button class="status-select cancelled" type="submit">Decline</button>
                                                </form>
                                            </div></td>
                                        </tr>
                                    @endforeach
                                </tbody></table>
                            </div>
                        </section>
                        @endif
                    </div>
                </div>
            </dialog>
        @endif

        <section class="panel" id="ready-rooms" hidden>
            <div class="panel-heading"><div><p class="admin-kicker">ROOM AVAILABILITY</p><h2>{{ $readyRooms->count() }} room{{ $readyRooms->count() === 1 ? '' : 's' }} ready now</h2></div></div>
            <div class="shift-table-scroll" role="region" aria-label="Rooms ready now" tabindex="0">
                <table class="shift-details-table"><thead><tr><th scope="col">Room</th><th scope="col">Type</th><th scope="col">Capacity</th><th scope="col">Rate</th></tr></thead><tbody>
                @forelse($readyRooms as $readyRoom)
                    <tr><td><b>{{ $readyRoom->name }}</b>@if($readyRoom->display_status === 'reserved') <small>· Reserved later</small>@endif</td><td>{{ $readyRoom->room_type ?: 'Room' }}</td><td>{{ $readyRoom->guests }} guest{{ $readyRoom->guests === 1 ? '' : 's' }}</td><td>₱{{ number_format((float) $readyRoom->price_per_night, 2) }} {{ $readyRoom->rate_label }}</td></tr>
                @empty
                    <tr><td colspan="4" class="empty-copy">No rooms are ready right now.</td></tr>
                @endforelse
                </tbody></table>
            </div>
        </section>
        <dialog class="dashboard-detail-dialog frontdesk-metric-dialog" id="frontdesk-metric-dialog" aria-labelledby="frontdesk-metric-dialog-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">TODAY'S OVERVIEW</p><h2 id="frontdesk-metric-dialog-title" data-frontdesk-metric-title></h2><p class="frontdesk-metric-dialog-hint">Swipe sideways in tables to see all details.</p></div><button class="dashboard-detail-close" type="button" data-frontdesk-metric-close aria-label="Close details">×</button></header>
                <div class="dashboard-detail-body" data-frontdesk-metric-content></div>
            </div>
        </dialog>
        <dialog class="dashboard-detail-dialog frontdesk-booking-dialog" id="frontdesk-booking-dialog" aria-labelledby="frontdesk-booking-dialog-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">BOOKING DETAILS</p><h2 id="frontdesk-booking-dialog-title" data-frontdesk-booking-title></h2></div><button class="dashboard-detail-close" type="button" data-frontdesk-booking-close aria-label="Close booking details">×</button></header>
                <div class="dashboard-detail-body frontdesk-booking-dialog-body" data-frontdesk-booking-content aria-live="polite"></div>
            </div>
        </dialog>
        <dialog class="dashboard-detail-dialog frontdesk-rooms-dialog" id="frontdesk-rooms-dialog" aria-labelledby="frontdesk-rooms-dialog-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">LIVE INVENTORY</p><h2 id="frontdesk-rooms-dialog-title">All rooms · {{ $roomDetails->count() }}</h2><p>Current room availability and the next stay or work window.</p></div><button class="dashboard-detail-close" type="button" data-frontdesk-rooms-close aria-label="Close room status">×</button></header>
                <div class="dashboard-detail-body">
                    @if($roomDetails->isNotEmpty())
                        <div class="dashboard-detail-table-wrap" role="region" aria-label="All room statuses" tabindex="0">
                            <table class="dashboard-detail-table"><thead><tr><th scope="col">Room</th><th scope="col">Status</th><th scope="col">Guest / activity</th><th scope="col">Schedule</th></tr></thead><tbody>
                                @foreach($roomDetails as $roomDetail)
                                    @php $roomStatusLabel = match($roomDetail->display_status) { 'occupied' => 'Occupied or held', 'reserved' => 'Reserved later', 'cleaning' => 'Cleaning', 'maintenance' => 'Maintenance', default => 'Available' }; @endphp
                                    <tr>
                                        <td><strong>{{ $roomDetail->name }}</strong><small>{{ $roomDetail->room_type ?: 'Room' }}</small></td>
                                        <td><span class="dashboard-detail-status is-{{ $roomDetail->display_status }}">{{ $roomStatusLabel }}</span></td>
                                        @if($roomDetail->display_booking)
                                            <td><strong>{{ $roomDetail->display_booking->guest_name ?? $roomDetail->display_booking->user?->name ?? 'Guest' }}</strong><small>{{ $roomDetail->display_status === 'reserved' ? 'Upcoming stay' : 'Current stay' }}</small></td>
                                            <td>{{ $roomDetail->display_booking->check_in_at?->format('M j, g:i A') ?? $roomDetail->display_booking->check_in?->format('M j, Y') }}<small>to {{ $roomDetail->display_booking->check_out_at?->format('M j, g:i A') ?? $roomDetail->display_booking->check_out?->format('M j, Y') }}</small></td>
                                        @elseif($roomDetail->display_block)
                                            <td><strong>{{ ucfirst($roomDetail->display_block->status) }}</strong>@if($roomDetail->display_block->notes)<small>{{ $roomDetail->display_block->notes }}</small>@endif</td>
                                            <td>{{ $roomDetail->display_block->starts_at->format('M j, g:i A') }}<small>to {{ $roomDetail->display_block->ends_at->format('M j, g:i A') }}</small></td>
                                        @else
                                            <td>—</td><td>{{ $roomDetail->display_status === 'available' ? 'Ready now' : 'No schedule recorded' }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody></table>
                        </div>
                    @else
                        <p class="dashboard-detail-empty">No active rooms are in the room list.</p>
                    @endif
                </div>
            </div>
        </dialog>
    </main>
</div>
<nav class="frontdesk-mobile-tabs" aria-label="Quick staff navigation">
    @foreach(\App\Support\AdminPermissions::navigation(auth()->user()) as $item)
        @if($item['group'] === 'primary' && \App\Support\AdminPermissions::allows(auth()->user(), $item['ability']))
            <a href="{{ route($item['route']) }}" @if(request()->routeIs($item['route'])) aria-current="page" @endif>@include('admin.partials.sidebar-icon', ['route' => $item['route']])<span>{{ $item['label'] }}</span></a>
        @endif
    @endforeach
</nav>
@include('admin.partials.confirmation-dialog')
@if($canSeeDecisionSupport)
<script src="{{ asset('js/frontdesk-today-payments.js') }}?v={{ filemtime(public_path('js/frontdesk-today-payments.js')) }}" defer></script>
@endif
<script src="{{ asset('js/frontdesk-shift-tabs.js') }}?v={{ filemtime(public_path('js/frontdesk-shift-tabs.js')) }}" defer></script>
<script src="{{ asset('js/frontdesk-metric-dialog.js') }}?v={{ filemtime(public_path('js/frontdesk-metric-dialog.js')) }}" defer></script>
<script src="{{ asset('js/frontdesk-room-readiness.js') }}?v={{ filemtime(public_path('js/frontdesk-room-readiness.js')) }}" defer></script>
<script src="{{ asset('js/frontdesk-booking-dialog.js') }}?v={{ filemtime(public_path('js/frontdesk-booking-dialog.js')) }}" defer></script>
<script src="{{ asset('js/frontdesk-rooms-dialog.js') }}?v={{ filemtime(public_path('js/frontdesk-rooms-dialog.js')) }}" defer></script>
<script src="{{ asset('js/frontdesk-guest-issues.js') }}?v={{ filemtime(public_path('js/frontdesk-guest-issues.js')) }}" defer></script>
<script>
    (() => {
        const trigger = document.querySelector('[data-frontdesk-request-dialog-open]');
        const dialog = document.getElementById('frontdesk-request-dialog');
        if (!trigger || !dialog || typeof dialog.showModal !== 'function') return;

        trigger.addEventListener('click', () => dialog.showModal());
        dialog.querySelector('[data-frontdesk-request-dialog-close]')?.addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
        dialog.addEventListener('close', () => trigger.focus());
    })();
</script>
</body>
</html>
