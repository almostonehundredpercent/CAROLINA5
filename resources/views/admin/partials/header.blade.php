<?php
    $staff = auth()->user();
    $allowed = fn ($ability) => \App\Support\AdminPermissions::allows($staff, $ability);
    $initials = collect(preg_split('/\s+/', trim($staff->name)))->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
?>
<header class="staff-topbar" role="banner" data-staff-header
    data-search-url="{{ route('admin.search') }}" data-notifications-url="{{ route('admin.notifications.preview') }}"
    data-user="{{ $staff->id }}">
    <div class="staff-topbar-start">
        <button class="hdr-btn staff-icon-button staff-drawer-button" type="button" data-staff-drawer aria-controls="staff-sidebar-drawer" aria-expanded="false" aria-label="Open staff navigation"><x-admin.header-icon name="menu" /></button>
        <button class="hdr-btn staff-icon-button cs-collapse" type="button" data-cs-collapse aria-controls="cs-sidebar" aria-expanded="true" aria-label="Collapse sidebar" title="Collapse sidebar"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/><path class="cs-collapse-arrow" d="m16 9-3 3 3 3"/></svg></button>
        <nav class="staff-breadcrumb" aria-label="Breadcrumb">
            <span>{{ $section ?? 'Front desk' }}</span><span aria-hidden="true">/</span><strong aria-current="page">@yield('pageTitle')</strong>
        </nav>
    </div>
    <button class="hdr-btn staff-icon-button staff-search-toggle" type="button" data-staff-search-toggle aria-controls="staff-search" aria-expanded="false" aria-label="Search"><x-admin.header-icon name="search" /></button>
    <div class="staff-search" id="staff-search">
        <div class="staff-search-field">
            <x-admin.header-icon name="search" />
            <input type="search" role="combobox" aria-label="Search guests, bookings, rooms" aria-expanded="false" aria-controls="staff-search-results" aria-autocomplete="list" autocomplete="off" maxlength="80" placeholder="Search guests, bookings, rooms...">
            <kbd>/</kbd>
            <button type="button" class="hdr-btn staff-icon-button staff-search-close" data-staff-search-close aria-label="Close search"><x-admin.header-icon name="close" /></button>
        </div>
        <div class="staff-popover staff-search-results" hidden>
            <p role="status" data-search-status></p>
            <div id="staff-search-results" role="listbox" aria-label="Search results"></div>
        </div>
    </div>
    <div class="staff-topbar-end">
        <div class="staff-menu staff-quick-add">
            <button type="button" class="hdr-btn staff-icon-button staff-quick-button" title="New" aria-label="New" data-staff-menu aria-haspopup="menu" aria-expanded="false" aria-controls="staff-quick-menu"><x-admin.header-icon name="plus" /></button>
            <div class="staff-popover" id="staff-quick-menu" role="menu" hidden>
                @if($allowed('frontdesk'))<a role="menuitem" href="{{ route('admin.walk-ins.create') }}">New walk-in</a>@endif
                @if($allowed('bookings'))<a role="menuitem" href="{{ route('booking.start') }}">New booking</a>@endif
                @if($allowed('room_operations'))<a role="menuitem" href="{{ route('admin.room-operations.damage') }}#damage-room">Report damage</a>@endif
                @if($allowed('inventory'))<a role="menuitem" href="{{ route('admin.inventory') }}#add-stock-item">Add inventory item</a>@endif
            </div>
        </div>
        <time class="staff-clock" data-staff-clock></time>
        <div class="staff-menu">
            <button type="button" class="hdr-btn staff-icon-button staff-bell" aria-label="Notifications" data-staff-menu aria-haspopup="menu" aria-expanded="false" aria-controls="staff-notification-menu">
                <x-admin.header-icon name="bell" /><span class="staff-unread" data-staff-unread hidden></span>
            </button>
            <div class="staff-popover staff-notification-menu" id="staff-notification-menu" role="menu" aria-label="Notifications" hidden>
                <p role="status" data-notification-status></p>
                <div data-staff-notification-items></div>
                <div class="staff-notification-footer">
                    <form action="{{ route('admin.notifications.read-all') }}" method="POST" data-staff-read-all>
                        @csrf
                        <button type="submit" role="menuitem">Mark all as read</button>
                    </form>
                    <a role="menuitem" href="{{ route('admin.notifications') }}">View all</a>
                </div>
            </div>
        </div>
        <div class="staff-menu">
            <button type="button" class="hdr-btn staff-profile" aria-label="Profile menu" data-staff-menu aria-haspopup="menu" aria-expanded="false" aria-controls="staff-profile-menu">
                <span class="staff-avatar">{{ $initials }}</span>
                <span class="staff-profile-name"><strong>{{ $staff->name }}</strong><small>{{ Str::headline(\App\Support\AdminPermissions::role($staff)) }}</small></span>
                <x-admin.header-icon name="chevron" />
            </button>
            <div class="staff-popover" id="staff-profile-menu" role="menu" hidden>
                @if($allowed('account'))<a role="menuitem" href="{{ route('admin.account') }}">Account settings</a>@endif
                @if($allowed('activity'))<a role="menuitem" href="{{ route('admin.activity') }}">Activity log</a>@endif
                <button type="button" role="menuitemcheckbox" aria-checked="false" data-header-theme>Dark mode <span aria-hidden="true" data-theme-state></span></button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" role="menuitem" class="staff-logout">Log out</button>
                </form>
            </div>
        </div>
    </div>
</header>
@push('scripts')
<dialog class="staff-sidebar-drawer" id="staff-sidebar-drawer" aria-label="Staff navigation">
    <button type="button" class="hdr-btn staff-icon-button" data-staff-drawer-close aria-label="Close navigation"><x-admin.header-icon name="close" /></button>
</dialog>
@endpush
<script>
(() => {
    const card = document.currentScript.closest('.staff-header-card');
    const tools = card.querySelector('.staff-topbar');
    const crumb = tools.querySelector('[aria-current="page"]');
    const original = crumb.textContent;
    let markerObserver;
    const size = new ResizeObserver(([entry]) => {
        card.style.setProperty('--row2-h', entry.borderBoxSize[0].blockSize + 'px');
    });
    function bind() {
        const row = card.querySelector('.staff-page-header');
        if (row) size.observe(row);
        markerObserver?.disconnect();
        markerObserver = new IntersectionObserver(([entry]) => {
            const stuck = entry.boundingClientRect.bottom <= entry.rootBounds.top;
            card.classList.toggle('is-stuck', stuck);
            crumb.textContent = stuck ? row?.querySelector('h1')?.textContent.trim() || original : original;
        }, { rootMargin: '-' + getComputedStyle(tools).top + ' 0px 0px' });
        markerObserver.observe(card.querySelector('.staff-pin-marker'));
    }
    document.addEventListener('DOMContentLoaded', () => {
        bind();
        matchMedia('(max-width: 639px)').addEventListener('change', bind);
        const parent = card.parentElement;
        if (!parent.matches('[data-bookings],[data-overview]')) return;
        // AJAX replaces the results root. Retain the live tools and their listeners.
        new MutationObserver(() => {
            const incoming = parent.querySelector(':scope > .staff-header-card');
            if (!incoming || incoming === card) return;
            size.disconnect();
            card.querySelector('.staff-page-header').replaceWith(incoming.querySelector('.staff-page-header'));
            incoming.replaceWith(card);
            bind();
        }).observe(parent, {childList:true});
    });
})();
</script>
