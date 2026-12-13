@php
    $item = \App\Support\BookingListItem::display($booking, $propertyNow);
    $detail = route('admin.bookings.show', $booking);
    $menuId = 'bk-menu-'.$booking->id;
    $start = $item['starts'];
    $end = $item['ends'];
    $formatDate = fn ($date) => $date->format($date->year === $propertyNow->year ? 'M j' : 'M j, Y');
    $delta = (int) $propertyNow->copy()->startOfDay()->diffInDays($start->copy()->startOfDay(), false);
    $relative = match (true) { $delta === 0 => 'Today', $delta === 1 => 'Tomorrow', $delta < 0 && $delta >= -7 => abs($delta).' '.Str::plural('day', abs($delta)).' ago', default => null };
    $nights = (int) $booking->check_in->diffInDays($booking->check_out, true);
    $hours = round((float) $start->diffInMinutes($end, true) / 60, 1);
    $duration = $booking->booking_type === 'hourly' ? $hours.' hrs' : $nights.' '.Str::plural('night', $nights);
    $actionData = [
            'id'=>$booking->id, 'guest'=>$item['guest'], 'stay'=>$formatDate($start).' – '.$formatDate($end),
            'status'=>$booking->status, 'verify'=>$item['verified'] || (float) $booking->deposit_amount <= 0,
            'refundable'=>$booking->isRefundEligible(), 'amount'=>number_format(max(0, $item['financial']['net_collected']), 2),
            'canCancel'=>$item['canCancel'], 'update'=>route('admin.bookings.update', $booking),
            'in'=>route('admin.bookings.check-in', $booking), 'out'=>route('admin.bookings.check-out', $booking),
            'time'=>$propertyNow->format('M j, g:i A'), 'outstanding'=>$item['financial']['outstanding'],
        ];
@endphp
<tr data-bk-row="{{ $booking->id }}" data-bk-url="{{ $detail }}" data-bk-drawer-url="{{ route('admin.bookings.show', [$booking, 'drawer'=>1]) }}">
    <td class="bk-col-select"><input type="checkbox" value="{{ $booking->id }}" data-bk-select aria-label="Select {{ $booking->reference }}"></td>
    <td class="bk-col-guest"><div class="bk-guest">
        <span class="bk-avatar" aria-hidden="true">{{ $item['initials'] }}</span>
        <div><a class="bk-guest-link" href="{{ $detail }}" data-bk-open @if($booking->guest_phone) title="{{ $booking->guest_phone }}" @endif>{{ $item['guest'] }}</a>
        @if($item['email'])<small>{{ $item['email'] }}</small>@endif
        <button class="bk-chip bk-reference bk-reference-mobile" type="button" data-bk-copy="{{ $booking->reference }}" aria-label="Copy {{ $booking->reference }}">{{ $booking->reference }}</button></div>
    </div></td>
    <td class="bk-col-stay"><span>{{ $formatDate($start) }} – {{ $formatDate($end) }}</span> @if($relative)<small class="bk-relative">{{ $relative }}</small>@endif
        <small>@if($booking->check_in_at && $booking->check_out_at){{ $start->format('g:i A') }} – {{ $end->format('g:i A') }} · @endif{{ $duration }} · {{ $booking->guests }} {{ Str::plural('guest', $booking->guests) }}</small>
        <span class="bk-chip">{{ $booking->room?->name ?? 'Room removed' }}</span>
    </td>
    <td class="bk-col-reference"><button class="bk-chip bk-reference" type="button" data-bk-copy="{{ $booking->reference }}" aria-label="Copy {{ $booking->reference }}">{{ $booking->reference }}</button></td>
    <td class="bk-col-total"><strong>₱{{ number_format((float) $booking->total_amount, 2) }}</strong> @if($item['verified'])<span class="bk-verified" title="Verified" aria-label="Verified">✓</span>@endif
        <small>{{ $item['payment'] === 'paid' ? 'Fully paid' : 'Paid ₱'.number_format($item['financial']['paid'], 2).' of ₱'.number_format((float) $booking->total_amount, 2) }}</small>
    </td>
    <td class="bk-col-status"><div class="bk-badges"><x-admin.booking-badge :status="$item['status']" /><x-admin.booking-badge :status="$item['payment']" /></div></td>
    <td class="bk-col-actions"><div class="bk-actions">
        @include('admin.partials.bookings-primary')
        <button class="bk-button bk-kebab" type="button" data-popup="{{ $menuId }}" aria-controls="{{ $menuId }}" aria-haspopup="menu" aria-expanded="false" aria-label="Actions for {{ $booking->reference }}">⋯</button>
        <div class="admin-popover bk-popover" id="{{ $menuId }}" role="menu" hidden>
            <a class="bk-menu-item" role="menuitem" data-bk-open href="{{ $detail }}">View details</a>
            <a class="bk-menu-item" role="menuitem" data-bk-open data-bk-payment href="{{ $detail }}#payment-details">Payment details</a>
            <button type="button" role="menuitem" data-bk-action="status">Change status</button>
            <button type="button" role="menuitem" data-bk-copy="{{ $booking->reference }}" data-copy>Copy reference</button>
            @if(\App\Support\AdminPermissions::allows(auth()->user(), 'guests'))<a class="bk-menu-item" role="menuitem" href="{{ $guestUrls[$booking->id] }}">Open guest</a>@endif
            @if($item['canCancel'])<button class="bk-menu-danger" type="button" role="menuitem" data-bk-action="cancelled">Cancel booking</button>@endif
        </div>
        <template data-bk-action-data>{{ json_encode($actionData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) }}</template>
    </div></td>
</tr>
