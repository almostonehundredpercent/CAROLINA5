<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    @php($title = match($section) { 'inventory' => 'Inventory', 'operations' => 'Cleaning, maintenance & repairs', 'equipment' => 'Equipment & operations', 'checklist' => $room->name.' checklist' })
    <title>{{ $title }} - Carolina Admin</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-inventory.css') }}?v={{ filemtime(public_path('css/admin-inventory.css')) }}">
    @if($section === 'operations')
        <link rel="stylesheet" href="{{ asset('css/admin-report-calendar.css') }}?v={{ filemtime(public_path('css/admin-report-calendar.css')) }}">
    @endif
</head>
<body><div class="admin-shell">@include('admin.partials.sidebar')
<main class="admin-main ops-page" data-section="{{ $section }}">
    <header class="admin-topbar"><div><p class="admin-kicker">{{ $section === 'equipment' ? 'REPORTS' : 'PROPERTY OPERATIONS' }}</p><h1>{{ $title }}</h1></div></header>
    @if(session('success'))<div class="admin-flash" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<section class="ops-validation-alert" role="alert"><strong>Checkup could not be completed</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    @if($section === 'inventory')
        <section class="panel ops-panel">
            <h2>Add stock item</h2><p>Stockroom counts exclude quantities assigned to rooms.</p>
            <form class="ops-form" method="POST" action="{{ route('admin.inventory.store') }}">@csrf
                <label>Item name<input name="name" required maxlength="120"></label>
                <label>Category<select name="category"><option value="amenities">Amenities</option><option value="equipment">Equipment</option><option value="furniture">Extra furniture</option><option value="cleaning">Cleaning supplies</option></select></label>
                <label>Starting stock<input type="number" name="stock" min="0" max="1000000" value="0" required></label>
                <label>Low-stock threshold<input type="number" name="minimum" min="0" max="1000000" value="0" required></label>
                <button type="submit">Add item</button>
            </form>
        </section>
        <section class="panel ops-panel"><h2>Stockroom</h2>
            <div class="stockroom-categories">
            @forelse(collect($items->items())->groupBy('category') as $category => $group)
            <section class="stockroom-group" aria-labelledby="stockroom-category-{{ $category }}">
            <h3 id="stockroom-category-{{ $category }}">{{ match ($category) { 'cleaning' => 'Cleaning supplies', 'furniture' => 'Extra furniture', default => ucfirst($category) } }}</h3>
            <div class="stockroom-grid">
            @foreach($group as $item)
                <article class="ops-row stockroom-card">
                    <header><h3>{{ $item->name }}</h3>@if($item->stock <= $item->minimum)<strong class="stockroom-low">Low stock</strong>@endif</header>
                    <dl class="stockroom-counts">
                        <div><dt>In stock</dt><dd>{{ $item->stock }}</dd></div>
                        <div><dt>Assigned</dt><dd>{{ $assigned[$item->id] ?? 0 }}</dd></div>
                        <div><dt>Threshold</dt><dd>{{ $item->minimum }}</dd></div>
                    </dl>
                    @if($reserved[$item->id] ?? 0)
                        <p>{{ $reserved[$item->id] }} reserved for bookings · {{ max(0, $item->stock - $reserved[$item->id]) }} unreserved @if($reserved[$item->id] > $item->stock) · <strong>{{ $reserved[$item->id] - $item->stock }} short</strong>@endif</p>
                    @endif
                    <details class="stockroom-manage"><summary>Manage stock</summary>
                    <div class="stockroom-actions">
                    @foreach(['receive' => 'Restock', 'assign' => 'Move to room', 'return' => 'Return from room', 'register' => 'Count items already in room', 'use' => 'Record other stock use'] as $action => $actionLabel)
                    <details name="stockroom-item-{{ $item->id }}"><summary>{{ $actionLabel }}</summary>
                        <form class="ops-form" method="POST" action="{{ route('admin.inventory.move', $item->id) }}">@csrf
                            <input type="hidden" name="action" value="{{ $action }}">
                            @if(in_array($action, ['assign', 'return', 'register'], true))
                                <label>Room<select name="room_id" required><option value="">Select room</option>@foreach($rooms as $option)<option value="{{ $option->id }}">{{ $option->name }}</option>@endforeach</select></label>
                            @endif
                            <label>Quantity<input type="number" name="amount" min="1" max="1000000" required></label>
                            <label>Note (optional)<input name="reason" maxlength="240"></label>
                            <button type="submit">Confirm</button>
                        </form>
                    </details>
                    @endforeach
                    </div></details>
                </article>
            @endforeach
            </div>
            </section>
            @empty<p>No stock items added yet.</p>@endforelse
            </div>
            @include('admin.partials.inventory-pagination', ['pages' => $items])
        </section>
        <section class="panel ops-panel"><h2>Recent stock movements</h2><div class="ops-list">
            @forelse($movements as $movement)
                <article class="ops-row"><strong>{{ $movement->name }}{{ $movement->room_name ? ' · '.$movement->room_name : '' }}</strong>
                    <p>Stockroom change: {{ $movement->stock_delta > 0 ? '+' : '' }}{{ $movement->stock_delta }} · {{ $movement->reason }}</p></article>
            @empty<p>No stock movements yet.</p>@endforelse
        </div></section>
    @elseif($section === 'checklist')
        <nav class="ops-nav"><a class="ops-link ops-back-operations" href="{{ route('admin.room-operations') }}"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="m10 6-6 6 6 6M4 12h16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>Back to room operations</a></nav>
        @if($checkup)
            <section class="panel ops-panel"><h2>Checkout checkup</h2>
                <p>Cleaning window ends {{ $checkup->due_at->format('M j, g:i A') }}.
                    @if($checkup->completed_at) <strong>Completed {{ $checkup->completed_at->setTimezone('Asia/Manila')->format('M j, g:i A') }}.</strong>
                    @elseif($checkup->due_at->lte(\App\Support\PropertyTime::now())) <strong>Overdue — checkup not completed.</strong>@endif
                </p>
                @if(!$checkup->completed_at)
                    <p>Record item counts below. Note anything that needs repair or replenishment, and confirm only work that was done.</p>
                    <form class="ops-form ops-checkup-form" method="POST" action="{{ route('admin.room-operations.checkups.update', $checkup) }}">@csrf @method('PATCH')
                        <div class="ops-detailed-checks">
                        @foreach(\App\Models\CheckoutRoomCheckup::CHECKS as $group => $checks)
                            <fieldset><legend>{{ $group }}</legend>
                            @foreach($checks as $key => $label)
                                <div class="ops-detailed-check"><strong>{{ $label }}</strong>
                                    <div class="ops-inspection-choices" role="group" aria-label="{{ $label }} status">
                                        @foreach(['checked' => 'Checked', 'attention' => 'Needs attention'] as $value => $caption)
                                            <label class="ops-inspection-choice" data-result="{{ $value }}"><input type="checkbox" name="details[{{ $key }}][status]" value="{{ $value }}" @checked(old("details.$key.status", $checkup->details[$key]['status'] ?? '') === $value)><span>{{ $caption }}</span></label>
                                        @endforeach
                                    </div>
                                    <details class="ops-item-notes" @if(old("details.$key.notes", $checkup->details[$key]['notes'] ?? '')) open @endif>
                                        <summary>Add notes (optional)</summary>
                                        <input name="details[{{ $key }}][notes]" aria-label="{{ $label }} notes" placeholder="Describe the issue or comment" maxlength="500" value="{{ old("details.$key.notes", $checkup->details[$key]['notes'] ?? '') }}">
                                    </details>
                                </div>
                            @endforeach
                            </fieldset>
                        @endforeach
                        </div>
                        @foreach(['findings' => 'Missing or broken items', 'resupply' => 'Supplies to replenish'] as $field => $caption)
                            <fieldset class="ops-issue-checklist" data-issue-type="{{ $field }}"><legend>{{ $caption }}</legend>
                                @php($choices = $field === 'findings' ? \App\Models\CheckoutRoomCheckup::CHECKS['Equipment and fixtures'] : \App\Models\CheckoutRoomCheckup::CHECKS['Supplies'])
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
        @endif
        <section class="panel ops-panel"><h2>Room inspection</h2><p>Count every item physically present, including broken items. Missing quantities are calculated from the assigned count.</p><div class="ops-list">
            @forelse($rows as $row)
                <article class="ops-row"><h3>{{ $row->name }}</h3>
                    <p>Expected: {{ $row->quantity }} · Present: {{ $row->observed ?? 'Not counted' }} @if($row->observed !== null) · Missing: {{ max(0, $row->quantity - $row->observed) }} · Broken: {{ $row->broken }} @endif</p>
                    @if($row->inspected_at)<p>Last checked {{ $row->inspected_at }}{{ $row->notes ? ' · '.$row->notes : '' }}</p>@endif
                    @if(\App\Support\AdminPermissions::allows(auth()->user(), 'room_operations'))
                        <form class="ops-form" method="POST" action="{{ route('admin.rooms.inspect', [$room, $row->inventory_item_id]) }}">@csrf @method('PATCH')
                            <label>Present<input type="number" name="observed" min="0" max="1000000" value="{{ $row->observed }}" required></label>
                            <label>Broken<input type="number" name="broken" min="0" value="{{ $row->broken ?? 0 }}" required></label>
                            <label>Notes<input name="notes" maxlength="500" value="{{ $row->notes }}"></label>
                            <button type="submit">Save check</button>
                        </form>
                    @endif
                </article>
            @empty<p>No items assigned yet. An admin can assign them from Inventory.</p>@endforelse
        </div></section>
    @elseif($section === 'operations')
        <div class="ops-checkup-work-grid">
        <section class="panel ops-panel ops-checkup-card"><h2>Checkout room checkups ({{ $checkups->total() }})</h2>
            <div class="ops-work-table-scroll" role="region" aria-label="Checkout room checkups" tabindex="0">
                <table class="ops-work-table ops-checkup-table"><thead><tr><th scope="col">Room</th><th scope="col">Due time</th><th scope="col">Action</th></tr></thead><tbody>
                @forelse($checkups as $pendingCheckup)
                    <tr><th scope="row">{{ $pendingCheckup->room->name }}</th>
                        <td>{{ $pendingCheckup->due_at->lte(\App\Support\PropertyTime::now()) ? 'Overdue since' : 'Due' }}<br><time datetime="{{ $pendingCheckup->due_at->toIso8601String() }}">{{ $pendingCheckup->due_at->format('M j, g:i A') }}</time></td>
                        <td><a class="ops-link" href="{{ route('admin.room-operations.checkups.show', $pendingCheckup) }}">Open room checkup</a></td>
                    </tr>
                @empty<tr><td colspan="3">No checkout checkups waiting.</td></tr>@endforelse
                </tbody></table>
            </div>
            <nav class="ops-nav" aria-label="Checkout checkup pages" style="margin-top:12px">
                @if($checkups->previousPageUrl())
                    <a class="ops-link" href="{{ $checkups->previousPageUrl() }}" rel="prev">Previous</a>
                @else
                    <button type="button" disabled>Previous</button>
                @endif
                <span>Page {{ $checkups->currentPage() }} of {{ $checkups->lastPage() }}</span>
                @if($checkups->nextPageUrl())
                    <a class="ops-link" href="{{ $checkups->nextPageUrl() }}" rel="next">Next</a>
                @else
                    <button type="button" disabled>Next</button>
                @endif
            </nav>
        </section>
        <section class="panel ops-panel ops-top-work-queue"><h2 id="work-queue-title">Work queue ({{ $openWorkOrderCount }} open)</h2>
        <div class="ops-work-table-scroll" role="region" aria-labelledby="work-queue-title" tabindex="0">
        <table class="ops-work-table" aria-labelledby="work-queue-title">
            <thead><tr><th scope="col">Room &amp; work</th><th scope="col">Schedule</th><th scope="col">Countdown</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
            <tbody>
            @forelse($jobs as $job)
                <tr><th scope="row">{{ $job->room_name }} · {{ ucfirst($job->kind) }}
                    @if($job->kind === 'repair' && $job->priority)<small><strong>{{ ucfirst($job->priority) }} priority</strong></small>@endif
                    @if($job->problem)<small>{{ $job->problem }}</small>@endif
                    <small>{{ $job->notes }}</small></th>
                    <td>
                    @if($job->starts_at && $job->ends_at)
                        @php($start = \Carbon\Carbon::parse($job->starts_at, 'UTC'))
                        @php($end = \Carbon\Carbon::parse($job->ends_at, 'UTC'))
                        @php($clock = \App\Support\PropertyTime::now()->getTimestamp())
                            <div><strong>Starts</strong> {{ $start->format('M j, Y · g:i A') }}</div>
                            <div><strong>Ends</strong> {{ $end->format('M j, Y · g:i A') }}</div>
                    @else
                        No work time scheduled.
                    @endif
                    </td><td>
                        @if($job->starts_at && $job->ends_at)
                            @if($job->status !== 'complete')
                                <strong class="ops-job-timer" role="timer" data-work-window data-start="{{ $start->timestamp - $clock }}" data-end="{{ $end->timestamp - $clock }}">{{ $clock < $start->timestamp ? 'Scheduled' : ($clock < $end->timestamp ? 'Work window active' : 'Work window ended') }}</strong>
                            @else
                                <strong>Complete</strong>
                            @endif
                        @else — @endif
                    </td><td><span class="ops-job-status" data-status="{{ $job->status }}">{{ ['pending' => 'Pending', 'in_progress' => 'In progress', 'complete' => 'Complete'][$job->status] ?? 'Unknown' }}</span></td><td>
                        @if(in_array($job->status, ['pending', 'in_progress'], true))
                            <form method="POST" action="{{ route('admin.room-operations.update', $job->id) }}">@csrf @method('PATCH')
                                <button class="ops-work-action" type="submit" name="status" value="{{ $job->status === 'pending' ? 'in_progress' : 'complete' }}">{{ $job->status === 'pending' ? 'Start work' : 'End work' }}</button>
                            </form>
                        @else — @endif
                    </td>
                </tr>
            @empty<tr><td colspan="5">No work orders yet.</td></tr>@endforelse
            </tbody>
        </table></div>@include('admin.partials.inventory-pagination', ['pages' => $jobs])</section>
        </div>
        <section class="panel ops-panel ops-new-work" id="new-work-order"><h2>New work order</h2>
            <form class="ops-form" method="POST" action="{{ route('admin.room-operations.store') }}">@csrf
                <fieldset class="ops-room-picker"><legend>Work type</legend>
                    <div class="ops-work-types ops-job-type-tabs">
                        @foreach(['cleaning' => 'Cleaning', 'maintenance' => 'Maintenance', 'repair' => 'Repair'] as $value => $label)
                            <label class="ops-work-type">
                                <input type="radio" name="kind" value="{{ $value }}" @checked(old('kind', request('kind', 'cleaning')) === $value) required>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <fieldset class="ops-room-picker"><legend>Select a room</legend>
                    <div class="ops-room-grid">
                        @forelse($rooms as $option)
                            @php($status = $option->display_status)
                            <label class="ops-room-choice" data-status="{{ $status }}">
                                @php($windows = $option->bookings->map(fn ($booking) => [($booking->check_in_at ?? $booking->check_in->copy()->startOfDay())->format('Y-m-d\TH:i:s'), ($booking->check_out_at ?? $booking->check_out->copy()->startOfDay())->format('Y-m-d\TH:i:s')])->concat($option->blocks->map(fn ($block) => [$block->starts_at->format('Y-m-d\TH:i:s'), $block->ends_at->format('Y-m-d\TH:i:s')])))
                                <input type="radio" name="room_id" value="{{ $option->id }}" data-busy-windows="{{ $windows->values()->toJson() }}" @checked((string) old('room_id', request('room_id')) === (string) $option->id) required>
                                <span class="ops-room-tile">
                                    <span class="ops-room-top"><strong>{{ preg_match('/\d+/', $option->name, $number) ? $number[0] : $loop->iteration }}</strong><small>{{ $status === 'reserved' ? 'Booked soon' : ucfirst($status) }}</small></span>
                                    <span class="ops-room-bottom"><span>{{ $option->name }}</span><span class="ops-room-selected" aria-hidden="true">✓ Selected</span></span>
                                </span>
                            </label>
                        @empty
                            <p>No active rooms to select.</p>
                        @endforelse
                    </div>
                </fieldset>
                <p class="ops-work-notes" data-kind-help></p>
                <div class="ops-work-notes" data-repair-fields hidden>
                    <label>Problem or damaged facility<textarea name="problem" maxlength="500" rows="3" disabled>{{ old('problem', request('notes')) }}</textarea></label>
                    <fieldset class="ops-repair-priority"><legend>Repair priority <span class="ops-priority-required">(required)</span></legend><div class="ops-priority-options">
                        @foreach(['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $value => $label)
                            <label class="ops-priority-choice" data-priority="{{ $value }}"><input type="radio" name="priority" value="{{ $value }}" @checked(old('priority') === $value) disabled><span><svg class="ops-priority-check" viewBox="0 0 20 20" aria-hidden="true"><path d="m4 10 4 4 8-8" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>{{ $label }}</span></label>
                        @endforeach
                    </div></fieldset>
                </div>
                <label class="ops-work-notes" data-kind-notes><span data-kind-notes-label>Work notes</span><input name="notes" maxlength="500" value="{{ old('notes', request('notes')) }}"></label>
                <fieldset class="ops-room-picker">
                    <legend>Work duration</legend>
                    <div class="ops-form" data-block-schedule>
                        <fieldset class="ops-duration-unit" data-kind-duration-unit><legend>Duration unit</legend><div class="ops-work-types">
                            @foreach(['hours' => 'Hours', 'days' => 'Days'] as $value => $label)
                                <label class="ops-work-type"><input type="radio" name="duration_unit" value="{{ $value }}" @checked(old('duration_unit', 'hours') === $value) required>{{ $label }}</label>
                            @endforeach
                        </div></fieldset>
                        <div class="ops-start-field">
                            <label><span data-start-caption>Start date and time (Manila)</span><input type="{{ old('duration_unit') === 'days' ? 'date' : 'datetime-local' }}" name="starts_at" value="{{ old('starts_at') }}" required></label>
                            <div class="report-date-field" data-booking-date-calendar data-ops-calendar data-calendar-label="Choose work start date" data-min-date="{{ \App\Support\PropertyTime::today() }}" hidden>
                                <input type="hidden" name="arrival" value="{{ substr((string) old('starts_at'), 0, 10) }}" disabled>
                                <button type="button" class="report-date-trigger" data-date-trigger="arrival" aria-haspopup="dialog" aria-expanded="false" aria-controls="ops-start-calendar" hidden>Start date: <span data-date-value>Choose date</span></button>
                                <div id="ops-start-calendar" class="report-date-calendar" data-date-calendar="arrival" role="dialog" aria-label="Choose work start date" hidden></div>
                                <label data-ops-time-label>Exact time (Manila, 24-hour)<input type="time" data-ops-time value="{{ substr((string) old('starts_at'), 11, 5) }}"></label>
                            </div>
                        </div>
                        <div class="ops-duration-field" data-kind-duration>
                            <label for="ops-hour-duration" data-duration-label>Duration</label>
                            <select id="ops-hour-duration" class="ops-duration-select" name="duration" data-hour-duration @disabled(old('duration_unit') === 'days') @if(old('duration_unit') === 'days') hidden @endif required>
                                @for($halfHours = 1; $halfHours <= 24; $halfHours++)
                                    @php($hours = $halfHours / 2)
                                    <option value="{{ $hours }}" @selected((string) old('duration', '1') === (string) $hours)>{{ $hours === 0.5 ? '30 minutes' : ($hours === 1 ? '1 hour' : $hours.' hours') }}</option>
                                @endfor
                            </select>
                            <input id="ops-day-duration" type="number" name="duration" data-day-duration min="1" max="30" step="1" value="{{ old('duration_unit') === 'days' ? old('duration', 1) : 1 }}" @disabled(old('duration_unit') !== 'days') @if(old('duration_unit') !== 'days') hidden @endif required>
                        </div>
                    </div>
                    <output data-block-end aria-live="polite"></output>
                </fieldset>
                <button type="submit" data-kind-submit @disabled($rooms->isEmpty())>Add work order</button>
            </form>
        </section>
        <section class="panel ops-panel" id="checkout-supply-returns"><h2>Checkout supply returns</h2><p>Only return unopened supplies that have been brought back to the stockroom.</p>
            <div class="ops-list">
                @forelse($returnableSupplies as $supply)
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
                @empty<p>No checked-out stays with supplies eligible to return.</p>@endforelse
            </div>
            @include('admin.partials.inventory-pagination', ['pages' => $returnableSupplies])
        </section>
    @else
        <nav class="ops-nav" aria-label="Report sections"><a class="ops-link" href="{{ route('admin.reports') }}">Payments, bookings & guests</a><span aria-current="page">Equipment & operations</span></nav>
        <section class="panel ops-panel"><h2>Operations snapshot</h2><p>{{ $lowStock->total() }} low-stock items · {{ $issues->total() }} room item issues · {{ $openRepairs }} open repairs</p><a class="ops-link" href="{{ route('admin.room-operations') }}">Open work queue</a></section>
        <section class="panel ops-panel"><h2>Low stock</h2><div class="ops-list">@forelse($lowStock as $item)<article class="ops-row"><strong>{{ $item->name }}</strong><p>{{ $item->stock }} in stock · threshold {{ $item->minimum }}</p></article>@empty<p>No items at or below their threshold.</p>@endforelse</div>@include('admin.partials.inventory-pagination', ['pages' => $lowStock])</section>
        <section class="panel ops-panel"><h2>Missing or broken room items</h2><div class="ops-list">@forelse($issues as $issue)<article class="ops-row"><strong>{{ $issue->room_name }} · {{ $issue->name }}</strong><p>{{ max(0, $issue->quantity - $issue->observed) }} missing · {{ $issue->broken }} broken</p><a href="{{ route('admin.rooms.checklist', $issue->room_id) }}">Open room checklist</a></article>@empty<p>No missing or broken items have been reported.</p>@endforelse</div>@include('admin.partials.inventory-pagination', ['pages' => $issues])</section>
    @endif
</main></div>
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
    if (!input.matches('.ops-inspection-choice input') || !input.checked) return;
    input.closest('.ops-inspection-choices').querySelectorAll('input').forEach(other => {
        if (other !== input) other.checked = false;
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
</body></html>
