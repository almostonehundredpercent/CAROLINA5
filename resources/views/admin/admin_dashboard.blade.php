<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard - Carolina</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <style>
        .metric-grid .metric-card {
            position: relative;
            min-height: 150px;
            padding: 20px 78px 18px 20px;
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: linear-gradient(145deg, rgba(58, 39, 29, .89), rgba(32, 23, 19, .95));
            color: var(--ink);
            text-decoration: none;
        }

        .metric-grid .metric-card--interactive {
            display: block;
            width: 100%;
            appearance: none;
            color: inherit;
            font: inherit;
            text-align: left;
            cursor: pointer;
            transition: border-color .15s ease, transform .15s ease, box-shadow .15s ease;
        }
        .metric-grid .metric-card--interactive:hover { border-color: var(--orange); transform: translateY(-2px); box-shadow: 0 12px 26px rgba(0, 0, 0, .16); }
        .metric-grid .metric-card--interactive:focus-visible { outline: 3px solid var(--orange); outline-offset: 3px; }
        .metric-card-detail-cue { display: block; margin-top: 12px; color: var(--muted); font-size: 11px; font-style: normal; font-weight: 700; }

        html:not(.dark-mode) .metric-grid .metric-card--interactive {
            border-color: #e5ddd4;
            background: #fffdf9;
            color: #2b211b;
        }

        html:not(.dark-mode) .metric-grid .metric-card--interactive small { color: #74685e; }
        html:not(.dark-mode) .metric-grid .metric-card--interactive em { color: #8d4b0b; }

        .metric-grid .metric-card .metric-icon {
            position: absolute;
            top: 18px;
            right: 18px;
            display: grid;
            width: 44px;
            height: 44px;
            place-items: center;
            border-radius: 13px;
            font-size: 20px;
            font-weight: 800;
            line-height: 1;
        }

        .metric-grid .metric-card .metric-icon svg {
            width: 24px;
            height: 24px;
            fill: currentColor;
        }

        .metric-grid .metric-card small {
            margin: 0 0 8px;
        }

        .metric-grid .metric-card em {
            margin-top: 10px;
        }

        .decision-support-grid {
            display: grid;
            align-items: start;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .dss-list,
        .turnover-list {
            display: grid;
            gap: 12px;
        }

        .dss-signal,
        .turnover-item {
            min-width: 0;
            padding: 14px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: color-mix(in srgb, var(--paper) 72%, var(--white));
        }

        .dss-signal h3,
        .turnover-item h3 {
            margin: 0;
            font-size: 14px;
        }

        .dss-signal p,
        .turnover-item p {
            margin: 7px 0;
            line-height: 1.5;
        }

        .dss-rule,
        .turnover-window {
            display: block;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.45;
        }

        .dss-action {
            display: inline-flex;
            margin-top: 10px;
            color: var(--orange-dark);
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }

        .dss-action:hover {
            text-decoration: underline;
        }

        .dss-brand-expansion {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.4;
        }

        .metric-grid .metric-card .metric-icon {
            color: #fff !important;
            background: var(--orange);
        }

        .metric-grid .metric-card .metric-icon svg,
        .metric-grid .metric-card .metric-icon path {
            fill: #fff !important;
        }

        @media (max-width: 700px) {
            .decision-support-grid {
                grid-template-columns: 1fr;
                gap: 14px;
            }

            .metric-grid .metric-card {
                min-height: 132px;
                padding: 16px 66px 16px 16px;
            }

            .metric-grid .metric-card .metric-icon {
                top: 15px;
                right: 15px;
                width: 40px;
                height: 40px;
            }
        }
        /* Reference-matched compact metric cards; preserve existing detail dialogs. */
        .metric-grid .metric-card.metric-card--interactive { min-height: 180px; padding: 66px 100px 18px 20px; border: 0; border-radius: 16px; background: #f2f2f1; color: #202220; box-shadow: none; }
        .metric-grid .metric-card.metric-card--payments { background: #1d1f1c; color: #fff; }
        .metric-grid .metric-card .metric-icon { top: 16px; left: 18px; right: auto; width: 34px; height: 34px; border-radius: 10px; background: #e8e8e5 !important; color: #292d29 !important; }
        .metric-grid .metric-card .metric-icon svg,.metric-grid .metric-card .metric-icon path { fill: currentColor !important; }
        .metric-grid .metric-card--payments .metric-icon { background: #343026 !important; color: #e5a231 !important; }
        .metric-grid .metric-card--confirmed .metric-icon { background: #ffead3 !important; color: #d78220 !important; }
        .metric-grid .metric-card--available .metric-icon { background: #f8e4d8 !important; color: #303631 !important; }
        .metric-grid .metric-card.metric-card--interactive small { color: #565b56; font-size: 12px; margin-bottom: 5px; }
        .metric-grid .metric-card.metric-card--interactive strong { color: inherit; font-size: 28px; line-height: 1.2; }
        .metric-grid .metric-card.metric-card--interactive em { color: #626b62; font-size: 11px; line-height: 1.4; margin-top: 8px; }
        .metric-grid .metric-card--payments.metric-card--interactive small,.metric-grid .metric-card--payments.metric-card--interactive em,.metric-grid .metric-card--payments .metric-card-detail-cue { color: #c9d0c7; }
        .metric-grid .metric-card .metric-card-detail-cue { margin-top: 7px; color: #496c52; font-size: 10px; }
        .metric-sparkline { position: absolute; right: 16px; top: 62px; width: 78px; height: 56px; color: #e6a32e; }
        html.dark-mode .metric-grid .metric-card--interactive:not(.metric-card--payments) { background: #282b28; color: #f5f5ef; }
        html.dark-mode .metric-grid .metric-card--interactive small,html.dark-mode .metric-grid .metric-card--interactive em,html.dark-mode .metric-grid .metric-card-detail-cue { color: #ccd4ca; }
        .metric-grid .metric-card--interactive:hover { transform: translateY(-2px); box-shadow: 0 5px 14px #00000012; }
        @media(max-width:700px) { .metric-grid .metric-card.metric-card--interactive { padding-left:16px; padding-right:90px; } }
        .decision-support-grid>.panel{min-width:0;padding:20px;border:0;border-radius:16px;box-shadow:none}
        .decision-support-grid .panel-heading{margin-bottom:18px;justify-content:flex-start;gap:10px;align-items:center}
        .decision-support-grid .panel-heading::before{content:'';width:6px;height:24px;border-radius:3px;background:#f2a531;flex-shrink:0}
        .decision-support-grid h2{font:700 16px 'DM Sans',sans-serif;margin:0}
        .decision-support-grid .dss-brand-expansion{font-size:11px;margin-top:5px}
        .decision-support-grid .carol-reminder-status{padding:0 0 14px!important;margin:0!important;background:transparent!important;border:0!important;border-radius:0!important;box-shadow:none!important;border-bottom:1px solid var(--line)!important;font-size:12px;gap:12px}
        .decision-support-grid .carol-recommendation-card{padding:14px 0 0!important;background:transparent!important;border:0!important;border-radius:0!important;box-shadow:none!important}
        .decision-support-grid .carol-recommendation-heading{display:none}
        .decision-support-grid .carol-recommendation-card h3{font-size:14px;line-height:1.4}
        .decision-support-grid .carol-recommendation-card p{font-size:12px;line-height:1.5;margin:8px 0}
        .decision-support-grid .carol-action-button{min-height:34px;padding:8px 12px;font-size:11px;border-radius:7px}
        .decision-support-grid .empty-copy{margin:0;padding:15px;background:var(--paper);border-radius:9px;font-size:12px;line-height:1.5}
        .decision-support-grid .turnover-item{border:0;border-bottom:1px solid var(--line);border-radius:0;background:transparent;padding:10px 0}
        .decision-support-grid .turnover-item p{font-size:12px}
        .decision-support-grid .demand-room-row{display:grid;grid-template-columns:26px minmax(0,1fr) auto;align-items:center;gap:10px;margin:0;padding:13px 0;border-bottom:1px solid var(--line);font-size:13px}
        .decision-support-grid .demand-room-row:last-child{border-bottom:0}
        .demand-room-rank{display:grid;place-items:center;width:24px;height:24px;background:var(--paper);color:var(--muted);border-radius:6px;font-size:11px}
        .demand-room-row b{display:flex;gap:6px;align-items:baseline;font-size:16px;font-variant-numeric:tabular-nums}
        .demand-room-row b small{font-size:10px;font-weight:400;color:var(--muted)}
    </style>
    <link rel="stylesheet" href="{{ asset('css/carolina-overview-preview.css') }}">
    <script src="{{ asset('js/carolina-overview-preview.js') }}" defer></script>
</head>
<body class="carolina-overview">
<div class="admin-shell">
    @include('admin.partials.sidebar')
    <main class="admin-main">
        <header class="admin-topbar overview-header">
            <a class="overview-brand" href="{{ route('home') }}"><img src="{{ asset('images/carolina-logo.jpg') }}" alt=""> Carolina</a>
            <nav class="overview-tabs" aria-label="Overview shortcuts"><a href="#overview-welcome" aria-current="page">Overview</a><a href="#rooms">Metrics</a><a href="#reports">Charts</a><a href="#bookings">Bookings</a></nav>
            <div class="admin-user"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><div><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->email }}</small></div></div>
        </header>
        <section id="overview-welcome" class="overview-welcome"><h1>Welcome, {{ auth()->user()->name }}</h1><p>Track bookings, payments, and room availability at a glance.</p></section>
        @if(session('success'))<div class="admin-flash">{{ session('success') }}</div>@endif
        <section class="metric-grid" id="rooms">
            <button class="metric-card metric-card--payments metric-card--interactive" type="button" data-dashboard-dialog-open="dashboard-payments-dialog" aria-haspopup="dialog" aria-controls="dashboard-payments-dialog"><span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 6.5A3.5 3.5 0 0 1 6.5 3h10A2.5 2.5 0 0 1 19 5.5V7h1a2 2 0 0 1 2 2v8.5a3.5 3.5 0 0 1-3.5 3.5h-12A3.5 3.5 0 0 1 3 17.5v-11Zm16 3.5h-4a2 2 0 1 0 0 4h4v-4Zm-4 1.25a.75.75 0 1 1 0 1.5.75.75 0 0 1 0-1.5Z"/></svg></span><small>Net payments recorded</small><strong>₱{{ number_format($revenue) }}</strong><em>{{ $paymentSourceLabel }}</em><span class="metric-card-detail-cue">View payment details</span></button>
            <button class="metric-card metric-card--bookings metric-card--interactive" type="button" data-dashboard-dialog-open="dashboard-bookings-dialog" aria-haspopup="dialog" aria-controls="dashboard-bookings-dialog"><span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 2a2 2 0 0 0-2 2H5a3 3 0 0 0-3 3v12a3 3 0 0 0 3 3h14a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3h-1a2 2 0 0 0-2-2H8Zm0 2h8v2H8V4Zm-2 6h2v2H6v-2Zm4 0h8v2h-8v-2Zm-4 4h2v2H6v-2Zm4 0h8v2h-8v-2Zm-4 4h2v2H6v-2Zm4 0h8v2h-8v-2Z"/></svg></span><small>Total bookings</small><strong>{{ $bookingCount }}</strong><em>All reservations</em><span class="metric-card-detail-cue">View booking breakdown</span></button>
            <button class="metric-card metric-card--confirmed metric-card--interactive" type="button" data-dashboard-dialog-open="dashboard-confirmed-dialog" aria-haspopup="dialog" aria-controls="dashboard-confirmed-dialog"><span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path fill-rule="evenodd" d="M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Zm4.78-12.88a1 1 0 0 0-1.56-1.24l-4.18 5.22-2.33-2.33a1 1 0 0 0-1.42 1.42l3.12 3.12a1 1 0 0 0 1.49-.08l4.88-6.11Z" clip-rule="evenodd"/></svg></span><small>Confirmed</small><strong>{{ $confirmedCount }}</strong><em>Ready for arrival</em><span class="metric-card-detail-cue">View confirmed stays</span></button>
            <button class="metric-card metric-card--available metric-card--interactive" type="button" data-dashboard-dialog-open="dashboard-available-dialog" aria-haspopup="dialog" aria-controls="dashboard-available-dialog"><span class="metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12.67 2.5a1 1 0 0 0-1.34 0l-9 8A1 1 0 0 0 3 12.25h1V20a2 2 0 0 0 2 2h4v-6h4v6h4a2 2 0 0 0 2-2v-7.75h1a1 1 0 0 0 .67-1.75l-9-8Z"/></svg></span><small>Available now</small><strong>{{ $roomsByStatus['available'] }}</strong><em>{{ $roomCount }} active room{{ $roomCount === 1 ? '' : 's' }}</em><span class="metric-card-detail-cue">View available rooms</span></button>
        </section>
        <script>
        document.querySelectorAll('.metric-grid .metric-card').forEach((card, index) => {
            const trends = {{ Illuminate\Support\Js::from($metricTrends ?? []) }};
            const trend = trends[index];
            if (trend && trend.values) {
                card.querySelector('small').textContent = trend.title;
                card.querySelector('strong').textContent = (index === 0 ? '₱' : '') + Number(trend.value).toLocaleString('en-PH', {maximumFractionDigits: index === 0 ? 2 : 0});
                card.querySelector('em').textContent = trend.detail + ' · ' + trend.period;
                card.querySelector('.metric-card-detail-cue').textContent = index === 0 ? 'View all-time payment details' : (index === 1 ? 'View all-time booking breakdown' : 'View all confirmed stays');
            }
            const comparison = document.createElement('span');
            comparison.className = 'metric-card-detail-cue';
            comparison.textContent = trend?.comparison ?? 'Comparison unavailable';
            comparison.style.color = comparison.textContent.startsWith('↓') ? '#c64435' : (comparison.textContent.startsWith('↑') ? '#348354' : 'inherit');
            if (trend?.values) comparison.title = `This month: ${trend.value}; same dates last month: ${trend.previous}. Daily chart and total cover ${trend.period}.`;
            card.append(comparison);
            if (!trend?.values) return;
            const values = trend.values;
            const maximum = Math.max(1, ...values);
            const minimum = Math.min(0, ...values);
            const span = Math.max(1, maximum - minimum);
            const points = values.map((value, i) => `${4 + i * 70 / Math.max(1, values.length - 1)},${48 - (value - minimum) / span * 40}`).join(' ');
            const gradient = `metric-chart-fill-${index}`;
            card.insertAdjacentHTML('beforeend', `<svg class="metric-sparkline" viewBox="0 0 78 56" role="img" aria-label="${trend.label}"><title>${trend.label}: ${values.join(', ')}</title><defs><linearGradient id="${gradient}" x1="0" y1="0" x2="0" y2="1"><stop stop-color="currentColor" stop-opacity=".32"/><stop offset="1" stop-color="currentColor" stop-opacity="0"/></linearGradient></defs><polygon points="4,56 ${points} 74,56" fill="url(#${gradient})"/><polyline points="${points}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>`);
        });
        </script>
        <dialog class="dashboard-detail-dialog" id="dashboard-payments-dialog" aria-labelledby="dashboard-payments-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">PAYMENT LEDGER</p><h2 id="dashboard-payments-title">Net payments recorded</h2><p>{{ $paymentSourceLabel }}</p></div><button class="dashboard-detail-close" type="button" data-dashboard-dialog-close aria-label="Close payment details">×</button></header>
                <div class="dashboard-detail-body">
                    <div class="dashboard-detail-metrics">
                        <div><small>Total paid</small><strong>₱{{ number_format($paymentModalTotals['paid'], 2) }}</strong></div>
                        <div><small>Refunds recorded</small><strong>₱{{ number_format($paymentModalTotals['refunds'], 2) }}</strong></div>
                        <div><small>Net collected</small><strong>₱{{ number_format($paymentModalTotals['net_collected'], 2) }}</strong></div>
                    </div>
                    <section class="dashboard-detail-section"><h3>Latest payment and refund entries</h3>
                        @if($paymentDetails->isNotEmpty())<div class="dashboard-detail-table-wrap" role="region" aria-label="Latest payment and refund records" tabindex="0"><table class="dashboard-detail-table"><thead><tr><th>Recorded</th><th>Reference</th><th>Guest</th><th>Method</th><th>Status</th><th>Amount</th></tr></thead><tbody>
                            @foreach($paymentDetails as $paymentEntry)<tr><td>{{ $paymentEntry->created_at?->format('M j, Y') ?? '—' }}</td><td>{{ $paymentEntry->booking?->reference ?? '—' }}</td><td>{{ $paymentEntry->booking?->guest_name ?? $paymentEntry->booking?->user?->name ?? 'Guest' }}</td><td>{{ ucfirst($paymentEntry->method ?? '—') }}</td><td><span class="dashboard-detail-status">{{ ucfirst($paymentEntry->status) }}</span></td><td>{{ $paymentEntry->status === 'refunded' ? '−' : '' }}₱{{ number_format((float) $paymentEntry->amount, 2) }}</td></tr>@endforeach
                        </tbody></table></div>@else<p class="dashboard-detail-empty">No payment ledger entries are available. The summary above uses the available booking payment records.</p>@endif
                    </section>
                </div>
            </div>
        </dialog>
        <dialog class="dashboard-detail-dialog" id="dashboard-bookings-dialog" aria-labelledby="dashboard-bookings-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">ALL RESERVATIONS</p><h2 id="dashboard-bookings-title">Total bookings · {{ $bookingCount }}</h2><p>Breakdown by current reservation status, plus the latest bookings.</p></div><button class="dashboard-detail-close" type="button" data-dashboard-dialog-close aria-label="Close booking details">×</button></header>
                <div class="dashboard-detail-body">
                    <div class="dashboard-detail-metrics"><div><small>Pending review</small><strong>{{ $pendingCount }}</strong></div><div><small>Confirmed</small><strong>{{ $confirmedCount }}</strong></div><div><small>Cancelled</small><strong>{{ $cancelledCount }}</strong></div></div>
                    <section class="dashboard-detail-section"><h3>Latest bookings · showing {{ $bookings->count() }} of {{ $bookingCount }}</h3>
                        @if($bookings->isNotEmpty())<div class="dashboard-detail-table-wrap" role="region" aria-label="Latest booking records" tabindex="0"><table class="dashboard-detail-table"><thead><tr><th>Reference</th><th>Guest</th><th>Room</th><th>Stay</th><th>Status</th><th>Total</th></tr></thead><tbody>
                            @foreach($bookings as $modalBooking)<tr><td>{{ $modalBooking->reference }}</td><td>{{ $modalBooking->guest_name ?? $modalBooking->user?->name ?? 'Guest' }}</td><td>{{ $modalBooking->room?->name ?? 'Room removed' }}</td><td>{{ $modalBooking->check_in?->format('M j') }}–{{ $modalBooking->check_out?->format('M j, Y') }}</td><td><span class="dashboard-detail-status">{{ ucfirst($modalBooking->status) }}</span></td><td>₱{{ number_format((float) $modalBooking->total_amount, 2) }}</td></tr>@endforeach
                        </tbody></table></div>@else<p class="dashboard-detail-empty">No reservations have been created yet.</p>@endif
                    </section>
                </div>
            </div>
        </dialog>
        <dialog class="dashboard-detail-dialog" id="dashboard-confirmed-dialog" aria-labelledby="dashboard-confirmed-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">CONFIRMED RESERVATIONS</p><h2 id="dashboard-confirmed-title">Confirmed · {{ $confirmedCount }}</h2><p>Guest, room, and stay dates for every confirmed reservation.</p></div><button class="dashboard-detail-close" type="button" data-dashboard-dialog-close aria-label="Close confirmed reservation details">×</button></header>
                <div class="dashboard-detail-body"><section class="dashboard-detail-section">
                    @if($confirmedBookings->isNotEmpty())<div class="dashboard-detail-table-wrap" role="region" aria-label="Confirmed reservations" tabindex="0"><table class="dashboard-detail-table"><thead><tr><th>Reference</th><th>Guest</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Stay status</th></tr></thead><tbody>
                        @foreach($confirmedBookings as $confirmedBooking)<tr><td>{{ $confirmedBooking->reference }}</td><td>{{ $confirmedBooking->guest_name ?? $confirmedBooking->user?->name ?? 'Guest' }}</td><td>{{ $confirmedBooking->room?->name ?? 'Room removed' }}</td><td>{{ $confirmedBooking->check_in_at?->format('M j, Y g:i A') ?? $confirmedBooking->check_in?->format('M j, Y') ?? '—' }}</td><td>{{ $confirmedBooking->check_out_at?->format('M j, Y g:i A') ?? $confirmedBooking->check_out?->format('M j, Y') ?? '—' }}</td><td><span class="dashboard-detail-status">{{ $confirmedBooking->checked_out_at ? 'Checked out' : ($confirmedBooking->checked_in_at ? 'Checked in' : 'Upcoming') }}</span></td></tr>@endforeach
                    </tbody></table></div>@else<p class="dashboard-detail-empty">There are no confirmed reservations.</p>@endif
                </section></div>
            </div>
        </dialog>
        <dialog class="dashboard-detail-dialog" id="dashboard-available-dialog" aria-labelledby="dashboard-available-title">
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header"><div><p class="admin-kicker">CURRENT ROOM STATUS</p><h2 id="dashboard-available-title">Available now · {{ $availableRoomDetails->count() }}</h2><p>Includes rooms with a later reservation. Check dates before assigning a stay.</p></div><button class="dashboard-detail-close" type="button" data-dashboard-dialog-close aria-label="Close available room details">×</button></header>
                <div class="dashboard-detail-body"><section class="dashboard-detail-section">
                    @if($availableRoomDetails->isNotEmpty())<div class="dashboard-detail-table-wrap" role="region" aria-label="Available rooms" tabindex="0"><table class="dashboard-detail-table"><thead><tr><th>Room</th><th>Status</th><th>Next check-in</th><th>Type</th><th>Capacity</th><th>Beds</th><th>Nightly rate</th></tr></thead><tbody>
                        @foreach($availableRoomDetails as $availableRoom)<tr><td>{{ $availableRoom->name }}</td><td>{{ $availableRoom->display_status === 'reserved' ? 'Booked later' : 'Available' }}</td><td>{{ $availableRoom->display_status === 'reserved' ? ($availableRoom->display_booking?->check_in_at?->format('M j, Y g:i A') ?? $availableRoom->display_booking?->check_in?->format('M j, Y') ?? '—') : '—' }}</td><td>{{ $availableRoom->room_type ? ucfirst($availableRoom->room_type) : 'Room' }}</td><td>{{ $availableRoom->guests }} guests</td><td>{{ $availableRoom->beds ?: '—' }}</td><td>₱{{ number_format((float) $availableRoom->price_per_night, 2) }}</td></tr>@endforeach
                    </tbody></table></div>@else<p class="dashboard-detail-empty">No rooms are currently available.</p>@endif
                </section></div>
            </div>
        </dialog>
        <section class="dashboard-summary-grid" aria-label="Today's operations">
            <article class="panel dashboard-summary-panel">
                <div class="panel-heading"><span class="summary-heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 8v5m0 3h.01M10.3 4.8 3 17.5A1.7 1.7 0 0 0 4.5 20h15a1.7 1.7 0 0 0 1.5-2.5L13.7 4.8a2 2 0 0 0-3.4 0Z"/></svg></span><div><h2>Needs attention</h2><p class="summary-subtitle">Front desk priorities</p></div></div>
                <div class="status-row"><span>Arrivals ready to check in</span><b>{{ $alerts['arrivals'] }}</b></div>
                <div class="status-row"><span>Guests due for check-out</span><b>{{ $alerts['departures'] }}</b></div>
                <div class="status-row"><span>Active requests waiting for review</span><b>{{ $alerts['pending'] }}</b></div>
                <div class="status-row"><span>Rooms with cleaning or maintenance scheduled</span><b>{{ $alerts['roomBlocks'] }}</b></div>
            </article>
            <article class="panel status-panel dashboard-summary-panel">
                <div class="panel-heading"><span class="summary-heading-icon summary-heading-icon--rooms" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-8h6v8"/></svg></span><div><h2>Rooms today</h2><p class="summary-subtitle">Current property activity</p></div></div>
                <div class="status-row"><span>Booked or held right now</span><b>{{ $roomsByStatus['occupied'] }}</b></div>
                <div class="status-row"><span>Cleaning / maintenance</span><b>{{ $roomsByStatus['maintenance'] }}</b></div>
                <div class="status-row"><span>Guests checked in</span><b>{{ $checkedInCount }}</b></div>
                <div class="status-row"><span>Guests checked out today</span><b>{{ $checkedOutCount }}</b></div>
                <details class="summary-explanation"><summary>How room counts work</summary><p>Future reservations are not counted as in-house until their stay begins. Check-ins are recorded by staff.</p></details>
            </article>
            <article class="panel status-panel dashboard-summary-panel">
                <div class="panel-heading"><span class="summary-heading-icon summary-heading-icon--review" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 3h14v18l-3-2-4 2-4-2-3 2V3Zm4 5h6m-6 4h6m-6 4h3"/></svg></span><div><h2>Requires review</h2><p class="summary-subtitle">Payments and cancellations</p></div></div>
                <div class="status-row"><span>Payment records pending</span><b>{{ $paymentPending }}</b></div>
                <div class="status-row"><span>Cancelled reservations</span><b>{{ $cancelledCount }}</b></div>
                <details class="summary-explanation"><summary>About payment records</summary><p>PayMongo payments are reflected after verification; cash payments are entered by staff. See Reports for paid, refunded, net, and outstanding totals.</p></details>
            </article>
        </section>
        <section class="dashboard-grid" id="reports">
            @include('admin.partials.overview-area-chart')
            @include('admin.partials.reservation-donut')
        </section>
        @if(isset($metricTrends[1]['values'], $metricTrends[2]['values']))
            <section class="panel overview-booking-load" aria-labelledby="overview-load-title">
                <h2 id="overview-load-title">Booking volume this month</h2>
                <p>Daily bookings by creation date: currently confirmed vs. other statuses.</p>
                <div class="overview-load-plot"><canvas id="overview-load-chart" role="img" aria-label="Daily confirmed and other bookings" data-counts="{{ json_encode([$metricTrends[1]['values'], $metricTrends[2]['values']]) }}"></canvas></div>
                <p id="overview-load-note" role="status" hidden></p>
            </section>
        @endif
        <section class="decision-support-grid" aria-label="CAROL operational decision support">
            <article class="panel">
                <div class="panel-heading">
                    <div>
                        <h2>Recommendations</h2>
                        <p class="dss-brand-expansion">Carolina Assistant for Reservations, Operations &amp; Lodging</p>
                    </div>
                </div>
                @include('admin.partials.carol-recommendation-deck', ['signals' => $recommendations, 'paymentReminderEnabled' => $carolPaymentReminderEnabled ?? false])
            </article>
            <article class="panel">
                <div class="panel-heading">
                    <div><h2>Room turnover priorities</h2><p class="dss-brand-expansion">Upcoming 7 days</p></div>
                </div>
                <div class="turnover-list">
                    @forelse($turnovers as $turnover)
                        <section class="turnover-item">
                            <h3>{{ $turnover['room']?->name ?? 'Room' }}</h3>
                            <p>Checkout {{ $turnover['check_out_at']->format('D, M j · g:i A') }}<br>Next check-in {{ $turnover['next_check_in_at']->format('g:i A') }}</p>
                            <small class="turnover-window">{{ $turnover['gap_label'] }} between stays to prepare the room.</small>
                        </section>
                    @empty
                        <p class="empty-copy">No same-day room turnovers are scheduled in the next 7 days.</p>
                    @endforelse
                </div>
            </article>
            <article class="panel">
                <div class="panel-heading"><div><h2>Least booked rooms</h2><p class="dss-brand-expansion">Confirmed reservations by room</p></div></div>
                @forelse($leastBookedRooms as $room)
                    <div class="status-row demand-room-row"><span class="demand-room-rank">{{ $loop->iteration }}</span><span>{{ $room->name }}</span><b>{{ $room->bookings_count }}<small>booking{{ $room->bookings_count === 1 ? '' : 's' }}</small></b></div>
                @empty
                    <p class="empty-copy">No active rooms are available to compare.</p>
                @endforelse
            </article>
        </section>
        <section class="panel bookings-panel" id="bookings"><div class="panel-heading"><div><p class="admin-kicker">LATEST ACTIVITY</p><h2>Recent bookings</h2></div><span class="booking-count">{{ $bookingCount }} total</span></div><div class="admin-table-wrap"><table><thead><tr><th>Guest</th><th>Room</th><th>Stay dates</th><th>Total</th><th>Status</th></tr></thead><tbody>@forelse($bookings as $booking)<tr><td><b>{{ $booking->guest_name ?? $booking->user?->name ?? 'Guest' }}</b><small>{{ $booking->guest_email ?? $booking->user?->email }} · {{ $booking->reference }}</small></td><td>{{ $booking->room?->name ?? 'Room removed' }}</td><td>{{ $booking->check_in->format('M j') }} - {{ $booking->check_out->format('M j, Y') }}</td><td>₱{{ number_format($booking->total_amount) }}@if((float) $booking->deposit_amount > 0)<small>Deposit ₱{{ number_format((float) $booking->deposit_amount, 2) }} · {{ $booking->deposit_status === 'verified' || $booking->deposit_verified_at ? 'verified' : 'awaiting' }}</small>@endif</td><td>@if($booking->status === 'pending' && (float) $booking->deposit_amount > 0 && $booking->deposit_status !== 'verified' && ! $booking->deposit_verified_at)<a class="status-select" href="{{ route('admin.bookings.show', $booking) }}">Verify downpayment</a>@else<form method="POST" action="{{ route('admin.bookings.update', $booking) }}">@csrf @method('PATCH')<select class="status-select {{ $booking->status }}" name="status" onchange="this.form.submit()">@foreach(['pending','confirmed','cancelled'] as $status)@if($status !== 'confirmed' || (float) $booking->deposit_amount <= 0 || $booking->deposit_status === 'verified' || $booking->deposit_verified_at)<option value="{{ $status }}" @selected($booking->status === $status)>{{ ucfirst($status) }}</option>@endif @endforeach</select></form>@endif</td></tr>@empty<tr><td colspan="5" class="no-bookings">No bookings have been placed yet.</td></tr>@endforelse</tbody></table></div></section>
    </main>
</div>
<script>
    (() => {
        document.querySelectorAll('[data-dashboard-dialog-open]').forEach((trigger) => {
            const dialog = document.getElementById(trigger.dataset.dashboardDialogOpen);
            if (!dialog || typeof dialog.showModal !== 'function') return;

            trigger.addEventListener('click', () => dialog.showModal());
            dialog.querySelector('[data-dashboard-dialog-close]')?.addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
            dialog.addEventListener('close', () => trigger.focus());
        });
    })();
</script>
</body>
</html>
