@extends('layouts.admin')

@section('pageTitle')
CAROL
@endsection
@section('documentTitle')
CAROL · Decision Support · Carolina Admin
@endsection
@section('mainAttributes')
 class="admin-main dss-page"
@endsection

@push('styles')
<link rel="icon" type="image/png" href="{{ asset('images/carolina-favicon.png') }}">




<link rel="stylesheet" href="{{ asset('css/admin-decision-support-view.css') }}?v={{ filemtime(public_path('css/admin-decision-support-view.css')) }}">
@endpush

@section('content')
    @if(\App\Support\AdminPermissions::allows(auth()->user(),'inventory'))
        @foreach(app(\App\Services\DamageWorkspace::class)->advice() as $need)
            <section class="card">
                <h3>{{ $need->name }} · {{ $need->replacement_needed }} replacements needed</h3>
                <p>{{ $need->available }} available · Scheduled demand: {{ $need->demand }} · {{ $need->other }} other damage reports · Average cost: {{ $need->average_cost === null ? 'Unknown' : '₱'.number_format($need->average_cost,2) }}</p>
                <p>{{ $need->available < $need->demand + $need->replacement_needed ? 'Review restocking before the next assignment.' : 'Check existing stock against scheduled assignments first.' }}</p>
                <a class="btn btn-secondary" href="{{ route('admin.room-operations.damage',['report'=>$need->id]) }}">Review damage #{{ $need->id }}</a>
            </section>
        @endforeach
    @endif
        <x-admin.page-header class="admin-topbar">
            <div><p class="admin-kicker">CAROL · DECISION SUPPORT</p><h1>Operations</h1><p class="admin-subtitle"><strong>Carolina Assistant for Reservations, Operations &amp; Lodging</strong></p><p class="admin-subtitle">Review recurring issues, inspections, repairs, room availability, and turnover risks.</p></div>
            <div class="admin-user"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><div><b>{{ auth()->user()->name }}</b><small>Organization Admin</small></div></div>
        </x-admin.page-header>
        @include('admin.partials.flash')

        <section class="panel dss-operations-panel" aria-labelledby="dss-operations-title" data-carol-operations>
            <div class="panel-heading"><div><p class="admin-kicker">OPERATIONS</p><h2 id="dss-operations-title">Issues and work orders to review</h2></div></div>
            <p class="dss-lead">CAROL puts maintenance evidence and open inspections first. Apply or dismiss suggestions here, then record inspection and repair details without leaving this page.</p>
            <div class="dss-overview-strip" aria-label="Operations review summary">
                <button class="dss-overview-item" type="button" data-carol-summary-filter="recurring" aria-pressed="false" aria-controls="carol-operations-deck"><strong>{{ $pendingMaintenanceCount }}</strong><small>recurring issue{{ $pendingMaintenanceCount === 1 ? '' : 's' }} to review</small></button>
                <button class="dss-overview-item" type="button" data-carol-summary-filter="work-orders" aria-pressed="false" aria-controls="carol-operations-deck"><strong>{{ $activeMaintenanceOrderCount }}</strong><small>open CAROL work order{{ $activeMaintenanceOrderCount === 1 ? '' : 's' }}</small></button>
                <button class="dss-overview-item" type="button" data-carol-summary-filter="alerts" aria-pressed="false" aria-controls="carol-operations-deck"><strong>{{ $operationalRuleCount }}</strong><small>other operation alert{{ $operationalRuleCount === 1 ? '' : 's' }}</small></button>
            </div>
            <div class="dss-operations-deck" id="carol-operations-deck">
                @include('admin.partials.carol-recommendation-deck', ['signals' => $operationSignals])
            </div>
        </section>

        <details class="panel dss-controls dss-automation-settings">
            <summary><span>Reservation reminder setting<small>Manage CAROL’s unpaid-hold email reminder</small></span></summary>
            <div class="dss-controls-body">
                @include('admin.partials.carol-payment-reminder-settings', ['paymentReminderEnabled' => $paymentReminderEnabled])
            </div>
        </details>

        <details class="panel dss-controls dss-secondary-section" @if($errors->any() || session('edited_carol_promo_id')) open @endif>
            <summary><span>Room demand and promotions<small>{{ $pendingPromoCount }} promo draft{{ $pendingPromoCount === 1 ? '' : 's' }} · {{ $opportunities->count() }} quiet-room opportunit{{ $opportunities->count() === 1 ? 'y' : 'ies' }}</small></span></summary>
            <div class="dss-controls-body">
        <section class="dss-promo-content">
            <div class="panel-heading"><div><p class="admin-kicker">RECOMMENDED ROOMS</p><h2>Quiet room opportunities</h2></div>@if($pendingPromoCount)<a class="dss-primary" href="#carol-promo-drafts">Review promo drafts</a>@endif</div>
            <p class="dss-lead">Rooms below {{ $threshold }}% weekly occupancy with at least 6 hours open can share a 10% draft when their offer dates and check-in rules match.</p>
            <div class="dss-overview-strip" aria-label="Suggestion overview">
                <div class="dss-overview-item"><strong>{{ $opportunities->count() }}</strong><small>room{{ $opportunities->count() === 1 ? '' : 's' }} meet the rule</small></div>
                <div class="dss-overview-item"><strong>&lt; {{ $threshold }}%</strong><small>weekly occupancy threshold</small></div>
                <div class="dss-overview-item"><strong>90 days</strong><small>look-ahead period</small></div>
            </div>
            <div class="dss-review-banner" role="status"><span class="dss-review-count" data-carol-promo-count>{{ $pendingPromoCount }}</span><span class="dss-review-copy"><strong data-carol-promo-heading>{{ $pendingPromoCount ? 'Promo drafts need your confirmation' : 'You are all caught up' }}</strong><small data-carol-promo-copy>{{ $pendingPromoCount ? 'Confirm here to activate a draft; no other page is needed.' : 'No CAROL promo drafts are waiting for review.' }}</small></span>@if($pendingPromoCount)<a href="#carol-promo-drafts" data-carol-promo-link>Review here →</a>@endif</div>
            @if($promoDrafts->isNotEmpty())
                <section id="carol-promo-drafts" class="dss-promo-drafts" data-carol-promo-deck aria-label="CAROL promo drafts awaiting confirmation">
                    @foreach($promoDrafts as $promo)
                        @php
                            $editingPromo = (int) old('carol_editor_id') === $promo->id;
                            $discount = $promo->discount_type === 'percentage'
                                ? rtrim(rtrim($promo->discount_value, '0'), '.').'% off'
                                : '₱'.number_format((float) $promo->discount_value, 2).($promo->discount_type === 'fixed_total' ? ' total' : ' off');
                            $stayStarts = $promo->stay_start_date;
                            $stayEnds = $promo->stay_end_date;
                            $stayDates = $stayStarts && $stayEnds
                                ? $stayStarts->format($stayStarts->year === $stayEnds->year ? 'M j' : 'M j, Y').' – '.$stayEnds->format('M j, Y')
                                : 'Any date';
                        @endphp
                        <article class="dss-promo-review" data-carol-promo>
                            <div class="dss-card-top"><h3>{{ $promo->name }}</h3><span class="dss-tag">Inactive draft</span></div>
                            <div class="dss-promo-stay-dates">
                                <span>Stay dates</span>
                                <strong>{{ $stayDates }}</strong>
                            </div>
                            <small>{{ $discount }} · {{ $promo->rooms->count() }} {{ Str::plural('room', $promo->rooms->count()) }}</small>
                            <p>{{ $promo->code }}@if($promo->stay_day_type) · {{ $promo->stay_day_type === 'weekday' ? 'Weekday check-in' : 'Weekend check-in' }}@endif</p>
                            @if($promo->description)<p>{{ $promo->description }}</p>@endif
                            <details class="dss-promo-room-details">
                                <summary>Eligible rooms</summary>
                                <p>{{ $promo->rooms->pluck('name')->join(', ') }}</p>
                            </details>
                            <details class="dss-promo-edit" data-carol-promo-editor @if($editingPromo) open @endif>
                                <summary>Edit draft</summary>
                                <form class="dss-form dss-promo-editor" method="POST" action="{{ route('admin.promos.update', $promo) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="carol_editor_id" value="{{ $promo->id }}">
                                    @include('admin.partials.promo-fields', ['promo' => $promo, 'rooms' => $promoEditorRooms, 'useOldPromoInput' => $editingPromo])
                                    <button class="dss-primary" type="submit">Save draft changes</button>
                                </form>
                            </details>
                            <div class="dss-promo-review-actions" data-carol-promo-actions>
                                <form method="POST" action="{{ route('admin.decision-support.promo-drafts.review', ['promo' => $promo, 'decision' => 'approve']) }}" data-carol-promo-action>@csrf<button class="dss-primary" type="submit">Confirm &amp; activate</button></form>
                                <form method="POST" action="{{ route('admin.decision-support.promo-drafts.review', ['promo' => $promo, 'decision' => 'dismiss']) }}" data-carol-promo-action>@csrf<button class="dss-secondary" type="submit">Dismiss draft</button></form>
                            </div>
                            <p class="dss-promo-result" data-carol-promo-result role="status" aria-live="polite" hidden></p>
                        </article>
                    @endforeach
                    <p class="empty-copy" data-carol-promo-caught-up hidden>No more CAROL promo drafts need review.</p>
                </section>
            @endif
            @if($opportunities->isNotEmpty())
                <div class="dss-grid">
                    @foreach($opportunityGroups as $roomGroup)
                        @php($opportunity = $roomGroup->first())
                        <article class="dss-card" data-carol-room-window>
                            <div class="dss-card-top">
                                <div><h3>{{ $opportunity['starts_at']->format('M j') }}–{{ $opportunity['ends_at']->format('M j, Y') }}</h3><p class="dss-card-date">{{ $roomGroup->count() }} {{ Str::plural('room', $roomGroup->count()) }} with low occupancy</p></div>
                            </div>
                            @if($opportunity['season_names']->isNotEmpty())<p class="dss-season-context">Dates overlap: {{ $opportunity['season_names']->join(', ') }}</p>@endif
                            <details class="dss-promo-room-details">
                                <summary>Room details</summary>
                                <div class="dss-promo-room-table">
                                    <table>
                                        <thead><tr><th scope="col">Room</th><th scope="col">Occupancy</th><th scope="col">Confirmed</th><th scope="col">Available</th><th scope="col">Bookable</th></tr></thead>
                                        <tbody>
                                            @foreach($roomGroup->sortBy('room.id') as $roomOpportunity)
                                                <tr><th scope="row">{{ $roomOpportunity['room']->name }}</th><td>{{ $roomOpportunity['utilization'] }}%</td><td>{{ number_format($roomOpportunity['confirmed_hours'], 1) }} h</td><td>{{ number_format($roomOpportunity['available_hours'], 1) }} h</td><td>{{ number_format($roomOpportunity['sellable_hours'], 1) }} h</td></tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="empty-copy">No rooms meet this rule right now. You can adjust the rule below to see more or fewer suggestions.</p>
            @endif
        </section>

        <details class="panel dss-controls dss-promo-rules" @if($errors->any()) open @endif>
            <summary><span>Adjust promo rules<small>Change the quiet-room threshold or add event dates</small></span></summary>
            <div class="dss-controls-body">
                <section class="dss-settings-grid" aria-label="Suggestion settings">
                    <article class="dss-settings-card">
                        <div class="panel-heading"><div><p class="admin-kicker">BOOKING RULE</p><h2>How quiet should a room be?</h2></div></div>
                        <form class="dss-form" method="POST" action="{{ route('admin.decision-support.settings') }}">
                            @csrf @method('PATCH')
                            <label for="low_occupancy_threshold">Show a suggestion when less than this percent of the room is booked in a week</label>
                            <input id="low_occupancy_threshold" name="low_occupancy_threshold" type="number" min="5" max="95" step="1" required value="{{ old('low_occupancy_threshold', $threshold) }}">
                            @error('low_occupancy_threshold')<small class="dss-error">{{ $message }}</small>@enderror
                            <small class="dss-note">Current rule: below {{ $threshold }}% booked, with at least 6 hours still open. A lower number shows fewer suggestions; a higher number shows more.</small>
                            <button class="dss-primary" type="submit">Save rule</button>
                        </form>
                    </article>
                    <article class="dss-settings-card">
                        <div class="panel-heading"><div><p class="admin-kicker">OPTIONAL</p><h2>Add event dates</h2></div></div>
                        <p class="dss-note">Add a holiday or seasonal date range. CAROL uses matching low-occupancy windows to create an inactive promo draft for admin review.</p>
                        <form class="dss-form" method="POST" action="{{ route('admin.decision-support.seasons.store') }}">
                            @csrf
                            <label>Window type<select name="kind" required><option value="season" @selected(old('kind', 'season') === 'season')>Seasonal period</option><option value="holiday" @selected(old('kind') === 'holiday')>Holiday</option></select></label>
                            @error('kind')<small class="dss-error">{{ $message }}</small>@enderror
                            <label>Event name<input type="text" name="name" maxlength="100" placeholder="Christmas" value="{{ old('name') }}" required></label>
                            @error('name')<small class="dss-error">{{ $message }}</small>@enderror
                            <div class="dss-settings-grid">
                                <label>Starts<input type="date" name="starts_on" min="{{ today()->toDateString() }}" value="{{ old('starts_on') }}" required></label>
                                <label>Ends<input type="date" name="ends_on" min="{{ today()->toDateString() }}" value="{{ old('ends_on') }}" required></label>
                            </div>
                            @error('starts_on')<small class="dss-error">{{ $message }}</small>@enderror
                            @error('ends_on')<small class="dss-error">{{ $message }}</small>@enderror
                            <button class="dss-primary" type="submit">Save event dates</button>
                        </form>
                        <div class="dss-season-list">
                            @forelse($seasons as $season)
                                <div class="dss-season-row"><span><b>{{ ucfirst($season->kind) }} · {{ $season->name }}</b><small> · {{ $season->starts_on->format('M j, Y') }}–{{ $season->ends_on->format('M j, Y') }}</small></span><form method="POST" action="{{ route('admin.decision-support.seasons.destroy', $season) }}">@csrf @method('DELETE')<button class="dss-secondary" type="submit" aria-label="Remove {{ $season->name }} dates">Remove</button></form></div>
                            @empty
                                <small class="dss-note">No event dates added.</small>
                            @endforelse
                        </div>
                    </article>
                </section>
                <details class="dss-how-it-works"><summary>How are suggestions chosen?</summary><p>CAROL checks each room weekly for the next 90 days. Rooms below the occupancy threshold with at least 6 hours open share one draft when their offer dates and check-in rules match. Weekday, weekend, holiday, and seasonal offers stay separate. You can edit the offer and its rooms before activating it.</p></details>
            </div>
        </details>

        <section class="dss-promo-results">
            <div class="panel-heading"><div><p class="admin-kicker">LAST 90 DAYS</p><h2>Promo code results</h2></div></div>
            <p class="dss-note">These counts show what happened to bookings that used a promo code. They do not show whether the promo caused a booking.</p>
            <div class="dss-table-wrap" role="region" aria-label="Promo results table. Swipe horizontally on small screens." tabindex="0"><table class="dss-table"><thead><tr><th>Promo code</th><th>Used</th><th>Confirmed</th><th>Paid</th><th>Completed</th><th>Cancelled</th><th>Refunded</th></tr></thead><tbody>
                @forelse($promoOutcomes as $outcome)
                    <tr><td><b>{{ $outcome['code'] }}</b></td><td>{{ $outcome['applied'] }}</td><td>{{ $outcome['confirmed'] }}</td><td>{{ $outcome['paid'] }}</td><td>{{ $outcome['completed'] }}</td><td>{{ $outcome['cancelled'] }}</td><td>{{ $outcome['refunded'] }}</td></tr>
                @empty
                    <tr><td colspan="7" class="no-bookings">No promo-code bookings were recorded in the last 90 days.</td></tr>
                @endforelse
            </tbody></table></div>
        </section>
            </div>
        </details>
@endsection
