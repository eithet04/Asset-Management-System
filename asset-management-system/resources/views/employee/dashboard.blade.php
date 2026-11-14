<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111a2b">
    <title>My workspace · Axora</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="admin-shell employee-dashboard">
        <aside class="sidebar" id="sidebar">
            <a class="brand" href="{{ route('employee.dashboard') }}"><span class="brand-mark" aria-hidden="true">A</span><span class="brand-copy"><strong>Ax<span>ora</span></strong><small>EMPLOYEE WORKSPACE</small></span></a>
            <nav class="main-nav" aria-label="Employee navigation">
                <div class="sidebar-section-label">WORKSPACE</div>
                <a class="nav-link active" href="{{ route('employee.dashboard') }}">Dashboard</a>
                <a class="nav-link" href="#my-assets">My Assets</a>
                <a class="nav-link" href="#asset-request">Asset Request</a>
                <a class="nav-link" href="{{ route('employee.requests') }}">My Requests</a>
                <a class="nav-link" href="#return-request">Return Request</a>
                <a class="nav-link" href="{{ route('employee.notifications') }}">Notifications @if ($unreadNotificationCount) ({{ $unreadNotificationCount }}) @endif</a>
                <a class="nav-link" href="#my-profile">My Profile</a>
            </nav>
            <div class="sidebar-bottom"><div class="sidebar-user"><span class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><div class="user-details"><strong>{{ auth()->user()->name }}</strong><small>Employee</small></div></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Sign out</button></form></div>
        </aside>
        <main class="main-panel">
            <header class="topbar"><div class="topbar-left"><button class="icon-button menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="sidebar">☰</button><div class="breadcrumbs"><span>Workspace</span><span class="breadcrumb-slash">/</span><strong>Dashboard</strong></div></div><div class="topbar-right">@include('components.theme-toggle')<div class="user-profile-trigger"><div class="user-info"><span class="user-name">{{ auth()->user()->name }}</span><span class="user-role">Employee</span></div><span class="user-avatar topbar-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span></div></div></header>
            <div class="page-content employee-page">
                <section class="page-heading"><div><p class="eyebrow">EMPLOYEE SELF-SERVICE</p><h1>Welcome back, {{ auth()->user()->name }}</h1><p class="page-subtitle">Your assigned equipment and requests at a glance.</p></div><a class="button button-primary" href="#asset-request">Request an asset</a></section>
                @if (session('status'))<div class="management-alert" role="status">{{ session('status') }}</div>@endif
                @if ($errors->any())<div class="management-alert management-alert-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                <section class="employee-stats" aria-label="My workspace summary">
                    <article class="employee-stat employee-stat-blue"><div class="employee-stat-icon">▣</div><div><p>My Assigned Assets</p><strong>{{ $assignedAssets->count() }} <span>units</span></strong></div></article>
                    <article class="employee-stat employee-stat-orange"><div class="employee-stat-icon">◷</div><div><p>Pending Requests</p><strong>{{ $pendingRequestCount }}</strong></div></article>
                    <article class="employee-stat employee-stat-green"><div class="employee-stat-icon">✓</div><div><p>Approved Requests</p><strong>{{ $approvedRequestCount }}</strong></div></article>
                </section>
                <section class="inventory-section employee-assets-section" id="my-assets"><div class="section-heading"><div><h2>My assigned assets</h2><p>Assets currently assigned to your account.</p></div></div><div class="inventory-card"><div class="table-scroll"><table class="asset-table employee-table"><thead><tr><th>Asset Code</th><th>Asset Name</th><th>Category</th><th>Brand</th><th>Model</th><th>Serial Number</th><th>Assignment Date</th><th>Condition</th><th>Status</th><th>Location</th></tr></thead><tbody>
                    @forelse ($assignedAssets as $asset)<tr><td>{{ $asset->asset_code }}</td><td>{{ $asset->name }}</td><td>{{ $asset->category?->name ?? '—' }}</td><td>{{ $asset->brand ?? '—' }}</td><td>{{ $asset->model ?? '—' }}</td><td>{{ $asset->serial_number ?? '—' }}</td><td>{{ $asset->assignments->first()?->assigned_at?->format('M j, Y') ?? '—' }}</td><td>{{ ucfirst($asset->condition) }}</td><td>{{ ucfirst(str_replace('_', ' ', $asset->status)) }}</td><td>{{ $asset->location?->name ?? '—' }}</td></tr>@empty<tr><td colspan="10">No assets are currently assigned to your account.</td></tr>@endforelse
                </tbody></table></div></div></section>
                <section class="inventory-section" id="asset-request"><div class="section-heading"><div><h2>Asset Request</h2><p>Tell your manager what equipment you need and why.</p></div></div><div class="inventory-card"><form class="management-create-form" method="POST" action="{{ route('employee.requests.store') }}">@csrf
                    <label class="form-field">Asset Category<select name="category_id"><option value="">Select a category</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                    <label class="form-field">Requested Asset<input name="requested_asset" value="{{ old('requested_asset') }}" required maxlength="255" placeholder="Asset or equipment name"></label>
                    <label class="form-field">Business Reason<textarea name="business_reason" required minlength="10" maxlength="3500">{{ old('business_reason') }}</textarea></label>
                    <label class="form-field">Additional Remarks<textarea name="additional_remarks" maxlength="1000">{{ old('additional_remarks') }}</textarea></label><button class="button button-primary" type="submit">Submit request</button>
                </form></div></section>
                <section class="inventory-section" id="return-request"><div class="section-heading"><div><h2>Return Request</h2><p>Choose one of your assigned assets and explain why you are returning it.</p></div></div><div class="inventory-card"><form class="management-create-form" method="POST" action="{{ route('employee.returns.store') }}">@csrf
                    <label class="form-field">Assigned Asset<select name="assignment_id" required><option value="">Select an assigned asset</option>@foreach ($assignedAssets as $asset)@if ($asset->assignments->first())<option value="{{ $asset->assignments->first()->id }}">{{ $asset->asset_code }} · {{ $asset->name }}</option>@endif @endforeach</select></label><label class="form-field">Return Reason<textarea name="return_reason" required minlength="5" maxlength="2000"></textarea></label><button class="button button-primary" type="submit">Submit return request</button>
                </form></div></section>
                <section class="inventory-section"><div class="section-heading"><div><h2>Recent Activities</h2><p>Recent updates for your assigned assets.</p></div></div><div class="inventory-card"><div class="table-scroll"><table class="asset-table"><thead><tr><th>Date</th><th>Asset</th><th>Activity</th><th>Details</th></tr></thead><tbody>@forelse ($recentActivities as $activity)<tr><td>{{ $activity->occurred_at?->format('M j, Y H:i') }}</td><td>{{ $activity->asset?->asset_code }} · {{ $activity->asset?->name }}</td><td>{{ ucfirst(str_replace('_', ' ', $activity->action_type)) }}</td><td>{{ $activity->description }}</td></tr>@empty<tr><td colspan="4">No recent asset activity.</td></tr>@endforelse</tbody></table></div></div></section>
                <section class="inventory-section employee-profile-section" id="my-profile">
                    <div class="section-heading"><div><h2>My Profile</h2><p>Your employee account details.</p></div></div>
                    <div class="inventory-card employee-profile-card">
                        <div class="employee-profile-identity">
                            <span class="employee-profile-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                            <div class="employee-profile-name"><h3>{{ auth()->user()->name }}</h3><p>{{ auth()->user()->employee?->job_title ?? 'Employee' }}</p></div>
                            <span class="employee-profile-badge">Active account</span>
                        </div>
                        <div class="employee-profile-details">
                            <div class="employee-profile-detail"><span>Email address</span><strong>{{ auth()->user()->email }}</strong></div>
                            <div class="employee-profile-detail"><span>Department</span><strong>{{ auth()->user()->employee?->department?->name ?? 'Not assigned' }}</strong></div>
                        </div>
                        <p class="employee-profile-help"><span aria-hidden="true">i</span> Need help with an assigned asset? Contact your manager.</p>
                    </div>
                </section>
                <footer class="page-footer"><span>© {{ now()->year }} Axora</span><span>Your workspace · Private to your account</span></footer>
            </div>
        </main>
    </div>
    <script>
    </script>
</body>
</html>
