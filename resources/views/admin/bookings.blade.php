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
    $canExport = \App\Support\AdminPermissions::allows(auth()->user(), 'exports');
    $export = route('admin.bookings.export', $filters);
@endphp
<div class="bk" data-bookings data-export="{{ $export }}" data-today="{{ $propertyNow->toDateString() }}">
    <x-admin.page-header title="Bookings" subtitle="Confirm requests, manage arrivals and keep room inventory accurate.">
        <x-slot:titleAction><button class="bk-button bk-info" type="button" data-popup="bk-info" aria-expanded="false" aria-label="About payment confirmation">ⓘ</button></x-slot:titleAction>
        <x-slot:actions>
            @if(\App\Support\AdminPermissions::allows(auth()->user(), 'frontdesk'))
                <a class="bk-button bk-primary" href="{{ route('admin.walk-ins.create') }}" data-staff-walk-in><x-admin.header-icon name="plus" /> New walk-in <kbd>N</kbd></a>
            @endif
            @if($canExport)<a class="bk-button" href="{{ $export }}">Export CSV</a>@endif
            <button class="bk-button bk-quiet" type="button" data-bk-refresh><x-admin.header-icon name="refresh" />Refresh</button>
        </x-slot:actions>
    </x-admin.page-header>
    <div class="admin-popover bk-popover" id="bk-info" hidden>A verified downpayment or full payment automatically confirms an eligible reservation. Room availability is checked before confirmation.</div>
    @include('admin.partials.flash')
    <div class="bk-kpis">
        @foreach([['Needs review', 'pending', ['status'=>'pending'], '!'], ['Arriving today', 'arriving', ['shift'=>'arriving'], '↘'], ['In house', 'in_house', ['status'=>'in_house'], '⌂'], ['Departing today', 'departing', ['shift'=>'departing'], '↗']] as [$label, $key, $filter, $icon])
            <a @class(['bk-card bk-kpi', 'bk-attention' => $key === 'pending' && $counts->$key]) href="{{ route('admin.bookings', array_replace(\Illuminate\Support\Arr::except($query, ['status','shift']), $filter)) }}" data-bk-nav>
                <span class="bk-icon" aria-hidden="true">{{ $icon }}</span><span>{{ $label }}</span><strong @class(['bk-muted' => !$counts->$key])>{{ (int) $counts->$key }}</strong>
            </a>
        @endforeach
    </div>

    <section class="bk-card bk-results" aria-label="Bookings results">
        <nav class="bk-tabs" aria-label="Booking status">
            @foreach($statuses as $value => [$label, $key])
                <a class="bk-tab" href="{{ route('admin.bookings', array_replace(\Illuminate\Support\Arr::except($query, ['status','shift']), $value ? ['status'=>$value] : [])) }}" data-bk-nav @if($selectedStatus === $value && !request()->filled('shift')) aria-current="page" @endif>{{ $label }} <span @class(['bk-count','bk-muted'=>!$counts->$key])>{{ (int) $counts->$key }}</span></a>
            @endforeach
        </nav>
        @include('admin.partials.bookings-toolbar')
        <div class="bk-skeleton" data-bk-skeleton hidden aria-hidden="true">@for($i=0;$i<5;$i++)<span></span>@endfor</div>
        <div data-bk-records>
            @if($individualBookings->perPage() > 50) @include('admin.partials.bookings-pager', ['position'=>'top']) @endif
            @if($individualBookings->isEmpty())
                <div class="bk-empty"><span class="bk-icon" aria-hidden="true">▤</span><h2>No bookings match these filters</h2><a class="bk-button" href="{{ route('admin.bookings') }}" data-bk-nav>Clear filters</a></div>
            @else
                <table class="bk-table" aria-label="Reservations">
                    <thead><tr>
                        <th scope="col"><input type="checkbox" data-bk-all aria-label="Select all displayed bookings"></th>
                        @foreach(['guest'=>'Guest','stay'=>'Stay','reference'=>'Reference','total'=>'Total','status'=>'Status','actions'=>'Actions'] as $column => $label)
                            @php($sortable = in_array($column, ['guest','stay','total'], true))
                            @php($sorted = request()->query('sort', 'stay') === $column)
                            @php($ascending = request()->query('direction') === 'asc')
                            <th scope="col" class="bk-col-{{ $column }}" @if($sortable && $sorted) aria-sort="{{ $ascending ? 'ascending' : 'descending' }}" @endif>
                                @if($sortable)<a class="bk-sort" data-bk-nav href="{{ route('admin.bookings', array_replace($query, ['sort'=>$column,'direction'=>$sorted && $ascending ? 'desc' : 'asc'])) }}">{{ $label }} <span aria-hidden="true">{{ $sorted ? ($ascending ? '↑' : '↓') : '↕' }}</span></a>@else{{ $label }}@endif
                            </th>
                        @endforeach
                    </tr></thead>
                    <tbody>@foreach($individualBookings as $booking) @include('admin.partials.bookings-row') @endforeach</tbody>
                </table>
            @endif
            @include('admin.partials.bookings-pager', ['position'=>'bottom'])
        </div>
    </section>
    <div class="bk-bulk bk-card" data-bk-bulk hidden><strong data-bk-selected></strong>@if($canExport)<a class="bk-button bk-primary" data-bk-export href="{{ $export }}">Export selected</a>@endif<button class="bk-button" type="button" data-bk-clear>Clear</button></div>
    <div class="bk-toast" role="status" aria-live="polite" hidden></div>

    <dialog class="bk-drawer" aria-label="Booking details" data-bk-drawer>
        <header class="bk-drawer-top"><strong>Booking details</strong><div>
            <button class="bk-button" type="button" data-bk-prev aria-label="Previous booking" title="Previous booking (K)">←</button>
            <button class="bk-button" type="button" data-bk-next aria-label="Next booking" title="Next booking (J)">→</button>
            <button class="bk-button" type="button" data-bk-close aria-label="Close booking details" autofocus><x-admin.header-icon name="close" /></button>
        </div></header>
        <div data-bk-drawer-body aria-live="polite"></div>
        <div class="bk-toast" role="status" aria-live="polite" hidden></div>
    </dialog>
    @include('admin.partials.bookings-action-dialog')
</div>
@endsection
@push('scripts')
@vite('resources/js/admin/bookings.js')
@endpush
