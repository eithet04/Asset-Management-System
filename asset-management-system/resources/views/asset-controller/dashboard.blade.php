<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111a2b">
    <title>Asset Controller Dashboard · Axora</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="admin-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('asset-controller.dashboard') }}"><span class="brand-mark" aria-hidden="true">A</span><span class="brand-copy"><strong>Ax<span>ora</span></strong><small>ASSET OPERATIONS</small></span></a>
        <nav class="main-nav" aria-label="Asset Controller navigation">
            <div class="sidebar-section-label">WORKSPACE</div>
            <a class="nav-link active" href="{{ route('asset-controller.dashboard') }}"><span>Dashboard</span></a>
            <div class="sidebar-section-label sidebar-section-spaced">ASSET MANAGEMENT</div>
            <a class="nav-link" href="{{ route('operations.assets') }}"><span>All assets</span></a>
            <a class="nav-link" href="{{ route('operations.assets') }}#register-asset"><span>Register new asset</span></a>
            <a class="nav-link" href="{{ route('operations.categories') }}"><span>Asset categories</span></a>
            <div class="sidebar-section-label sidebar-section-spaced">DAILY OPERATIONS</div>
            <a class="nav-link" href="{{ route('operations.assignments') }}"><span>Assign asset</span></a>
            <a class="nav-link" href="{{ route('operations.assignments') }}#assignment-history"><span>Assignment history</span></a>
            <a class="nav-link" href="{{ route('operations.returns') }}"><span>Process return</span></a>
            <a class="nav-link" href="{{ route('operations.returns') }}#return-history"><span>Return history</span></a>
            <a class="nav-link" href="{{ route('operations.transfers') }}"><span>Transfer asset</span></a>
            <a class="nav-link" href="{{ route('operations.transfers') }}#transfer-history"><span>Transfer history</span></a>
            <a class="nav-link" href="{{ route('operations.status') }}"><span>Status &amp; condition</span></a>
            <a class="nav-link" href="{{ route('operations.history') }}"><span>Asset history</span></a>
            <a class="nav-link" href="{{ route('operations.reports') }}"><span>Reports</span></a>
            <a class="nav-link" href="{{ route('operations.notifications') }}"><span>Notifications</span></a>
            <a class="nav-link" href="#my-profile"><span>My profile</span></a>
        </nav>
        <div class="sidebar-bottom" id="my-profile">
            <div class="sidebar-user"><span class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><div class="user-details"><strong>{{ auth()->user()->name }}</strong><small>Asset Controller</small></div></div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Sign out</button></form>
        </div>
    </aside>
    <main class="main-panel">
        <header class="topbar"><div class="topbar-left"><button class="icon-button menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="sidebar">☰</button><div class="breadcrumbs"><span>Asset operations</span><span class="breadcrumb-slash">/</span><strong>Dashboard</strong></div></div><div class="topbar-right"><div class="topbar-actions">@include('components.theme-toggle')<span class="user-name">{{ auth()->user()->name }}</span></div></div></header>
        <div class="page-content management-page asset-controller-dashboard">
            <section class="page-heading"><div><p class="eyebrow">DAILY OPERATIONS</p><h1>Asset Controller Dashboard</h1><p class="page-subtitle">A live overview of the company asset register and recent work.</p></div><a class="button button-primary" href="{{ route('operations.assets') }}#register-asset">Register asset</a></section>
            @if (session('status'))<div class="management-alert" role="status">{{ session('status') }}</div>@endif
            <section class="stats-grid" aria-label="Asset summary">
                @foreach ([['Total assets', $totalAssets, 'All registered assets', 'total', '▦'], ['Available', $availableAssets, 'Ready for assignment', 'available', '✓'], ['Assigned', $assignedAssets, 'Currently with employees', 'assigned', '↗'], ['Under maintenance', $maintenanceAssets, 'In active repair', 'maintenance', '⚙'], ['Damaged', $damagedAssets, 'Needs review', 'damaged', '!'], ['Disposed', $disposedAssets, 'Retired from service', 'disposed', '−']] as [$label, $value, $hint, $tone, $icon])
                    <article class="asset-metric asset-metric-{{ $tone }}">
                        <div class="asset-metric-header"><span class="asset-metric-label">{{ $label }}</span><span class="asset-metric-icon" aria-hidden="true">{{ $icon }}</span></div>
                        <strong class="asset-metric-value">{{ number_format($value) }}</strong>
                        <span class="asset-metric-hint">{{ $hint }}</span>
                    </article>
                @endforeach
            </section>
            <section class="management-section activity-section">
                <div class="management-section-heading"><div><h2>Recent asset activities</h2><p>Search and filter the latest asset events.</p></div></div>
                <form method="GET" action="{{ route('asset-controller.dashboard') }}" class="management-create-form activity-filters">
                    <label class="form-field">Asset search<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Asset code or name"></label>
                    <label class="form-field">Activity type<select name="type"><option value="">All activities</option>@foreach (['registered' => 'Asset registered', 'assigned' => 'Asset assigned', 'returned' => 'Asset returned', 'transferred' => 'Asset transferred', 'status_changed' => 'Status or condition updated', 'updated' => 'Asset information updated'] as $type => $label)<option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ $label }}</option>@endforeach</select></label>
                    <label class="form-field">From<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label><label class="form-field">To<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
                    <button class="button button-primary" type="submit">Filter</button><a class="button button-secondary" href="{{ route('asset-controller.dashboard') }}">Clear</a>
                </form>
                <div class="management-table-wrap"><table class="management-table"><thead><tr><th>Asset code</th><th>Asset name</th><th>Activity type</th><th>Previous status</th><th>New status</th><th>Performed by</th><th>Date &amp; time</th><th>Details</th></tr></thead><tbody>
                    @forelse ($activities as $activity)
                        @php($details = $activity->details ?? [])
                        <tr><td>{{ $activity->asset?->asset_code ?? '—' }}</td><td>{{ $activity->asset?->name ?? '—' }}</td><td>{{ match ($activity->action_type) { 'registered' => 'Asset registered', 'assigned' => 'Asset assigned', 'returned' => 'Asset returned', 'transferred' => 'Asset transferred', 'status_changed' => (($details['previous_status'] ?? null) === ($details['status'] ?? null) ? 'Condition updated' : 'Status updated'), default => 'Asset information updated' } }}</td><td>{{ ucfirst(str_replace('_', ' ', $details['previous_status'] ?? '—')) }}</td><td>{{ ucfirst(str_replace('_', ' ', $details['status'] ?? $details['new_status'] ?? '—')) }}</td><td>{{ $activity->user?->name ?? 'System' }}</td><td>{{ $activity->occurred_at?->format('M j, Y H:i') }}</td><td><details><summary>View details</summary><p>{{ $activity->description }}</p>@if ($details)<ul>@foreach ($details as $key => $value)<li><strong>{{ str($key)->replace('_', ' ')->title() }}:</strong> {{ is_scalar($value) ? $value : json_encode($value) }}</li>@endforeach</ul>@endif</details></td></tr>
                    @empty<tr><td colspan="8">No activities match your filters.</td></tr>@endforelse
                </tbody></table></div>
                {{ $activities->links() }}
            </section>
        </div>
    </main>
</div>
</body>
</html>
