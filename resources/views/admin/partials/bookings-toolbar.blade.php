<form class="bk-toolbar" method="GET" action="{{ route('admin.bookings') }}" data-bk-filters>
    @foreach(request()->only(['status','shift','sort','direction','per_page','arrival','payment_pending','checked_out_today']) as $key=>$value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
    <label class="bk-search"><x-admin.header-icon name="search" /><input type="search" name="search" value="{{ request('search') }}" placeholder="Name, email, phone or reference" aria-label="Search bookings" maxlength="100"><kbd>/</kbd></label>
    <select class="bk-select" data-bk-preset aria-label="Arrival date range">
        <option value="">Any arrival date</option>
        @foreach(['today'=>'Today','tomorrow'=>'Tomorrow','week'=>'This week','month'=>'This month','custom'=>'Custom'] as $key=>$label)
            <option value="{{ $key }}" @selected(request('range', request()->filled('start') || request()->filled('end') ? 'custom' : '') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <input type="hidden" name="range" value="{{ request('range') }}">
    <div class="bk-dates" data-bk-dates @if(request('range', request()->filled('start') || request()->filled('end') ? 'custom' : '') !== 'custom') hidden @endif>
        <label>From <input type="date" name="start" value="{{ request('start') }}"></label>
        <label>To <input type="date" name="end" value="{{ request('end') }}"></label>
    </div>
    <select class="bk-select" name="payment" aria-label="Payment status">
        @foreach([''=>'All payments','paid'=>'Paid','partial'=>'Partial','unpaid'=>'Unpaid','refunded'=>'Refunded'] as $key=>$label)<option value="{{ $key }}" @selected(request('payment','') === $key)>{{ $label }}</option>@endforeach
    </select>
    <select class="bk-select" name="room" aria-label="Room">
        <option value="">All rooms</option>
        @foreach($roomOptions as $id=>$room)<option value="{{ $id }}" @selected((string) request('room') === (string) $id)>{{ $room }}</option>@endforeach
    </select>
    @if(array_filter($filters))<a class="bk-button bk-quiet" href="{{ route('admin.bookings', request()->only('per_page')) }}" data-bk-nav>Clear</a>@endif
    <noscript><button class="bk-button" type="submit">Apply filters</button></noscript>
</form>
@if(array_filter($filters))
    <div class="bk-chips" aria-label="Active filters">
        @foreach(array_filter($filters) as $key=>$value)
            @if($key === 'end' && isset($filters['start'])) @continue @endif
            @php
                $label = match($key) {
                    'room' => $roomOptions->get((int) $value, 'Room'),
                    'status' => $statuses[$value][0] ?? ucfirst($value),
                    'start' => $value.(isset($filters['end']) ? ' – '.$filters['end'] : ' onward'),
                    'end' => 'Through '.$value,
                    'payment_pending' => 'Payment records pending',
                    'checked_out_today' => 'Checked out today',
                    'shift' => ucfirst($value).' today',
                    default => $value,
                };
                $remove = in_array($key, ['start','end']) ? ['start','end','range'] : [$key];
            @endphp
            <a class="bk-chip" data-bk-nav href="{{ route('admin.bookings', request()->except([...$remove, 'booking_page'])) }}" aria-label="Remove {{ $label }} filter">{{ $label }} <span aria-hidden="true">×</span></a>
        @endforeach
    </div>
@endif
