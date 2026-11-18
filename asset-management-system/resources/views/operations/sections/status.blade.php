@php
    $canEditStatus = in_array($role, ['admin', 'manager', 'asset_controller', 'it_technician'], true);
    // Phase 10: managers and department managers assign and return from here (no transfers).
    $canAssignHere = in_array($role, ['manager', 'department_manager'], true);
    $hasActions = $canEditStatus || $canAssignHere;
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
    <thead><tr><th>Asset</th><th>Category</th><th>Holder</th><th>Status</th><th>Condition</th>@if ($hasActions)<th class="ui-col-actions"><span class="sr-only">Actions</span></th>@endif</tr></thead>
    <tbody>
        @forelse ($assets as $asset)
            <tr>
                <td><span class="ui-cell-main">{{ $asset->name }}</span><span class="ui-cell-sub ui-code">{{ $asset->asset_code }}</span></td>
                <td><span class="ui-cell-main">{{ $asset->category?->name }}</span><span class="ui-cell-sub">{{ $asset->location?->name ?? 'No location' }}</span></td>
                <td>{{ $formatName($asset->currentEmployee) ?? '—' }}</td>
                <td><x-badge :status="$asset->status" /></td>
                <td><x-badge :status="$asset->condition" /></td>
                @if ($hasActions)
                    <td class="ui-col-actions">
                        <div class="ui-actions">
                            @if ($canAssignHere && $asset->status === 'available')
                                <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="asset-assign" data-fill-asset_id="{{ $asset->id }}" data-fill-text-asset="{{ $asset->asset_code.' · '.$asset->name }}">Assign</button>
                            @elseif ($canAssignHere && $asset->status === 'assigned')
                                <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="asset-return" data-fill-asset_id="{{ $asset->id }}" data-fill-text-asset="{{ $asset->asset_code.' · '.$asset->name.' from '.($formatName($asset->currentEmployee) ?? '—') }}" data-fill-hide-reason="1">Return</button>
                            @endif
                            @if ($canEditStatus && $asset->status !== 'disposed')
                                <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="status-{{ $asset->id }}">Change</button>
                            @endif
                        </div>
                    </td>
                @endif
            </tr>
        @empty
            <x-table.empty :colspan="$hasActions ? 6 : 5" title="No assets to show." :message="collect($statusFilters)->filter(fn ($value) => filled($value))->isNotEmpty() ? 'Try a different search or clear the filters.' : null" />
        @endforelse
    </tbody>
    <x-slot:footer>{{ $assets->links() }}</x-slot:footer>
</x-table>

@if ($canEditStatus)
    @foreach ($assets as $asset)
        @php($scope = 'status-'.$asset->id)
        <x-dialog-form :id="$scope" title="Change status or condition" :description="$asset->asset_code.' · '.$asset->name" :action="route('operations.status.update', $asset)" method="PUT" size="sm">
            <x-form.field :scope="$scope" name="status" label="Status" type="select" :options="$asset->status === 'under_maintenance' ? $statusOptions : \Illuminate\Support\Arr::except($statusOptions, ['under_maintenance'])" :value="$asset->status" required />
            <x-form.field :scope="$scope" name="condition" label="Condition" type="select" :options="$conditionOptions" :value="$asset->condition" required />
            <x-form.field :scope="$scope" name="remarks" label="Reason" maxlength="5000" placeholder="Why is it changing?" :wide="true" />
        </x-dialog-form>
    @endforeach
@endif

@if ($canAssignHere)
    @include('operations.partials.asset-action-dialogs', [
        'actionDialogs' => ['assign', 'return'],
        'redirectTo' => 'status',
        'actionEmployees' => $employees,
        'actionDepartments' => $departments,
    ])
@endif
