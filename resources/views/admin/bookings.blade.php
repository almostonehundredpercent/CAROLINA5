@extends('layouts.admin')
@section('pageTitle', 'Bookings')
@section('documentTitle', 'Bookings · Carolina')
@section('bodyAttributes')
class="bookings-page"
@endsection
@section('mainAttributes')
class="admin-main bk-workspace"
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-bookings-view.css') }}?v={{ filemtime(public_path('css/admin-bookings-view.css')) }}">
@endpush

@section('content')
@php
    $filters = request()->only(['status', 'shift', 'search', 'start', 'end', 'payment', 'room', 'arrival', 'payment_pending', 'checked_out_today']);
    $query = request()->except('booking_page');
    $statuses = ['' => ['All', 'all_count'], 'pending' => ['Pending', 'pending'], 'confirmed' => ['Confirmed', 'confirmed'], 'in_house' => ['In house', 'in_house'], 'completed' => ['Completed', 'completed'], 'cancelled' => ['Cancelled', 'cancelled']];
    $selectedStatus = request()->query('status', '');
    $selectedSort = request()->query('sort', 'booked');
    $canExport = \App\Support\AdminPermissions::allows(auth()->user(), 'exports');
    $export = route('admin.bookings.export', $filters);
@endphp
<div class="bk" data-bookings data-export="{{ $export }}" data-today="{{ $propertyNow->toDateString() }}">
    <x-admin.page-header title="Bookings" subtitle="Find a booking, review payment, or check a guest in or out.">
        <x-slot:titleAction><button class="bk-button bk-info" type="button" data-popup="bk-info" aria-expanded="false" aria-label="About payment confirmation">ⓘ</button></x-slot:titleAction>
        <x-slot:actions>
            @if(\App\Support\AdminPermissions::allows(auth()->user(), 'frontdesk'))
                <a class="bk-button bk-primary" href="{{ route('admin.walk-ins.create') }}" data-staff-walk-in><x-admin.header-icon name="plus" /> New walk-in <kbd>N</kbd></a>
            @endif
            @if($canExport)<a class="bk-button" href="{{ $export }}">Download bookings</a>@endif
            <button class="bk-button bk-quiet" type="button" data-bk-refresh><x-admin.header-icon name="refresh" />Refresh</button>
        </x-slot:actions>
    </x-admin.page-header>
    <div class="admin-popover bk-popover" id="bk-info" hidden>A verified downpayment or full payment automatically confirms an eligible reservation. Room availability is checked before confirmation.</div>
    @include('admin.partials.flash')
    <div class="bk-kpis">
        @foreach([
            ['Needs review', 'pending', ['status'=>'pending'], 'M9 5H5v16h14V5h-4 M9 3h6v4H9z M12 11v3m0 3h.01'],
            ['Arriving today', 'arriving', ['shift'=>'arriving'], 'M14 4h6v16h-6 M3 12h12m-5-5 5 5-5 5'],
            ['In house', 'in_house', ['status'=>'in_house'], 'M3 20V5m0 12h18v3M3 10h6v7m1-7h8q3 0 3 3v4'],
            ['Departing today', 'departing', ['shift'=>'departing'], 'M10 4H4v16h6 M9 12h12m-5-5 5 5-5 5'],
        ] as [$label, $key, $filter, $icon])
            <a class="bk-card bk-kpi" data-tone="{{ $counts->$key ? $key : 'neutral' }}"
                @if(request(array_key_first($filter)) === $key) aria-current="true" @endif
                href="{{ route('admin.bookings', array_replace(\Illuminate\Support\Arr::except($query, ['status','shift']), $filter)) }}" data-bk-nav>
                <span class="bk-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" fill="none" stroke-linejoin="round" stroke-linecap="round"><path d="{{ $icon }}"/></svg></span><span>{{ $label }}</span><strong @class(['bk-muted' => !$counts->$key])>{{ (int) $counts->$key }}</strong>
            </a>
        @endforeach
    </div>

    <section class="bk-results" aria-label="Bookings results">
        <x-admin.tabs class="bk-tabs" aria-label="Booking status" role="tablist">
            @foreach($statuses as $value => [$label, $key])
                @php($active = $selectedStatus === $value && !request()->filled('shift'))
                <a class="bk-tab" id="bk-status-{{ $loop->index }}" role="tab" aria-controls="bk-status-panel" aria-selected="{{ $active ? 'true' : 'false' }}" tabindex="{{ $active || ($loop->first && request()->filled('shift')) ? 0 : -1 }}" href="{{ route('admin.bookings', array_replace(\Illuminate\Support\Arr::except($query, ['status','shift']), $value ? ['status'=>$value] : [])) }}" data-bk-nav @if($active) aria-current="page" @endif>{{ $label }} <span @class(['bk-count','bk-muted'=>!$counts->$key,'admin-folder-alert'=>$value === 'pending' && $counts->$key])>{{ (int) $counts->$key }}</span></a>
            @endforeach
        </x-admin.tabs>
        <div class="admin-folder-panel bk-status-panel" id="bk-status-panel" role="tabpanel" aria-label="Bookings results">
        @include('admin.partials.bookings-toolbar')
        <div class="bk-display">
            <nav class="bk-order" aria-label="Sort bookings">
                Sort:
                @foreach(['booked'=>'Date booked', 'stay'=>'Stay date', 'guest'=>'Guest', 'total'=>'Total'] as $column => $label)
                    @php($active = $selectedSort === $column)
                    @php($asc = request('direction') === 'asc')
                    <a data-bk-nav href="{{ route('admin.bookings', array_replace($query, ['sort'=>$column, 'direction'=>($active ? !$asc : $column !== 'booked') ? 'asc' : 'desc'])) }}"
                        @if($active) aria-current="true" @endif>
                        {{ $column === 'booked' && $active ? ($asc ? 'Oldest booked first' : 'Newest booked first') : $label }}
                        @if($column !== 'booked' && $active){{ $asc ? '↑' : '↓' }}@endif
                    </a>
                @endforeach
            </nav>
            <div class="bk-density" role="group" aria-label="Display bookings">
                <button type="button" data-density="cards">Cards</button>
                <button type="button" data-density="table">Table</button>
            </div>
        </div>
        <div class="bk-skeleton" data-bk-skeleton hidden aria-hidden="true">@for($i=0;$i<5;$i++)<span></span>@endfor</div>
        <div data-bk-records>
            @if($individualBookings->perPage() > 50) @include('admin.partials.bookings-pager', ['position'=>'top']) @endif
            @if($individualBookings->isEmpty())
                <div class="bk-empty"><span class="bk-icon" aria-hidden="true">▤</span><h2>No bookings match. Try clearing a filter.</h2><a class="bk-button" href="{{ route('admin.bookings') }}" data-bk-nav>Clear filters</a></div>
            @else
                <table class="bk-table" aria-label="Reservations">
                    <thead><tr>
                        <th scope="col"><input type="checkbox" data-bk-all aria-label="Select all displayed bookings"></th>
                        @foreach(['guest'=>'Guest','stay'=>'Room and stay','total'=>'Total','status'=>'Booking and payment','actions'=>'Next step'] as $column => $label)
                            @php($sortable = in_array($column, ['guest','stay','total'], true))
                            @php($sorted = $selectedSort === $column)
                            @php($ascending = request()->query('direction') === 'asc')
                            <th scope="col" class="bk-col-{{ $column }}" @if($sortable && $sorted) aria-sort="{{ $ascending ? 'ascending' : 'descending' }}" @endif>
                                @if($sortable)<a class="bk-sort" data-bk-nav href="{{ route('admin.bookings', array_replace($query, ['sort'=>$column,'direction'=>$sorted && $ascending ? 'desc' : 'asc'])) }}">{{ $label }} <span aria-hidden="true">{{ $sorted ? ($ascending ? '↑' : '↓') : '↕' }}</span></a>@else{{ $label }}@endif
                            </th>
                        @endforeach
                    </tr></thead>
                    <?php
                        $byStay = $selectedSort === 'stay';
                        $today = $propertyNow->copy()->startOfDay();
                        $weekAgo = $today->copy()->subDays(7);
                        $groups = $individualBookings->getCollection()->groupBy(function ($booking) use ($byStay, $today, $weekAgo) {
                            if (!$byStay) return 'All';
                            $arrival = $booking->check_in_at ?? $booking->check_in;
                            if ($arrival->isSameDay($today)) return 'Today';
                            if ($arrival->gt($today)) return 'Upcoming';
                            return $arrival->gte($weekAgo) ? 'Past 7 days' : 'Older';
                        });
                    ?>
                    @foreach($groups as $group => $rows)
                        <tbody>
                            @if($byStay)
                                <tr class="bk-group"><th scope="rowgroup" colspan="6">{{ $group }} · {{ $rows->count() }}</th></tr>
                            @endif
                            @foreach($rows as $booking)
                                @include('admin.partials.bookings-row')
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            @endif
            @include('admin.partials.bookings-pager', ['position'=>'bottom'])
        </div>
        </div>
    </section>
    <div class="bk-bulk bk-card" data-bk-bulk hidden><strong data-bk-selected></strong>@if($canExport)<a class="bk-button bk-primary" data-bk-export href="{{ $export }}">Export selected</a>@endif<button class="bk-button" type="button" data-bk-clear>Clear</button></div>
    <div class="bk-toast" role="status" aria-live="polite" hidden></div>

    <x-admin.modal id="bk-details" :custom="true" class="bk-drawer" data-bk-drawer>
        <header class="bk-drawer-top">
            <div data-bk-detail-heading><h2 id="bk-details-title">Booking details</h2></div>
            <div class="bk-detail-nav">
            <button class="bk-button" type="button" data-bk-prev aria-label="Previous booking" title="Previous booking (K)">←</button>
            <span data-bk-position></span>
            <button class="bk-button" type="button" data-bk-next aria-label="Next booking" title="Next booking (J)">→</button>
            <button class="bk-button" type="button" data-bk-close aria-label="Close booking details" autofocus><x-admin.header-icon name="close" /></button>
        </div></header>
        <p id="bk-details-description" class="visually-hidden" data-bk-detail-summary>Reservation details</p>
        <div data-bk-drawer-body aria-live="polite"></div>
        <footer class="bk-detail-footer" data-bk-detail-footer></footer>
        <template data-bk-detail-loading>
            <div class="bk-detail-columns" role="status" aria-label="Loading booking details">
                @foreach([1, 2] as $column)
                    <div><section class="bk-detail-placeholder"></section><section class="bk-detail-placeholder"></section></div>
                @endforeach
            </div>
        </template>
        <div class="bk-toast" role="status" aria-live="polite" hidden></div>
    </x-admin.modal>
    @include('admin.partials.bookings-action-dialog')
</div>
@endsection
@push('scripts')
@vite('resources/js/admin/bookings.js')
@endpush
