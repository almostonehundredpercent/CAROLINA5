@props(['name'])
<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16"/> @break
        @case('search') <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('bell') <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/> @break
        @case('chevron') <path d="m6 9 6 6 6-6"/> @break
        @case('refresh') <path d="M20 11a8 8 0 1 0-2 6m2-12v6h-6"/> @break
        @case('close') <path d="m6 6 12 12M6 18 18 6"/> @break
    @endswitch
</svg>
