@props(['id', 'icon' => 'i'])

<dialog id="{{ $id }}" class="admin-popup" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-description">
    <header class="popup-heading">
        <span class="ov-icon" aria-hidden="true">{{ $icon }}</span>
        <div><h2 id="{{ $id }}-title">{{ $title }}</h2><p id="{{ $id }}-description">{{ $description }}</p></div>
        <button class="ov-control popup-close" type="button" data-popup-close aria-label="Close"><x-admin.header-icon name="close" /></button>
    </header>
    {{ $slot }}
    <div class="popup-warning" data-popup-discard hidden>
        <p>Discard changes?</p>
        <button type="button" class="ov-control" data-popup-keep>Keep editing</button>
        <button type="button" class="ov-control" data-popup-drop>Discard changes</button>
    </div>
</dialog>
