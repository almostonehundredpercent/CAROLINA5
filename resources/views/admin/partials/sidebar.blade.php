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
<aside class="admin-sidebar cs-sidebar" id="cs-sidebar">
    <a class="admin-brand" href="{{ route('home') }}" aria-label="Carolina home" data-tooltip="Carolina home"><img src="{{ asset('images/carolina-logo.jpg') }}" alt="Carolina logo"><b>Carolina</b><small>TRANSIENT HOUSE</small></a>
    <nav class="admin-nav cs-navigation" aria-label="Staff navigation">
        @foreach($navigationSections as $sectionName => $sectionItems)
            <span class="admin-nav-section-label"><span>{{ $sectionName }}</span></span>
            @foreach($sectionItems as $item)
            @if($item['route'] === 'admin.room-operations')
                <?php $operationsActive = request()->routeIs('admin.room-operations', 'admin.room-operations.*', 'admin.rooms.checklist'); ?>
                <div class="nav-branch" @if($operationsActive) data-active @endif>
                    <button class="nav-item" type="button" data-tooltip="Room operations" aria-label="Room operations" aria-controls="cs-ops-submenu" aria-expanded="{{ $operationsActive ? 'true' : 'false' }}">
                        @include('admin.partials.sidebar-icon', ['route' => $item['route']])
                        <span class="cs-label">Room operations</span>
                        <svg class="nav-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="nav-submenu" id="cs-ops-submenu" @unless($operationsActive) inert @endunless>
                        <div class="nav-submenu-clip">
                            <ul class="nav-sub-list" aria-label="Room operations">
                                @foreach(['queue' => 'Work queue', 'checklists' => 'Room checkup', 'missing-items' => 'Missing items log'] as $view => $label)
                                    @php
                                        $active = (request()->routeIs('admin.room-operations') && request()->query('view', 'queue') === $view)
                                            || ($view === 'checklists' && request()->routeIs('admin.rooms.checklist', 'admin.room-operations.checkups.show'));
                                    @endphp
                                    <li><a @class(['nav-sub-item', 'active' => $active]) @if($active) aria-current="page" @endif title="{{ $label }}" href="{{ route('admin.room-operations', $view === 'queue' ? [] : ['view' => $view]) }}">{{ $label }}</a></li>
                                @endforeach
                                <li><a @class(['nav-sub-item', 'active' => request()->routeIs('admin.room-operations.damage*')]) @if(request()->routeIs('admin.room-operations.damage*')) aria-current="page" @endif title="Property Damage Report" href="{{ route('admin.room-operations.damage') }}">Property Damage Report</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
                @continue
            @endif
            @php
                $active = request()->routeIs($item['route'], $item['route'].'.*')
                    || ($item['route'] === 'admin.frontdesk' && request()->routeIs('admin.walk-ins.*', 'admin.arrivals'))
                    || ($item['route'] === 'admin.account' && request()->routeIs('admin.staff'));
                if ($item['route'] === 'admin.rooms' && request()->routeIs('admin.rooms.checklist') && $adminNavigation->contains('route', 'admin.room-operations')) {
                    $active = false;
                }
                $label = $item['route'] === 'admin.decision-support' ? 'CAROL' : $item['label'];
            @endphp
            <a @class(['nav-item', 'active' => $active]) @if($active) aria-current="page" @endif href="{{ route($item['route']) }}" data-tooltip="{{ $item['label'] }}" aria-label="{{ $item['label'] }}">@include('admin.partials.sidebar-icon', ['route' => $item['route']])<span class="cs-label">{{ $label }}</span></a>
            @endforeach
        @endforeach
    </nav>
    <div class="cs-footer">
    <nav class="admin-nav" aria-label="Staff notifications">
        <a href="{{ route('admin.notifications') }}" data-tooltip="Notifications" title="Notifications" aria-label="Notifications" @if(request()->routeIs('admin.notifications')) class="active" aria-current="page" @endif>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/></svg>
            <span class="cs-label">Notifications</span>
            <span class="admin-notification-badge" data-admin-notification-count @if(!$unreadNotifications) hidden @endif aria-label="{{ $unreadNotifications === 100 ? '100 or more' : $unreadNotifications }} unread">{{ $unreadNotifications === 100 ? '99+' : $unreadNotifications }}</span>
        </a>
    </nav>
    <button class="admin-theme-toggle" type="button" data-admin-theme-toggle data-tooltip="Dark mode" title="Dark mode" role="switch" aria-label="Dark mode" aria-checked="false">
        <span class="cs-label" data-admin-theme-label>Dark mode</span>
        <svg class="cs-theme-sun" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></svg>
        <svg class="cs-theme-moon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 15A9 9 0 0 1 9 3.2 9 9 0 1 0 20.8 15Z"/></svg>
        <span class="theme-switch-track" aria-hidden="true"><span class="theme-switch-thumb"><svg viewBox="0 0 24 24"></svg></span></span>
    </button>
    <form method="POST" action="{{ route('logout') }}" class="admin-logout">@csrf<button class="logout-button" type="submit" data-tooltip="Log out" title="Log out" aria-label="Log out"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h6m3-13 5 5-5 5m-5-5h10"/></svg><span class="cs-label">Log out</span></button></form>
    </div>
