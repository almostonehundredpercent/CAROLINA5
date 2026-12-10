@php
    $today = route('admin.frontdesk');
    $roomBoard = fn ($filter) => route('admin.rooms', ['room_status' => $filter]);
    $groups = [
        ['Needs attention', null, array_sum($alerts) ? '!' : '✓', null, [
            ['Arrivals ready to check in', $alerts['arrivals'], $today.'#shift-arrivals'],
            ['Guests due for check-out', $alerts['departures'], $today.'#shift-departures'],
            ['Active requests waiting for review', $alerts['pending'], route('admin.bookings', ['status' => 'pending'])],
            ['Rooms with cleaning or maintenance scheduled', $alerts['roomBlocks'], route('admin.room-operations')],
        ]],
        ['Rooms today', 'Current property activity', '⌂', 'Future reservations are not counted as in-house until their stay begins. Check-ins are recorded by staff.', [
            ['Booked or held right now', $roomsByStatus['occupied'], $roomBoard('occupied')],
            ['Cleaning / maintenance', $roomsByStatus['maintenance'], $roomBoard('unavailable')],
            ['Guests checked in', $checkedInCount, $today.'#shift-in-house'],
            ['Guests checked out today', $checkedOutCount, route('admin.bookings', ['checked_out_today' => 1])],
        ]],
        ['Payments and cancellations', null, '▤', 'PayMongo payments are reflected after verification. Staff record cash payments. Reports shows paid, refunded, net, and outstanding totals.', [
            ['Payment records pending', $paymentPending, route('admin.bookings', ['payment_pending' => 1])],
            ['Cancelled reservations', $cancelledCount, route('admin.bookings', ['status' => 'cancelled']), 'All time'],
        ]],
    ];
@endphp

<div class="ov-priorities">
    @foreach($groups as [$title, $subtitle, $icon, $info, $rows])
        <article class="ov-card dashboard-summary-panel">
            <header class="ov-card-title">
                <span @class(['ov-icon', 'ov-positive' => $icon === '✓']) aria-hidden="true">{{ $icon }}</span>
                <div><h3>{{ $title }}</h3>@if($subtitle)<p>{{ $subtitle }}</p>@endif</div>
                @if($info)
                    <button class="ov-control ov-info" type="button" data-popup="ov-info-{{ $loop->index }}" aria-label="About {{ strtolower($title) }}" aria-expanded="false">ⓘ</button>
                    <div class="admin-popover" id="ov-info-{{ $loop->index }}" hidden><p>{{ $info }}</p></div>
                @endif
            </header>
            @if($icon === '✓')<p class="ov-clear">All clear for now</p>@endif
            @foreach($rows as [$label, $count, $href])
                <a class="ov-list-row" href="{{ $href }}">
                    <span>{{ $label }}@if($label === 'Cancelled reservations')<small>All time</small>@endif</span>
                    <strong @class(['ov-count', 'ov-count-active' => $count > 0])>{{ $count }}</strong>
                    <span class="ov-chevron" aria-hidden="true">›</span>
                </a>
            @endforeach
        </article>
    @endforeach
</div>
