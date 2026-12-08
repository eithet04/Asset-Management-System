@extends('viewer.layout')

@section('breadcrumb', 'Assets')

@section('content')
    @php
        $statusOptions = ['available' => 'Available', 'assigned' => 'Assigned', 'damaged' => 'Damaged', 'under_maintenance' => 'Under maintenance', 'disposed' => 'Disposed'];
    @endphp

    <x-page-header title="Assets" :description="number_format($assets->total()).' assets you can view. Read-only.'" />

    <x-flash-messages />

    <x-card id="asset-overview">
        <x-table caption="Asset overview">
            <x-slot:toolbar>
                @php
                    $moreActive = collect(['department', 'location', 'condition'])->filter(fn ($key) => filled($filters[$key] ?? null))->count();
                @endphp
                <x-filter-bar :action="route('viewer.assets')" :more-active="$moreActive" :active="collect($filters ?? [])->filter(fn ($value) => filled($value))->isNotEmpty()" id="viewer-asset-filters">
                    <x-form.field name="search" label="Search" type="search" :value="$filters['search'] ?? ''" placeholder="Asset code or name" id="filter-search" />
                    <x-form.field name="category" label="Item" type="select" :options="$categories->pluck('name', 'id')->all()" placeholder="All items" :value="$filters['category'] ?? ''" id="filter-category" />
                    <x-form.field name="status" label="Status" type="select" :options="$statusOptions" placeholder="All statuses" :value="$filters['status'] ?? ''" id="filter-status" />
                    <x-slot:more>
                        <x-form.field name="department" label="Department" type="select" :options="$departments->pluck('name', 'id')->all()" placeholder="All departments" :value="$filters['department'] ?? ''" id="filter-department" />
                        <x-form.field name="location" label="Location" type="select" :options="$locations->pluck('name', 'id')->all()" placeholder="All locations" :value="$filters['location'] ?? ''" id="filter-location" />
                        <x-form.field name="condition" label="Condition" type="select" :options="['good' => 'Good', 'fair' => 'Fair', 'damaged' => 'Damaged', 'under_maintenance' => 'Under maintenance']" placeholder="All conditions" :value="$filters['condition'] ?? ''" id="filter-condition" />
                    </x-slot:more>
                </x-filter-bar>
            </x-slot:toolbar>
            <thead><tr><th>Asset</th><th>Item</th><th>Department</th><th>Location</th><th>Status</th><th class="ui-col-actions"><span class="sr-only">Details</span></th></tr></thead>
            <tbody>
                @forelse ($assets as $asset)
                    <tr>
                        <td><x-asset-cell :asset="$asset" /></td>
                        <td>{{ $asset->category?->name ?? '—' }}</td>
                        <td>{{ $asset->currentEmployee?->department?->name ?? $asset->currentAssignment?->department?->name ?? '—' }}</td>
                        <td>{{ $asset->location?->name ?? '—' }}</td>
                        <td><x-badge :status="$asset->display_status" /><span class="ui-cell-sub">Condition: {{ ucfirst(str_replace('_', ' ', $asset->condition)) }}</span></td>
                        <td class="ui-col-actions"><a class="ui-btn ui-btn-ghost ui-btn-sm" href="{{ route('viewer.assets.show', $asset) }}">View details</a></td>
                    </tr>
                @empty
                    <x-table.empty colspan="6" title="No assets match these filters." message="Try a different search or clear one or more filters." />
                @endforelse
            </tbody>
            <x-slot:footer>{{ $assets->links() }}</x-slot:footer>
        </x-table>
    </x-card>

@endsection