</aside>
<span class="cs-rail-tooltip" data-cs-tooltip hidden aria-hidden="true"></span>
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
        const branch = document.querySelector('.nav-branch');
        if (!branch) return;
        const trigger = branch.querySelector('.nav-item');
        const submenu = branch.querySelector('.nav-submenu');
        const root = document.documentElement;
        const desktop = matchMedia('(min-width: 1024px)');
        const key = 'carolina-room-operations-open';
        const collapsed = () => desktop.matches && root.classList.contains('cs-rail-collapsed');
        let inlineOpen = branch.hasAttribute('data-active');
        try { inlineOpen ||= localStorage.getItem(key) === 'true'; } catch {}

        const update = (open) => {
            trigger.setAttribute('aria-expanded', String(open));
            submenu.inert = !open;
        };
        const sync = () => {
            if (collapsed()) {
                if (!submenu.hasAttribute('popover')) submenu.setAttribute('popover', 'auto');
                update(submenu.matches(':popover-open'));
            } else {
                if (submenu.matches(':popover-open')) submenu.hidePopover();
                submenu.removeAttribute('popover');
                update(inlineOpen);
            }
        };
        trigger.addEventListener('click', () => {
            if (!collapsed()) {
                inlineOpen = !inlineOpen;
                try { localStorage.setItem(key, String(inlineOpen)); } catch {}
                update(inlineOpen);
                return;
            }
            if (submenu.matches(':popover-open')) {
                submenu.hidePopover();
                trigger.focus();
                return;
            }
            const tip = document.querySelector('[data-cs-tooltip]');
            if (tip) tip.hidden = true;
            submenu.inert = false;
            submenu.showPopover({ source: trigger });
            const rect = trigger.getBoundingClientRect();
            const rail = trigger.closest('.cs-sidebar').getBoundingClientRect();
            const offset = parseFloat(getComputedStyle(root).getPropertyValue('--space-2'));
            submenu.style.left = rail.right + offset + 'px';
            submenu.style.top = Math.max(offset, Math.min(rect.top, innerHeight - submenu.offsetHeight - offset)) + 'px';
            update(true);
            (submenu.querySelector('[aria-current="page"]') ?? submenu.querySelector('a'))?.focus();
        });
        submenu.addEventListener('toggle', () => {
            if (collapsed()) update(submenu.matches(':popover-open'));
        });
        submenu.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || !submenu.matches(':popover-open')) return;
            event.preventDefault();
            submenu.hidePopover();
            trigger.focus();
        });
        new MutationObserver(sync).observe(root, { attributes: true, attributeFilter: ['class'] });
        desktop.addEventListener('change', sync);
        sync();
    })();
</script>
