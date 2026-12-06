<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Promos · Carolina Admin</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
<link rel="stylesheet" href="{{ asset('css/admin-promos-view.css') }}?v={{ filemtime(public_path('css/admin-promos-view.css')) }}">
</head>
<body><div class="admin-shell">@include('admin.partials.sidebar')<main class="admin-main">
    <header class="admin-topbar"><div><p class="admin-kicker">PRICING</p><h1>Promo codes</h1><p class="admin-subtitle">Create discounts and restrict them to selected rooms, stay lengths, dates, or redemption counts.</p></div></header>
    @include('admin.partials.flash')
    <section class="panel promo-offers-panel"><div class="panel-heading"><div><p class="admin-kicker">CAROL · NEEDS REVIEW</p><h2>Suggested promo drafts</h2><p class="promo-panel-note">CAROL prepares inactive offers from quiet dates. Review the rule and discount before activating any code.</p></div><span class="booking-count">{{ $promoDrafts->count() }} pending</span></div>
        <div class="promo-draft-scroll" role="region" aria-label="Suggested promo drafts" tabindex="0"><div class="promo-list promo-draft-grid">@forelse($promoDrafts as $promo)
            <article class="promo-card promo-draft-card"><div class="promo-card-head"><div><span class="promo-code">{{ $promo->code }}</span><h3>{{ $promo->name }}</h3></div><span class="promo-status pending">Awaiting review · inactive</span></div>
                <p>{{ $promo->description }}</p><p>{{ $promo->carol_notes }}</p>
                <div class="promo-meta"><span>{{ $promo->discount_type === 'percentage' ? rtrim(rtrim(number_format($promo->discount_value, 2), '0'), '.') . '% off' : ($promo->discount_type === 'fixed_amount' ? '₱'.number_format($promo->discount_value).' off' : '₱'.number_format($promo->discount_value).' total') }}</span><span>{{ ucfirst($promo->carol_category) }}</span><span>Stay {{ $promo->stay_start_date?->format('M j') }}–{{ $promo->stay_end_date?->format('M j, Y') }}</span>@if($promo->stay_day_type)<span>{{ $promo->stay_day_type === 'weekday' ? 'Mon–Fri check-in' : 'Sat–Sun check-in' }}</span>@endif</div>
                <details class="promo-room-scope"><summary>Eligible rooms <span class="promo-room-count">{{ $promo->rooms->count() }}</span></summary><p class="promo-room-names">{{ $promo->rooms->pluck('name')->join(', ') }}</p></details>
                <details class="promo-edit"><summary>Edit draft before review</summary><form class="promo-form" method="POST" action="{{ route('admin.promos.update', $promo) }}">@csrf @method('PATCH')
                    @include('admin.partials.promo-fields', ['promo' => $promo, 'rooms' => $rooms])
                    <button class="promo-submit" type="submit">Save draft changes</button>
                </form></details>
                <div class="promo-review-actions"><form method="POST" action="{{ route('admin.promos.approve', $promo) }}">@csrf<button class="promo-approve" type="submit">Approve &amp; activate</button></form><form method="POST" action="{{ route('admin.promos.dismiss', $promo) }}">@csrf<button class="promo-dismiss" type="submit">Dismiss draft</button></form></div>
            </article>
        @empty<p class="empty-copy">No CAROL drafts are waiting for review. Open CAROL to generate drafts from current low-occupancy dates.</p>@endforelse</div></div>
        <script src="{{ asset('js/promo-draft-grid.js') }}?v={{ filemtime(public_path('js/promo-draft-grid.js')) }}" defer></script>
    </section>
    <div class="promo-layout">
        <section class="panel promo-create-panel"><div class="panel-heading"><div><p class="admin-kicker">NEW OFFER</p><h2>Create promo</h2><p class="promo-panel-note">Set the discount, choose who can use it, and decide when it is available.</p></div></div>
            <form class="promo-form" method="POST" action="{{ route('admin.promos.store') }}">@csrf
                @include('admin.partials.promo-fields', ['promo' => new \App\Models\PromoCode(['discount_type' => 'fixed_total', 'minimum_hours' => 720, 'maximum_hours' => 720, 'is_active' => true]), 'rooms' => $rooms])
                <button class="promo-submit" type="submit">Create promo code</button>
            </form>
        </section>
        <section class="panel promo-offers-panel"><div class="panel-heading"><div><p class="admin-kicker">ACTIVE & PAST</p><h2>Offers</h2><p class="promo-panel-note">Review each offer's status, discount, and room access.</p></div><span class="booking-count">{{ $promos->count() }} total</span></div>
            <div class="promo-list">@forelse($promos as $promo)
                <article class="promo-card"><div class="promo-card-head"><div><span class="promo-code">{{ $promo->code }}</span><h3>{{ $promo->name }}</h3></div><div class="promo-card-actions"><span class="promo-status {{ $promo->is_active ? '' : 'off' }}">{{ $promo->is_active ? 'Active' : 'Paused' }}</span><form class="promo-delete-form" method="POST" action="{{ route('admin.promos.destroy', $promo) }}" onsubmit="return confirm('Delete promo code {{ $promo->code }}? This cannot be undone.');">@csrf @method('DELETE')<button class="promo-delete" type="submit">Delete</button></form></div></div>
                    <p>{{ $promo->description ?: 'No description added.' }}</p>
                    <div class="promo-meta"><span>{{ $promo->discount_type === 'percentage' ? rtrim(rtrim(number_format($promo->discount_value, 2), '0'), '.') . '% off' : ($promo->discount_type === 'fixed_amount' ? '₱'.number_format($promo->discount_value).' off' : '₱'.number_format($promo->discount_value).' total') }}</span><span>{{ $promo->minimum_hours ? $promo->minimum_hours.'h minimum' : 'No minimum stay' }}</span><span>{{ $promo->usage_limit ? $promo->times_used.'/'.$promo->usage_limit.' redeemed' : $promo->times_used.' redeemed' }}</span>@if($promo->stay_start_date || $promo->stay_end_date)<span>Stay dates {{ $promo->stay_start_date?->format('M j') ?? 'Any' }}–{{ $promo->stay_end_date?->format('M j, Y') ?? 'Any' }}</span>@endif @if($promo->stay_day_type)<span>{{ $promo->stay_day_type === 'weekday' ? 'Mon–Fri check-in' : 'Sat–Sun check-in' }}</span>@endif</div>
                    <details class="promo-room-scope"><summary>View eligible rooms <span class="promo-room-count">{{ $promo->rooms->count() }} {{ $promo->rooms->count() === 1 ? 'room' : 'rooms' }}</span></summary><p class="promo-room-names">{{ $promo->rooms->pluck('name')->join(', ') ?: 'No rooms selected' }}</p></details>
                    <details class="promo-edit"><summary>Edit offer</summary><form class="promo-form" method="POST" action="{{ route('admin.promos.update', $promo) }}">@csrf @method('PATCH')
                        @include('admin.partials.promo-fields', ['promo' => $promo, 'rooms' => $rooms])
                        <button class="promo-submit" type="submit">Save changes</button>
                    </form></details>
                </article>
            @empty<p class="empty-copy">No promo codes yet.</p>@endforelse</div>
        </section>
    </div>
</main></div></body></html>
