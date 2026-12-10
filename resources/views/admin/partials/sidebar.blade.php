@php
    $adminNavigation = collect(\App\Support\AdminPermissions::navigation(auth()->user()))
        ->filter(fn ($item) => \App\Support\AdminPermissions::allows(auth()->user(), $item['ability']));
    $navigationSections = [
        'Front desk' => ['admin.dashboard', 'admin.frontdesk', 'admin.bookings', 'admin.calendar', 'admin.rooms'],
        'Property operations' => ['admin.room-operations', 'admin.inventory', 'admin.decision-support'],
        'Guests and business' => ['admin.guests', 'admin.reviews', 'admin.promos', 'admin.reports'],
    ];
    $navigationRoutes = collect($navigationSections)->flatten();
    $navigationSections['Administration'] = $adminNavigation->pluck('route')->diff($navigationRoutes)->all();
    $navigationSections = collect($navigationSections)->map(fn ($routes) => $adminNavigation->whereIn('route', $routes))->filter(fn ($items) => $items->isNotEmpty());
    $unreadNotifications ??= \App\Http\Controllers\AdminNotificationsController::unreadCount(auth()->user());
@endphp
<link rel="stylesheet" href="{{ asset('css/admin-core.css') }}?v={{ filemtime(public_path('css/admin-core.css')) }}">
<aside @class(['admin-sidebar', 'today-sticky-sidebar' => request()->routeIs('admin.frontdesk')])>
    <a class="admin-brand" href="{{ route('home') }}"><img src="{{ asset('images/carolina-logo.jpg') }}" alt="Carolina logo"><b>Carolina</b><small>TRANSIENT HOUSE</small></a>
    <nav class="admin-nav" aria-label="Staff navigation">
        @foreach($navigationSections as $sectionName => $sectionItems)
            <span class="admin-nav-section-label">{{ $sectionName }}</span>
            @foreach($sectionItems as $item)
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
            <a class="{{ request()->routeIs($item['route'], $item['route'].'.*') ? 'active' : '' }}" @if(request()->routeIs($item['route'], $item['route'].'.*')) aria-current="page" @endif href="{{ route($item['route']) }}">@include('admin.partials.sidebar-icon', ['route' => $item['route']]){{ $item['label'] }}</a>
            @endforeach
        @endforeach
    </nav>
    @if(!request()->routeIs('admin.frontdesk') && \App\Support\AdminPermissions::allows(auth()->user(), 'frontdesk'))
        <a class="admin-sidebar-walkin" href="{{ route('admin.walk-ins.create') }}">
            <span aria-hidden="true">+</span> New walk-in
        </a>
    @endif
    <nav class="admin-nav" aria-label="Staff notifications">
        <a href="{{ route('admin.notifications') }}" @if(request()->routeIs('admin.notifications')) class="active" aria-current="page" @endif>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/></svg>
            Notifications
            <span class="admin-notification-badge" data-admin-notification-count @if(!$unreadNotifications) hidden @endif aria-label="{{ $unreadNotifications === 100 ? '100 or more' : $unreadNotifications }} unread">{{ $unreadNotifications === 100 ? '99+' : $unreadNotifications }}</span>
        </a>
    </nav>
    @if(request()->routeIs('admin.frontdesk') && ($hideSidebarAccountActions ?? false))
        <button hidden type="button" data-admin-theme-toggle role="switch" aria-label="Dark mode" aria-checked="false"></button>
    @endif
    @unless($hideSidebarAccountActions ?? false)
    <button class="admin-theme-toggle" type="button" data-admin-theme-toggle role="switch" aria-label="Dark mode" aria-checked="false">
        <span data-admin-theme-label>Dark mode</span>
        <span class="theme-switch-track" aria-hidden="true"><span class="theme-switch-thumb"><svg viewBox="0 0 24 24"></svg></span></span>
    </button>
    <form method="POST" action="{{ route('logout') }}" class="admin-logout">@csrf<button class="logout-button" type="submit"><i aria-hidden="true">⎋</i>Log out</button></form>
    @endunless
</aside>
@if(\App\Support\AdminPermissions::allows(auth()->user(), 'bookings') || \App\Support\AdminPermissions::allows(auth()->user(), 'room_operations'))
    <div class="admin-live-notice" data-admin-notice data-recent-url="{{ route('admin.notifications.recent') }}" data-after="{{ \App\Http\Controllers\AdminNotificationsController::latestId(auth()->user()) }}" hidden>
        <div role="status" aria-atomic="true">
            <p class="admin-live-notice-kicker" data-admin-notice-count></p>
            <p class="admin-live-notice-title" data-admin-notice-message></p>
            <p class="admin-live-notice-detail" data-admin-notice-detail></p>
        </div>
        <a href="{{ route('admin.notifications') }}">Open notifications <span aria-hidden="true">→</span></a>
        <button type="button" data-admin-notice-dismiss aria-label="Dismiss notification">×</button>
    </div>
    <script defer src="{{ asset('js/admin-notification-toast.js') }}?v={{ filemtime(public_path('js/admin-notification-toast.js')) }}"></script>
@endif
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
