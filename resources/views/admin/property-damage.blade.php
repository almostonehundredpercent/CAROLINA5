@extends('layouts.admin')

@section('pageTitle')
Property Damage Report
@endsection
@section('documentTitle')
Property Damage Report · Carolina Admin
@endsection
@section('mainAttributes')
 class="admin-main"
@endsection

@section('roomOperationsStyles')
    @import url("{{ asset('css/property-damage.css') }}?v={{ filemtime(public_path('css/property-damage.css')) }}") layer(pages);
@endsection

@push('styles')
    <script src="{{ asset('js/property-damage.js') }}?v={{ filemtime(public_path('js/property-damage.js')) }}" defer></script>
@endpush

@section('content')
    <x-admin.page-header title="Property Damage" accent="Report" subtitle="Record and manage damaged or destroyed property in the rooms.">
        <x-slot:actions><a class="btn btn-primary" href="#damage-source" data-damage-focus>＋ Report Damage</a></x-slot:actions>
    </x-admin.page-header>
    <div class="damage-page room-ops">
    @include('admin.partials.flash')
    @if($errors->any())
        <ul class="damage-errors" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    @php($pick = request()->string('pick')->toString())
    @php($site = $sites->get($pick))
    @if($pick && !$site)<p role="alert">Assignment changed or unavailable. Select the current source before reporting damage.</p>@endif
    <div class="damage-layout">
        <section class="damage-panel" aria-labelledby="damage-form-title">
            <h2 id="damage-form-title">Report Property Damage</h2>
            <form method="get" action="{{ route('admin.room-operations.damage') }}" class="damage-form">
                <label class="field damage-full">Inventory source
                    <select class="select" id="damage-source" name="pick">
                        <option value="">Other property (no stock change)</option>
                        @foreach($sites as $key=>$option)
                            <option value="{{ $key }}" @selected($key === $pick)>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </label>
                @foreach(['work','room'] as $field)
                    <input type="hidden" name="{{ $field }}" value="{{ request()->integer($field) }}">
                @endforeach
                <button class="btn btn-secondary damage-full">Use selected source</button>
            </form>
            @if(!$pick || $site)
            <form class="damage-form damage-entry" method="post" enctype="multipart/form-data" action="{{ route('admin.room-operations.damage.store') }}">
                @csrf
                @if($site)
                    <strong class="damage-full" id="damage-room" tabindex="-1">{{ $site['label'] }}</strong>
                    @foreach(Arr::except($site,['label','available','reusable']) as $key=>$value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
                    <label class="field">Quantity<input class="input" name="quantity" type="number" min="1" max="{{ $site['available'] }}" value="{{ old('description') ? old('quantity',1) : 1 }}" required></label>
                    <small class="damage-full">Major and destroyed units leave usable stock immediately.</small>
                @else
                <label class="field"><span class="damage-field-label">Room <span class="damage-required" aria-hidden="true">*</span></span>
                    <select class="select" id="damage-room" name="room_id" required>
                        <option value="">Select room</option>
                        @foreach($rooms as $room)<option value="{{ $room->id }}" @selected(old('room_id',request()->integer('room')) == $room->id)>{{ $room->name }}</option>@endforeach
                    </select>
                </label>
                @endif
                <label class="field"><span class="damage-field-label">Date Reported <span class="damage-required" aria-hidden="true">*</span></span><input class="input" type="date" name="reported_on" value="{{ old('reported_on', $today) }}" max="{{ $today }}" required></label>
                @unless($site)
                <label class="field damage-full"><span class="damage-field-label">Item <span class="damage-required" aria-hidden="true">*</span></span>
                    <input class="input" name="item" list="damage-items" value="{{ old('item') }}" maxlength="120" placeholder="Select or enter item" required>
                    <datalist id="damage-items"></datalist>
                </label>
                @endunless
                <fieldset class="choice-group damage-full">
                    <legend>Damage Type <span class="damage-required" aria-hidden="true">*</span></legend>
                    @foreach($types as $value => $label)
                        @continue($site && !$site['reusable'] && $value === 'minor')
                        <label class="damage-radio" data-damage-type="{{ $value }}">
                            <input type="radio" name="damage_type" value="{{ $value }}" @checked(old('damage_type') === $value) required>
                            <span><strong>{{ $label }}</strong><small>{{ ['minor' => 'Still usable', 'major' => 'Needs repair', 'destroyed' => 'Beyond repair'][$value] }}</small></span>
                        </label>
                    @endforeach
                </fieldset>
                <label class="field damage-full"><span class="damage-field-label">Description <span class="damage-required" aria-hidden="true">*</span></span><textarea class="textarea" name="description" maxlength="2000" rows="3" required>{{ old('description',request()->integer('work') ? 'Work #'.request()->integer('work').': ' : '') }}</textarea></label>
                <label class="field"><span class="damage-field-label">Action Required <span class="damage-required" aria-hidden="true">*</span></span>
                    <select class="select" name="action_required" required>
                        <option value="">Select action</option>
                        @foreach($actions as $value => $label)<option value="{{ $value }}" @selected(old('action_required') === $value)>{{ $label }}</option>@endforeach
                    </select>
                </label>
                @if($canManage)
                <label class="field"><span class="damage-field-label">Estimated Cost</span><span class="money-field"><span aria-hidden="true">₱</span><input class="input" name="estimated_cost" type="number" min="0" max="99999999.99" step=".01" value="{{ old('estimated_cost') }}" placeholder="0.00"></span></label>
                @endif
                <div class="damage-full">
                    <span>Photo Evidence <small>(Optional)</small></span>
                    <div class="damage-photo-tools">
                        <div class="damage-photo-preview" hidden><img alt="Selected damage evidence"><button class="btn btn-ghost btn-sm" type="button" aria-label="Remove selected photo">×</button></div>
                        <label class="damage-upload">
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M12 16V4m-5 5 5-5 5 5M5 14v6h14v-6"/></svg>
                            <span>Drop photo here or browse<small>JPEG, PNG or WebP · up to 4 MB</small></span>
                        </label>
                    </div>
                </div>
                <div class="damage-form-actions damage-full"><button class="btn btn-ghost" type="reset">Clear</button><button class="btn btn-primary" type="submit">Save report</button></div>
            </form>
            @endif
        </section>
        <section class="damage-panel" aria-labelledby="damage-list-title">
            <h2 id="damage-list-title">Damage Reports</h2>
            <div class="damage-toolbar">
                <x-admin.tabs aria-label="Report status filters">
                    @foreach(['' => 'All'] + $statuses as $value => $label)
                        <a @if(($status ?? '') === $value) aria-current="page" @endif href="{{ route('admin.room-operations.damage', array_filter(['status' => $value, 'q' => $search], fn ($value) => $value !== '')) }}">{{ $label }} <span class="admin-folder-count">{{ $value === '' ? $counts->sum() : $counts->get($value, 0) }}</span></a>
                    @endforeach
                </x-admin.tabs>
                <form method="get" action="{{ route('admin.room-operations.damage') }}" role="search">
                    @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/></svg>
                    <input class="input" name="q" type="search" maxlength="120" value="{{ $search }}" aria-label="Search reports" placeholder="Search report…">
                </form>
            </div>
            <div class="damage-table-scroll" tabindex="0" role="region" aria-label="Damage reports table">
                <table class="damage-table">
                    <thead><tr><th scope="col">Date</th><th scope="col">Room</th><th scope="col">Item</th><th scope="col">Damage Type</th><th scope="col">Status</th><th scope="col">{{ $canManage ? 'Estimated Cost' : 'Quantity' }}</th><th scope="col"><span class="damage-sr">Actions</span></th></tr></thead>
                    <tbody>
                    @forelse($reports as $report)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($report->reported_on)->format('M j, Y') }}</td>
                            <td>{{ $report->room ?? 'Stockroom' }}</td><td>{{ $report->item }} × {{ $report->quantity }} @if($report->workflow_version == 2)<small>{{ $report->isolated_quantity }} isolated · {{ $report->replacement_needed }} needed</small>@endif</td>
                            <td><span class="damage-badge is-{{ $report->damage_type }}">{{ $types[$report->damage_type] }}</span></td>
                            <td><span class="damage-badge is-{{ $report->status }}">{{ $statuses[$report->status] }}</span></td>
                            <td class="damage-cost">{{ !$canManage ? $report->quantity : ($report->estimated_cost === null ? '—' : '₱'.number_format($report->estimated_cost, 2)) }}</td>
                            <td><button type="button" class="btn btn-ghost btn-sm damage-more" data-report-dialog="report-{{ $report->id }}" aria-haspopup="dialog" aria-label="View report for {{ $report->item }} in {{ $report->room }}">⋮</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="damage-empty">{{ $status || $search !== '' ? 'No matching reports.' : 'No damage reports yet.' }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @include('admin.partials.inventory-pagination', ['pages' => $reports])
        </section>
    </div>
    @foreach($reports as $report)
        <dialog class="damage-dialog" id="report-{{ $report->id }}" aria-labelledby="report-title-{{ $report->id }}">
            <h2 id="report-title-{{ $report->id }}">{{ $report->item }} · {{ $report->room }}</h2>
            @if($errors->any() && Str::startsWith(old('decision_key',''),$report->id.'-'))
                <p role="alert" data-decision-error>{{ $errors->first() }}</p>
            @endif
            <p>{{ $report->description }}</p>
            <p><strong>Action Required</strong> {{ $actions[$report->action_required] }}</p>
            @php($condition = $report->inventory_condition)
            @if($condition)
                <p><strong>Inventory</strong> {{ ['damage' => 'Damaged', 'repair' => 'Under Repair', 'restore' => 'Available', 'dispose' => 'Disposed', 'replace' => 'Replacement Assigned'][$condition] }}</p>
            @endif
            @if($report->photo_type)<a href="{{ route('admin.room-operations.damage.photo', $report->id) }}">View photo evidence</a>@endif
            <p>{{ $report->reporter }} · {{ \Carbon\Carbon::parse($report->created_at,'UTC')->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</p>
            @if($report->workflow_version == 2)
                @include('admin.partials.damage-decisions')
            @elseif($canManage)
            <form method="post" action="{{ route('admin.room-operations.damage.update', $report->id) }}">
                @csrf @method('PATCH')
                <label>Status<select class="select" name="status" required>
                    @foreach(Arr::except($statuses,["released","disposed"]) as $value => $label)<option value="{{ $value }}" @selected($report->status === $value)>{{ $label }}</option>@endforeach
                </select></label>
                <label>Actual cost (₱)<input class="input" name="actual_cost" type="number" min="0" max="99999999.99" step=".01" value="{{ $report->actual_cost }}" placeholder="0.00"></label>
                <small>For repaired or replaced items, enter only costs not already recorded in Inventory or a work order. Leave blank if unknown.</small>
                @if(\App\Support\AdminPermissions::allows(auth()->user(), 'inventory') && $condition !== 'replace')
                    <label>Inventory action<select class="select" name="inventory_action" aria-describedby="damage-inventory-help-{{ $report->id }}">
                        <option value="">Keep inventory unchanged</option>
                        @if($report->damage_type === 'minor' && $condition === null)
                            <option value="damage">Mark one unit damaged, still usable</option>
                        @endif
                        @if($condition === 'repair')
                            <option value="restore">Restore one unit to usable stock</option>
                        @elseif($report->damage_type === 'major' && $condition !== 'dispose')
                            <option value="repair">Mark one unit under repair</option>
                        @elseif($report->damage_type === 'destroyed' && $condition !== 'dispose')
                            <option value="dispose">Dispose of one unit</option>
                        @endif
                        <option value="replace">Assign one replacement from the stockroom</option>
                    </select></label>
                    <small id="damage-inventory-help-{{ $report->id }}">Applies to one matching item in this room. For a newly purchased replacement, receive it into Inventory first.</small>
                @endif
                <div class="damage-form-actions"><button class="btn btn-ghost" type="button" data-close-report>Close</button><button class="btn btn-primary" type="submit">Save Status</button></div>
            </form>
            @endif
            @if(!$canManage || $report->workflow_version == 2)<button class="btn btn-ghost" type="button" data-close-report>Close</button>@endif
        </dialog>
    @endforeach
    <script type="application/json" id="damage-room-items">@json($itemsByRoom)</script>
    </div>
@endsection
