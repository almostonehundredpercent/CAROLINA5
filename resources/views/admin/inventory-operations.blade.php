@extends('layouts.admin')

@php
        $title = match($section) { 'inventory' => 'Inventory', 'operations' => 'Cleaning, maintenance & repairs', 'equipment' => 'Equipment & operations', 'checklist' => $room->name.' checklist', 'checklists' => 'Room checkup', 'missing-items' => 'Missing items log' };
    @endphp

@section('pageTitle')
{{ $title }}
@endsection
@section('documentTitle')
{{ $title }} - Carolina Admin
@endsection
@section('mainAttributes')
 class="admin-main"
@endsection
@section('bodyAttributes')
 @if($section === 'equipment') class="reports-page" @endif
@endsection

@if(in_array($section, ['inventory', 'operations', 'checklist', 'checklists', 'missing-items'], true))
    @section('roomOperationsStyles')
        @import url("{{ asset('css/admin-inventory.css') }}?v={{ filemtime(public_path('css/admin-inventory.css')) }}") layer(pages);
        @import url("{{ asset('css/cleaning-stepper.css') }}?v={{ filemtime(public_path('css/cleaning-stepper.css')) }}") layer(components);
        @import url("{{ asset('css/cleaning-picker.css') }}?v={{ filemtime(public_path('css/cleaning-picker.css')) }}") layer(components);
        @if($section === 'operations')
            @import url("{{ asset('css/admin-report-calendar.css') }}?v={{ filemtime(public_path('css/admin-report-calendar.css')) }}") layer(components);
        @endif
    @endsection
@endif

@push('styles')
    @if($section === 'checklists' || ($section === 'checklist' && $checkup && !$checkup->completed_at))
        <link rel="stylesheet" href="{{ asset('css/admin-checkout-checkup.css') }}?v={{ filemtime(public_path('css/admin-checkout-checkup.css')) }}">
    @endif
    @unless(View::hasSection('roomOperationsStyles'))
<link rel="stylesheet" href="{{ asset('css/admin-inventory.css') }}?v={{ filemtime(public_path('css/admin-inventory.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/cleaning-stepper.css') }}?v={{ filemtime(public_path('css/cleaning-stepper.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/cleaning-picker.css') }}?v={{ filemtime(public_path('css/cleaning-picker.css')) }}">
    @endunless
    @if($section === 'missing-items')
        <script src="{{ asset('js/missing-log-filters.js') }}?v={{ filemtime(public_path('js/missing-log-filters.js')) }}" defer></script>
    @endif
    @if($section === 'equipment')



    <link rel="stylesheet" href="{{ asset('css/admin-reports-toolbar.css') }}?v={{ filemtime(public_path('css/admin-reports-toolbar.css')) }}">
    @endif
@endpush

