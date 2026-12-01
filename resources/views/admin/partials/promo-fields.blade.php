@php
    $promoValue = fn (string $field, $default = null) => ($useOldPromoInput ?? true)
        ? old($field, $field === 'room_ids' && session()->hasOldInput() ? [] : $default)
        : $default;
@endphp
<section class="promo-form-section" aria-labelledby="promo-details-heading-{{ $promo->exists ? $promo->id : 'new' }}">
    <div class="promo-form-section-heading"><span class="promo-step">01</span><div><h3 id="promo-details-heading-{{ $promo->exists ? $promo->id : 'new' }}">Offer details</h3><p>Give your promotion a clear code and guest-friendly name.</p></div></div>
    <div class="promo-grid"><label>Promo code<input name="code" value="{{ $promoValue('code', $promo->code) }}" maxlength="40" placeholder="MONTH6000" autocomplete="off" required></label><label>Offer name<input name="name" value="{{ $promoValue('name', $promo->name) }}" maxlength="255" placeholder="One month for ₱6,000" required></label></div>
    <label><span>Description <small>(optional)</small></span><textarea name="description" rows="3" maxlength="500" placeholder="A short note guests will see when choosing this offer">{{ $promoValue('description', $promo->description) }}</textarea></label>
</section>
<section class="promo-form-section" aria-labelledby="promo-discount-heading-{{ $promo->exists ? $promo->id : 'new' }}">
    <div class="promo-form-section-heading"><span class="promo-step">02</span><div><h3 id="promo-discount-heading-{{ $promo->exists ? $promo->id : 'new' }}">Discount rules</h3><p>Choose how the price changes and which stay lengths qualify.</p></div></div>
    <div class="promo-grid"><label>Discount type<select name="discount_type"><option value="fixed_total" @selected($promoValue('discount_type', $promo->discount_type) === 'fixed_total')>Set final total</option><option value="fixed_amount" @selected($promoValue('discount_type', $promo->discount_type) === 'fixed_amount')>Fixed amount off</option><option value="percentage" @selected($promoValue('discount_type', $promo->discount_type) === 'percentage')>Percentage off</option></select></label><label>Discount value<input name="discount_value" type="number" min="0.01" step="0.01" value="{{ $promoValue('discount_value', $promo->discount_value) }}" placeholder="For example, 10" required></label></div>
    <p class="promo-field-note">Use a percent for percentage offers, or a peso amount for fixed discounts and final totals.</p>
    <div class="promo-grid"><label><span>Minimum stay <small>(optional, hours)</small></span><input name="minimum_hours" type="number" min="1" value="{{ $promoValue('minimum_hours', $promo->minimum_hours) }}" placeholder="Any stay length"></label><label><span>Maximum stay <small>(optional, hours)</small></span><input name="maximum_hours" type="number" min="1" value="{{ $promoValue('maximum_hours', $promo->maximum_hours) }}" placeholder="No maximum"></label></div>
</section>
<section class="promo-form-section" aria-labelledby="promo-schedule-heading-{{ $promo->exists ? $promo->id : 'new' }}">
    <div class="promo-form-section-heading"><span class="promo-step">03</span><div><h3 id="promo-schedule-heading-{{ $promo->exists ? $promo->id : 'new' }}">Schedule &amp; usage</h3><p>Set when guests can redeem the offer and an optional limit.</p></div></div>
    <div class="promo-grid"><label><span>Starts at <small>(optional)</small></span><input name="starts_at" type="datetime-local" value="{{ $promoValue('starts_at', $promo->starts_at?->format('Y-m-d\TH:i')) }}"></label><label><span>Ends at <small>(optional)</small></span><input name="ends_at" type="datetime-local" value="{{ $promoValue('ends_at', $promo->ends_at?->format('Y-m-d\TH:i')) }}"></label></div>
    <p class="promo-field-note">Redemption dates control when the code can be entered. Stay dates below control when a guest can check in.</p>
    <div class="promo-grid"><label><span>Eligible stay starts <small>(optional)</small></span><input name="stay_start_date" type="date" value="{{ $promoValue('stay_start_date', $promo->stay_start_date?->format('Y-m-d')) }}"></label><label><span>Eligible stay ends <small>(optional)</small></span><input name="stay_end_date" type="date" value="{{ $promoValue('stay_end_date', $promo->stay_end_date?->format('Y-m-d')) }}"></label></div>
    <label>Eligible check-in days<select name="stay_day_type"><option value="" @selected($promoValue('stay_day_type', $promo->stay_day_type) === null || $promoValue('stay_day_type', $promo->stay_day_type) === '')>Any day</option><option value="weekday" @selected($promoValue('stay_day_type', $promo->stay_day_type) === 'weekday')>Weekdays · Monday–Friday</option><option value="weekend" @selected($promoValue('stay_day_type', $promo->stay_day_type) === 'weekend')>Weekends · Saturday–Sunday</option></select></label>
    <label><span>Redemption limit <small>(optional)</small></span><input name="usage_limit" type="number" min="1" value="{{ $promoValue('usage_limit', $promo->usage_limit) }}" placeholder="Unlimited"></label>
</section>
<fieldset class="room-fieldset"><legend>Eligible rooms</legend><p>Select the rooms where this offer can be used.</p><div class="room-checks">@foreach($rooms as $room)<label><input type="checkbox" name="room_ids[]" value="{{ $room->id }}" @checked(in_array($room->id, (array) $promoValue('room_ids', $promo->exists ? $promo->rooms->pluck('id')->all() : [])))>{{ $room->name }}</label>@endforeach</div></fieldset>
@if($promo->review_status === 'pending')
    <input type="hidden" name="carol_draft_edit" value="1">
@else
    <label class="promo-active"><input name="is_active" type="checkbox" value="1" @checked($promoValue('is_active', $promo->is_active))> Active and redeemable by guests</label>
@endif
