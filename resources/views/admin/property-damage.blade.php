<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Property Damage Report · Carolina Admin</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/property-damage.css') }}?v={{ filemtime(public_path('css/property-damage.css')) }}">
    <script src="{{ asset('js/property-damage.js') }}?v={{ filemtime(public_path('js/property-damage.js')) }}" defer></script>
</head>
<body>
<div class="admin-shell">
@include('admin.partials.sidebar')
<main class="admin-main damage-page">
    <header class="damage-header">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" aria-hidden="true"><path d="M8 5H5v16h14V5h-3M8 3h8v4H8zM8 11h8m-8 4h6"/></svg>
        <div><h1>Property Damage Report</h1><p>Record and manage damaged or destroyed property in the rooms.</p></div>
        <a class="damage-primary" href="#damage-room">＋ Report Damage</a>
    </header>
    @include('admin.partials.flash')
    @if($errors->any())
        <ul class="damage-errors" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    <div class="damage-layout">
        <section class="damage-panel" aria-labelledby="damage-form-title">
            <h2 id="damage-form-title">Report Property Damage</h2>
            <form class="damage-form" method="post" enctype="multipart/form-data" action="{{ route('admin.room-operations.damage.store') }}">
                @csrf
                <label><span class="damage-field-label">Room <span class="damage-required" aria-hidden="true">*</span></span>
                    <select id="damage-room" name="room_id" required>
                        <option value="">Select room</option>
                        @foreach($rooms as $room)<option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>{{ $room->name }}</option>@endforeach
                    </select>
                </label>
                <label><span class="damage-field-label">Date Reported <span class="damage-required" aria-hidden="true">*</span></span><input type="date" name="reported_on" value="{{ old('reported_on', $today) }}" max="{{ $today }}" required></label>
                <label class="damage-full"><span class="damage-field-label">Item <span class="damage-required" aria-hidden="true">*</span></span>
                    <input name="item" list="damage-items" value="{{ old('item') }}" maxlength="120" placeholder="Select or enter item" required>
                    <datalist id="damage-items"></datalist>
                </label>
                <fieldset class="damage-full">
                    <legend>Damage Type <span class="damage-required" aria-hidden="true">*</span></legend>
                    <div class="damage-options">
                        @foreach($types as $value => $label)
                            <label class="damage-radio">
                                <input type="radio" name="damage_type" value="{{ $value }}" @checked(old('damage_type') === $value) required>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <label class="damage-full"><span class="damage-field-label">Description <span class="damage-required" aria-hidden="true">*</span></span><textarea name="description" maxlength="2000" rows="3" required>{{ old('description') }}</textarea></label>
                <label><span class="damage-field-label">Action Required <span class="damage-required" aria-hidden="true">*</span></span>
                    <select name="action_required" required>
                        <option value="">Select action</option>
                        @foreach($actions as $value => $label)<option value="{{ $value }}" @selected(old('action_required') === $value)>{{ $label }}</option>@endforeach
                    </select>
                </label>
                <label><span class="damage-field-label">Estimated Cost (₱)</span><input name="estimated_cost" type="number" min="0" max="99999999.99" step=".01" value="{{ old('estimated_cost') }}" placeholder="0.00"></label>
                <div class="damage-full">
                    <span>Photo Evidence <small>(Optional)</small></span>
                    <div class="damage-photo-tools">
                        <div class="damage-photo-preview" hidden><img alt="Selected damage evidence"><button type="button" aria-label="Remove selected photo">×</button></div>
                        <label class="damage-upload">
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M12 16V4m-5 5 5-5 5 5M5 14v6h14v-6"/></svg>
                            <strong>Upload photo</strong>
                            <small>JPEG, PNG or WebP · up to 4 MB</small>
                        </label>
                    </div>
                </div>
                <div class="damage-form-actions damage-full"><button type="reset">Clear</button><button class="damage-primary" type="submit">Save Report</button></div>
            </form>
        </section>
        <section class="damage-panel" aria-labelledby="damage-list-title">
            <h2 id="damage-list-title">Damage Reports</h2>
            <div class="damage-toolbar">
                <nav aria-label="Report status filters">
                    @foreach(['' => 'All'] + $statuses as $value => $label)
                        <a @if(($status ?? '') === $value) aria-current="page" @endif href="{{ route('admin.room-operations.damage', array_filter(['status' => $value, 'q' => $search], fn ($value) => $value !== '')) }}">{{ $label }} ({{ $value === '' ? $counts->sum() : $counts->get($value, 0) }})</a>
                    @endforeach
                </nav>
                <form method="get" action="{{ route('admin.room-operations.damage') }}" role="search">
                    @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/></svg>
                    <input name="q" type="search" maxlength="120" value="{{ $search }}" aria-label="Search reports" placeholder="Search report…">
                </form>
            </div>
            <div class="damage-table-scroll" tabindex="0" role="region" aria-label="Damage reports table">
                <table class="damage-table">
                    <thead><tr><th scope="col">Date</th><th scope="col">Room</th><th scope="col">Item</th><th scope="col">Damage Type</th><th scope="col">Status</th><th scope="col">Estimated Cost</th><th scope="col"><span class="damage-sr">Actions</span></th></tr></thead>
                    <tbody>
                    @forelse($reports as $report)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($report->reported_on)->format('M j, Y') }}</td>
                            <td>{{ $report->room }}</td><td>{{ $report->item }}</td>
                            <td><span class="damage-badge is-{{ $report->damage_type }}">{{ $types[$report->damage_type] }}</span></td>
                            <td><span class="damage-badge is-{{ $report->status }}">{{ $statuses[$report->status] }}</span></td>
                            <td class="damage-cost">{{ $report->estimated_cost === null ? '—' : '₱'.number_format($report->estimated_cost, 2) }}</td>
                            <td><button type="button" class="damage-more" data-report-dialog="report-{{ $report->id }}" aria-haspopup="dialog" aria-label="View report for {{ $report->item }} in {{ $report->room }}">⋮</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="damage-empty">{{ $status || $search !== '' ? 'No matching reports.' : 'No damage reports yet.' }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($reports->hasPages())<nav class="damage-pagination" aria-label="Report pages">
                @if($reports->previousPageUrl())<a href="{{ $reports->previousPageUrl() }}">Previous</a>@endif
                <span>Page {{ $reports->currentPage() }} of {{ $reports->lastPage() }}</span>
                @if($reports->nextPageUrl())<a href="{{ $reports->nextPageUrl() }}">Next</a>@endif
            </nav>@endif
        </section>
    </div>
    @foreach($reports as $report)
        <dialog class="damage-dialog" id="report-{{ $report->id }}" aria-labelledby="report-title-{{ $report->id }}">
            <h2 id="report-title-{{ $report->id }}">{{ $report->item }} · {{ $report->room }}</h2>
            <p>{{ $report->description }}</p>
            <p><strong>Action Required</strong> {{ $actions[$report->action_required] }}</p>
            @php($condition = $report->inventory_condition)
            @if($condition)
                <p><strong>Inventory</strong> {{ ['damage' => 'Damaged', 'repair' => 'Under Repair', 'restore' => 'Available', 'dispose' => 'Disposed', 'replace' => 'Replacement Assigned'][$condition] }}</p>
            @endif
            @if($report->photo_type)<a href="{{ route('admin.room-operations.damage.photo', $report->id) }}">View photo evidence</a>@endif
            <form method="post" action="{{ route('admin.room-operations.damage.update', $report->id) }}">
                @csrf @method('PATCH')
                <label>Status<select name="status" required>
                    @foreach($statuses as $value => $label)<option value="{{ $value }}" @selected($report->status === $value)>{{ $label }}</option>@endforeach
                </select></label>
                <label>Actual cost (₱)<input name="actual_cost" type="number" min="0" max="99999999.99" step=".01" value="{{ $report->actual_cost }}" placeholder="0.00"></label>
                <small>For repaired or replaced items, enter only costs not already recorded in Inventory or a work order. Leave blank if unknown.</small>
                @if(\App\Support\AdminPermissions::allows(auth()->user(), 'inventory') && $condition !== 'replace')
                    <label>Inventory action<select name="inventory_action" aria-describedby="damage-inventory-help-{{ $report->id }}">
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
                <div class="damage-form-actions"><button type="button" data-close-report>Close</button><button class="damage-primary" type="submit">Save Status</button></div>
            </form>
        </dialog>
    @endforeach
    <script type="application/json" id="damage-room-items">@json($itemsByRoom)</script>
</main>
</div>
</body>
</html>
