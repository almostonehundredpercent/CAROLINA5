@props(['menu', 'reference'])
<button class="booking-kebab" type="button" data-popup="{{ $menu }}" aria-controls="{{ $menu }}"
    aria-haspopup="menu" aria-expanded="false" aria-label="Actions for {{ $reference }}">
    <svg width="18" height="18" viewBox="0 0 18 18" fill="currentColor" aria-hidden="true">
        <circle cx="3" cy="9" r="1.6"/><circle cx="9" cy="9" r="1.6"/><circle cx="15" cy="9" r="1.6"/>
    </svg>
</button>
