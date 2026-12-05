@php
    $adminNavigation = collect(\App\Support\AdminPermissions::navigation(auth()->user()))
        ->filter(fn ($item) => \App\Support\AdminPermissions::allows(auth()->user(), $item['ability']));
@endphp
<style>
    .admin-nav :is(a, summary) > .admin-nav-icon {
        display: inline-grid !important;
        width: 19px !important;
        height: 19px !important;
        flex: 0 0 19px !important;
        place-items: center;
        padding: 0 !important;
        border: 0 !important;
        border-radius: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
    }

    .admin-nav-icon svg {
        display: block;
        width: 18px;
        height: 18px;
        fill: none;
    }
    .admin-nav .admin-ops-menu { min-width:0; }
    .admin-nav .admin-ops-menu summary { display:flex; align-items:center; gap:10px; min-height:42px; box-sizing:border-box; padding:8px 13px; cursor:pointer; list-style:none; border-radius:9px; color:var(--ink); font-weight:700; font-size:.875rem; }
    .admin-nav .admin-ops-menu summary::-webkit-details-marker { display:none; }
    .admin-nav .admin-ops-menu summary > .admin-nav-icon { color:var(--orange); }
    .admin-nav .admin-ops-menu summary::after { content:''; width:6px; height:6px; border:solid currentColor; border-width:0 1.5px 1.5px 0; margin-inline-start:auto; transform:rotate(45deg); }
    .admin-nav .admin-ops-menu[open] summary::after { transform:rotate(225deg); }
    .admin-nav .admin-ops-menu summary:hover { background:var(--admin-card); }
    .admin-nav .admin-ops-menu summary:focus-visible { outline:2px solid var(--orange); outline-offset:-2px; }
    .admin-nav .admin-ops-submenu { display:grid; gap:3px; margin:4px 0 6px 22px; padding-inline-start:8px; border-inline-start:1px solid var(--line); }
    .admin-nav .admin-ops-submenu > a { width:auto; min-width:0; min-height:34px; padding:6px 10px; font-size:.8125rem; }
</style>
@if(request()->routeIs('admin.dashboard', 'admin.frontdesk', 'admin.bookings', 'admin.calendar', 'admin.rooms', 'admin.rooms.checklist', 'admin.room-operations', 'admin.room-operations.damage', 'admin.inventory', 'admin.reports', 'admin.reports.equipment'))
    <link rel="stylesheet" href="{{ asset('css/admin-warm.css') }}?v={{ filemtime(public_path('css/admin-warm.css')) }}">
@endif
<aside class="admin-sidebar">
    <a class="admin-brand" href="{{ route('home') }}"><img src="{{ asset('images/carolina-logo.jpg') }}" alt="Carolina logo"><b>Carolina</b><small>TRANSIENT HOUSE</small></a>
    <nav class="admin-nav" aria-label="Staff navigation">
        @foreach($adminNavigation as $item)
            @if($item['route'] === 'admin.room-operations')
                <details class="admin-ops-menu" @if(request()->routeIs('admin.room-operations', 'admin.room-operations.*', 'admin.rooms.checklist')) open @endif>
                    <summary>@include('admin.partials.sidebar-icon', ['route' => $item['route']]) Room operations</summary>
                    <div class="admin-ops-submenu">
                    @foreach(['queue' => 'Work queue', 'checklists' => 'Room checkup', 'missing-items' => 'Missing items log'] as $view => $label)
                        @php
                            $active = (request()->routeIs('admin.room-operations') && request()->query('view', 'queue') === $view)
                                || ($view === 'checklists' && request()->routeIs('admin.rooms.checklist', 'admin.room-operations.checkups.show'));
                        @endphp
                        <a @if($active) class="active" aria-current="page" @endif href="{{ route('admin.room-operations', $view === 'queue' ? [] : ['view' => $view]) }}">{{ $label }}</a>
                    @endforeach
                    <a @if(request()->routeIs('admin.room-operations.damage*')) class="active" aria-current="page" @endif href="{{ route('admin.room-operations.damage') }}">Property Damage Report</a>
                    </div>
                </details>
                @continue
            @endif
            <a class="{{ request()->routeIs($item['route'], $item['route'].'.*') ? 'active' : '' }}" href="{{ route($item['route']) }}">@include('admin.partials.sidebar-icon', ['route' => $item['route']]){{ $item['label'] }}</a>
        @endforeach
    </nav>
    <button class="admin-theme-toggle" type="button" data-admin-theme-toggle role="switch" aria-label="Dark mode" aria-checked="false">
        <span data-admin-theme-label>Dark mode</span>
        <span class="theme-switch-track" aria-hidden="true"><span class="theme-switch-thumb"><svg viewBox="0 0 24 24"></svg></span></span>
    </button>
    <form method="POST" action="{{ route('logout') }}" class="admin-logout">@csrf<button class="logout-button" type="submit"><i aria-hidden="true">⎋</i>Log out</button></form>
</aside>
<script>
    (() => {
        const root = document.documentElement;
        const saved = localStorage.getItem('carolina-theme');
        if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) root.classList.add('dark-mode');
        else root.classList.remove('dark-mode');
    })();
</script>
<script src="{{ asset('js/theme-switch.js') }}?v={{ filemtime(public_path('js/theme-switch.js')) }}"></script>
@if(\Illuminate\Support\Facades\Vite::isRunningHot() || (is_file(public_path('build/manifest.json')) && str_contains(file_get_contents(public_path('build/manifest.json')), '"resources/js/theme-transition.js"')))
    @vite('resources/js/theme-transition.js')
@endif
<script src="{{ asset('js/admin-mobile-tables.js') }}?v={{ filemtime(public_path('js/admin-mobile-tables.js')) }}" defer></script>
