@extends('viewer.layout')

@section('title', 'Viewer Dashboard')

@section('content')
    <section class="page-heading general-welcome">
        <div><p class="eyebrow">COMPANY ASSET INSIGHTS</p><h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ $user->name }}</h1><p class="page-subtitle">A live, read-only view of your permitted company asset information.</p></div>
        <span class="viewer-readonly-badge viewer-heading-badge"><span aria-hidden="true">●</span> Viewer access</span>
    </section>

    @if ($canViewStatistics)
        <section class="general-summary-grid viewer-summary-grid" aria-label="Asset statistics">
            <article class="general-summary-card"><span class="general-summary-label">Total assets</span><strong class="general-summary-value">{{ number_format($statusCounts->sum()) }}</strong><span class="general-summary-hint">Across the company inventory</span></article>
            <article class="general-summary-card"><span class="general-summary-label">Available</span><strong class="general-summary-value viewer-value-available">{{ number_format((int) $statusCounts->get('available', 0)) }}</strong><span class="general-summary-hint">Ready for assignment</span></article>
            <article class="general-summary-card"><span class="general-summary-label">Assigned</span><strong class="general-summary-value viewer-value-assigned">{{ number_format((int) $statusCounts->get('assigned', 0)) }}</strong><span class="general-summary-hint">Currently in use</span></article>
            <article class="general-summary-card"><span class="general-summary-label">Under maintenance</span><strong class="general-summary-value viewer-value-maintenance">{{ number_format((int) $statusCounts->get('under_maintenance', 0)) }}</strong><span class="general-summary-hint">Being serviced</span></article>
            <article class="general-summary-card"><span class="general-summary-label">Damaged</span><strong class="general-summary-value viewer-value-damaged">{{ number_format((int) $statusCounts->get('damaged', 0)) }}</strong><span class="general-summary-hint">Requires attention</span></article>
        </section>

        @php
            $chartTotal = $statusCounts->sum();
        @endphp
        <section class="general-panel viewer-panel viewer-chart-panel" aria-labelledby="viewer-status-chart-title">
            <div class="general-panel-heading viewer-panel-heading">
                <div><p class="eyebrow">INVENTORY HEALTH</p><h2 id="viewer-status-chart-title">Asset status breakdown</h2><p>Current asset counts by operational status.</p></div>
                <span class="viewer-result-count">{{ number_format($chartTotal) }} total assets</span>
            </div>
            @if ($chartTotal > 0)
                <div class="viewer-status-chart" role="list" aria-label="Asset count by status">
                    @foreach ([['available', 'Available'], ['assigned', 'Assigned'], ['under_maintenance', 'Under maintenance'], ['damaged', 'Damaged'], ['disposed', 'Disposed']] as [$statusKey, $statusLabel])
                        @php
                            $count = (int) $statusCounts->get($statusKey, 0);
                            $percentage = round($count / $chartTotal * 100, 1);
                        @endphp
                        <div class="viewer-chart-row" role="listitem">
                            <span class="viewer-chart-label"><span class="viewer-chart-dot viewer-chart-dot-{{ $statusKey }}" aria-hidden="true"></span>{{ $statusLabel }}</span>
                            <div class="viewer-chart-track" role="meter" aria-label="{{ $statusLabel }} assets" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percentage }}">
                                <span class="viewer-chart-bar viewer-chart-bar-{{ $statusKey }}" style="width: {{ $percentage }}%"></span>
                            </div>
                            <span class="viewer-chart-value"><strong>{{ number_format($count) }}</strong><small>{{ number_format($percentage, 1) }}%</small></span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="general-empty-state"><strong>No asset data to chart yet.</strong><p>Status totals will appear here when assets are added.</p></div>
            @endif
        </section>
    @endif

    <section class="general-panel viewer-panel" id="asset-overview">
        <div class="general-panel-heading viewer-panel-heading"><div><p class="eyebrow">INVENTORY</p><h2>Asset overview</h2><p>Search and filter the assets you are authorized to view.</p></div><span class="viewer-result-count">{{ number_format($assets->total()) }} assets</span></div>
        <form class="viewer-filter-form" method="GET" action="{{ route('viewer.dashboard') }}" data-loading-form>
            <label class="viewer-search-field">Search assets<input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Asset code or name" aria-label="Search by asset code or asset name"></label>
            <label>Category<select name="category"><option value="">All categories</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
            <label>Department<select name="department"><option value="">All departments</option>@foreach ($departments as $department)<option value="{{ $department->id }}" @selected((string) ($filters['department'] ?? '') === (string) $department->id)>{{ $department->name }}</option>@endforeach</select></label>
            <label>Location<select name="location"><option value="">All locations</option>@foreach ($locations as $location)<option value="{{ $location->id }}" @selected((string) ($filters['location'] ?? '') === (string) $location->id)>{{ $location->name }}</option>@endforeach</select></label>
            <label>Status<select name="status"><option value="">All statuses</option>@foreach (['available', 'assigned', 'under_maintenance', 'damaged', 'disposed'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucwords(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
            <label>Condition<select name="condition"><option value="">All conditions</option>@foreach (['good', 'fair', 'poor'] as $condition)<option value="{{ $condition }}" @selected(($filters['condition'] ?? '') === $condition)>{{ ucfirst($condition) }}</option>@endforeach</select></label>
            <div class="viewer-filter-actions"><button class="button button-primary" type="submit" data-loading-button><span data-button-label>Apply filters</span></button><a class="button button-secondary" href="{{ route('viewer.dashboard') }}">Clear</a></div>
        </form>
        <div class="viewer-table-wrap">
            <table class="viewer-table">
                <thead><tr><th>Asset code</th><th>Asset name</th><th>Category</th><th>Department</th><th>Location</th><th>Condition</th><th>Status</th><th><span class="sr-only">Details</span></th></tr></thead>
                <tbody>
                @forelse ($assets as $asset)
                    <tr>
                        <td data-label="Asset code"><span class="viewer-asset-code">{{ $asset->asset_code }}</span></td>
                        <td data-label="Asset name"><strong>{{ $asset->name }}</strong></td>
                        <td data-label="Category">{{ $asset->category?->name ?? '—' }}</td>
                        <td data-label="Department">{{ $asset->currentEmployee?->department?->name ?? $asset->currentAssignment?->department?->name ?? '—' }}</td>
                        <td data-label="Location">{{ $asset->location?->name ?? '—' }}</td>
                        <td data-label="Condition"><span class="viewer-condition viewer-condition-{{ $asset->condition }}">{{ ucfirst($asset->condition) }}</span></td>
                        <td data-label="Status"><span class="viewer-status viewer-status-{{ $asset->status }}">{{ ucwords(str_replace('_', ' ', $asset->status)) }}</span></td>
                        <td data-label="Details"><a class="viewer-details-link" href="{{ route('viewer.assets.show', $asset) }}">View details <span aria-hidden="true">→</span></a></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="general-empty-state"><strong>No assets match these filters.</strong><p>Try a different search or clear one or more filters.</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($assets->hasPages())<div class="viewer-pagination">{{ $assets->links() }}</div>@endif
    </section>

    <section class="general-panel viewer-panel" id="asset-categories">
        <div class="general-panel-heading"><div><p class="eyebrow">CLASSIFICATION</p><h2>Asset categories</h2><p>Category information for the assets in your organization.</p></div></div>
        <div class="viewer-table-wrap"><table class="viewer-table viewer-compact-table">
            <thead><tr><th>Category</th><th>Code</th><th>Description</th><th>Number of assets</th></tr></thead>
            <tbody>@forelse ($categories as $category)<tr><td data-label="Category"><strong>{{ $category->name }}</strong></td><td data-label="Code">{{ $category->code }}</td><td data-label="Description">{{ $category->description ?: '—' }}</td><td data-label="Number of assets">{{ number_format($category->assets_count) }}</td></tr>@empty<tr><td colspan="4"><div class="general-empty-state"><strong>No categories to display.</strong></div></td></tr>@endforelse</tbody>
        </table></div>
    </section>

    <section class="general-panel viewer-panel" id="departments">
        <div class="general-panel-heading"><div><p class="eyebrow">ORGANIZATION</p><h2>Departments</h2><p>Asset allocation by department based on current and latest assignment records.</p></div></div>
        <div class="viewer-table-wrap"><table class="viewer-table viewer-compact-table">
            <thead><tr><th>Department</th><th>Number of assets</th><th>Assigned assets</th><th>Available assets</th></tr></thead>
            <tbody>@forelse ($departments as $department)<tr><td data-label="Department"><strong>{{ $department->name }}</strong></td><td data-label="Number of assets">{{ number_format($department->assets_count) }}</td><td data-label="Assigned assets">{{ number_format($department->assigned_assets_count) }}</td><td data-label="Available assets">{{ number_format($department->available_assets_count) }}</td></tr>@empty<tr><td colspan="4"><div class="general-empty-state"><strong>No departments to display.</strong></div></td></tr>@endforelse</tbody>
        </table></div>
    </section>

    <section class="general-panel viewer-panel" id="locations">
        <div class="general-panel-heading"><div><p class="eyebrow">SITES</p><h2>Locations</h2><p>Asset locations and the departments associated with each site.</p></div></div>
        <div class="viewer-table-wrap"><table class="viewer-table viewer-compact-table">
            <thead><tr><th>Location</th><th>Department</th><th>Number of assets</th></tr></thead>
            <tbody>@forelse ($locations as $location)<tr><td data-label="Location"><strong>{{ $location->name }}</strong>@if ($location->branch)<small class="viewer-secondary-line">{{ $location->branch->name }}</small>@endif</td><td data-label="Department">{{ $location->department_names->isNotEmpty() ? $location->department_names->implode(', ') : '—' }}</td><td data-label="Number of assets">{{ number_format($location->assets_count) }}</td></tr>@empty<tr><td colspan="3"><div class="general-empty-state"><strong>No locations to display.</strong></div></td></tr>@endforelse</tbody>
        </table></div>
    </section>

    <section class="general-panel viewer-panel" id="my-profile">
        <div class="general-panel-heading"><div><p class="eyebrow">PERSONAL DETAILS</p><h2>My profile</h2><p>Update your personal contact details. Your role and permissions are managed by an administrator.</p></div></div>
        <form class="general-profile-form" method="POST" action="{{ route('viewer.profile.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
            <div class="general-photo-field">@if ($avatarUrl)<img class="general-profile-photo" src="{{ $avatarUrl }}" alt="Current profile photo">@else<span class="general-profile-photo general-profile-initial">{{ strtoupper(substr($user->name, 0, 1)) }}</span>@endif<label class="form-field">Profile photo<input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG or WebP, up to 2 MB.</small></label></div>
            <label class="form-field">Full name<input name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required maxlength="255"></label>
            <label class="form-field">Email address<input type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required maxlength="255"></label>
            <label class="form-field">Phone number<input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" autocomplete="tel" placeholder="+959..."><small>Use a Myanmar mobile number.</small></label>
            <div class="general-profile-role"><span>Assigned role</span><strong>{{ $user->role?->name ?? 'Viewer' }}</strong><span>Your role and permissions cannot be changed here.</span></div>
            <button class="button button-primary" type="submit">Save profile</button>
        </form>
        <div class="general-password-section"><h3>Change password</h3><form class="general-profile-form" method="POST" action="{{ route('viewer.password.update') }}">@csrf @method('PUT')
            <label class="form-field">Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
            <label class="form-field">New password<input type="password" name="password" autocomplete="new-password" required></label>
            <label class="form-field">Confirm new password<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            <button class="button button-secondary" type="submit">Update password</button>
        </form></div>
    </section>
@endsection
