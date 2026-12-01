@php
    $adminNavigation = collect(\App\Support\AdminPermissions::navigation(auth()->user()))
        ->filter(fn ($item) => \App\Support\AdminPermissions::allows(auth()->user(), $item['ability']));
@endphp
<style>
    .admin-nav a > .admin-nav-icon {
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
    .admin-nav .admin-ops-menu summary { display:flex; align-items:center; gap:10px; padding:10px 12px; cursor:pointer; border-radius:8px; color:var(--ink); font-weight:700; font-size:.875rem; }
    .admin-nav .admin-ops-menu summary::after { content:'▾'; margin-inline-start:auto; }
    .admin-nav .admin-ops-menu[open] summary::after { transform:rotate(180deg); }
    .admin-nav .admin-ops-menu summary:focus-visible { outline:2px solid var(--orange); }
    .admin-nav .admin-ops-menu > a { margin-inline-start:16px; }
</style>
<aside class="admin-sidebar">
    <a class="admin-brand" href="{{ route('home') }}"><img src="{{ asset('images/carolina-logo.jpg') }}" alt="Carolina logo"><b>Carolina</b><small>TRANSIENT HOUSE</small></a>
    <nav class="admin-nav" aria-label="Staff navigation">
        @foreach($adminNavigation as $item)
            @if($item['route'] === 'admin.room-operations')
                <details class="admin-ops-menu" @if(request()->routeIs('admin.room-operations', 'admin.room-operations.*', 'admin.rooms.checklist')) open @endif>
                    <summary>@include('admin.partials.sidebar-icon', ['route' => $item['route']]) Room operations</summary>
                    @foreach(['queue' => 'Work queue', 'checklists' => 'Room checklist', 'missing-items' => 'Missing items log'] as $view => $label)
                        @php
                            $active = (request()->routeIs('admin.room-operations') && request()->query('view', 'queue') === $view)
                                || ($view === 'checklists' && request()->routeIs('admin.rooms.checklist', 'admin.room-operations.checkups.show'));
                        @endphp
                        <a @if($active) class="active" aria-current="page" @endif href="{{ route('admin.room-operations', $view === 'queue' ? [] : ['view' => $view]) }}">{{ $label }}</a>
                    @endforeach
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
<script src="{{ asset('js/admin-mobile-tables.js') }}?v={{ filemtime(public_path('js/admin-mobile-tables.js')) }}" defer></script>
