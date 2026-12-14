<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&amp;family=Poppins:wght@600;700&amp;display=swap">
    <title>@yield('documentTitle', 'Carolina Admin')</title>
    <script>
        (() => {
            const root = document.documentElement;
            let theme;
            let sidebarPreference;
            try {
                theme = localStorage.getItem('carolina-theme');
                sidebarPreference = localStorage.getItem('carolina-sidebar-collapsed');
            } catch {}
            root.classList.toggle('cs-rail-collapsed', matchMedia('(min-width: 1024px)').matches &&
                (sidebarPreference === 'true' || (sidebarPreference !== 'false' && matchMedia('(max-width: 1279px)').matches)));
            root.classList.toggle('dark-mode', theme === 'dark' || (!theme && matchMedia('(prefers-color-scheme: dark)').matches));
        })();
    </script>
    @hasSection('roomOperationsStyles')
        <style>
            @layer base, components, pages, shell;
            @import url("{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}") layer(base);
            @import url("{{ asset('css/admin-core.css') }}?v={{ filemtime(public_path('css/admin-core.css')) }}") layer(base);
            @yield('roomOperationsStyles')
            @import url("{{ asset('css/room-operations.css') }}?v={{ filemtime(public_path('css/room-operations.css')) }}") layer(pages);
            @import url("{{ asset('css/admin-shell.css') }}?v={{ filemtime(public_path('css/admin-shell.css')) }}") layer(shell);
        </style>
        @stack('styles')
    @else
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-core.css') }}?v={{ filemtime(public_path('css/admin-core.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-shell.css') }}?v={{ filemtime(public_path('css/admin-shell.css')) }}">
    @endif
    <script defer src="{{ asset('js/theme-switch.js') }}?v={{ filemtime(public_path('js/theme-switch.js')) }}"></script>
    <script defer src="{{ asset('js/admin-shell.js') }}?v={{ filemtime(public_path('js/admin-shell.js')) }}"></script>
    <script defer src="{{ asset('js/admin-mobile-tables.js') }}?v={{ filemtime(public_path('js/admin-mobile-tables.js')) }}"></script>
    @if(\Illuminate\Support\Facades\Vite::isRunningHot() || (is_file(public_path('build/manifest.json')) && str_contains(file_get_contents(public_path('build/manifest.json')), '"resources/js/theme-transition.js"')))
        @vite('resources/js/theme-transition.js')
    @endif
</head>
<body @yield('bodyAttributes')>
    <a class="staff-skip" href="#staff-main">Skip to content</a>
    <div class="admin-shell cs-shell">
        @include('admin.partials.sidebar')
        <main id="staff-main" tabindex="-1" @hasSection('mainAttributes') @yield('mainAttributes') @else class="admin-main" @endif>
            <div class="admin-content">
                <div class="admin-page">
                    @unless(View::hasSection('staffHeaderRendered'))
                        <x-admin.page-header />
                    @endunless
                    @yield('content')
                </div>
            </div>
        </main>
    </div>
    @stack('scripts')
</body>
</html>
