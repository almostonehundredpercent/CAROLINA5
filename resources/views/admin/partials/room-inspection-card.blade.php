<section class="panel ops-panel {{ ($embedded ?? false) ? 'ops-inspection-reveal' : '' }}" @if($embedded ?? false) id="room-inspection-{{ $room->id }}" data-checklist-card="{{ $room->id }}" @if(!$selected) hidden @endif @endif><h2>{{ ($embedded ?? false) ? $room->name.' inspection checklist' : 'Room inspection' }}</h2>
        @if($embedded ?? false)
            @php
                $history = $conditionHistory->get($room->id, collect());
                $inspectionDate = fn ($entry) => \Carbon\Carbon::parse($entry->created_at, 'UTC')->timezone('Asia/Manila')->format('M j, Y · g:i A');
            @endphp
            @include('admin.partials.room-condition-inspection')
        @else
        <h3>Items and quantities</h3><p>Count every item physically present, including broken items. Missing quantities are calculated from the assigned count.</p><div class="ops-list">
            @if($room->is_active && \App\Support\AdminPermissions::allows(auth()->user(), 'inventory'))
                <details><summary>Assign from stockroom</summary>
                <form class="ops-form" method="POST" action="{{ route('admin.rooms.checklist.assign', $room) }}">
                    @csrf
                    <label>Item to assign<select name="item_id" required><option value="">Choose stock item</option>
                        @foreach(($stockChoices ?? \Illuminate\Support\Facades\DB::table('inventory_items')->where('stock', '>', 0)->orderBy('name')->get(['id', 'name', 'stock'])) as $item)
                            <option value="{{ $item->id }}">{{ $item->name }} · {{ $item->stock }} in stock</option>
                        @endforeach
                    </select></label>
                    <label>Quantity<input type="number" name="amount" min="1" max="1000000" value="1" required></label>
                    <button type="submit">Assign from stockroom</button>
                </form>
                </details>
            @endif
            @forelse($rows as $row)
                <article class="ops-row"><h3>{{ $row->name }}</h3>
                    @if($row->observed === null || !$row->inspected_at)
                        <span class="missing-log-status">Not inspected</span>
                    @elseif($row->observed < $row->quantity)
                        <strong class="missing-log-status">{{ $row->quantity - $row->observed }} missing</strong>
                    @endif
                    <p>Expected: {{ $row->quantity }} · Present: {{ $row->observed ?? 'Not counted' }} @if($row->observed !== null) · Missing: {{ max(0, $row->quantity - $row->observed) }} · Broken: {{ $row->broken }} @endif</p>
                    @if($row->inspected_at)<p>Last checked {{ $row->inspected_at }}{{ $row->notes ? ' · '.$row->notes : '' }}</p>@endif
                    @if(\App\Support\AdminPermissions::allows(auth()->user(), 'room_operations'))
                        <form class="ops-form" method="POST" action="{{ route('admin.rooms.inspect', [$room, $row->inventory_item_id]) }}">@csrf @method('PATCH')
                            <label>Present<input type="number" name="observed" min="0" max="1000000" value="{{ $row->observed }}" required></label>
                            <label>Broken<input type="number" name="broken" min="0" value="{{ $row->broken ?? 0 }}" required></label>
                            <label>Notes<input name="notes" maxlength="500" value="{{ $row->notes }}"></label>
                            <button type="submit">Save check</button>
                            <button type="submit" name="report_missing" value="1">Report missing</button>
                        </form>
                    @endif
                </article>
            @empty<p>No items assigned yet. Assign an item before recording a shortage.</p>@endforelse
        </div>
        @endif
        @if($embedded ?? false)
            <details class="room-condition-history">
                <summary>Recent inspection history</summary>
                @forelse($history as $entry)
                    <article class="ops-row">
                        <strong>{{ $inspectionDate($entry) }} · {{ $entry->inspector ?? 'Former staff' }}</strong>
                        <ul>@foreach(json_decode($entry->checks, true) as $check)
                            <li>{{ $check['label'] }}: {{ ['ok' => 'OK', 'attention' => 'Needs attention', 'na' => 'Not applicable', 'missing' => 'Missing', 'broken' => 'Broken'][$check['status']] }}@if(!empty($check['notes'])) · {{ $check['notes'] }}@endif</li>
                        @endforeach</ul>
                        @if($entry->notes)<p>{{ $entry->notes }}</p>@endif
                    </article>
                @empty<p>No condition inspections recorded yet.</p>@endforelse
            </details>
        @endif
        </section>
