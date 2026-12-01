<section class="panel ops-panel {{ ($embedded ?? false) ? 'ops-inspection-reveal' : '' }}" @if($embedded ?? false) id="room-inspection" @endif><h2>{{ ($embedded ?? false) ? $room->name.' inspection checklist' : 'Room inspection' }}</h2><p>Count every item physically present, including broken items. Missing quantities are calculated from the assigned count.</p><div class="ops-list">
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
