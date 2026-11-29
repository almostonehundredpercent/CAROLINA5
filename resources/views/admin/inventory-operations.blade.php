<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    @php($title = match($section) { 'inventory' => 'Inventory', 'operations' => 'Cleaning, maintenance & repairs', 'equipment' => 'Equipment & operations', 'checklist' => $room->name.' checklist' })
    <title>{{ $title }} - Carolina Admin</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-inventory.css') }}?v={{ filemtime(public_path('css/admin-inventory.css')) }}">
</head>
<body><div class="admin-shell">@include('admin.partials.sidebar')
<main class="admin-main ops-page">
    <header class="admin-topbar"><div><p class="admin-kicker">{{ $section === 'equipment' ? 'REPORTS' : 'PROPERTY OPERATIONS' }}</p><h1>{{ $title }}</h1></div></header>
    @include('admin.partials.flash')
    @if($errors->any())<section class="panel ops-panel" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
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
        <section class="panel ops-panel"><h2>Stockroom</h2><div class="ops-list">
            @forelse($items as $item)
                <article class="ops-row">
                    <h3>{{ $item->name }}</h3>
                    <p>{{ ucfirst($item->category) }} · <strong>{{ $item->stock }} in stock</strong> · {{ $assigned[$item->id] ?? 0 }} assigned · Low-stock threshold {{ $item->minimum }}
                    @if($item->stock <= $item->minimum) · <strong>Low stock</strong>@endif</p>
                    <details><summary>Record a stock movement</summary>
                        <form class="ops-form" method="POST" action="{{ route('admin.inventory.move', $item->id) }}">@csrf
                            <label>Movement<select name="action"><option value="receive">Receive stock</option><option value="use">Use stock</option><option value="assign">Assign to room</option><option value="return">Return from room</option><option value="register">Register items already in room</option></select></label>
                            <label>Room (if applicable)<select name="room_id"><option value="">Select room</option>@foreach($rooms as $option)<option value="{{ $option->id }}">{{ $option->name }}</option>@endforeach</select></label>
                            <label>Quantity<input type="number" name="amount" min="1" max="1000000" required></label>
                            <label>Reason<input name="reason" maxlength="240" required></label>
                            <button type="submit">Save movement</button>
                        </form>
                    </details>
                </article>
            @empty<p>No stock items added yet.</p>@endforelse
        </div>@include('admin.partials.inventory-pagination', ['pages' => $items])</section>
        <section class="panel ops-panel"><h2>Recent stock movements</h2><div class="ops-list">
            @forelse($movements as $movement)
                <article class="ops-row"><strong>{{ $movement->name }}{{ $movement->room_name ? ' · '.$movement->room_name : '' }}</strong>
                    <p>Stockroom change: {{ $movement->stock_delta > 0 ? '+' : '' }}{{ $movement->stock_delta }} · {{ $movement->reason }}</p></article>
            @empty<p>No stock movements yet.</p>@endforelse
        </div></section>
    @elseif($section === 'checklist')
        <nav class="ops-nav"><a class="ops-link" href="{{ route('admin.rooms') }}">Back to Rooms</a></nav>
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
        <section class="panel ops-panel"><h2>New work order</h2><p>Work orders track the job. Schedule or clear a room block separately to change booking availability.</p>
            <form class="ops-form" method="POST" action="{{ route('admin.room-operations.store') }}">@csrf
                <fieldset class="ops-room-picker"><legend>Select a room</legend>
                    <div class="ops-room-grid">
                        @forelse($rooms as $option)
                            @php($status = $option->display_status)
                            <label class="ops-room-choice" data-status="{{ $status }}">
                                <input type="radio" name="room_id" value="{{ $option->id }}" @checked((string) old('room_id') === (string) $option->id) required>
                                <span class="ops-room-tile">
                                    <span class="ops-room-top"><strong>{{ preg_match('/\d+/', $option->name, $number) ? $number[0] : $loop->iteration }}</strong><small>{{ $status === 'reserved' ? 'Booked soon' : ucfirst($status) }}</small></span>
                                    <span>{{ $option->name }}</span>
                                </span>
                            </label>
                        @empty
                            <p>No active rooms to select.</p>
                        @endforelse
                    </div>
                </fieldset>
                <label>Work type<select name="kind"><option value="cleaning">Cleaning</option><option value="maintenance">Maintenance</option><option value="repair">Repair</option></select></label>
                <label>Work needed<input name="notes" maxlength="500" required></label><button type="submit" @disabled($rooms->isEmpty())>Add work order</button>
            </form>
        </section>
        <section class="panel ops-panel"><h2>Cleaning & maintenance blocks</h2><p>These are the same availability blocks shown on Rooms.</p>
            <div class="ops-list">@forelse($blocks as $block)<article class="ops-row"><strong>{{ $block->room_name }} · {{ ucfirst($block->status) }}</strong><p>{{ $block->starts_at }} – {{ $block->ends_at }}</p></article>@empty<p>No active or scheduled room blocks.</p>@endforelse</div>
            @include('admin.partials.inventory-pagination', ['pages' => $blocks])
            <details><summary>Schedule a block or mark a room ready</summary>
                @foreach($rooms as $option)
                    <details class="ops-row"><summary>{{ $option->name }}</summary>
                        <form class="ops-form" method="POST" action="{{ route('admin.rooms.status', $option) }}">@csrf @method('PATCH')
                            <label>Room status<select name="operational_status"><option value="cleaning">Cleaning</option><option value="maintenance">Maintenance / repair</option><option value="available">Ready — clear active block</option></select></label>
                            <label>Starts at<input type="datetime-local" name="operational_starts_at"></label>
                            <label>Ends at<input type="datetime-local" name="operational_until"></label>
                            <label>Notes<input name="notes" maxlength="255"></label><button type="submit">Save room status</button>
                        </form>
                    </details>
                @endforeach
            </details>
        </section>
        <section class="panel ops-panel"><h2>Work queue</h2><div class="ops-list">
            @forelse($jobs as $job)
                <article class="ops-row"><h3>{{ $job->room_name }} · {{ ucfirst($job->kind) }}</h3><p>{{ $job->notes }}</p>
                    <form class="ops-form" method="POST" action="{{ route('admin.room-operations.update', $job->id) }}">@csrf @method('PATCH')
                        <label>Status<select name="status">@foreach(['pending' => 'Pending', 'in_progress' => 'In progress', 'complete' => 'Complete'] as $value => $label)<option value="{{ $value }}" @selected($job->status === $value)>{{ $label }}</option>@endforeach</select></label>
                        <button type="submit">Save status</button>
                    </form>
                </article>
            @empty<p>No work orders yet.</p>@endforelse
        </div>@include('admin.partials.inventory-pagination', ['pages' => $jobs])</section>
    @else
        <nav class="ops-nav" aria-label="Report sections"><a class="ops-link" href="{{ route('admin.reports') }}">Payments, bookings & guests</a><span aria-current="page">Equipment & operations</span></nav>
        <section class="panel ops-panel"><h2>Operations snapshot</h2><p>{{ $lowStock->total() }} low-stock items · {{ $issues->total() }} room item issues · {{ $openRepairs }} open repairs</p><a class="ops-link" href="{{ route('admin.room-operations') }}">Open work queue</a></section>
        <section class="panel ops-panel"><h2>Low stock</h2><div class="ops-list">@forelse($lowStock as $item)<article class="ops-row"><strong>{{ $item->name }}</strong><p>{{ $item->stock }} in stock · threshold {{ $item->minimum }}</p></article>@empty<p>No items at or below their threshold.</p>@endforelse</div>@include('admin.partials.inventory-pagination', ['pages' => $lowStock])</section>
        <section class="panel ops-panel"><h2>Missing or broken room items</h2><div class="ops-list">@forelse($issues as $issue)<article class="ops-row"><strong>{{ $issue->room_name }} · {{ $issue->name }}</strong><p>{{ max(0, $issue->quantity - $issue->observed) }} missing · {{ $issue->broken }} broken</p><a href="{{ route('admin.rooms.checklist', $issue->room_id) }}">Open room checklist</a></article>@empty<p>No missing or broken items have been reported.</p>@endforelse</div>@include('admin.partials.inventory-pagination', ['pages' => $issues])</section>
    @endif
</main></div></body></html>