@section('content')
    @if(in_array($section,['inventory','equipment']) && \App\Support\AdminPermissions::allows(auth()->user(),'inventory'))
        @include('admin.partials.inventory-valuation')
    @endif
    @if($section === 'equipment')
    <x-admin.page-header class="admin-topbar"><div><h1>Equipment &amp; Operations Report</h1><p class="admin-subtitle">Track stock levels, room operations, cleaning, and repair work.</p></div><div class="admin-user"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><div><b>{{ auth()->user()->name }}</b><small>Organization Admin</small></div></div></x-admin.page-header>
    @elseif($section === 'inventory')
        <x-admin.page-header class="inventory-page-header" title="Inventory" subtitle="Track stock levels, room assignments, and recent movements.">
            <x-slot:actions>
                <a class="btn btn-primary" href="#add-stock-item" data-stock-add-open aria-haspopup="dialog">＋ Add stock item</a>
            </x-slot:actions>
        </x-admin.page-header>
    @elseif($section === 'operations')
        <x-admin.page-header title="Cleaning, maintenance" :accent="'& repairs.'" />
    @else
        <x-admin.page-header :title="$title" />
    @endif
    <div class="ops-page room-ops" data-section="{{ $section }}">
    @if(session('success'))<div class="admin-flash" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<section class="ops-validation-alert" role="alert"><strong>{{ $section === 'inventory' ? 'Inventory change could not be saved' : 'Checkup could not be completed' }}</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    @if($section === 'inventory')
        @include('admin.partials.inventory-workspace')
    @elseif($section === 'checklist')
        @if(\App\Support\AdminPermissions::allows(auth()->user(), 'rooms'))
            <nav class="ops-nav"><a class="ops-link ops-back-operations" href="{{ route('admin.rooms') }}"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="m10 6-6 6 6 6M4 12h16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>Back to Rooms</a></nav>
        @endif
        @if($checkup)
            <section class="panel ops-panel"><h2>Checkout checkup</h2>
                <p>Cleaning window ends {{ $checkup->due_at->format('M j, g:i A') }}.
                    @if($checkup->completed_at) <strong>Completed {{ $checkup->completed_at->setTimezone('Asia/Manila')->format('M j, g:i A') }}.</strong>
                    @elseif($checkup->due_at->lte(\App\Support\PropertyTime::now())) <strong>Overdue — checkup not completed.</strong>@endif
                </p>
                @if(!$checkup->completed_at)
                    <p>Review each item by category. Mark its status, add notes if needed, and confirm only work that was done.</p>
                    <form class="ops-form ops-checkup-form inspection-controls" method="POST" action="{{ route('admin.room-operations.checkups.update', $checkup) }}">@csrf @method('PATCH')
                        <div class="ops-detailed-checks">
                        @foreach(\App\Models\CheckoutRoomCheckup::CHECKS as $group => $checks)
                            @php
                                $choices = ['checked' => 'Checked', 'attention' => 'Needs attention'] + ($group === 'Supplies' ? ['missing' => 'Missing', 'broken' => 'Broken'] : []);
                            @endphp
                            <fieldset class="ops-detail-group"><legend>{{ $group }}</legend>
                                <div class="ops-detail-scroll" role="region" aria-label="{{ $group }} checkup" tabindex="0">
                                    <table class="ops-detail-table"><thead><tr><th scope="col">Item</th>@foreach($choices as $caption)<th scope="col">{{ $caption }}</th>@endforeach<th scope="col">Notes</th></tr></thead><tbody>
                                    @foreach($checks as $key => $label)
                                        <tr class="ops-detail-row"><th scope="row">{{ $label }}</th>
                                            @foreach($choices as $value => $caption)
                                                <td><label class="ops-inspection-choice" data-result="{{ $value }}"><input type="checkbox" name="details[{{ $key }}][status]" value="{{ $value }}" aria-label="{{ $label }}: {{ $caption }}" @checked(old("details.$key.status", $checkup->details[$key]['status'] ?? '') === $value)><span aria-hidden="true">{{ $caption }}</span></label></td>
                                            @endforeach
                                            <td><details class="ops-item-notes" @if(old("details.$key.notes", $checkup->details[$key]['notes'] ?? '')) open @endif>
                                                <summary>Add notes (optional)</summary>
                                                <input name="details[{{ $key }}][notes]" aria-label="{{ $label }} notes" placeholder="Describe the issue or comment" maxlength="500" value="{{ old("details.$key.notes", $checkup->details[$key]['notes'] ?? '') }}">
                                            </details></td>
                                        </tr>
                                    @endforeach
                                    </tbody></table>
                                </div>
                            </fieldset>
                        @endforeach
                        </div>
                        @foreach(['findings' => 'Missing or broken items', 'resupply' => 'Supplies to replenish'] as $field => $caption)
                            <fieldset class="ops-issue-checklist" data-issue-type="{{ $field }}"><legend>{{ $caption }}</legend>
                                @php
                                    $choices = $field === 'findings' ? \App\Models\CheckoutRoomCheckup::CHECKS['Equipment and fixtures'] : \App\Models\CheckoutRoomCheckup::CHECKS['Supplies'];
                                @endphp
                                @foreach($choices as $label)
                                    <div class="ops-supply-entry">
                                    <label class="ops-inspection-choice"><input type="checkbox" name="{{ $field }}[]" value="{{ $label }}" @checked(in_array($label, (array) old($field, array_filter(explode(', ', $checkup->$field ?? ''))), true))><span>{{ $label }}</span></label>
                                    @if($field === 'resupply')
                                        <div class="ops-resupply-quantity"><details class="ops-quantity-picker"><summary aria-label="{{ $label }} quantity to replenish"><span data-quantity-display>{{ old('resupply_quantities.'.$label, $checkup->details['_resupply_quantities'][$label] ?? 0) }}</span><svg width="12" height="12" viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7 5 5 5-5" fill="none" stroke="currentColor" stroke-width="2"/></svg></summary><div class="ops-quantity-options">
                                            @for($quantity = 0; $quantity <= $room->guests; $quantity++)
                                                <label><input type="radio" name="resupply_quantities[{{ $label }}]" value="{{ $quantity }}" @checked((int) old('resupply_quantities.'.$label, $checkup->details['_resupply_quantities'][$label] ?? 0) === $quantity)><span>{{ $quantity }}</span></label>
                                            @endfor
                                        </div></details></div>
                                    @endif
                                    </div>
                                @endforeach
                            </fieldset>
                        @endforeach
                        <button type="submit" name="mode" value="complete">Complete checkup</button>
                        <dialog class="ops-missing-quantity-dialog" aria-labelledby="checkout-missing-title">
                            <h2 id="checkout-missing-title">Confirm missing items</h2>
                            <p>Choose how many of each item are missing. These counts will be added to the Missing Items Log.</p>
                            @foreach(\App\Models\CheckoutRoomCheckup::CHECKS['Supplies'] as $key => $label)
                                <label data-missing-item="{{ $key }}" hidden>{{ $label }}
                                    <select name="missing_quantities[{{ $key }}]" disabled>
                                        <option value="">Choose quantity</option>
                                        <option value="1" @selected((string) old("missing_quantities.$key") === '1')>1</option>
                                        <option value="2" @selected((string) old("missing_quantities.$key") === '2')>2</option>
                                    </select>
                                </label>
                            @endforeach
                            <div class="ops-missing-quantity-actions">
                                <button type="button" data-missing-cancel>Back to checkup</button>
                                <button type="button" data-missing-confirm>Complete checkup</button>
                            </div>
                        </dialog>
                    </form>
                @else
                    @if($checkup->findings)<p>Findings: {{ $checkup->findings }}</p>@endif
                    @if($checkup->resupply)<p>Resupply: {{ $checkup->resupply }}</p>@endif
                @endif
                @if($checkup->findings && \App\Support\AdminPermissions::allows(auth()->user(), 'room_operations'))
                    <a class="ops-link" href="{{ route('admin.room-operations', ['kind' => 'repair', 'room_id' => $room->id, 'notes' => $checkup->findings]) }}#new-work-order">Schedule repair from findings</a>
                @endif
                <p>Unselected supplies remain in the room. Selected quantities are transferred from stockroom inventory when this checkup is completed.</p>
            </section>
        @else
            @include('admin.partials.room-inspection-card')
        @endif
    @elseif($section === 'checklists')
        <section class="panel ops-panel">
            <h2>Choose a room</h2>
            <p class="ops-checklist-picker-note">Select a room to open its inspection checklist.</p>
            <div class="ops-checklist-picker">
                @foreach(range(1, max(18, $rooms->count())) as $slot)
                    @php
                        $checklistRoom = $rooms->get($slot - 1);
                        $state = match ($checklistRoom?->display_status) {
                            null => 'empty',
                            'available' => 'available',
                            'reserved' => 'reserved',
                            default => 'blocked',
                        };
                    @endphp
                    @if($checklistRoom)
                        <a class="ops-checklist-tile is-{{ $state }}" data-checklist-room="{{ $checklistRoom->id }}" aria-controls="room-inspection-{{ $checklistRoom->id }}" @if($room?->id === $checklistRoom->id) aria-current="true" @endif href="{{ route('admin.room-operations', ['view' => 'checklists', 'room_id' => $checklistRoom->id]) }}#room-inspection">
                            <strong aria-hidden="true">{{ preg_match('/^Room (\d+)$/i', $checklistRoom->name, $match) ? $match[1] : $slot }}</strong>
                            <span class="ops-checklist-name">{{ $checklistRoom->name }}</span>
                            <span class="ops-checklist-state">{{ $state === 'reserved' ? 'Booked soon' : ucfirst($checklistRoom->display_status) }}</span>
                        </a>
                    @else
                        <div class="ops-checklist-tile is-empty">
                            <strong>{{ $slot }}</strong><span class="ops-checklist-name">No room assigned</span><span class="ops-checklist-state">Empty</span>
                        </div>
                    @endif
                @endforeach
            </div>
        </section>
        <div id="room-inspection">
            @foreach($rooms as $checklistRoom)
                @include('admin.partials.room-inspection-card', ['embedded' => true, 'room' => $checklistRoom, 'rows' => $rowsByRoom->get($checklistRoom->id, collect()), 'selected' => $room?->id === $checklistRoom->id])
            @endforeach
        </div>
    @elseif($section === 'missing-items')
        <div class="missing-log-summary" aria-label="Missing item totals">
            <div class="panel admin-kpi-card missing-log-total"><svg class="missing-log-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="5" width="14" height="16" rx="2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6m-6 4h4"/></svg><strong>{{ $totalMissingRecords }}</strong><span>Total records</span></div>
            <div class="panel admin-kpi-card missing-log-unresolved"><svg class="missing-log-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 10 17H2L12 3zm0 7v4m0 3h.01"/></svg><strong>{{ $totalMissingRecords - $resolvedMissingRecords - $lostMissingRecords }}</strong><span>Unresolved</span></div>
            <div class="panel admin-kpi-card missing-log-resolved"><svg class="missing-log-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg><strong>{{ $resolvedMissingRecords }}</strong><span>Resolved</span></div>
            <div class="panel admin-kpi-card missing-log-lost"><svg class="missing-log-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/></svg><strong>{{ $lostMissingRecords }}</strong><span>Lost</span></div>
        </div>
        <form class="panel ops-form missing-log-filters" method="GET" action="{{ route('admin.room-operations') }}">
            <input type="hidden" name="view" value="missing-items">
            <label class="field">Room<select class="select" name="room_id"><option value="">All rooms</option>@foreach($filterRooms as $filterRoom)<option value="{{ $filterRoom->id }}" @selected((string) ($filters['room_id'] ?? '') === (string) $filterRoom->id)>{{ $filterRoom->name }}</option>@endforeach</select></label>
            <label class="field">Item<select class="select" name="item_id"><option value="">All items</option>@foreach($filterItems as $filterItem)<option value="{{ $filterItem->id }}" @selected((string) ($filters['item_id'] ?? '') === (string) $filterItem->id)>{{ $filterItem->name }}</option>@endforeach<optgroup label="Checkout items">@foreach($checkoutSupplies as $key => $label)<option value="checkout:{{ $key }}" @selected(($filters['item_id'] ?? '') === 'checkout:'.$key)>{{ $label }}</option>@endforeach</optgroup></select></label>
            <label class="field">From<input class="input" type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
            <label class="field">To<input class="input" type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
            <div class="missing-filter-actions">
                <button class="btn btn-primary" type="submit">Apply filters</button>
                <a class="btn btn-ghost" href="{{ route('admin.room-operations', ['view' => 'missing-items']) }}">Reset</a>
            </div>
        </form>
        <section class="panel ops-panel">
            <div class="panel-heading"><h2>Missing Item Records</h2><small>{{ $missingItems->total() }} records</small></div>
            <div class="ops-work-table-scroll" role="region" aria-label="Missing items" tabindex="0">
                <table class="ops-work-table missing-record-table"><thead><tr><th scope="col">No.</th><th scope="col">Room</th><th scope="col">Item</th><th scope="col">Quantity</th><th scope="col">Reported on</th><th scope="col">Resolved on</th><th scope="col">Status</th><th scope="col">Notes</th><th scope="col">Action</th></tr></thead><tbody>
                    @forelse($missingItems as $item)
                        <tr><td>{{ $missingItems->firstItem() + $loop->index }}</td><td>{{ $item->room_name }}</td><td>{{ $item->checkup_id ? ($checkoutSupplies[$item->item_name] ?? $item->item_name) : $item->item_name }}</td><td>{{ $item->missing_quantity }}</td><td>{{ \Carbon\Carbon::parse($item->inspected_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</td><td>{{ $item->resolved_at ? \Carbon\Carbon::parse($item->resolved_at, "UTC")->timezone("Asia/Manila")->format("M j, Y, g:i A") : "—" }}</td><td><span data-status="{{ $item->outcome === 'lost' ? 'cancelled' : ($item->resolved_at ? 'confirmed' : 'pending') }}" class="bk-badge missing-log-status missing-log-badge {{ $item->outcome === 'lost' ? 'is-lost' : ($item->resolved_at ? 'is-resolved' : '') }}"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="6"/>@if($item->resolved_at && $item->outcome !== 'lost')<path d="m5 8 2 2 4-4"/>@else<path d="M8 5v3.5m0 2v.1"/>@endif</svg>{{ $item->outcome === 'lost' ? 'Lost' : ($item->resolved_at ? 'Resolved' : 'Unresolved') }}</span></td><td>{{ $item->notes ?: '—' }}@if($item->resolution_notes)<div>{{ $item->resolution_notes }}</div>@endif</td><td><button type="button" class="btn btn-sm {{ $item->resolved_at ? 'btn-ghost' : 'btn-secondary' }} missing-record-details" data-missing-resolve="missing-resolve-{{ $loop->index }}" aria-haspopup="dialog"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">@if($item->resolved_at)<path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>@else<path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round"/>@endif</svg>{{ $item->resolved_at ? 'View details' : 'Resolve' }}</button></td></tr>
                    @empty
                        <tr><td colspan="9">No missing items match these filters.</td></tr>
                    @endforelse
                </tbody></table>
            </div>
            @include('admin.partials.inventory-pagination', ['pages' => $missingItems])
            @foreach($missingItems as $item)
                @unless($item->resolved_at)
                    <dialog id="missing-resolve-{{ $loop->index }}" class="missing-resolution-dialog" aria-labelledby="missing-resolve-title-{{ $loop->index }}">
                        <form method="POST" action="{{ route('admin.room-operations.missing-items.resolve') }}">
                            @csrf
                            @foreach(['source', 'room_id', 'record_id', 'inspected_at'] as $field)
                                <input type="hidden" name="{{ $field }}" value="{{ $item->$field }}">
                            @endforeach
                            <header><h2 id="missing-resolve-title-{{ $loop->index }}">Resolve Missing Item</h2><button type="button" class="missing-resolution-close" data-missing-dismiss aria-label="Close">×</button></header>
                            <div><label for="resolution-status-{{ $loop->index }}">Update Status *</label><select class="select" id="resolution-status-{{ $loop->index }}" data-resolution-status name="status" required><option value="recovered">Returned / Recovered</option><option value="lost">Lost</option></select></div>
                            <label>Resolution Notes (optional)<textarea class="textarea" name="resolution_notes" maxlength="1000" rows="3"></textarea></label>
                            <footer><button class="btn btn-secondary" type="button" data-missing-dismiss>Cancel</button><button type="submit" class="missing-resolution-submit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg><span>Update Status</span></button></footer>
                        </form>
                    </dialog>
                @else
                    <dialog id="missing-resolve-{{ $loop->index }}" class="missing-resolution-dialog" aria-labelledby="missing-resolve-title-{{ $loop->index }}">
                        <div class="missing-record-readonly">
                            <header><h2 id="missing-resolve-title-{{ $loop->index }}">Missing Item Details</h2><button type="button" class="missing-resolution-close" data-missing-dismiss aria-label="Close">×</button></header>
                            <p>{{ $item->room_name }} · {{ $item->checkup_id ? ($checkoutSupplies[$item->item_name] ?? $item->item_name) : $item->item_name }} × {{ $item->missing_quantity }}</p>
                            <p><strong>Status:</strong> {{ $item->outcome === 'lost' ? 'Lost' : 'Returned / Recovered' }}</p>
                            <p><strong>Report notes:</strong> {{ $item->notes ?: '—' }}</p>
                            <p><strong>Resolution notes:</strong> {{ $item->resolution_notes ?: '—' }}</p>
                            <footer><button class="btn btn-secondary" type="button" data-missing-dismiss>Close</button></footer>
                        </div>
                    </dialog>
                @endunless
            @endforeach
            <script>
                document.querySelectorAll('[data-missing-resolve]').forEach(button => {
                    const dialog = document.getElementById(button.dataset.missingResolve);
                    button.addEventListener('click', () => dialog.showModal());
                    dialog.querySelectorAll('[data-missing-dismiss]').forEach(close => close.addEventListener('click', () => dialog.close()));
                });
            </script>
        </section>
    @elseif($section === 'operations')
        <div>
        <section class="panel ops-panel ops-top-work-queue">
        <div class="ops-queue-heading"><h2 id="work-queue-title">Work Queue</h2><a class="ops-link btn-secondary" href="{{ route('admin.room-operations.damage') }}">Report damage</a><a class="ops-link btn-secondary" href="#new-work-order">+ New work order</a></div>
        @php
            $queueStatus = request()->query('status', 'board');
            $queueStatuses = collect(['board' => ['label' => 'Board']])->union($jobsByStatus);
            $queueStatus = is_string($queueStatus) && $queueStatuses->has($queueStatus) ? $queueStatus : 'board';
            $queueUrl = fn ($status) => route('admin.room-operations', array_filter([
                'queue_room' => $queueRoomId, 'status' => $status === 'board' ? null : $status,
            ]));
        @endphp
        <div class="ops-queue-metrics" aria-label="Work order totals">
            @foreach(['board' => ['Open', $jobsByStatus['pending']['jobs']->total() + $jobsByStatus['in_progress']['jobs']->total()], 'in_progress' => ['In progress', $jobsByStatus['in_progress']['jobs']->total()], 'pending' => ['Pending', $jobsByStatus['pending']['jobs']->total()], 'complete' => ['Completed', $jobsByStatus['complete']['jobs']->total()]] as $key => [$label, $count])
                <a class="admin-kpi-card" href="{{ $queueUrl($key) }}" data-queue-filter="{{ $key }}" @if(!$count) data-empty @endif>
                    <span>{{ $label }}</span><strong>{{ number_format($count) }}</strong>
                </a>
            @endforeach
        </div>
        <form class="ops-queue-room" method="GET" action="{{ route('admin.room-operations') }}">
            <input type="hidden" name="status" value="{{ $queueStatus }}">
            <label for="queue-room">Room</label>
            <select id="queue-room" name="queue_room"><option value="">All rooms</option>
                @foreach($rooms as $queueRoom)
                    <option value="{{ $queueRoom->id }}" @selected((int) $queueRoomId === $queueRoom->id)>{{ $queueRoom->name }}</option>
                @endforeach
            </select>
        </form>
        <x-admin.tabs id="work-status-picker" role="tablist" aria-label="Work status">
            @foreach($queueStatuses as $status => $group)
                <a href="{{ $queueUrl($status) }}" id="ops-tab-{{ $status }}" role="tab" aria-controls="ops-queue-board"
                    aria-selected="{{ $queueStatus === $status ? 'true' : 'false' }}" tabindex="{{ $queueStatus === $status ? 0 : -1 }}" data-queue-filter="{{ $status }}">
                    {{ $group['label'] }} @if(isset($group['jobs']))<span class="admin-folder-count">{{ number_format($group['jobs']->total()) }}</span>@endif
                </a>
            @endforeach
        </x-admin.tabs>
        <div id="ops-queue-board" @class(['ops-queue-board admin-folder-panel', 'is-overview' => $queueStatus === 'board']) role="tabpanel" aria-labelledby="ops-tab-{{ $queueStatus }}">
        @foreach($jobsByStatus->sortBy(fn ($group, $status) => array_search($status, ['in_progress', 'pending', 'complete', 'archived', 'all'], true)) as $status => $group)
        <section id="work-table-{{ $status }}" data-work-status="{{ $status }}" @if($queueStatus === 'board' ? !in_array($status, ['pending', 'in_progress', 'complete'], true) : $queueStatus !== $status) hidden @endif>
        <h3 class="ops-queue-lane-title" id="work-status-{{ $status }}">
            {{ $status === 'complete' ? 'Completed' : $group['label'] }}
            <span class="ops-queue-lane-count">{{ number_format($group['jobs']->total()) }}</span>
        </h3>
        @php
            $cards = in_array($status, ['pending', 'in_progress', 'complete'], true);
            $visibleRows = $status === 'all' ? 5 : null;
            $rowTag = $cards ? 'article' : 'tr';
            $cellTag = $cards ? 'div' : 'td';
        @endphp
        <div class="ops-work-table-scroll" @if($visibleRows !== null && $group['jobs']->count() > $visibleRows) data-completed-work-scroll="{{ $visibleRows }}" @endif role="region" aria-labelledby="work-status-{{ $status }}" tabindex="0">
        @if($cards)
        <div class="ops-queue-cards">
        @else
        <table class="ops-work-table" aria-labelledby="work-status-{{ $status }}">
            <thead><tr><th scope="col">Room &amp; work</th><th scope="col">Schedule</th>@if($status === 'all')<th scope="col">Status</th>@endif @if(in_array($status, ['all', 'pending', 'in_progress'], true))<th scope="col">Countdown</th>@endif @if($status !== 'archived')<th scope="col">Action</th>@endif</tr></thead>
            <tbody>
        @endif
            @forelse($group['jobs'] as $job)
                <{{ $rowTag }} @if($cards && $loop->index >= ($status === 'in_progress' ? 5 : 3)) class="ops-queue-overview-extra" @endif>
                    @if($cards)
                    <header class="ops-queue-card-title">
                        <span class="ops-queue-room-label">{{ $job->room_name }}</span>
                        <span class="ops-type-chip" data-kind="{{ $job->kind }}">{{ $job->kind === 'quote_review' ? 'Quote follow-up' : ucfirst($job->kind) }}</span>
                        @if($job->problem)<strong>{{ $job->problem }}</strong>@endif
                    @else
                    <th scope="row">{{ $job->room_name }} · {{ $job->kind === 'quote_review' ? 'Quote follow-up' : ucfirst($job->kind) }}
                        <a class="btn btn-ghost btn-sm" href="{{ route('admin.room-operations.damage',['room'=>$job->room_id,'work'=>$job->id]) }}">Report damage</a>
                    @if($job->problem)<small>{{ $job->problem }}</small>@endif
                    @endif
                    @if($job->asset_reference)<small>{{ $job->asset_reference }}</small>@endif
                    @if($job->kind === 'repair' && $job->priority)<small><strong>{{ ucfirst($job->priority) }} priority</strong></small>@endif
                    @if($job->notes)<small>{{ $job->notes }}</small>@endif
                    @if($cards)</header>@else</th>@endif
                    <{{ $cellTag }} class="ops-queue-schedule">
                    @if($job->starts_at && $job->ends_at)
                        @php
                            $start = \Carbon\Carbon::parse($job->starts_at, 'UTC');
                        @endphp
                        @php
                            $end = \Carbon\Carbon::parse($job->ends_at, 'UTC');
                        @endphp
                        @php
                            $clock = \App\Support\PropertyTime::now()->getTimestamp();
                        @endphp
                            {{ $start->format('M j · g:i A') }}–{{ $end->format($start->isSameDay($end) ? 'g:i A' : 'M j · g:i A') }}
                    @else
                        No work time scheduled.
                    @endif
                    </{{ $cellTag }}>
                    @php
                        $jobStatus = $job->archived_at ? 'archived' : $job->status;
                    @endphp
                    @if($status === 'all')<td>{{ $jobsByStatus[$jobStatus]['label'] ?? ucfirst($jobStatus) }}</td>@endif
                    @if(in_array($status, ['all', 'pending', 'in_progress'], true))<{{ $cellTag }} class="ops-queue-timing">
                        @if($job->starts_at && $job->ends_at)
                            @if($jobStatus === 'archived')
                                <strong>Archived</strong>
                            @elseif($job->status !== 'complete')
                                <strong class="ops-job-timer" role="timer" data-work-window data-start="{{ $start->timestamp - $clock }}" data-end="{{ $end->timestamp - $clock }}">{{ $clock < $start->timestamp ? 'Scheduled' : ($clock < $end->timestamp ? 'Work window active' : 'Work window ended') }}</strong>
                            @else
                                <strong>Complete</strong>
                            @endif
                        @elseif(!$cards) — @endif
                    </{{ $cellTag }}><{{ $cellTag }} class="ops-queue-actions">
                        @if($jobStatus === 'in_progress')
                            @if(in_array($job->kind, ['maintenance', 'repair'], true))
                                <button class="btn ops-work-action" type="button" aria-haspopup="dialog" data-repair-closeout-open data-closeout-url="{{ route('admin.room-operations.closeout', $job->id) }}" data-closeout-room="{{ $job->room_name }}">End Work</button>
                            @else
                                <button class="btn ops-work-action" type="button" value="complete" aria-haspopup="dialog" onclick="this.nextElementSibling.showModal()">End Work</button>
                                <dialog class="ops-end-work-dialog" aria-labelledby="end-work-{{ $status }}-{{ $job->id }}">
                                    <h3 id="end-work-{{ $status }}-{{ $job->id }}">End Work <span class="ops-end-work-kind">{{ $job->kind === 'quote_review' ? 'Quote follow-up' : ucfirst($job->kind) }}</span></h3>
                                    <dl>
                                        <div><dt>Room</dt><dd>{{ $job->room_name }}</dd></div>
                                        <div><dt>Description</dt><dd>{{ $job->problem ?: ($job->notes ?: 'No description') }}</dd></div>
                                    </dl>
                                    <form method="POST" action="{{ route('admin.room-operations.update', $job->id) }}">@csrf @method('PATCH')
                                        <div class="ops-end-work-actions">
                                            <button class="btn btn-secondary" type="button" autofocus onclick="this.closest('dialog').close()">Cancel</button>
                                            <button class="btn btn-primary" type="submit" name="status" value="complete">Complete Work</button>
                                        </div>
                                    </form>
                                </dialog>
                            @endif
                        @elseif($jobStatus === 'pending')
                            <form method="POST" action="{{ route('admin.room-operations.update', $job->id) }}">@csrf @method('PATCH')
                                <button class="btn ops-work-action" type="submit" name="status" value="in_progress">Start work</button>
                            </form>
                            @if($job->ends_at && \Carbon\Carbon::parse($job->ends_at, 'UTC')->lte(\App\Support\PropertyTime::now()))
                                <form method="POST" action="{{ route('admin.room-operations.archive', $job->id) }}" class="ops-archive-expired">@csrf @method('PATCH')
                                    <button type="submit" class="btn ops-link" aria-label="Archive work order {{ $job->id }}">Archive</button>
                                </form>
                            @endif
                        @elseif($jobStatus === 'complete')
                            <form method="POST" action="{{ route('admin.room-operations.archive', $job->id) }}">@csrf @method('PATCH')
                                <button type="submit" class="btn ops-link" aria-label="Archive work order {{ $job->id }}">Archive</button>
                            </form>
                        @else — @endif
                    </{{ $cellTag }}>@elseif($status === 'complete')
                    <{{ $cellTag }} class="ops-queue-actions">
                        @if(in_array($job->kind, ['maintenance', 'repair'], true) && $job->completed_at)
                            <details class="ops-queue-closeout-details"><summary>Details</summary>
                            <small><strong>Verified cause:</strong> {{ $job->verified_cause ?: 'Not recorded' }}</small>
                            <small><strong>Repair:</strong> {{ $job->repair_performed ?: 'Not recorded' }}</small>
                            @php
                                $repairCost = $job->actual_cost ?? ($job->repair_cost ?? null);
                            @endphp
                            @if($repairCost !== null)<small><strong>Actual cost:</strong> ₱{{ number_format((float) $repairCost, 2) }}@if($job->purchase_source) · {{ $job->purchase_source }}@endif</small>@endif
                            </details>
                        @endif
                        <form method="POST" action="{{ route('admin.room-operations.archive', $job->id) }}">@csrf @method('PATCH')
                        <button type="submit" class="btn ops-link" aria-label="Archive work order {{ $job->id }}">Archive</button>
                        </form>
                    </{{ $cellTag }}>
                    @endif
                </{{ $rowTag }}>
            @empty
                @if($cards)<p class="ops-queue-empty"><span aria-hidden="true">○</span> No {{ strtolower($group['label']) }} work orders.</p>
                @else<tr><td colspan="{{ $status === 'all' ? 5 : 2 }}">No work orders to show.</td></tr>@endif
            @endforelse
        @if($cards)
        </div>
        @else
            </tbody>
        </table>
        @endif
        </div>
        @if($cards && $group['jobs']->total() > ($status === 'in_progress' ? 5 : 3))
            <button class="ops-queue-view-all" type="button" data-queue-view-all="{{ $status }}">View all {{ $group['jobs']->total() }} {{ strtolower($status === 'complete' ? 'completed' : $group['label']) }} work orders →</button>
        @endif
        <div class="ops-queue-pagination">@include('admin.partials.inventory-pagination', ['pages' => $group['jobs']->fragment('work-table-'.$status)])</div>
        </section>
        @endforeach
        </div>
        <dialog class="ops-repair-closeout-dialog" data-repair-closeout-dialog aria-labelledby="repair-closeout-title">
            <form method="POST" data-repair-closeout-form>
                @csrf
                <header class="ops-closeout-heading">
                    <p class="admin-kicker">Room repair · Closeout</p>
                    <h2 id="repair-closeout-title">Record repair result</h2>
                    <p data-repair-closeout-room></p>
                </header>
                <label class="field">Confirmed cause
                    <textarea class="textarea" name="verified_cause" maxlength="2000" required placeholder="What did the inspection confirm?"></textarea>
                </label>
                <label class="field">Repair performed
                    <textarea class="textarea" name="repair_performed" maxlength="4000" required placeholder="Describe the work completed."></textarea>
                </label>
                <div class="ops-closeout-grid">
                    <label class="field">Actual cost (₱)
                        <input class="input" name="actual_cost" type="number" min="0" max="999999999999.99" step="0.01" required>
                    </label>
                    <label class="field">Purchase source
                        <select class="select" name="purchase_source" required aria-describedby="repair-closeout-cost-note">
                            <option value="" selected disabled>Select a source</option>
                            <option value="Business Funds">Business Funds</option>
                            <option value="Personal Funds">Personal Funds</option>
                            <option value="Donation">Donation</option>
                            <option value="Other">Other</option>
                        </select>
                    </label>
                    <label class="field">
                        <span>Supplier <small>(Optional)</small></span>
                        <input class="input" name="supplier" maxlength="160">
                    </label>
                    <label class="field">
                        <span>Receipt number <small>(Optional)</small></span>
                        <input class="input" name="receipt_number" maxlength="100">
                    </label>
                </div>
                <p id="repair-closeout-cost-note">The amount is recorded against the selected source when you complete this work order.</p>
                <div class="ops-closeout-actions">
                    <button class="btn btn-secondary" type="button" data-repair-closeout-cancel>Cancel</button>
                    <button class="btn btn-primary" type="submit">Save repair and complete</button>
                </div>
            </form>
        </dialog>
        <script>
            (() => {
                const dialog = document.querySelector('[data-repair-closeout-dialog]');
                const form = dialog?.querySelector('[data-repair-closeout-form]');
                if (!dialog || !form) return;
                document.addEventListener('click', event => {
                    const trigger = event.target.closest('[data-repair-closeout-open]');
                    if (trigger) {
                        form.action = trigger.dataset.closeoutUrl;
                        dialog.querySelector('[data-repair-closeout-room]').textContent = `${trigger.dataset.closeoutRoom} · Work order closeout`;
                        dialog.showModal();
                    }
                    if (event.target.closest('[data-repair-closeout-cancel]')) dialog.close();
                });
            })();
        </script>
        <script>
            (() => {
                const picker = document.getElementById('work-status-picker');
                const tabs = [...picker.querySelectorAll('[role="tab"]')];
                const board = document.getElementById('ops-queue-board');
                const tables = [...board.querySelectorAll('[data-work-status]')];
                const roomFilter = document.getElementById('queue-room');
                const select = (tab, push = false) => {
                    const status = tab.dataset.queueFilter;
                    tabs.forEach(item => {
                        item.tabIndex = item === tab ? 0 : -1;
                        item.setAttribute('aria-selected', String(item === tab));
                    });
                    board.setAttribute('aria-labelledby', tab.id);
                    board.classList.toggle('is-overview', status === 'board');
                    tables.forEach(table => {
                        table.hidden = status === 'board'
                            ? !['in_progress', 'pending', 'complete'].includes(table.dataset.workStatus)
                            : table.dataset.workStatus !== status;
                    });
                    roomFilter.form.elements.status.value = status;
                    if (push && tab.href !== location.href) history.pushState(null, '', tab.href);
                };
                const sync = () => {
                    const status = location.hash.startsWith('#work-table-')
                        ? location.hash.slice('#work-table-'.length)
                        : new URLSearchParams(location.search).get('status') || 'board';
                    select(tabs.find(tab => tab.dataset.queueFilter === status) ?? tabs[0]);
                };
                picker.closest('.ops-top-work-queue').addEventListener('click', event => {
                    const trigger = event.target.closest('[data-queue-filter],[data-queue-view-all]');
                    if (!trigger || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                    const tab = tabs.find(item => item.dataset.queueFilter === (trigger.dataset.queueFilter ?? trigger.dataset.queueViewAll));
                    if (!tab) return;
                    event.preventDefault();
                    select(tab, true);
                    if (trigger !== tab) tab.focus({ preventScroll: true });
                });
                picker.addEventListener('keydown', event => {
                    const index = tabs.indexOf(event.target);
                    if (index < 0) return;
                    const next = { ArrowLeft: (index + tabs.length - 1) % tabs.length, ArrowRight: (index + 1) % tabs.length,
                        Home: 0, End: tabs.length - 1, ' ': index }[event.key];
                    if (next === undefined) return;
                    event.preventDefault();
                    select(tabs[next], true);
                    tabs[next].focus({ preventScroll: true });
                    tabs[next].scrollIntoView({ block: 'nearest', inline: 'nearest' });
                });
                roomFilter.addEventListener('change', () => roomFilter.form.requestSubmit());
                window.addEventListener('popstate', sync);
                sync();
            })();
        </script>
        </section>
        </div>
        <script defer src="{{ asset('js/work-order-picker.js') }}?v={{ filemtime(public_path('js/work-order-picker.js')) }}"></script>
        <section class="panel ops-panel ops-new-work" id="new-work-order"><div class="work-order-heading">
                <p class="staff-hero-eyebrow">Room operations</p>
                <h2>New <em>work order.</em></h2>
                <p>Choose a room, set a schedule, and review your work order.</p>
            </div>
            <form class="ops-form" method="POST" action="{{ route('admin.room-operations.store') }}" data-carol-recent-repairs="{{ $carolRecentRepairs->toJson() }}" data-carol-review-url="{{ route('admin.room-operations.repair-review') }}">@csrf
                <div class="ops-work-kind-unit">
                @php
                    $workTypes = [
                        'cleaning' => ['Cleaning', 'M12 2l1.5 5.5L19 9l-5.5 1.5L12 16l-1.5-5.5L5 9l5.5-1.5L12 2M5 15v6m-3-3h6'],
                        'maintenance' => ['Maintenance', 'M14 7l3 3 4-4a6 6 0 0 1-8 8l-7 7-3-3 7-7a6 6 0 0 1 8-8l-4 4Z'],
                        'repair' => ['Repair', 'm3 21 9-9m-2-2 3-3-2-2 2-2 7 7-2 2-2-2-3 3Z'],
                    ];
                    $requestedKind = old('kind', request('kind', 'cleaning'));
                    $workKind = is_string($requestedKind) && isset($workTypes[$requestedKind]) ? $requestedKind : 'cleaning';
                @endphp
                <x-admin.tabs role="tablist" aria-label="Work type" data-work-kind-tabs>
                    @foreach($workTypes as $value => [$label, $path])
                        <button type="button" role="tab" id="work-kind-{{ $value }}" aria-controls="work-kind-panel"
                            aria-selected="{{ $workKind === $value ? 'true' : 'false' }}" tabindex="{{ $workKind === $value ? 0 : -1 }}" data-work-kind="{{ $value }}">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                            {{ $label }}
                        </button>
                    @endforeach
                </x-admin.tabs>
                @foreach(['cleaning', 'maintenance', 'repair'] as $value)
                    <input type="radio" name="kind" value="{{ $value }}" @checked($workKind === $value) required hidden>
                @endforeach
                <div class="admin-folder-panel ops-work-kind-panel" id="work-kind-panel" role="tabpanel" aria-labelledby="work-kind-{{ $workKind }}">
                <fieldset class="ops-room-picker ops-card-picker">
                    <legend id="ops-room-picker-heading" class="work-order-eyebrow">01 · Select a room</legend>
                    @include('admin.partials.work-order-error', ['field' => 'room_id'])
                    <div class="ops-room-picker-meta">
                        <ul class="ops-room-legend" aria-label="Room status legend">
                            <li data-status="available">Available</li><li data-status="reserved">Booked soon</li><li data-status="occupied">Occupied</li>
                        </ul>
                        <div class="ops-room-selection"><span aria-live="polite" data-room-selection>No room selected</span> <button type="button" class="btn btn-ghost btn-sm" data-clear-room hidden>Clear</button></div>
                    </div>
                    <div class="ops-room-grid" role="radiogroup" aria-labelledby="ops-room-picker-heading">
                        @forelse($rooms as $option)
                            @php
                                $status = $option->display_status;
                            @endphp
                            <label class="ops-room-choice" data-status="{{ $status }}" @if(in_array($status, ['occupied', 'cleaning'], true)) title="Currently {{ $status }}. Choose an available time to schedule work." @endif>
                                @php
                                    $windows = $option->bookings->map(fn ($booking) => [($booking->check_in_at ?? $booking->check_in->copy()->startOfDay())->format('Y-m-d\TH:i:s'), ($booking->check_out_at ?? $booking->check_out->copy()->startOfDay())->format('Y-m-d\TH:i:s')])->concat($option->blocks->map(fn ($block) => [$block->starts_at->format('Y-m-d\TH:i:s'), $block->ends_at->format('Y-m-d\TH:i:s')]));
                                @endphp
                                <input type="radio" name="room_id" @error('room_id') aria-invalid="true" aria-describedby="work-error-room_id" @enderror value="{{ $option->id }}" data-busy-windows="{{ $windows->values()->toJson() }}" @checked((string) old('room_id', request('room_id')) === (string) $option->id) required>
                                <span class="ops-room-tile">
                                    <span class="ops-room-check" aria-hidden="true"><svg viewBox="0 0 20 20" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m4 10 4 4 8-8"/></svg></span>
                                    <strong class="ops-room-number" aria-hidden="true">{{ preg_match('/\d+/', $option->name, $number) ? $number[0] : $loop->iteration }}</strong>
                                    <span class="ops-room-bottom"><span>{{ $option->name }}</span></span>
                                    <small class="ops-room-status">{{ $status === 'reserved' ? 'Booked soon' : ucfirst($status) }}</small>
                                </span>
                            </label>
                        @empty
                            <p>No active rooms to select.</p>
                        @endforelse
                    </div>
                </fieldset>
                <div class="work-order-middle">
                <section class="work-order-section" aria-labelledby="work-details-heading">
                    <h3 id="work-details-heading" class="work-order-eyebrow">02 · Details</h3>
                    <div class="work-order-callout" data-cleaning-details hidden>
                        <span aria-hidden="true">ⓘ</span><p data-kind-help></p>
                    </div>
                    <div class="work-order-fields">
                        <div data-repair-fields hidden class="work-order-full">
                            <label class="field"><span>Problem or damaged facility <b>*</b></span>
                                <textarea class="textarea" name="problem" maxlength="500" rows="3" aria-describedby="work-error-problem" disabled>{{ old('problem', request('notes')) }}</textarea>
                            </label>
                            @include('admin.partials.work-order-error', ['field' => 'problem'])
                        </div>
                        <label class="field work-order-full" data-asset-field hidden><span>Item or location <small>(optional)</small></span>
                            <input class="input" name="asset_reference" maxlength="120" value="{{ old('asset_reference') }}" placeholder="e.g. Bathroom shower drain" list="carol-room-repair-items" aria-describedby="work-asset-help work-error-asset_reference" disabled>
                            <small id="work-asset-help">Use the same name on future repairs for this item.</small>
                            @include('admin.partials.work-order-error', ['field' => 'asset_reference'])
                        </label>
                        <datalist id="carol-room-repair-items"></datalist>
                        <button type="button" class="btn btn-secondary ops-carol-review-trigger" data-carol-review-open aria-haspopup="dialog" hidden>Review CAROL suggestion</button>
                        <fieldset class="ops-repair-priority work-order-full" data-repair-priority hidden>
                            <legend>Repair priority <b>*</b></legend>
                            <div class="choice-group work-order-options" role="radiogroup" aria-label="Repair priority" aria-describedby="work-error-priority">
                                @foreach(['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $value => $label)
                                    <label data-priority="{{ $value }}"><input type="radio" name="priority" value="{{ $value }}" @checked(old('priority') === $value) disabled>{{ $label }}</label>
                                @endforeach
                            </div>
                            @include('admin.partials.work-order-error', ['field' => 'priority'])
                        </fieldset>
                        <label class="field work-order-full" data-kind-notes><span data-kind-notes-label>Work notes</span>
                            <textarea class="textarea" name="notes" maxlength="500" rows="3" aria-describedby="work-error-notes">{{ old('notes', request('notes')) }}</textarea>
                            <small class="ops-carol-note-status" data-carol-note-status aria-live="polite" hidden></small>
                            @include('admin.partials.work-order-error', ['field' => 'notes'])
                        </label>
                    </div>
                    @if(isset($cleaningSetupItems) && \App\Support\AdminPermissions::allows(auth()->user(), 'inventory'))
                        @include('admin.partials.cleaning-work-materials')
                    @endif
                </section>
                <section class="work-order-section work-order-schedule" aria-labelledby="work-schedule-heading">
                    <h3 id="work-schedule-heading" class="work-order-eyebrow">03 · Schedule</h3>
                    <div data-block-schedule>
                        <fieldset data-kind-duration-unit class="work-order-duration-unit">
                            <legend>Duration unit</legend>
                            <div class="choice-group work-order-options" role="radiogroup" aria-label="Duration unit">
                                @foreach(['hours' => 'Hours', 'days' => 'Days'] as $value => $label)
                                    <label><input type="radio" name="duration_unit" value="{{ $value }}" @checked(old('duration_unit', 'hours') === $value) required>{{ $label }}</label>
                                @endforeach
                            </div>
                        </fieldset>
                        <div class="work-order-schedule-fields">
                        <div class="ops-start-field">
                            <label class="field"><span data-start-caption>Start date and time (Manila)</span><input class="input" aria-describedby="work-error-starts_at" type="{{ old('duration_unit') === 'days' ? 'date' : 'datetime-local' }}" name="starts_at" value="{{ old('starts_at') }}" required></label>
                            <div class="report-date-field" data-booking-date-calendar data-ops-calendar data-calendar-label="Choose work start date" data-min-date="{{ \App\Support\PropertyTime::today() }}" hidden>
                                <label class="field" data-cleaning-fixed-date hidden>Start date<input class="input" type="text" readonly disabled></label>
                                <input type="hidden" name="arrival" value="{{ substr((string) old('starts_at'), 0, 10) }}" disabled>
                                <div class="field work-order-date" data-flex-date><span id="work-start-date-label">Start date</span><button type="button" class="report-date-trigger select" aria-labelledby="work-start-date-label work-start-date-value" data-date-trigger="arrival" aria-haspopup="dialog" aria-expanded="false" aria-controls="ops-start-calendar" hidden><span id="work-start-date-value" data-date-value>Choose date</span></button>
                                <div id="ops-start-calendar" class="report-date-calendar" data-date-calendar="arrival" role="dialog" aria-label="Choose work start date" hidden></div></div>
                                <label data-ops-time-label>Exact time (Manila, 24-hour)<input type="time" data-ops-time value="{{ substr((string) old('starts_at'), 11, 5) }}"></label>
                            </div>
                        </div>
                        <div class="field ops-duration-field" data-kind-duration>
                            <label id="work-duration-label" for="ops-hour-duration" data-duration-label>Duration</label>
                            <select id="ops-hour-duration" class="select ops-duration-select" name="duration" aria-describedby="work-error-duration" data-hour-duration @disabled(old('duration_unit') === 'days') @if(old('duration_unit') === 'days') hidden @endif required>
                                @for($halfHours = 1; $halfHours <= 24; $halfHours++)
                                    @php
                                        $hours = $halfHours / 2;
                                    @endphp
                                    <option value="{{ $hours }}" @selected((string) old('duration', $requestedKind === 'cleaning' ? '0.5' : '1') === (string) $hours)>{{ $hours === 0.5 ? '30 minutes' : ($hours === 1 ? '1 hour' : $hours.' hours') }}</option>
                                @endfor
                            </select>
                            <input id="ops-day-duration" class="input" aria-describedby="work-error-duration" type="number" name="duration" data-day-duration min="1" max="30" step="1" value="{{ old('duration_unit') === 'days' ? old('duration', 1) : 1 }}" @disabled(old('duration_unit') !== 'days') @if(old('duration_unit') !== 'days') hidden @endif required>
                        </div>
                    </div>
                        @include('admin.partials.work-order-error', ['field' => 'starts_at'])
                        @include('admin.partials.work-order-error', ['field' => 'duration'])
                        <output data-block-end aria-live="polite"></output>
                    </div>
                </section>
                </div>
                <section class="work-order-review" aria-labelledby="work-review-heading">
                    <div>
                        <h3 id="work-review-heading" class="work-order-eyebrow">04 · Review</h3>
                        <p data-work-summary aria-live="polite">— · — · — · —</p>
                        <p class="work-order-error" data-work-errors role="alert" hidden></p>
                    </div>
                    <div class="work-order-actions">
                        <button type="reset" class="btn btn-ghost">Clear</button>
                        <button type="submit" class="btn btn-primary" data-kind-submit disabled>Schedule {{ $workKind }}</button>
                    </div>
                </section>
                </div>
                </div>
            </form>
            <dialog class="ops-carol-repair-dialog" data-carol-repair-dialog data-carol-buying-url="{{ route('admin.room-operations.repair-buying-options') }}" aria-labelledby="carol-repair-review-title">
                <header class="ops-carol-review-head">
                    <div><p class="ops-carol-review-kicker">✦ CAROL · Repair Review</p><h2 id="carol-repair-review-title" data-carol-review-heading>Review repair options</h2><p class="ops-carol-review-guidance" data-carol-review-context></p></div>
                    <button type="button" class="ops-carol-review-close" data-carol-review-close aria-label="Close CAROL repair review">×</button>
                </header>
                <p class="ops-carol-review-status" data-carol-load-status role="status"></p>
                <p class="ops-carol-review-evidence" data-carol-evidence hidden></p>
                <x-admin.tabs class="ops-carol-review-tabs" aria-label="Repair review sections">
                    <button type="button" aria-pressed="true" aria-controls="carol-repair-compare" data-carol-tab="compare">Compare fixes</button>
                    <button type="button" aria-pressed="false" aria-controls="carol-repair-suppliers" data-carol-tab="suppliers">Where to buy</button>
                    <button type="button" aria-pressed="false" aria-controls="carol-repair-history" data-carol-tab="history">History</button>
                </x-admin.tabs>
                <section class="ops-carol-review-panel admin-folder-panel" id="carol-repair-compare" data-carol-panel="compare" aria-label="Compare fixes">
                    <div class="ops-carol-review-reason"><strong>Why CAROL suggests this</strong><p data-carol-review-message></p><p data-carol-review-reason hidden></p></div>
                    <div class="ops-carol-review-options">
                        <article><h3>Another repair</h3><strong data-carol-repeat-cost>Quote needed</strong><small data-carol-repeat-basis></small><small data-carol-repeat-downtime></small></article>
                        <article><h3 data-carol-alternative-title>Durable repair</h3><strong data-carol-alternative-cost>Quote needed</strong><small data-carol-alternative-basis></small><small data-carol-alternative-downtime></small></article>
                    </div>
                    <details class="ops-carol-quote" data-carol-quote>
                        <summary>Enter quotes and downtime</summary>
                        <div class="ops-carol-quote-fields">
                            <label>Another repair quote (₱)<input type="number" min="0" max="99999999" step=".01" data-carol-field="repeatQuote"></label>
                            <label>Another repair downtime<input maxlength="28" placeholder="e.g. 2 hours" data-carol-field="repeatDowntime"></label>
                            <label>Alternative<select data-carol-field="alternative"><option>Durable repair</option><option>Replacement</option></select></label>
                            <label>Alternative downtime<input maxlength="28" placeholder="e.g. 1 day" data-carol-field="alternativeDowntime"></label>
                            <label>Quote format<select data-carol-field="quoteMode"><option value="total">All-in quote</option><option value="itemized">Itemized quote</option></select></label>
                            <label data-carol-quote-total>Alternative quote (₱)<input type="number" min="0" max="99999999" step=".01" data-carol-field="alternativeQuote"></label>
                            <div class="ops-carol-quote-items" data-carol-quote-items hidden>
                                <p class="ops-carol-review-guidance">Enter zero for costs that do not apply.</p>
                                @foreach(['parts' => 'Parts or new unit', 'labor' => 'Labor and installation', 'delivery' => 'Delivery', 'restoration' => 'Tile or finish restoration'] as $key => $label)
                                    <label>{{ $label }} (₱)<input type="number" min="0" max="99999999" step=".01" data-carol-field="{{ $key }}"></label>
                                @endforeach
                            </div>
                            <label>Alternative quote source<input maxlength="55" placeholder="Supplier or contractor" data-carol-field="source"></label>
                            <label>Price checked<input type="date" max="{{ \App\Support\PropertyTime::today() }}" data-carol-field="checked"></label>
                            <label>Stock status<select data-carol-field="stock"><option>Stock unverified</option><option>In stock</option><option>Out of stock</option><option>Special order</option></select></label>
                        </div>
                    </details>
                </section>
                <section class="ops-carol-review-panel admin-folder-panel" id="carol-repair-suppliers" data-carol-panel="suppliers" aria-label="Where to buy" hidden>
                    <form class="ops-carol-buying-form" data-carol-buying-form>
                        <label for="carol-buying-query">Model or size and part</label>
                        <div>
                            <input id="carol-buying-query" name="query" type="search" minlength="4" maxlength="80" placeholder="e.g. 1/2 PPR elbow" autocomplete="off" required>
                            <button type="submit" class="primary">Find prices</button>
                        </div>
                    </form>
                    <p data-carol-buying-status role="status"></p>
                    <div class="ops-carol-buying-group" data-carol-local-offers hidden>
                        <h3>Stores reporting stock</h3>
                        <ul class="ops-carol-review-list" data-carol-local-list></ul>
                    </div>
                    <div class="ops-carol-buying-group" data-carol-online-offers hidden>
                        <h3>Available to order online</h3>
                        <ul class="ops-carol-review-list" data-carol-online-list></ul>
                        <p class="ops-carol-review-guidance">Delivery and installation charges may apply.</p>
                    </div>
                    <details class="ops-carol-quote" data-carol-materials-details>
                        <summary data-carol-material-title>Materials to check</summary>
                        <p data-carol-materials></p>
                    </details>
                    <details class="ops-carol-quote" data-carol-additional-suppliers hidden>
                        <summary>Other supplier contacts</summary>
                        <ul class="ops-carol-review-list" data-carol-suppliers></ul>
                    </details>
                </section>
                <section class="ops-carol-review-panel admin-folder-panel" id="carol-repair-history" data-carol-panel="history" aria-label="Repair history" hidden>
                    <p data-carol-history-basis></p>
                    <ul class="ops-carol-review-list" data-carol-history></ul>
                </section>
                <p class="ops-carol-review-error" data-carol-note-error role="status" aria-live="polite" hidden></p>
                <footer class="ops-carol-review-actions">
                    <button type="button" data-carol-add-note>Add note to work order</button>
                    <button type="button" class="primary" data-carol-continue>Continue with repair</button>
                </footer>
            </dialog>
        </section>
        @if($returnableSupplies->total() > 0)
            <section class="panel ops-panel ops-supply-returns" id="checkout-supply-returns"><h2>Checkout supply returns</h2><p>Only return unopened supplies that have been brought back to the stockroom.</p>
                <div class="ops-list">
                    @foreach($returnableSupplies as $supply)
                        <article class="ops-row">
                            <strong>{{ $supply->name }} · {{ $supply->room_name }}</strong>
                            <p>{{ $supply->reference }} · {{ $supply->deducted - $supply->returned }} eligible to return</p>
                            <details><summary>Return unopened supplies</summary>
                                <form class="ops-form" method="POST" action="{{ route('admin.room-operations.supplies.return', [$supply->booking_id, $supply->inventory_item_id]) }}">@csrf
                                    <label>Quantity returned<input type="number" name="amount" min="1" max="{{ $supply->deducted - $supply->returned }}" required></label>
                                    <button type="submit">Confirm return</button>
                                </form>
                            </details>
                        </article>
                    @endforeach
                </div>
                @include('admin.partials.inventory-pagination', ['pages' => $returnableSupplies])
            </section>
        @endif
    @else
        <x-admin.tabs class="report-tabs report-type-tabs" aria-label="Report sections"><a href="{{ route('admin.reports') }}">Payments, bookings &amp; guests</a><a class="active" aria-current="page" href="{{ route('admin.reports.equipment') }}">Equipment &amp; operations</a></x-admin.tabs>
        <section class="equipment-report-toolbar admin-folder-panel" aria-label="Equipment report filters">
            <form method="GET" action="{{ route('admin.reports.equipment') }}" class="equipment-report-period">
                <fieldset class="equipment-period-options">
                    <legend>Report period</legend>
                    @foreach(['today' => 'Today', 'weekly' => 'This week', 'monthly' => 'This month', 'yearly' => 'This year', 'previous-day' => 'Previous day', 'previous-week' => 'Previous week', 'previous-month' => 'Previous month', 'previous-year' => 'Previous year'] as $value => $label)
                        <button type="submit" name="period" value="{{ $value }}" @if($period === $value) aria-current="true" @endif>{{ $label }}</button>
                    @endforeach
                </fieldset>
                <span>{{ $periodLabel }}</span>
            </form>
            <a class="report-export" href="{{ route('admin.reports.equipment', ['period' => $period, 'export' => 'csv']) }}">Export CSV <span aria-hidden="true">↓</span></a>
        </section>
        <section class="equipment-report-kpis" aria-label="Equipment and operations summary">
            <button type="button" class="equipment-report-kpi-button" data-equipment-detail-open="low-stock" data-equipment-detail-title="Low-stock items" aria-haspopup="dialog" aria-controls="equipment-operations-details"><small>Low-stock items</small><strong>{{ $lowStockItems }}</strong><em>At or below the restock threshold</em><span class="equipment-report-kpi-cue">View details →</span></button>
            <button type="button" class="equipment-report-kpi-button" data-equipment-detail-open="repairs" data-equipment-detail-title="Open repairs" aria-haspopup="dialog" aria-controls="equipment-operations-details"><small>Open repairs</small><strong>{{ $openRepairs }}</strong><em>Repair work orders not yet complete</em><span class="equipment-report-kpi-cue">View details →</span></button>
            <button type="button" class="equipment-report-kpi-button" data-equipment-detail-open="cleaning" data-equipment-detail-title="Cleaning tasks" aria-haspopup="dialog" aria-controls="equipment-operations-details"><small>Cleaning tasks</small><strong>{{ $cleaningTasks }}</strong><em>Work orders created in the selected period</em><span class="equipment-report-kpi-cue">View details →</span></button>
            <button type="button" class="equipment-report-kpi-button" data-equipment-detail-open="issues" data-equipment-detail-title="Room item issues" aria-haspopup="dialog" aria-controls="equipment-operations-details"><small>Room item issues</small><strong>{{ $roomItemIssues }}</strong><em>Missing or broken items reported</em><span class="equipment-report-kpi-cue">View details →</span></button>
            <button type="button" class="equipment-report-kpi-button" data-equipment-detail-open="inventory-expenses" data-equipment-detail-title="Inventory expenses" aria-haspopup="dialog" aria-controls="equipment-operations-details"><small>Inventory expenses</small><strong class="equipment-report-kpi-money">₱{{ number_format($inventoryExpenses, 2) }}</strong><em>Business-funded restocks in this period</em><span class="equipment-report-kpi-cue">View details →</span></button>
            <button type="button" class="equipment-report-kpi-button" data-equipment-detail-open="repair-expenses" data-equipment-detail-title="Repair &amp; maintenance expenses" aria-haspopup="dialog" aria-controls="equipment-operations-details"><small>Repair &amp; maintenance expenses</small><strong class="equipment-report-kpi-money">₱{{ number_format($repairExpenses->sum('repair_cost'), 2) }}</strong><em>Costs recorded on completion</em><span class="equipment-report-kpi-cue">View details →</span></button>
        </section>
        <dialog class="dashboard-detail-dialog equipment-detail-dialog" id="equipment-operations-details" aria-labelledby="equipment-operations-details-title" data-equipment-detail-dialog>
            <div class="dashboard-detail-shell">
                <header class="dashboard-detail-header">
                    <div><p class="admin-kicker">EQUIPMENT &amp; OPERATIONS</p><h2 id="equipment-operations-details-title" data-equipment-detail-heading>Details</h2><p>Records included in this report summary.</p></div>
                    <button class="dashboard-detail-close" type="button" data-equipment-detail-close aria-label="Close details">×</button>
                </header>
                <div class="dashboard-detail-body">
                    @foreach($operationKinds as $kind => $label)
                        <div data-equipment-detail-panel="operation-{{ $kind }}" hidden>
                            <div class="dashboard-detail-table-wrap"><table class="dashboard-detail-table"><thead><tr><th>Room</th><th>Work order</th><th>Status</th><th>Priority</th><th>Scheduled</th><th>Created</th></tr></thead><tbody>
                                @forelse($operationDetails->get($kind, collect()) as $order)
                                    @php
                                        $orderLabel = $kind === 'repair' ? ($order->problem ?: ($order->notes ?: 'Repair')) : ($order->notes ?: $label);
                                    @endphp
                                    <tr><td>{{ $order->room_name }}</td><td>{{ $orderLabel }}</td><td><span class="dashboard-detail-status {{ $order->status === 'complete' ? 'is-complete' : ($order->status === 'in_progress' ? 'is-in-progress' : '') }}">{{ $order->archived_at ? 'Archived' : ucfirst(str_replace('_', ' ', $order->status)) }}</span></td><td>{{ $order->priority ? ucfirst($order->priority) : '—' }}</td><td>@if($order->starts_at && $order->ends_at){{ \Carbon\Carbon::parse($order->starts_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, g:i A') }}–{{ \Carbon\Carbon::parse($order->ends_at, 'UTC')->setTimezone('Asia/Manila')->format('g:i A') }}@elseif($order->starts_at){{ \Carbon\Carbon::parse($order->starts_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}@else Not scheduled @endif</td><td>{{ \Carbon\Carbon::parse($order->created_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</td></tr>
                                @empty<tr><td colspan="6">No {{ strtolower($label) }} work orders were created in this period.</td></tr>@endforelse
                            </tbody></table></div>
                        </div>
                    @endforeach
                    <div data-equipment-detail-panel="inventory-items" hidden>
                        <div class="dashboard-detail-table-wrap"><table class="dashboard-detail-table"><thead><tr><th>Item</th><th>Category</th><th>In stock</th><th>Restock at</th></tr></thead><tbody>
                            @forelse($inventoryItemDetails as $item)
                                <tr><td>{{ $item->name }}</td><td>{{ ucfirst($item->category) }}</td><td>{{ number_format($item->stock) }}</td><td>{{ number_format($item->minimum) }}</td></tr>
                            @empty<tr><td colspan="4">No inventory items have been added.</td></tr>@endforelse
                        </tbody></table></div>
                    </div>
                    <div data-equipment-detail-panel="inventory-expenses" hidden>
                        <div class="equipment-expense-period-total"><span>Business-funded purchases in {{ $periodLabel }}</span><strong>₱{{ number_format($inventoryExpenses, 2) }}</strong></div>
                        <p class="equipment-expense-note">Only inventory restocks marked as paid from Business Funds are counted. Purchases without a recorded cost appear as “Not recorded” and are excluded from the total.</p>
                        <div class="dashboard-detail-table-wrap"><table class="dashboard-detail-table"><thead><tr><th>Purchase date</th><th>Item</th><th>Quantity</th><th>Unit price</th><th>Supplier / receipt</th><th>Total cost</th><th>Handled by</th></tr></thead><tbody>
                            @forelse($inventoryExpenseDetails as $movement)
                                @php
                                    $movementTotal = $movement->total_cost ?? ($movement->unit_price !== null ? (float) $movement->unit_price * (int) $movement->stock_delta : null);
                                @endphp
                                <tr><td>{{ $movement->movement_date ? \Carbon\Carbon::parse($movement->movement_date, 'Asia/Manila')->format('M j, Y') : \Carbon\Carbon::parse($movement->created_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, Y') }}</td><td>{{ $movement->item_name }}<small>{{ ucfirst($movement->category) }}</small></td><td>{{ number_format($movement->stock_delta) }}</td><td>{{ $movement->unit_price !== null ? '₱'.number_format((float) $movement->unit_price, 2) : 'Not recorded' }}</td><td>{{ $movement->supplier ?: 'Supplier not recorded' }}<small>Receipt: {{ $movement->receipt_number ?: 'Not recorded' }}</small></td><td>{{ $movementTotal !== null ? '₱'.number_format((float) $movementTotal, 2) : 'Not recorded' }}</td><td>{{ $movement->handler ?: '—' }}</td></tr>
                            @empty<tr><td colspan="7">No Business Funds inventory purchases were recorded in this period.</td></tr>@endforelse
                        </tbody></table></div>
                    </div>
                    <div data-equipment-detail-panel="repair-expenses" hidden>
                        <div class="equipment-expense-period-total"><span>Costs recorded on completion · {{ $periodLabel }}</span><strong>₱{{ number_format($repairExpenses->sum('repair_cost'), 2) }}</strong></div>
                        <div class="dashboard-detail-table-wrap"><table class="dashboard-detail-table"><thead><tr><th>Completed</th><th>Room</th><th>Work type</th><th>Description</th><th>Cost</th></tr></thead><tbody>
                            @forelse($repairExpenses as $repair)
                                <tr><td>{{ \Carbon\Carbon::parse($repair->completed_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</td><td>{{ $repair->room_name }}</td><td>{{ ucfirst($repair->kind) }}</td><td>{{ $repair->problem ?: ($repair->notes ?: '—') }}</td><td>₱{{ number_format($repair->repair_cost, 2) }}</td></tr>
                            @empty<tr><td colspan="5">No repair or maintenance costs recorded in this period.</td></tr>@endforelse
                        </tbody></table></div>
                    </div>
                    <div data-equipment-detail-panel="inventory-assigned" hidden>
                        <div class="dashboard-detail-table-wrap"><table class="dashboard-detail-table"><thead><tr><th>Room</th><th>Item</th><th>Assigned</th><th>Present</th><th>Missing</th><th>Broken</th></tr></thead><tbody>
                            @forelse($assignedItemDetails as $assignedItem)
                                <tr><td>{{ $assignedItem->room_name }}</td><td>{{ $assignedItem->item_name }}<small>{{ ucfirst($assignedItem->category) }}</small></td><td>{{ number_format($assignedItem->quantity) }}</td><td>{{ is_null($assignedItem->observed) ? 'Not checked' : number_format(min($assignedItem->observed, $assignedItem->quantity)) }}</td><td>{{ is_null($assignedItem->observed) ? '—' : number_format(max(0, $assignedItem->quantity - $assignedItem->observed)) }}</td><td>{{ number_format($assignedItem->broken ?? 0) }}</td></tr>
                            @empty<tr><td colspan="6">No inventory items are assigned to rooms.</td></tr>@endforelse
                        </tbody></table></div>
                    </div>
                    <div data-equipment-detail-panel="low-stock" hidden>
                        <div class="dashboard-detail-table-wrap"><table class="dashboard-detail-table"><thead><tr><th>Item</th><th>Category</th><th>In stock</th><th>Restock at</th><th>Short by</th></tr></thead><tbody>
                            @forelse($lowStockDetails as $item)
                                <tr><td>{{ $item->name }}</td><td>{{ ucfirst($item->category) }}</td><td>{{ number_format($item->stock) }}</td><td>{{ number_format($item->minimum) }}</td><td>{{ number_format(max(0, $item->minimum - $item->stock)) }}</td></tr>
                            @empty<tr><td colspan="5">No items are at or below the restock threshold.</td></tr>@endforelse
                        </tbody></table></div>
                    </div>
                    <div data-equipment-detail-panel="repairs" hidden>
                        <div class="dashboard-detail-table-wrap"><table class="dashboard-detail-table"><thead><tr><th>Room</th><th>Problem</th><th>Status</th><th>Priority</th><th>Scheduled</th></tr></thead><tbody>
                            @forelse($openRepairDetails as $repair)
                                <tr><td>{{ $repair->room_name }}</td><td>{{ $repair->problem ?: ($repair->notes ?: '—') }}</td><td><span class="dashboard-detail-status {{ $repair->status === 'complete' ? 'is-complete' : ($repair->status === 'in_progress' ? 'is-in-progress' : '') }}">{{ ucfirst(str_replace('_', ' ', $repair->status)) }}</span></td><td>{{ $repair->priority ? ucfirst($repair->priority) : '—' }}</td><td>@if($repair->starts_at && $repair->ends_at){{ \Carbon\Carbon::parse($repair->starts_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, g:i A') }}–{{ \Carbon\Carbon::parse($repair->ends_at, 'UTC')->setTimezone('Asia/Manila')->format('g:i A') }}@elseif($repair->starts_at){{ \Carbon\Carbon::parse($repair->starts_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}@else Not scheduled @endif</td></tr>
                            @empty<tr><td colspan="5">There are no open repair work orders.</td></tr>@endforelse
                        </tbody></table></div>
                    </div>
                    <div data-equipment-detail-panel="cleaning" hidden>
                        <div class="dashboard-detail-table-wrap"><table class="dashboard-detail-table"><thead><tr><th>Room</th><th>Task / notes</th><th>Status</th><th>Scheduled</th><th>Created</th></tr></thead><tbody>
                            @forelse($cleaningTaskDetails as $task)
                                <tr><td>{{ $task->room_name }}</td><td>{{ $task->notes ?: 'Cleaning' }}</td><td><span class="dashboard-detail-status {{ $task->status === 'complete' ? 'is-complete' : ($task->status === 'in_progress' ? 'is-in-progress' : '') }}">{{ $task->archived_at ? 'Archived' : ucfirst(str_replace('_', ' ', $task->status)) }}</span></td><td>@if($task->starts_at && $task->ends_at){{ \Carbon\Carbon::parse($task->starts_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, g:i A') }}–{{ \Carbon\Carbon::parse($task->ends_at, 'UTC')->setTimezone('Asia/Manila')->format('g:i A') }}@elseif($task->starts_at){{ \Carbon\Carbon::parse($task->starts_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}@else Not scheduled @endif</td><td>{{ \Carbon\Carbon::parse($task->created_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</td></tr>
                            @empty<tr><td colspan="5">No cleaning work orders were created in this period.</td></tr>@endforelse
                        </tbody></table></div>
                    </div>
                    <div data-equipment-detail-panel="issues" hidden>
                        <div class="dashboard-detail-table-wrap"><table class="dashboard-detail-table"><thead><tr><th>Room</th><th>Item</th><th>Assigned</th><th>Present</th><th>Missing</th><th>Broken</th><th>Last inspected</th></tr></thead><tbody>
                            @forelse($roomItemIssueDetails as $issue)
                                <tr><td>{{ $issue->room_name }}</td><td>{{ $issue->item_name }}<small>{{ ucfirst($issue->category) }}@if($issue->notes) · {{ $issue->notes }}@endif</small></td><td>{{ number_format($issue->quantity) }}</td><td>{{ is_null($issue->observed) ? 'Not checked' : number_format(min($issue->observed, $issue->quantity)) }}</td><td>{{ is_null($issue->observed) ? '—' : number_format(max(0, $issue->quantity - $issue->observed)) }}</td><td>{{ number_format($issue->broken ?? 0) }}</td><td>{{ $issue->inspected_at ? \Carbon\Carbon::parse($issue->inspected_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, Y g:i A') : '—' }}</td></tr>
                            @empty<tr><td colspan="7">No missing or broken room items have been reported.</td></tr>@endforelse
                        </tbody></table></div>
                    </div>
                </div>
            </div>
        </dialog>
        <section class="equipment-report-summary-grid">
            <article class="panel equipment-report-summary">
                <div class="panel-heading"><div><p class="admin-kicker">WORK ORDERS · SELECTED PERIOD</p><h2>Operations Summary</h2></div></div>
                <div class="report-table-wrap"><table class="report-table"><thead><tr><th>Operation</th><th>Completed</th><th>Pending</th></tr></thead><tbody>
                    @foreach($operationKinds as $kind => $label)
                        @php
                            $summary = $operationsSummary->get($kind);
                        @endphp
                        <tr data-equipment-operation-row><th scope="row"><button type="button" class="equipment-operation-trigger" data-equipment-detail-open="operation-{{ $kind }}" data-equipment-detail-title="{{ $label }} work orders" aria-haspopup="dialog" aria-controls="equipment-operations-details"><span>{{ $label }}</span><small>View details →</small></button></th><td><span class="equipment-summary-count">{{ (int) ($summary->completed ?? 0) }}</span></td><td><span class="equipment-summary-count">{{ (int) ($summary->pending ?? 0) }}</span></td></tr>
                    @endforeach
                </tbody></table></div>
                <p class="equipment-report-note">Pending includes work orders still in progress.</p>
            </article>
            <article class="panel equipment-report-summary">
                <div class="panel-heading"><div><p class="admin-kicker">CURRENT STOCKROOM SNAPSHOT</p><h2>Inventory Summary</h2></div></div>
                <div class="equipment-inventory-grid">
                    <button type="button" class="equipment-inventory-tile" data-equipment-detail-open="inventory-items" data-equipment-detail-title="Inventory items" aria-haspopup="dialog" aria-controls="equipment-operations-details"><span>Total items</span><strong>{{ $totalInventoryItems }}</strong><small>View details →</small></button>
                    <button type="button" class="equipment-inventory-tile" data-equipment-detail-open="inventory-items" data-equipment-detail-title="Available stock by item" aria-haspopup="dialog" aria-controls="equipment-operations-details"><span>Available stock</span><strong>{{ number_format($availableStock) }}</strong><small>View details →</small></button>
                    <button type="button" class="equipment-inventory-tile" data-equipment-detail-open="inventory-assigned" data-equipment-detail-title="Items assigned to rooms" aria-haspopup="dialog" aria-controls="equipment-operations-details"><span>Assigned items</span><strong>{{ $assignedItems }}</strong><small>View details →</small></button>
                    <button type="button" class="equipment-inventory-tile" data-equipment-detail-open="low-stock" data-equipment-detail-title="Low-stock items" aria-haspopup="dialog" aria-controls="equipment-operations-details"><span>Low-stock items</span><strong>{{ $lowStockItems }}</strong><small>View details →</small></button>
                </div>
            </article>
        </section>
        <section class="panel equipment-report-activities" id="report-stock-movements">
            <div class="panel-heading"><div><p class="admin-kicker">INVENTORY · SELECTED PERIOD</p><h2>Stock movements</h2></div></div>
            <div class="report-table-wrap" @if($reportMovements->count() > 10) data-completed-work-scroll="10" @endif role="region" aria-label="Stock movements in the selected period" tabindex="0"><table class="report-table">
                <thead><tr><th>Date</th><th>Item</th><th>Action</th><th>Quantity</th><th>Unit price</th><th>Total cost</th><th>Funding source</th><th>Room</th><th>Handled by</th></tr></thead>
                <tbody>
                @forelse($reportMovements as $movement)
                    <tr>
                        <td>{{ $movement->movement_date ?? \Carbon\Carbon::parse($movement->created_at, 'UTC')->setTimezone('Asia/Manila')->toDateString() }}</td>
                        <td>{{ $movement->item_name }}</td>
                        <td>{{ $movement->reason }}</td>
                        <td>{{ $movement->stock_delta > 0 ? '+' : '' }}{{ $movement->stock_delta }}</td>
                        <td>{{ $movement->unit_price !== null ? '₱'.number_format((float) $movement->unit_price, 2) : '—' }}</td>
                        <td>{{ $movement->total_cost !== null ? '₱'.number_format((float) $movement->total_cost, 2) : '—' }}</td>
                        <td>{{ $movement->purchase_source ?: '—' }}</td>
                        <td>{{ $movement->room_name ?? '—' }}</td>
                        <td>{{ $movement->handler ?? 'System' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9">No stock movements in this period.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            @include('admin.partials.inventory-pagination', ['pages' => $reportMovements])
        </section>
        <section class="panel equipment-report-activities">
            <div class="panel-heading"><div><p class="admin-kicker">LATEST WORK ORDERS · SELECTED PERIOD</p><h2>Recent Operational Activities</h2></div></div>
            <div class="report-table-wrap" @if($recentActivities->count() > 10) data-completed-work-scroll="10" @endif role="region" aria-label="Recent operational activities" tabindex="0"><table class="report-table"><thead><tr><th>Date</th><th>Room / Item</th><th>Activity</th><th>Status</th></tr></thead><tbody>
                @forelse($recentActivities as $activity)
                    @php
                        $activityLabel = $activity->kind === 'repair' ? ($activity->problem ?: $activity->notes) : ($activity->notes ?: ucfirst(str_replace('_', ' ', $activity->kind)));
                    @endphp
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($activity->created_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</td>
                        <td>{{ $activity->room_name }}</td>
                        <td>{{ $activityLabel }}</td>
                        <td><span class="equipment-report-status is-{{ $activity->status }}">{{ $activity->archived_at ? 'Archived' : ($activity->status === 'complete' ? 'Completed' : ucfirst(str_replace('_', ' ', $activity->status))) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="no-bookings">No operational activities were recorded in this period.</td></tr>
                @endforelse
            </tbody></table></div>
        </section>
    @endif
    </div>
@endsection

@push('scripts')
@if($section === 'checklist')
<script>
document.addEventListener('change', (event) => {
    const input = event.target;
    if (input.closest('.ops-quantity-picker')) {
        const picker = input.closest('.ops-quantity-picker');
        picker.querySelector('[data-quantity-display]').textContent = input.value;
        picker.open = false;
        picker.querySelector('summary').focus();
        return;
    }
    if (!input.matches('.ops-detail-row .ops-inspection-choice input') || !input.checked) return;
    input.closest('.ops-detail-row').querySelectorAll('.ops-inspection-choice input').forEach(other => {
        if (other !== input) other.checked = false;
    });
});
document.querySelectorAll('.ops-checkup-form').forEach(form => {
    const dialog = form.querySelector('.ops-missing-quantity-dialog');
    if (!dialog) return;
    const complete = form.querySelector('button[value="complete"]');
    const rows = [...dialog.querySelectorAll('[data-missing-item]')];
    let confirmed = false;
    const reset = () => rows.forEach(row => {
        row.hidden = true;
        const field = row.querySelector('select');
        field.disabled = true;
        field.required = false;
    });
    form.addEventListener('submit', event => {
        if (event.submitter !== complete || confirmed) return;
        const missing = rows.filter(row => form.querySelector(
            'input[name="details[' + row.dataset.missingItem + '][status]"][value="missing"]:checked'
        ));
        if (!missing.length) return;
        event.preventDefault();
        reset();
        missing.forEach(row => {
            row.hidden = false;
            const field = row.querySelector('select');
            field.disabled = false;
            field.required = true;
        });
        if (!dialog.open) dialog.showModal();
    });
    dialog.querySelector('[data-missing-cancel]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', reset);
    dialog.querySelector('[data-missing-confirm]').addEventListener('click', () => {
        if (!form.reportValidity()) return;
        confirmed = true;
        form.requestSubmit(complete);
        confirmed = false;
    });
});
</script>
@endif
@if($section === 'operations')
<script src="{{ asset('js/room-work-countdown.js') }}?v={{ filemtime(public_path('js/room-work-countdown.js')) }}" defer></script>
<script type="module">
    import { mountReportDateCalendars } from "{{ asset('js/admin-report-calendar.mjs') }}?v={{ filemtime(public_path('js/admin-report-calendar.mjs')) }}";
    const calendar = document.querySelector('[data-ops-calendar]');
    mountReportDateCalendars(calendar);
    await import("{{ asset('js/room-operation-duration.js') }}?v={{ filemtime(public_path('js/room-operation-duration.js')) }}");
</script>
@endif
@if($section === 'equipment')
<script>
(() => {
    const dialog = document.querySelector('[data-equipment-detail-dialog]');
    if (!dialog) return;

    const heading = dialog.querySelector('[data-equipment-detail-heading]');
    const panels = [...dialog.querySelectorAll('[data-equipment-detail-panel]')];
    let lastTrigger = null;

    document.querySelectorAll('[data-equipment-detail-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const panelName = trigger.dataset.equipmentDetailOpen;
            const panel = panels.find((candidate) => candidate.dataset.equipmentDetailPanel === panelName);
            if (!panel) return;
            panels.forEach((candidate) => { candidate.hidden = candidate !== panel; });
            heading.textContent = trigger.dataset.equipmentDetailTitle || 'Details';
            lastTrigger = trigger;
            dialog.showModal();
        });
    });

    document.querySelectorAll('[data-equipment-operation-row], [data-equipment-inventory-row]').forEach((row) => {
        row.addEventListener('click', (event) => {
            if (event.target instanceof Element && event.target.closest('button')) return;
            row.querySelector('[data-equipment-detail-open]')?.click();
        });
    });

    dialog.querySelector('[data-equipment-detail-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => lastTrigger?.focus());
})();
</script>
@endif
@if($section === 'checklists')
<script src="{{ asset('js/room-checklist-picker.js') }}?v={{ filemtime(public_path('js/room-checklist-picker.js')) }}" defer></script>
@endif
@if($section === 'operations')
<script src="{{ asset('js/carol-repair-review.js') }}?v={{ filemtime(public_path('js/carol-repair-review.js')) }}" defer></script>
@endif
<script src="{{ asset('js/completed-work-scroll.js') }}?v={{ filemtime(public_path('js/completed-work-scroll.js')) }}" defer></script>
@endpush
