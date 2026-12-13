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
    $roomName = $booking->room?->name ?? 'Room removed';
    $staying = $item['status'] === 'in-house';
    $finished = in_array($item['status'], ['cancelled','completed'], true);
    $group = match (true) {
        $finished => 'Past stays',
        $staying => 'Staying now',
        $item['primary'] === 'review', (bool) $item['fallback'] => 'Needs your attention',
        default => 'Arriving soon',
    };
    $money = fn ($value) => '₱'.number_format($value, (float) $value == floor($value) ? 0 : 2);
    $day = $staying ? 'now staying' : ($relative ?? ($delta > 0 ? "in $delta days" : abs($delta).' days ago'));
    $actionData = [
            'id'=>$booking->id, 'guest'=>$item['guest'], 'stay'=>$formatDate($start).' – '.$formatDate($end),
            'status'=>$booking->status, 'verify'=>$item['verified'] || (float) $booking->deposit_amount <= 0,
            'refundable'=>$booking->isRefundEligible(), 'amount'=>number_format(max(0, $item['financial']['net_collected']), 2),
            'canCancel'=>$item['canCancel'], 'update'=>route('admin.bookings.update', $booking),
            'in'=>route('admin.bookings.check-in', $booking), 'out'=>route('admin.bookings.check-out', $booking),
            'time'=>$propertyNow->format('M j, g:i A'), 'outstanding'=>$item['financial']['outstanding'],
        ];
@endphp
<tr data-group="{{ $group }}" data-arriving="{{ !$finished && !$staying && $delta === 0 ? 1 : 0 }}" data-state="{{ $item['status'] }}" data-bk-reference="{{ $booking->reference }}" data-bk-row="{{ $booking->id }}" data-bk-url="{{ $detail }}" data-bk-drawer-url="{{ route('admin.bookings.show', [$booking, 'drawer'=>1]) }}">
    <td class="bk-col-select"><input type="checkbox" value="{{ $booking->id }}" data-bk-select aria-label="Select {{ $booking->reference }}"></td>
    <td class="bk-tile bk-card-only" data-hue="{{ crc32($roomName) % 6 }}" title="{{ $roomName }}">
        <span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 20V5m0 12h18v3M3 10h6v7m1-7h8q3 0 3 3v4"/></svg>Room</span>
        <strong>{{ preg_replace('/^Room\s+/i', '', $roomName) }}</strong>
    </td>
    <td class="bk-col-guest"><div class="bk-guest">
        <span class="bk-avatar" data-hue="{{ crc32(mb_strtolower(trim($item['guest']))) % 6 }}" aria-hidden="true">{{ $item['initials'] }}</span>
        <div><a class="bk-guest-link" aria-label="{{ $item['guest'] }}, {{ $roomName }}, {{ $formatDate($start) }} to {{ $formatDate($end) }}, {{ $item['status'] }}, {{ $item['payment'] }}" href="{{ $detail }}" data-bk-open @if($booking->guest_phone) title="{{ $booking->guest_phone }}" @endif>{{ $item['guest'] }}</a>
        @if($item['email'])<small>{{ $item['email'] }}</small>@endif
        <button class="bk-reference bk-reference-mobile" type="button" data-bk-copy="{{ $booking->reference }}" aria-label="Copy {{ $booking->reference }}">{{ $booking->reference }}<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M15 5V3H3v12h2"/></svg></button></div>
    </div></td>
    <td class="bk-col-stay">
        <strong class="bk-card-only">{{ $start->hour >= 18 || $start->hour < 6 ? '☾' : '☀' }} {{ $formatDate($start) }} → {{ $formatDate($end) }}</strong>
        @if($staying || (!$finished && $delta === 0))
            <span class="bk-tag bk-card-only">{{ $staying ? 'Staying now' : 'Arriving today' }}</span>
        @endif
        <strong class="bk-table-only">{{ $formatDate($start) }} – {{ $formatDate($end) }}</strong> <span class="bk-room"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 20V5m0 12h18v3M3 10h6v7m1-7h8q3 0 3 3v4"/></svg>{{ $booking->room?->name ?? 'Room removed' }}</span> @if($relative)<small class="bk-relative">{{ $relative }}</small>@endif
        <small>@if($booking->check_in_at && $booking->check_out_at){{ $start->format('g:i A') }} – {{ $end->format('g:i A') }} · @endif{{ $duration }} · {{ $booking->guests }} {{ Str::plural('guest', $booking->guests) }}</small>
        <small class="bk-card-only bk-progress">
            <i aria-hidden="true" @class(['hourly'=>$booking->booking_type === 'hourly'])></i>
            {{ $day }}
            @if($staying && $nights && $booking->booking_type !== 'hourly')
                · Day {{ min($nights, max(1, 1-$delta)) }} of {{ $nights }}
            @endif
        </small>
    </td>
    <td class="bk-col-reference"><button class="bk-reference" type="button" data-bk-copy="{{ $booking->reference }}" aria-label="Copy {{ $booking->reference }}">{{ $booking->reference }}<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M15 5V3H3v12h2"/></svg></button></td>
    <td class="bk-col-total">
        <strong class="bk-card-only">{{ $money($booking->total_amount) }}</strong>
        @if($item['payment'] === 'partial')
            <small class="bk-card-only bk-partial">{{ $money($item['financial']['paid']) }} paid · {{ $money($item['financial']['outstanding']) }} due</small>
        @elseif($item['payment'] === 'unpaid')
            <small class="bk-card-only bk-unpaid">Unpaid</small>
        @endif
        <strong class="bk-table-only">₱{{ number_format((float) $booking->total_amount, 2) }}</strong>
        @if(in_array($item['payment'], ['partial', 'unpaid'], true))
            <small class="bk-table-only bk-{{ $item['payment'] }}">Paid ₱{{ number_format($item['financial']['paid'], 2) }} of ₱{{ number_format((float) $booking->total_amount, 2) }}</small>
        @endif
    </td>
    <td class="bk-col-status"><div class="bk-badges"><x-admin.booking-badge :status="$item['status']" /><x-admin.booking-badge :status="$item['payment']" /></div></td>
    <td class="bk-col-actions"><div class="bk-actions">
        @include('admin.partials.bookings-primary')
        <x-admin.booking-kebab :menu="$menuId" :reference="$booking->reference" />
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
