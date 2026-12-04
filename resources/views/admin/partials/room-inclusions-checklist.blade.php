@php
    $catalog = $roomInclusionCatalog;
    $equipment = collect(['Air conditioner', 'Electric fan', 'TV', 'Refrigerator'])->merge($catalog->where('category', 'equipment')->pluck('name'))->unique()->values();
    $amenities = collect(['Free Wi-Fi', 'Towel', 'Hygiene kit', 'Bottled mineral water', 'Tissue'])->merge($catalog->where('category', 'amenities')->pluck('name'))->merge($room->amenities ?? [])->diff($equipment)->unique()->values();
    $selected = collect($room->amenities ?? [])->map(fn ($value) => mb_strtolower(trim($value)));
    $isLegacyCooling = fn ($option) => mb_strtolower(trim($option)) === 'ac/fan';
    $legacyCooling = collect($room->amenities ?? [])->first($isLegacyCooling);
    $amenities = $amenities->reject($isLegacyCooling);
@endphp
<section class="room-listing-checklist">
    <h3 class="room-listing-heading">Equipment &amp; amenities</h3>
    <form method="POST" action="{{ route('admin.rooms.inclusions', $room) }}">
        @csrf @method('PATCH')
        @if($legacyCooling !== null)
            <input type="hidden" name="inclusions[]" value="{{ $legacyCooling }}">
        @endif
        <p>Checked items appear on this room’s guest listing. This does not change inventory quantities.</p>
        <div class="room-listing-groups">
            @foreach(['Equipment' => $equipment, 'Amenities' => $amenities] as $heading => $options)
                <fieldset><legend>{{ $heading }}</legend><div class="room-listing-options">
                @foreach($options as $option)
                    <label><input type="checkbox" name="inclusions[]" value="{{ $option }}" @checked($selected->contains(mb_strtolower(trim($option))))><span>{{ $option }}</span></label>
                @endforeach
                </div></fieldset>
            @endforeach
        </div>
        <button type="submit">Save equipment &amp; amenities</button>
    </form>
</section>
@if($canAssignCleaningStock ?? false)
    <section class="room-listing-checklist">
        <h3 class="room-listing-heading">Cleaning equipment</h3>
        <p>Move stockroom equipment to this room for ongoing use. Temporary cleaning loans are managed separately. These items do not appear on the guest listing.</p>
        @forelse($cleaningStockAssignments->get($room->id, collect()) as $item)
            <p><strong>{{ $item->name }}</strong> × {{ $item->quantity }}</p>
        @empty
            <p>No cleaning equipment assigned to this room.</p>
        @endforelse
        @if($cleaningStockCatalog->isNotEmpty())
            <form method="POST" action="{{ route('admin.rooms.checklist.assign', $room) }}">
                @csrf
                <div class="room-listing-groups room-cleaning-stock-picker">
                    <fieldset>
                        <legend>Stockroom equipment</legend>
                        <div class="room-listing-options">
                            @foreach($cleaningStockCatalog as $item)
                                <label><input type="checkbox" name="item_ids[]" value="{{ $item->id }}"><span>{{ $item->name }} <small>· {{ $item->stock }} in stock</small></span></label>
                            @endforeach
                        </div>
                    </fieldset>
                </div>
                <div class="room-cleaning-stock-actions">
                    <label>Quantity per item <input type="number" name="amount" min="1" max="1000000" value="1" required></label>
                    <button type="submit">Assign cleaning equipment</button>
                </div>
            </form>
        @else
            <p>No cleaning equipment is in stock.</p>
        @endif
    </section>
@endif
@once
<style>
.room-listing-groups.room-cleaning-stock-picker{grid-template-columns:minmax(0,1fr)}
.room-cleaning-stock-actions{display:flex;align-items:end;gap:8px;flex-wrap:wrap}
.room-cleaning-stock-actions label{display:grid;gap:4px;font-size:.8rem;font-weight:700}
.room-cleaning-stock-actions input{width:5.5rem;min-height:44px;padding:8px;border:1px solid var(--line);border-radius:9px;background:var(--admin-card);color:var(--ink)}
.room-listing-checklist .room-listing-heading{margin:0;font-size:14px;color:var(--ink)}
.room-listing-checklist{margin:20px 0;border:1px solid var(--line);border-radius:12px;padding:14px}.room-listing-checklist summary{font-weight:700;cursor:pointer;color:var(--ink)}.room-listing-checklist summary small{font-weight:400;color:var(--muted);margin-left:10px}.room-listing-checklist form{display:block!important;margin-top:14px}.room-listing-checklist p{font-size:12px;color:var(--muted)}.room-listing-groups{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin:14px 0}.room-listing-groups fieldset{min-width:0;border:0;padding:0}.room-listing-groups legend{font-weight:700;margin-bottom:10px}.room-listing-options{display:grid;grid-template-columns:1fr 1fr;gap:8px}.room-listing-options label{display:flex;align-items:center;gap:9px;padding:9px;border:1px solid var(--line);border-radius:7px;font-size:12px;cursor:pointer}.room-listing-options input{width:18px!important;height:18px;accent-color:#aa5b12;flex-shrink:0}.room-listing-options label:has(input:checked){background:color-mix(in srgb,var(--orange) 12%,transparent);border-color:var(--orange)}@media(max-width:650px){.room-listing-groups{grid-template-columns:1fr}}
</style>
@endonce
