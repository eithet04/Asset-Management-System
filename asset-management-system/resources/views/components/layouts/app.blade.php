@props([
    'title',
    'section' => null,
    'contentClass' => '',
])

@php
    $user = auth()->user();
    $role = $user->role?->slug;
    $searchUrl = match ($role) {
        \App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_ASSET_CONTROLLER => route('operations.assets'),
        default => null,
    };

    // The breadcrumb follows the sidebar: a page inside a menu group shows that group's name,
    // a top-level page (Dashboard, Notifications) shows just its title.
    $menu = \App\Support\Navigation::for($user);
    $section = \App\Support\Navigation::activeGroupLabel($menu)
        ?? (\App\Support\Navigation::activeIsTopLevel($menu) ? null : $section);
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f1726">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <title>{{ $title }} · Axora</title>
    <script>try { if (localStorage.getItem('axora-theme') === 'dark') { document.documentElement.dataset.theme = 'dark'; } } catch (error) {}</script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body class="app-body">
    <a class="app-skip-link" href="#main-content">Skip to content</a>

    <div class="app-shell">
        <x-sidebar :menu="$menu" />
        <div class="app-backdrop" data-sidebar-close hidden></div>

        <div class="app-main">
            <header class="app-topbar">
                <button class="app-icon-button app-menu-button" type="button" data-sidebar-open aria-controls="app-sidebar" aria-expanded="false" aria-label="Open menu">
                    <x-icon name="menu" />
                </button>

                <nav class="app-breadcrumb" aria-label="Breadcrumb">
                    @if ($section)
                        <span>{{ $section }}</span>
                        <x-icon name="chevron-right" class="icon app-breadcrumb-sep" />
                    @endif
                    <strong>{{ $title }}</strong>
                </nav>

                @if ($searchUrl)
                    <form class="app-search" method="GET" action="{{ $searchUrl }}" role="search">
                        <x-icon name="search" />
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search assets by code, name or serial" aria-label="Search assets" data-global-search>
                        <kbd>Ctrl K</kbd>
                    </form>
                @endif

                <div class="app-topbar-actions">
                    <button class="app-icon-button" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode">
                        <x-icon name="moon" data-theme-icon="moon" />
                        <x-icon name="sun" data-theme-icon="sun" />
                    </button>
                </div>
            </header>

            <main id="main-content" class="app-content {{ $contentClass }}" tabindex="-1">
                {{ $slot }}
            </main>
        </div>
    </div>

    <x-confirm-dialog />
</body>
</html>
