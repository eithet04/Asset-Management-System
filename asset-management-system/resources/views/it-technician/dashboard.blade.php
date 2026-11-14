@extends('it-technician.layout')

@section('title', 'IT Technician Dashboard')
@section('content')
    <section class="page-heading it-page-heading">
        <div><p class="eyebrow">TECHNICAL OPERATIONS</p><h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ $user->name }}</h1><p class="page-subtitle">Monitor permitted IT equipment, inspections, and maintenance activity.</p></div>
        <span class="it-role-badge">IT Technician</span>
    </section>

    <section class="general-summary-grid it-summary-grid" aria-label="IT asset statistics">
        <article class="general-summary-card"><span class="general-summary-label">Total IT assets</span><strong class="general-summary-value">{{ number_format($statusCounts->sum()) }}</strong><span class="general-summary-hint">Seeded IT equipment categories</span></article>
        <article class="general-summary-card"><span class="general-summary-label">Available</span><strong class="general-summary-value it-value-available">{{ number_format((int) $statusCounts->get('available', 0)) }}</strong><span class="general-summary-hint">Ready for use</span></article>
        <article class="general-summary-card"><span class="general-summary-label">Assigned</span><strong class="general-summary-value it-value-assigned">{{ number_format((int) $statusCounts->get('assigned', 0)) }}</strong><span class="general-summary-hint">Currently in use</span></article>
        <article class="general-summary-card"><span class="general-summary-label">Under maintenance</span><strong class="general-summary-value it-value-maintenance">{{ number_format((int) $statusCounts->get('under_maintenance', 0)) }}</strong><span class="general-summary-hint">Service in progress</span></article>
        <article class="general-summary-card"><span class="general-summary-label">Damaged</span><strong class="general-summary-value it-value-damaged">{{ number_format((int) $statusCounts->get('damaged', 0)) }}</strong><span class="general-summary-hint">Requires attention</span></article>
        <article class="general-summary-card"><span class="general-summary-label">Poor condition</span><strong class="general-summary-value it-value-poor">{{ number_format((int) $conditionCounts->get('poor', 0)) }}</strong><span class="general-summary-hint">Review inspection notes</span></article>
        <article class="general-summary-card"><span class="general-summary-label">Pending maintenance</span><strong class="general-summary-value">{{ number_format((int) $maintenanceCounts->get('requested', 0)) }}</strong><span class="general-summary-hint">Awaiting work</span></article>
        <article class="general-summary-card"><span class="general-summary-label">In progress</span><strong class="general-summary-value it-value-maintenance">{{ number_format((int) $maintenanceCounts->get('in_progress', 0)) }}</strong><span class="general-summary-hint">Assigned or unassigned work</span></article>
    </section>

    @php
        $chartTotal = $statusCounts->sum();
    @endphp
    <section class="general-panel it-panel" aria-labelledby="it-status-chart-title">
        <div class="general-panel-heading"><div><p class="eyebrow">INVENTORY HEALTH</p><h2 id="it-status-chart-title">IT asset status</h2><p>Current status distribution for the technical inventory.</p></div><span class="viewer-result-count">{{ number_format($chartTotal) }} assets</span></div>
        @if ($chartTotal > 0)
            <div class="it-status-chart" role="list" aria-label="IT asset count by status">
                @foreach ([['available', 'Available'], ['assigned', 'Assigned'], ['under_maintenance', 'Under maintenance'], ['damaged', 'Damaged'], ['disposed', 'Disposed']] as [$statusKey, $statusLabel])
                    @php
                        $count = (int) $statusCounts->get($statusKey, 0);
                        $percentage = round($count / $chartTotal * 100, 1);
                    @endphp
                    <div class="it-chart-row" role="listitem">
                        <span class="it-chart-label">{{ $statusLabel }}</span>
                        <div class="it-chart-track" role="meter" aria-label="{{ $statusLabel }} IT assets" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percentage }}"><span class="it-chart-bar it-chart-bar-{{ $statusKey }}" style="width: {{ $percentage }}%"></span></div>
                        <span class="it-chart-value"><strong>{{ number_format($count) }}</strong><small>{{ number_format($percentage, 1) }}%</small></span>
                    </div>
                @endforeach
            </div>
        @else
            <div class="general-empty-state"><strong>No IT assets are available yet.</strong><p>Counts will appear when assets exist in a seeded technical category.</p></div>
        @endif
    </section>

    <section class="general-panel it-panel" id="asset-overview">
        <div class="general-panel-heading"><div><p class="eyebrow">IT ASSET REGISTER</p><h2>IT asset overview</h2><p>Search, filter, inspect, and review authorized technical equipment.</p></div><span class="viewer-result-count">{{ number_format($assets->total()) }} results</span></div>
        <form class="viewer-filter-form it-filter-form" method="GET" action="{{ route('it.dashboard') }}" data-loading-form>
            <label class="viewer-search-field">Search by code, name, or serial number<input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="e.g. LT-1024 or serial number"></label>
            <label>Category<select name="category"><option value="">All IT categories</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
            <label>Department<select name="department"><option value="">All departments</option>@foreach ($departments as $department)<option value="{{ $department->id }}" @selected((string) ($filters['department'] ?? '') === (string) $department->id)>{{ $department->name }}</option>@endforeach</select></label>
            <label>Location<select name="location"><option value="">All locations</option>@foreach ($locations as $location)<option value="{{ $location->id }}" @selected((string) ($filters['location'] ?? '') === (string) $location->id)>{{ $location->name }}</option>@endforeach</select></label>
            <label>Condition<select name="condition"><option value="">All conditions</option>@foreach (['good', 'fair', 'poor'] as $condition)<option value="{{ $condition }}" @selected(($filters['condition'] ?? '') === $condition)>{{ ucfirst($condition) }}</option>@endforeach</select></label>
            <label>Status<select name="status"><option value="">All statuses</option>@foreach (['available', 'assigned', 'under_maintenance', 'damaged', 'disposed'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucwords(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
            <div class="viewer-filter-actions"><button class="button button-primary" type="submit" data-loading-button><span data-button-label>Apply filters</span></button><a class="button button-secondary" href="{{ route('it.dashboard') }}">Clear</a></div>
        </form>
        <div class="viewer-table-wrap">
            <table class="viewer-table">
                <thead><tr><th>Asset code</th><th>Asset name</th><th>Category</th><th>Serial number</th><th>Current holder</th><th>Department</th><th>Location</th><th>Condition</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse ($assets as $asset)
                    <tr>
                        <td data-label="Asset code"><span class="viewer-asset-code">{{ $asset->asset_code }}</span></td>
                        <td data-label="Asset name"><strong>{{ $asset->name }}</strong></td>
                        <td data-label="Category">{{ $asset->category?->name ?? '—' }}</td>
                        <td data-label="Serial number">{{ $asset->can_view_sensitive_details ? ($asset->serial_number ?? '—') : '—' }}</td>
                        <td data-label="Current holder">{{ $asset->can_view_current_holder && $asset->currentEmployee ? trim($asset->currentEmployee->first_name.' '.$asset->currentEmployee->last_name) : '—' }}</td>
                        <td data-label="Department">{{ $asset->currentEmployee?->department?->name ?? $asset->currentAssignment?->department?->name ?? '—' }}</td>
                        <td data-label="Location">{{ $asset->location?->name ?? '—' }}</td>
                        <td data-label="Condition"><span class="viewer-condition viewer-condition-{{ $asset->condition }}">{{ ucfirst($asset->condition) }}</span></td>
                        <td data-label="Status"><span class="viewer-status viewer-status-{{ $asset->status }}">{{ ucwords(str_replace('_', ' ', $asset->status)) }}</span></td>
                        <td data-label="Actions"><a class="viewer-details-link" href="{{ route('it.assets.show', $asset) }}">Details / inspect →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="10"><div class="general-empty-state"><strong>No IT assets match these filters.</strong><p>Try a different search or clear one or more filters.</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($assets->hasPages())<div class="viewer-pagination">{{ $assets->links() }}</div>@endif
    </section>

    <section class="general-panel it-panel" id="inspection-records">
        <div class="general-panel-heading"><div><p class="eyebrow">TECHNICAL INSPECTION</p><h2>Recent inspection records</h2><p>Every inspection remains in the audit history, including unchanged condition results.</p></div><a class="button button-secondary" href="{{ route('it.reports', ['type' => 'inspections']) }}">Full inspection report</a></div>
        <div class="viewer-table-wrap"><table class="viewer-table">
            <thead><tr><th>Inspection date</th><th>Asset</th><th>Previous condition</th><th>Updated condition</th><th>Technical notes</th><th>Inspected by</th></tr></thead>
            <tbody>@forelse ($recentInspections as $inspection)
                <tr><td data-label="Inspection date">{{ $inspection->occurred_at?->format('M j, Y H:i') }}</td><td data-label="Asset"><a href="{{ route('it.assets.show', $inspection->asset) }}">{{ $inspection->asset?->asset_code }} · {{ $inspection->asset?->name }}</a></td><td data-label="Previous condition">{{ ucfirst($inspection->details['previous_condition'] ?? '—') }}</td><td data-label="Updated condition">{{ ucfirst($inspection->details['updated_condition'] ?? '—') }}</td><td data-label="Technical notes">{{ $inspection->details['technical_notes'] ?? '—' }}</td><td data-label="Inspected by">{{ $inspection->user?->name ?? '—' }}</td></tr>
            @empty<tr><td colspan="6"><div class="general-empty-state"><strong>No inspection records yet.</strong><p>Open an IT asset and record its first technical inspection.</p></div></td></tr>@endforelse</tbody>
        </table></div>
        @if ($recentInspections->hasPages())<div class="viewer-pagination">{{ $recentInspections->links() }}</div>@endif
    </section>

    <section class="general-panel it-panel" id="maintenance">
        <div class="general-panel-heading"><div><p class="eyebrow">MAINTENANCE MANAGEMENT</p><h2>Open maintenance work</h2><p>Only maintenance for IT assets assigned to you or not yet assigned is shown.</p></div><a class="button button-secondary" href="{{ route('operations.maintenance') }}">Manage requests</a></div>
        <div class="viewer-table-wrap"><table class="viewer-table">
            <thead><tr><th>Maintenance ID</th><th>Asset</th><th>Problem</th><th>Reported by</th><th>Technician</th><th>Request date</th><th>Status</th></tr></thead>
            <tbody>@forelse ($openMaintenanceRecords as $record)
                <tr><td data-label="Maintenance ID">#{{ $record->id }}</td><td data-label="Asset"><a href="{{ route('it.assets.show', $record->asset) }}">{{ $record->asset?->asset_code }} · {{ $record->asset?->name }}</a></td><td data-label="Problem">{{ $record->description }}</td><td data-label="Reported by">{{ $record->createdBy?->name ?? '—' }}</td><td data-label="Technician">{{ $record->assignedTo?->name ?? 'Unassigned' }}</td><td data-label="Request date">{{ $record->reported_at?->format('M j, Y') }}</td><td data-label="Status"><span class="viewer-status viewer-status-{{ $record->status }}">{{ ucwords(str_replace('_', ' ', $record->status)) }}</span></td></tr>
            @empty<tr><td colspan="7"><div class="general-empty-state"><strong>No open IT maintenance requests.</strong></div></td></tr>@endforelse</tbody>
        </table></div>
    </section>

    <section class="general-panel it-panel" id="my-profile">
        <div class="general-panel-heading"><div><p class="eyebrow">PERSONAL DETAILS</p><h2>My profile</h2><p>Update permitted personal information; role and permissions remain administrator-managed.</p></div></div>
        <form class="general-profile-form" method="POST" action="{{ route('it.profile.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
            <div class="general-photo-field">@if ($avatarUrl)<img class="general-profile-photo" src="{{ $avatarUrl }}" alt="Current profile photo">@else<span class="general-profile-photo general-profile-initial">{{ strtoupper(substr($user->name, 0, 1)) }}</span>@endif<label class="form-field">Profile photo<input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG or WebP, up to 2 MB.</small></label></div>
            <label class="form-field">Full name<input name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required maxlength="255"></label>
            <label class="form-field">Email address<input type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required maxlength="255"></label>
            <label class="form-field">Phone number<input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" autocomplete="tel" placeholder="+959..."><small>Use a Myanmar mobile number.</small></label>
            <div class="general-profile-role"><span>Assigned role</span><strong>{{ $user->role?->name ?? 'IT Technician' }}</strong><span>Your role and permissions cannot be changed here.</span></div>
            <button class="button button-primary" type="submit">Save profile</button>
        </form>
        <div class="general-password-section"><h3>Change password</h3><form class="general-profile-form" method="POST" action="{{ route('it.password.update') }}">@csrf @method('PUT')
            <label class="form-field">Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
            <label class="form-field">New password<input type="password" name="password" autocomplete="new-password" required></label>
            <label class="form-field">Confirm new password<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            <button class="button button-secondary" type="submit">Update password</button>
        </form></div>
    </section>
@endsection
