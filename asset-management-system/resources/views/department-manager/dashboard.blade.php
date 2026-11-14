<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111a2b">
    <title>{{ $department->name }} Department · Axora</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="admin-shell manager-dashboard">
        <aside class="sidebar" id="sidebar">
            <a class="brand" href="{{ route('department.dashboard') }}"><span class="brand-mark" aria-hidden="true">A</span><span class="brand-copy"><strong>Ax<span>ora</span></strong><small>DEPARTMENT WORKSPACE</small></span></a>
            <nav class="main-nav" aria-label="Department manager navigation">
                <div class="sidebar-section-label">WORKSPACE</div>
                <a class="nav-link active" href="{{ route('department.dashboard') }}" aria-current="page"><span>Dashboard</span></a>
                <a class="nav-link" href="{{ route('operations.status') }}"><span>Department Assets</span></a>
                <a class="nav-link" href="{{ route('operations.people') }}"><span>Employee Assets</span></a>
                <a class="nav-link" href="{{ route('operations.requests') }}"><span>Asset Requests</span>@if ($pendingRequestCount > 0)<span class="nav-count">{{ $pendingRequestCount }}</span>@endif</a>
                <a class="nav-link" href="{{ route('operations.transfers') }}"><span>Asset Transfers</span></a>
                <a class="nav-link" href="{{ route('operations.reports') }}"><span>Reports</span></a>
                <a class="nav-link" href="{{ route('operations.notifications') }}"><span>Notifications</span>@if ($unreadNotificationCount > 0)<span class="nav-count">{{ $unreadNotificationCount }}</span>@endif</a>
                <a class="nav-link" href="#profile"><span>My Profile</span></a>
            </nav>
            <div class="sidebar-bottom"><div class="sidebar-user"><span class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><div class="user-details"><strong>{{ auth()->user()->name }}</strong><small>Department Manager</small></div></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Sign out</button></form></div>
        </aside>
        <main class="main-panel">
            <header class="topbar"><div class="topbar-left"><button class="icon-button menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="sidebar">☰</button><div class="breadcrumbs"><span>{{ $department->name }}</span><span class="breadcrumb-slash">/</span><strong>Dashboard</strong></div></div><div class="topbar-right">@include('components.theme-toggle')<div class="user-profile-trigger"><div class="user-info"><span class="user-name">{{ auth()->user()->name }}</span><span class="user-role">Department Manager</span></div><span class="user-avatar topbar-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span></div></div></header>
            <div class="page-content manager-page">
                <section class="page-heading"><div><p class="eyebrow">DEPARTMENT WORKSPACE</p><h1>{{ $department->name }}</h1><p class="page-subtitle">Department assets, employee allocations, and requests in one place.</p></div></section>
                @if (session('status'))<div class="management-alert" role="status">{{ session('status') }}</div>@endif
                <section class="stats-grid manager-stats" aria-label="Department asset summary">
                    <article class="manager-stat manager-stat-blue"><p class="stat-label">Total Department Assets</p><strong class="stat-value">{{ $assets->count() }}</strong></article>
                    <article class="manager-stat"><p class="stat-label">Available Assets</p><strong class="stat-value">{{ $assets->where('status', 'available')->count() }}</strong></article>
                    <article class="manager-stat"><p class="stat-label">Assigned Assets</p><strong class="stat-value">{{ $assets->where('status', 'assigned')->count() }}</strong></article>
                    <article class="manager-stat"><p class="stat-label">Under Maintenance</p><strong class="stat-value">{{ $assets->where('status', 'under_maintenance')->count() }}</strong></article>
                    <article class="manager-stat"><p class="stat-label">Damaged Assets</p><strong class="stat-value">{{ $assets->where('status', 'damaged')->count() }}</strong></article>
                    <a class="manager-stat" href="{{ route('operations.requests') }}"><p class="stat-label">Pending Asset Requests</p><strong class="stat-value">{{ $pendingRequestCount }}</strong></a>
                </section>

                <section class="management-section department-dashboard-section">
                    <div class="management-section-heading"><div><h2>Department Assets</h2><p>Assets assigned to this department and assets returned to its pool.</p></div><a class="button button-secondary" href="{{ route('operations.status') }}">View department assets</a></div>
                    <div class="management-table-wrap"><table class="management-table"><thead><tr><th>Asset Code</th><th>Asset Name</th><th>Category</th><th>Current Holder</th><th>Location</th><th>Condition</th><th>Status</th></tr></thead><tbody>
                        @forelse ($assets->take(8) as $asset)
                            <tr><td>{{ $asset->asset_code }}</td><td>{{ $asset->name }}</td><td>{{ $asset->category?->name ?? '—' }}</td><td>{{ $asset->currentEmployee ? trim($asset->currentEmployee->first_name.' '.$asset->currentEmployee->last_name) : 'Available' }}</td><td>{{ $asset->location?->name ?? '—' }}</td><td>{{ ucfirst($asset->condition) }}</td><td>{{ ucfirst(str_replace('_', ' ', $asset->status)) }}</td></tr>
                        @empty
                            <tr><td colspan="7">No assets are currently recorded for this department.</td></tr>
                        @endforelse
                    </tbody></table></div>
                </section>

                <section class="management-section department-dashboard-section">
                    <div class="management-section-heading"><div><h2>Recent Asset Requests</h2><p>{{ $pendingRequestCount }} pending request(s) from your department.</p></div><a class="button button-secondary" href="{{ route('operations.requests') }}">Review requests</a></div>
                    <div class="management-table-wrap"><table class="management-table"><thead><tr><th>Employee</th><th>Requested Item and Reason</th><th>Status</th><th>Review Details</th></tr></thead><tbody>
                        @forelse ($recentRequests as $assetRequest)
                            <tr><td>{{ $assetRequest->requester?->name }}<br><span class="management-note">{{ $assetRequest->requester?->email }}</span></td><td>{{ $assetRequest->category?->name ?? 'Any category' }}<br>{{ $assetRequest->business_reason }}</td><td>{{ ucfirst($assetRequest->status) }}</td><td>{{ $assetRequest->reviewedBy?->name ?? 'Awaiting review' }}<br>{{ $assetRequest->reviewer_remarks ?? '—' }}</td></tr>
                        @empty
                            <tr><td colspan="4">There are no department requests yet.</td></tr>
                        @endforelse
                    </tbody></table></div>
                </section>

                <section class="management-section department-dashboard-section" id="profile">
                    <div class="management-section-heading"><div><h2>My Profile</h2><p>Your account and department details.</p></div></div>
                    <div class="inventory-card employee-profile-card"><div class="employee-profile-identity"><span class="employee-profile-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><div class="employee-profile-name"><h3>{{ auth()->user()->name }}</h3><p>Department Manager</p></div></div><div class="employee-profile-details"><div class="employee-profile-detail"><span>Email address</span><strong>{{ auth()->user()->email }}</strong></div><div class="employee-profile-detail"><span>Department</span><strong>{{ $profileEmployee?->department?->name ?? $department->name }}</strong></div></div></div>
                </section>
                <footer class="page-footer"><span>© {{ now()->year }} Axora</span><span>Department workspace · {{ $department->name }}</span></footer>
            </div>
        </main>
    </div>
</body>
</html>
