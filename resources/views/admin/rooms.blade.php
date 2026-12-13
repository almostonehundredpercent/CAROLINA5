@extends('layouts.admin')

@section('pageTitle')
Rooms
@endsection
@section('documentTitle')
Room operations · Carolina
@endsection
@section('mainAttributes')
 class="admin-main rooms-workspace"
@endsection

@push('styles')
<script src="{{ asset('js/cleaning-countdown.js') }}?v={{ filemtime(public_path('js/cleaning-countdown.js')) }}" defer></script>
    <script src="{{ asset('js/room-work-countdown.js') }}?v={{ filemtime(public_path('js/room-work-countdown.js')) }}" defer></script>
    <script src="{{ asset('js/guest-stay-countdown.js') }}?v={{ filemtime(public_path('js/guest-stay-countdown.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/admin-rooms-styles-1.css') }}?v={{ filemtime(public_path('css/admin-rooms-styles-1.css')) }}">
<link rel="stylesheet" href="{{ asset('css/admin-rooms-styles-2.css') }}?v={{ filemtime(public_path('css/admin-rooms-styles-2.css')) }}">
@endpush

@section('content')
        <x-admin.page-header class="admin-topbar room-operations-header"><div><p class="rooms-breadcrumb">Workspace / Rooms</p><p class="admin-kicker">PROPERTY MANAGEMENT</p><h1>Rooms</h1><p class="admin-subtitle">A live view of every room, stay, and task.</p></div>@if(auth()->user()->isAdmin())<div class="room-operations-actions"><a class="room-create-button" href="{{ route('admin.rooms.create') }}">Add room</a></div>@endif</x-admin.page-header>
        @if(session('success'))<div class="admin-flash">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="admin-flash" style="background:#fbe3e0;color:#a84336">{{ $errors->first() }}</div>@endif
        @php
            $availableRoomCount = $rooms->whereIn('display_status', ['available', 'reserved'])->count();
            $arrivingRoomCount = $rooms->where('display_status', 'reserved')->count();
            $occupiedOrBlockedRoomCount = $rooms->whereIn('display_status', ['occupied', 'cleaning', 'maintenance'])->count();
            $roomSlots = $rooms->sortBy('id')->values();
            $boardSlotCount = max(18, $roomSlots->count());
        @endphp
        <section class="room-summary" aria-label="Room status summary"><article class="room-summary-card available"><span class="room-summary-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><polyline points="8 12 11 15 16 9"/></svg></span><small>Available now</small><strong>{{ $availableRoomCount }}</strong></article><article class="room-summary-card reserved"><span class="room-summary-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><line x1="8" y1="3" x2="8" y2="7"/><line x1="16" y1="3" x2="16" y2="7"/><line x1="3" y1="10" x2="21" y2="10"/><path d="M15.5 14v2.5l1.7 1"/></svg></span><small>Booked soon</small><strong>{{ $arrivingRoomCount }}</strong></article><article class="room-summary-card not-available"><span class="room-summary-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><line x1="9" y1="9" x2="15" y2="15"/><line x1="15" y1="9" x2="9" y2="15"/></svg></span><small>Occupied / blocked</small><strong>{{ $occupiedOrBlockedRoomCount }}</strong></article></section>
        <p class="room-operations-note"><span aria-hidden="true">i</span><span><b>Availability is protected.</b> Cleaning and maintenance blocks stop online bookings while the work is scheduled.</span></p>
        <section class="room-board-shell" aria-label="Room operations">
            <div class="panel rooms-board-panel">
            <h2>Room status board</h2>
            <div class="room-board-legend" role="group" aria-label="Filter rooms">
                @foreach(['all' => 'All rooms', 'available' => 'Available now', 'reserved' => 'Booked soon', 'blocked' => 'Occupied / blocked'] as $filter => $label)
                    <button type="button" data-room-filter="{{ $filter }}" aria-pressed="{{ $filter === 'all' ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="room-selector-grid" id="room-selector-grid">
                @foreach(range(1, $boardSlotCount) as $slot)
                    @php
                        $room = $roomSlots->get($slot - 1);
                        $boardStatus = 'unassigned';
                        $boardLabel = 'Empty';
                        if ($room?->display_status === 'reserved') {
                            $boardStatus = 'arriving';
                            $boardLabel = 'Booked soon';
                        } elseif ($room?->display_status === 'available') {
                            $boardStatus = 'available';
                            $boardLabel = 'Available';
                        } elseif ($room) {
                            $boardStatus = 'not-available';
                            $boardLabel = ucfirst($room->display_status);
                        }
                    @endphp
                    <button class="room-slot {{ $boardStatus }}" data-room-id="{{ $room?->getKey() }}" data-room-state="{{ $room?->display_status ?? 'empty' }}" type="button" @if($room)data-room-target="{{ $slot }}" aria-controls="room-detail-{{ $slot }}" aria-pressed="false"@else disabled aria-label="Room {{ $slot }} is not assigned"@endif>
                        <span class="room-slot-number">{{ $slot }}</span>
                        <span class="room-slot-state">{{ $boardLabel }}</span>
                        <span class="room-slot-name">{{ $room ? $room->name : 'No room assigned' }}</span>
                    </button>
                @endforeach
            </div>
            <p data-room-filter-empty hidden>No rooms match this filter.</p>
            </div>
            <div class="room-detail-stage" id="room-detail-stage">
                <div class="room-detail-placeholder"><strong>Select a room</strong><span>Choose a numbered room to view its stay, status, and management controls.</span></div>
                @foreach(range(1, $boardSlotCount) as $slot)
                    @php
                        $room = $roomSlots->get($slot - 1);
                    @endphp
                    @if($room)
                        <div class="room-selection-layout" data-room-detail="{{ $slot }}" hidden>
                            @include('admin.partials.room-detail-card', ['room' => $room, 'slot' => $slot, 'sideChecklist' => true])
                            @if(auth()->user()->isAdmin() || $room->pending_room_checkups?->isNotEmpty())
                            <section class="panel room-selection-checklist">
                                @include('admin.partials.room-checkout-checkups', ['priority' => true])
                                @if(auth()->user()->isAdmin())
                                    @include('admin.partials.room-inclusions-checklist')
                                @endif
                            </section>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
        </section>
