<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111a2b">
    <title>@yield('title', 'IT Technician Dashboard') · Axora</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/general-user.css') }}">
    <link rel="stylesheet" href="{{ asset('css/it-technician-dashboard.css') }}">
</head>
<body>
<div class="admin-shell general-user-dashboard it-technician-dashboard">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('it.dashboard') }}">
            <span class="brand-mark" aria-hidden="true">A</span>
            <span class="brand-copy"><strong>Ax<span>ora</span></strong><small>IT OPERATIONS</small></span>
        </a>
        <nav class="main-nav" aria-label="IT technician navigation">
            <div class="sidebar-section-label">WORKSPACE</div>
            <a class="nav-link" href="{{ route('it.dashboard') }}">Dashboard</a>
            <a class="nav-link" href="{{ route('it.dashboard') }}#asset-overview">IT Asset Overview</a>
            <a class="nav-link it-subnav" href="{{ route('it.dashboard', ['status' => '']) }}#asset-overview">All IT Assets</a>
            <a class="nav-link it-subnav" href="{{ route('it.dashboard', ['status' => 'assigned']) }}#asset-overview">Assigned IT Assets</a>
            <a class="nav-link it-subnav" href="{{ route('it.dashboard', ['status' => 'available']) }}#asset-overview">Available IT Assets</a>
            <div class="sidebar-section-label sidebar-section-spaced">TECHNICAL INSPECTION</div>
            <a class="nav-link" href="{{ route('it.dashboard') }}#inspection-records">Inspection Records</a>
            <a class="nav-link" href="{{ route('it.dashboard') }}#asset-overview">Update Asset Condition</a>
            <div class="sidebar-section-label sidebar-section-spaced">MAINTENANCE</div>
            <a class="nav-link" href="{{ route('operations.maintenance') }}">Maintenance Requests</a>
            <a class="nav-link it-subnav" href="{{ route('operations.maintenance', ['status' => 'requested']) }}">Pending Maintenance</a>
            <a class="nav-link it-subnav" href="{{ route('operations.maintenance', ['status' => 'in_progress']) }}">In Progress</a>
            <a class="nav-link it-subnav" href="{{ route('operations.maintenance', ['status' => 'completed']) }}">Completed Maintenance</a>
            <a class="nav-link" href="{{ route('operations.history') }}">Asset History</a>
            <a class="nav-link" href="{{ route('it.reports') }}">IT Reports</a>
            <div class="sidebar-section-label sidebar-section-spaced">ACCOUNT</div>
            <a class="nav-link" href="{{ route('it.dashboard') }}#my-profile">My Profile</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-user">
                @if ($avatarUrl)
                    <img class="user-avatar general-sidebar-avatar" src="{{ $avatarUrl }}" alt="">
                @else
                    <span class="user-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                @endif
                <div class="user-details"><strong>{{ $user->name }}</strong><small>IT Technician</small></div>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Log out</button></form>
        </div>
    </aside>
    <main class="main-panel">
        <header class="topbar">
            <div class="topbar-left">
                <button class="icon-button menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="sidebar">☰</button>
                <div class="breadcrumbs"><span>IT Operations</span><span class="breadcrumb-slash">/</span><strong>@yield('breadcrumb', 'Dashboard')</strong></div>
            </div>
            <div class="topbar-right"><div class="topbar-actions">@include('components.theme-toggle')<span class="it-role-badge">Technician access</span></div></div>
        </header>
        <div class="page-content general-user-page it-page">
            @if (session('status'))<div class="management-alert" role="status">{{ session('status') }}</div>@endif
            @if ($errors->any())
                <div class="management-alert management-alert-error" role="alert">
                    <strong>Please review the form:</strong>
                    <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
            <footer class="page-footer"><span>© {{ now()->year }} Axora</span><span>IT asset monitoring · Authorized technician access</span></footer>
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
