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
@once
<link rel="stylesheet" href="{{ asset('css/admin-room-inclusions-checklist-view.css') }}?v={{ filemtime(public_path('css/admin-room-inclusions-checklist-view.css')) }}">
@endonce