@endsection

@push('scripts')
<script>
    (() => {
        const roomButtons = [...document.querySelectorAll('[data-room-target]')];
        const roomDetails = [...document.querySelectorAll('[data-room-detail]')];
        const detailStage = document.getElementById('room-detail-stage');
        const detailPlaceholder = detailStage?.querySelector('.room-detail-placeholder');
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const tileAnimations = new WeakMap();
        detailStage?.addEventListener('change', ({ target }) => {
            if (!target.matches('.room-listing-options input[type="checkbox"]')) return;
            const tile = target.closest('label');
            tileAnimations.get(tile)?.cancel();
            if (reducedMotion.matches || !tile.animate) return;
            tileAnimations.set(tile, tile.animate([
                { scale: '.975' },
                { scale: '1.02', offset: .55 },
                { scale: '1' },
            ], { duration: 200, easing: 'ease-out' }));
        });
        const closeDetails = (restoreFocus = false) => {
            const selected = roomButtons.find(button => button.getAttribute('aria-pressed') === 'true');
            roomButtons.forEach((button) => button.setAttribute('aria-pressed', 'false'));
            roomDetails.forEach((detail) => detail.hidden = true);
            if (detailPlaceholder) detailPlaceholder.hidden = false;
            if (restoreFocus && !selected?.hidden) selected?.focus();
        };
        roomButtons.forEach((button) => button.addEventListener('click', () => {
            const target = button.dataset.roomTarget;
            roomButtons.forEach((candidate) => candidate.setAttribute('aria-pressed', String(candidate === button)));
            roomDetails.forEach((detail) => detail.hidden = detail.dataset.roomDetail !== target);
            if (detailPlaceholder) detailPlaceholder.hidden = true;
            if (window.matchMedia('(max-width: 1050px)').matches) detailStage?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
        }));
        document.querySelectorAll('.room-detail-close').forEach((button) => button.addEventListener('click', () => closeDetails(true)));
        const filterButtons = [...document.querySelectorAll('[data-room-filter]')];
        const slots = [...document.querySelectorAll('[data-room-state]')];
        filterButtons.forEach(button => button.addEventListener('click', () => {
            const filter = button.dataset.roomFilter;
            filterButtons.forEach(candidate => candidate.setAttribute('aria-pressed', String(candidate === button)));
            slots.forEach(slot => {
                const state = slot.dataset.roomState;
                slot.hidden = !(filter === 'all' || state === filter || (filter === 'available' && state === 'reserved')
                    || (filter === 'unavailable' && ['cleaning','maintenance'].includes(state))
                    || (filter === 'blocked' && ['occupied','cleaning','maintenance'].includes(state)));
            });
            document.querySelector('[data-room-filter-empty]').hidden = slots.some(slot => !slot.hidden);
            if (roomButtons.some(slot => slot.hidden && slot.getAttribute('aria-pressed') === 'true')) closeDetails();
        }));

        const selection = new URLSearchParams(location.search);
        const status = selection.get('room_status');
        if (status === 'occupied' || status === 'unavailable') {
            filterButtons.forEach((button) => button.setAttribute('aria-pressed', 'false'));
            slots.forEach((slot) => {
                slot.hidden = status === 'occupied' ? slot.dataset.roomState !== 'occupied'
                    : !['cleaning', 'maintenance'].includes(slot.dataset.roomState);
            });
            document.querySelector('[data-room-filter-empty]').hidden = slots.some(slot => !slot.hidden);
        } else {
            filterButtons.find((button) => button.dataset.roomFilter === status)?.click();
        }
        roomButtons.find((button) => button.dataset.roomId === selection.get('room'))?.click();
    })();
</script>
@endpush
