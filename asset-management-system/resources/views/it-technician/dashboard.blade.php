@extends('it-technician.layout')

@section('content')
    @php
        $greeting = now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening');
        $statusOptions = ['available' => 'Available', 'assigned' => 'Assigned', 'under_maintenance' => 'Under maintenance', 'damaged' => 'Damaged', 'disposed' => 'Disposed'];
    @endphp

    <x-page-header :title="'Good '.$greeting.', '.$user->name" description="Monitor IT equipment, inspections and maintenance work.">
        <x-slot:actions>
            <a class="ui-btn ui-btn-secondary" href="{{ route('it.reports') }}"><x-icon name="reports" /> IT reports</a>
            <a class="ui-btn ui-btn-primary" href="{{ route('operations.maintenance') }}"><x-icon name="maintenance" /> Maintenance requests</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash-messages />

    <section class="ui-stat-grid" aria-label="IT asset statistics">
        <x-stat-card label="Total IT assets" :value="number_format($statusCounts->sum())" icon="assets" hint="Equipment in IT categories" />
        <x-stat-card label="Available" :value="number_format((int) $statusCounts->get('available', 0))" icon="check-circle" tone="success" hint="Ready for use" />
        <x-stat-card label="Assigned" :value="number_format((int) $statusCounts->get('assigned', 0))" icon="assignments" tone="info" hint="Currently in use" />
        <x-stat-card label="Under maintenance" :value="number_format((int) $statusCounts->get('under_maintenance', 0))" icon="maintenance" tone="warning" hint="Service in progress" />
        <x-stat-card label="Damaged" :value="number_format((int) $statusCounts->get('damaged', 0))" icon="alert" tone="danger" hint="Requires attention" />
        <x-stat-card label="Poor condition" :value="number_format((int) $conditionCounts->get('poor', 0))" icon="inspection" tone="danger" hint="Review inspection notes" />
        <x-stat-card label="Pending maintenance" :value="number_format((int) $maintenanceCounts->get('requested', 0))" icon="clock" tone="warning" hint="Awaiting work" :href="route('operations.maintenance', ['status' => 'requested'])" />
        <x-stat-card label="In progress" :value="number_format((int) $maintenanceCounts->get('in_progress', 0))" icon="maintenance" tone="warning" hint="Repairs under way" :href="route('operations.maintenance', ['status' => 'in_progress'])" />
    </section>

    <x-card title="IT asset status" :description="number_format($statusCounts->sum()).' assets in the technical inventory.'">
        <x-status-meters :counts="$statusCounts" label="IT asset count by status" />
    </x-card>

    <x-card title="IT asset overview" description="Search, filter and inspect technical equipment." id="asset-overview">
        <x-table caption="IT assets">
            <x-slot:toolbar>
                <form class="ui-filters" method="GET" action="{{ route('it.dashboard') }}">
                    <x-form.field name="search" label="Search" type="search" :value="$filters['search'] ?? ''" placeholder="Code, name or serial" id="filter-search" />
                    <x-form.field name="category" label="Category" type="select" :options="$categories->pluck('name', 'id')->all()" placeholder="All IT categories" :value="$filters['category'] ?? ''" id="filter-category" />
                    <x-form.field name="department" label="Department" type="select" :options="$departments->pluck('name', 'id')->all()" placeholder="All departments" :value="$filters['department'] ?? ''" id="filter-department" />
                    <x-form.field name="location" label="Location" type="select" :options="$locations->pluck('name', 'id')->all()" placeholder="All locations" :value="$filters['location'] ?? ''" id="filter-location" />
                    <x-form.field name="condition" label="Condition" type="select" :options="['good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor']" placeholder="All conditions" :value="$filters['condition'] ?? ''" id="filter-condition" />
                    <x-form.field name="status" label="Status" type="select" :options="$statusOptions" placeholder="All statuses" :value="$filters['status'] ?? ''" id="filter-status" />
                    <div class="ui-filters-actions">
                        <button class="ui-btn ui-btn-primary" type="submit">Apply filters</button>
                        <a class="ui-btn ui-btn-ghost" href="{{ route('it.dashboard') }}">Clear</a>
                    </div>
                </form>
            </x-slot:toolbar>
            <thead><tr><th>Asset</th><th>Category</th><th>Holder</th><th>Location</th><th>Status</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @forelse ($assets as $asset)
                    @php($department = $asset->currentEmployee?->department?->name ?? $asset->currentAssignment?->department?->name)
                    <tr>
                        <td><span class="ui-cell-main">{{ $asset->name }}</span><span class="ui-cell-sub ui-code">{{ $asset->asset_code }}@if ($asset->can_view_sensitive_details && $asset->serial_number) · SN {{ $asset->serial_number }}@endif</span></td>
                        <td>{{ $asset->category?->name ?? '—' }}</td>
                        <td><span class="ui-cell-main">{{ $asset->can_view_current_holder && $asset->currentEmployee ? trim($asset->currentEmployee->first_name.' '.$asset->currentEmployee->last_name) : '—' }}</span>@if ($department)<span class="ui-cell-sub">{{ $department }}</span>@endif</td>
                        <td>{{ $asset->location?->name ?? '—' }}</td>
                        <td><x-badge :status="$asset->status" /><span class="ui-cell-sub">Condition: {{ ucfirst($asset->condition) }}</span></td>
                        <td class="ui-col-actions"><a class="ui-btn ui-btn-secondary ui-btn-sm" href="{{ route('it.assets.show', $asset) }}">Inspect</a></td>
                    </tr>
                @empty
                    <x-table.empty colspan="6" title="No IT assets match these filters." message="Try a different search or clear one or more filters." />
                @endforelse
            </tbody>
            <x-slot:footer>{{ $assets->links() }}</x-slot:footer>
        </x-table>
    </x-card>

    <x-card title="Recent inspection records" description="Every inspection stays in the audit history, even when the condition didn’t change." id="inspection-records">
        <x-slot:actions><a class="ui-link" href="{{ route('it.reports', ['type' => 'inspections']) }}">Full inspection report</a></x-slot:actions>
        <x-table caption="Recent inspection records">
            <thead><tr><th>Date</th><th>Asset</th><th>Condition</th><th>Technical notes</th></tr></thead>
            <tbody>
                @forelse ($recentInspections as $inspection)
                    <tr>
                        <td><span class="ui-cell-main">{{ $inspection->occurred_at?->format('M j, Y H:i') }}</span><span class="ui-cell-sub">{{ $inspection->user?->name ?? '—' }}</span></td>
                        <td><a class="ui-link" href="{{ route('it.assets.show', $inspection->asset) }}">{{ $inspection->asset?->name }}</a><span class="ui-cell-sub ui-code">{{ $inspection->asset?->asset_code }}</span></td>
                        <td>{{ ucfirst($inspection->details['previous_condition'] ?? '—') }} → {{ ucfirst($inspection->details['updated_condition'] ?? '—') }}</td>
                        <td><span class="ui-clamp">{{ $inspection->details['technical_notes'] ?? '—' }}</span></td>
                    </tr>
                @empty
                    <x-table.empty colspan="4" title="No inspection records yet." message="Open an IT asset and record its first technical inspection." icon="inspection" />
                @endforelse
            </tbody>
            <x-slot:footer>{{ $recentInspections->links() }}</x-slot:footer>
        </x-table>
    </x-card>

    <x-card title="Open maintenance work" description="IT maintenance assigned to you or not yet assigned." id="maintenance">
        <x-slot:actions><a class="ui-link" href="{{ route('operations.maintenance') }}">Manage requests</a></x-slot:actions>
        <x-table caption="Open maintenance work">
            <thead><tr><th>Request</th><th>Asset / problem</th><th>Technician</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($openMaintenanceRecords as $record)
                    <tr>
                        <td><span class="ui-cell-main">#{{ $record->id }}</span><span class="ui-cell-sub">{{ $record->reported_at?->format('M j, Y') }} · {{ $record->createdBy?->name ?? '—' }}</span></td>
                        <td><a class="ui-link" href="{{ route('it.assets.show', $record->asset) }}">{{ $record->asset?->name }}</a> <span class="ui-code">{{ $record->asset?->asset_code }}</span><span class="ui-cell-sub ui-clamp">{{ $record->description }}</span></td>
                        <td>{{ $record->assignedTo?->name ?? 'Unassigned' }}</td>
                        <td><x-badge :status="$record->status" /></td>
                    </tr>
                @empty
                    <x-table.empty colspan="4" title="No open IT maintenance requests." icon="maintenance" />
                @endforelse
            </tbody>
        </x-table>
    </x-card>

    <x-profile-form :user="$user" :avatar-url="$avatarUrl" :profile-action="route('it.profile.update')" :password-action="route('it.password.update')" />
@endsection
