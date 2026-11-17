@php
    $canEditStatus = in_array($role, ['admin', 'manager', 'asset_controller', 'it_technician'], true);
@endphp

<x-page-header :title="$pageTitle" :description="$descriptions['status']" />

<x-flash-messages />

<x-table :caption="$role === 'department_manager' ? 'Department assets' : 'Current asset register'">
    <x-slot:toolbar>
        <x-filter-bar :action="route('operations.status')" :active="collect($statusFilters)->filter(fn ($value) => filled($value))->isNotEmpty()" id="status-filters">
            <x-form.field name="q" label="Search" type="search" :value="$statusFilters['q'] ?? ''" placeholder="Code, name or serial" id="status-filter-q" />
            <x-form.field name="category_id" label="Category" type="select" :options="$statusCategories" placeholder="All categories" :value="$statusFilters['category_id'] ?? ''" id="status-filter-category" />
            <x-form.field name="status" label="Status" type="select" :options="['available' => 'Available', 'assigned' => 'Assigned', 'under_maintenance' => 'Under maintenance', 'damaged' => 'Damaged', 'disposed' => 'Disposed']" placeholder="All statuses" :value="$statusFilters['status'] ?? ''" id="status-filter-status" />
            <x-form.field name="condition" label="Condition" type="select" :options="['good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor']" placeholder="All conditions" :value="$statusFilters['condition'] ?? ''" id="status-filter-condition" />
        </x-filter-bar>
    </x-slot:toolbar>
    <thead><tr><th>Asset</th><th>Category</th><th>Holder</th><th>Status</th><th>Condition</th>@if ($canEditStatus)<th class="ui-col-actions"><span class="sr-only">Actions</span></th>@endif</tr></thead>
    <tbody>
        @forelse ($assets as $asset)
            <tr>
                <td><span class="ui-cell-main">{{ $asset->name }}</span><span class="ui-cell-sub ui-code">{{ $asset->asset_code }}</span></td>
                <td><span class="ui-cell-main">{{ $asset->category?->name }}</span><span class="ui-cell-sub">{{ $asset->location?->name ?? 'No location' }}</span></td>
                <td>{{ $formatName($asset->currentEmployee) ?? '—' }}</td>
                <td><x-badge :status="$asset->status" /></td>
                <td><x-badge :status="$asset->condition" /></td>
                @if ($canEditStatus)
                    <td class="ui-col-actions">@unless ($asset->status === 'disposed')<button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="status-{{ $asset->id }}">Change</button>@endunless</td>
                @endif
            </tr>
        @empty
            <x-table.empty :colspan="$canEditStatus ? 6 : 5" title="No assets to show." :message="collect($statusFilters)->filter(fn ($value) => filled($value))->isNotEmpty() ? 'Try a different search or clear the filters.' : null" />
        @endforelse
    </tbody>
    <x-slot:footer>{{ $assets->links() }}</x-slot:footer>
</x-table>

@if ($canEditStatus)
    @foreach ($assets as $asset)
        @php($scope = 'status-'.$asset->id)
        <x-dialog-form :id="$scope" title="Change status or condition" :description="$asset->asset_code.' · '.$asset->name" :action="route('operations.status.update', $asset)" method="PUT" size="sm">
            <x-form.field :scope="$scope" name="status" label="Status" type="select" :options="$asset->status === 'under_maintenance' ? $statusOptions : array_merge($statusOptions, ['under_maintenance' => 'Under maintenance: send to IT for repair'])" :value="$asset->status" required />
            <x-form.field :scope="$scope" name="condition" label="Condition" type="select" :options="$conditionOptions" :value="$asset->condition" required />
            <x-form.field :scope="$scope" name="remarks" label="Reason" maxlength="5000" placeholder="Why is it changing?" :wide="true" hint="When you send it for repair, describe the problem for IT." />
        </x-dialog-form>
    @endforeach
@endif
