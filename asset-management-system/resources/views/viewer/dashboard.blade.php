@extends('viewer.layout')

@section('content')
    @php
        $greeting = now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening');
        $statusOptions = ['available' => 'Available', 'assigned' => 'Assigned', 'under_maintenance' => 'Under maintenance', 'damaged' => 'Damaged', 'disposed' => 'Disposed'];
    @endphp

    <x-page-header :title="'Good '.$greeting.', '.$user->name" description="A live, read-only view of company asset information.">
        <x-slot:actions><x-badge tone="info">Read-only access</x-badge></x-slot:actions>
    </x-page-header>

    <x-flash-messages />

    @if ($canViewStatistics)
        <section class="ui-stat-grid" aria-label="Asset statistics">
            <x-stat-card label="Total assets" :value="number_format($statusCounts->sum())" icon="assets" hint="Across the company inventory" />
            <x-stat-card label="Available" :value="number_format((int) $statusCounts->get('available', 0))" icon="check-circle" tone="success" hint="Ready for assignment" />
            <x-stat-card label="Assigned" :value="number_format((int) $statusCounts->get('assigned', 0))" icon="assignments" tone="info" hint="Currently in use" />
            @php
                $attention = (int) $statusCounts->get('under_maintenance', 0) + (int) $statusCounts->get('damaged', 0);
            @endphp
            <x-stat-card label="Needs attention" :value="number_format($attention)" icon="alert" :tone="$attention > 0 ? 'danger' : 'neutral'" :hint="number_format((int) $statusCounts->get('under_maintenance', 0)).' in repair · '.number_format((int) $statusCounts->get('damaged', 0)).' damaged'" />
        </section>

        <x-card title="Asset status breakdown" :description="number_format($statusCounts->sum()).' total assets, by operational status.'">
            <x-status-meters :counts="$statusCounts" label="Asset count by status" />
        </x-card>
    @endif

    <x-card title="Asset overview" :description="number_format($assets->total()).' assets you can view.'" id="asset-overview">
        <x-table caption="Asset overview">
            <x-slot:toolbar>
                @php
                    $moreActive = collect(['department', 'location', 'condition'])->filter(fn ($key) => filled($filters[$key] ?? null))->count();
                @endphp
                <x-filter-bar :action="route('viewer.dashboard')" :more-active="$moreActive" :active="collect($filters ?? [])->filter(fn ($value) => filled($value))->isNotEmpty()" id="viewer-asset-filters">
                    <x-form.field name="search" label="Search" type="search" :value="$filters['search'] ?? ''" placeholder="Asset code or name" id="filter-search" />
                    <x-form.field name="category" label="Category" type="select" :options="$categories->pluck('name', 'id')->all()" placeholder="All categories" :value="$filters['category'] ?? ''" id="filter-category" />
                    <x-form.field name="status" label="Status" type="select" :options="$statusOptions" placeholder="All statuses" :value="$filters['status'] ?? ''" id="filter-status" />
                    <x-slot:more>
                        <x-form.field name="department" label="Department" type="select" :options="$departments->pluck('name', 'id')->all()" placeholder="All departments" :value="$filters['department'] ?? ''" id="filter-department" />
                        <x-form.field name="location" label="Location" type="select" :options="$locations->pluck('name', 'id')->all()" placeholder="All locations" :value="$filters['location'] ?? ''" id="filter-location" />
                        <x-form.field name="condition" label="Condition" type="select" :options="['good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor']" placeholder="All conditions" :value="$filters['condition'] ?? ''" id="filter-condition" />
                    </x-slot:more>
                </x-filter-bar>
            </x-slot:toolbar>
            <thead><tr><th>Asset</th><th>Category</th><th>Department</th><th>Location</th><th>Status</th><th class="ui-col-actions"><span class="sr-only">Details</span></th></tr></thead>
            <tbody>
                @forelse ($assets as $asset)
                    <tr>
                        <td><x-asset-cell :asset="$asset" /></td>
                        <td>{{ $asset->category?->name ?? '—' }}</td>
                        <td>{{ $asset->currentEmployee?->department?->name ?? $asset->currentAssignment?->department?->name ?? '—' }}</td>
                        <td>{{ $asset->location?->name ?? '—' }}</td>
                        <td><x-badge :status="$asset->status" /><span class="ui-cell-sub">Condition: {{ ucfirst($asset->condition) }}</span></td>
                        <td class="ui-col-actions"><a class="ui-btn ui-btn-ghost ui-btn-sm" href="{{ route('viewer.assets.show', $asset) }}">View details</a></td>
                    </tr>
                @empty
                    <x-table.empty colspan="6" title="No assets match these filters." message="Try a different search or clear one or more filters." />
                @endforelse
            </tbody>
            <x-slot:footer>{{ $assets->links() }}</x-slot:footer>
        </x-table>
    </x-card>

    <div class="ui-split">
        <x-card title="Asset categories" id="asset-categories">
            <x-table caption="Asset categories">
                <thead><tr><th>Category</th><th class="ui-col-num">Assets</th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr><td><span class="ui-cell-main">{{ $category->name }} <span class="ui-code">{{ $category->code }}</span></span>@if ($category->description)<span class="ui-cell-sub">{{ $category->description }}</span>@endif</td><td class="ui-col-num">{{ number_format($category->assets_count) }}</td></tr>
                    @empty
                        <x-table.empty colspan="2" title="No categories to display." />
                    @endforelse
                </tbody>
            </x-table>
        </x-card>

        <x-card title="Departments" description="Based on current and latest assignments." id="departments">
            <x-table caption="Departments">
                <thead><tr><th>Department</th><th class="ui-col-num">Assets</th><th class="ui-col-num">Assigned</th><th class="ui-col-num">Available</th></tr></thead>
                <tbody>
                    @forelse ($departments as $department)
                        <tr><td><span class="ui-cell-main">{{ $department->name }}</span></td><td class="ui-col-num">{{ number_format($department->assets_count) }}</td><td class="ui-col-num">{{ number_format($department->assigned_assets_count) }}</td><td class="ui-col-num">{{ number_format($department->available_assets_count) }}</td></tr>
                    @empty
                        <x-table.empty colspan="4" title="No departments to display." />
                    @endforelse
                </tbody>
            </x-table>
        </x-card>
    </div>

    <x-card title="Locations" description="Asset locations and the departments using each site." id="locations">
        <x-table caption="Locations">
            <thead><tr><th>Location</th><th>Departments</th><th class="ui-col-num">Assets</th></tr></thead>
            <tbody>
                @forelse ($locations as $location)
                    <tr>
                        <td><span class="ui-cell-main">{{ $location->name }}</span>@if ($location->branch)<span class="ui-cell-sub">{{ $location->branch->name }}</span>@endif</td>
                        <td>{{ $location->department_names->isNotEmpty() ? $location->department_names->implode(', ') : '—' }}</td>
                        <td class="ui-col-num">{{ number_format($location->assets_count) }}</td>
                    </tr>
                @empty
                    <x-table.empty colspan="3" title="No locations to display." />
                @endforelse
            </tbody>
        </x-table>
    </x-card>

    <x-profile-form :user="$user" :avatar-url="$avatarUrl" :profile-action="route('viewer.profile.update')" :password-action="route('viewer.password.update')" />
@endsection
