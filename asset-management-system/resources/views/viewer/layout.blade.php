<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111a2b">
    <title>@yield('title', 'Viewer Dashboard') · Axora</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/general-user.css') }}">
    <link rel="stylesheet" href="{{ asset('css/viewer-dashboard.css') }}">
</head>
<body>
<div class="admin-shell general-user-dashboard viewer-dashboard">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('viewer.dashboard') }}"><span class="brand-mark" aria-hidden="true">A</span><span class="brand-copy"><strong>Ax<span>ora</span></strong><small>ASSET INSIGHTS</small></span></a>
        <nav class="main-nav" aria-label="Viewer navigation">
            <div class="sidebar-section-label">WORKSPACE</div>
            <a class="nav-link" href="{{ route('viewer.dashboard') }}">Dashboard</a>
            <a class="nav-link" href="{{ route('viewer.dashboard') }}#asset-overview">Asset Overview</a>
            <a class="nav-link" href="{{ route('viewer.dashboard') }}#asset-overview">Asset Details</a>
            <a class="nav-link" href="{{ route('viewer.dashboard') }}#asset-categories">Asset Categories</a>
            <a class="nav-link" href="{{ route('viewer.dashboard') }}#departments">Departments</a>
            <a class="nav-link" href="{{ route('viewer.dashboard') }}#locations">Locations</a>
            <div class="sidebar-section-label viewer-nav-secondary">ACCOUNT</div>
            <a class="nav-link" href="{{ route('viewer.dashboard') }}#my-profile">My Profile</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-user">
                @if ($avatarUrl)<img class="user-avatar general-sidebar-avatar" src="{{ $avatarUrl }}" alt="">@else<span class="user-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span>@endif
                <div class="user-details"><strong>{{ $user->name }}</strong><small>Viewer · Read only</small></div>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Log out</button></form>
        </div>
    </aside>
    <main class="main-panel">
        <header class="topbar">
            <div class="topbar-left"><button class="icon-button menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="sidebar">☰</button><div class="breadcrumbs"><span>Asset insights</span><span class="breadcrumb-slash">/</span><strong>@yield('breadcrumb', 'Dashboard')</strong></div></div>
            <div class="topbar-right"><div class="topbar-actions">@include('components.theme-toggle')<span class="viewer-readonly-badge">Read only</span>@if ($avatarUrl)<img class="general-header-avatar" src="{{ $avatarUrl }}" alt="Profile photo">@else<span class="user-avatar topbar-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span>@endif</div></div>
        </header>
        <div class="page-content general-user-page viewer-page">
            @if (session('status'))<div class="management-alert" role="status">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="management-alert management-alert-error" role="alert"><strong>Please review the form:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
            <footer class="page-footer"><span>© {{ now()->year }} Axora</span><span>Company asset information · Read-only access</span></footer>
        </div>
    </main>
</div>
<script>
    document.querySelectorAll('[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-loading-button]');
            if (!button) return;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.querySelector('[data-button-label]').textContent = 'Loading…';
        });
    });
</script>
</body>
</html>
