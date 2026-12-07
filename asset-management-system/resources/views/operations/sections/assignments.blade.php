@php
    // Phase 11: one page for assignments, returns, transfers and asset requests. Tabs follow the role.
    $operationTabs = $showCurrentAssignments ? ['current-assignments' => 'Currently assigned'] : [];
    $operationTabs['assignment-history'] = 'Assignment history';
    if ($canRecordReturns) {
        $operationTabs['returns'] = 'Record a return';
    }
    $operationTabs['return-history'] = 'Return history';
    $operationCounts = ['returns' => $openAssignments->count()];
    if ($showTransfers) {
        $operationTabs['transfers'] = 'Transfers';
    }
    if ($showRequests) {
        $operationTabs['requests'] = 'Asset requests';
        $operationCounts['requests'] = $requests->getCollection()->where('status', 'pending')->count() ?: null;
    }
@endphp

<x-page-header :title="$pageTitle" description="Assign and return assets, transfer them and handle asset requests, all on one page.">
    <x-slot:actions>
        @if ($showTransfers)
            <button class="ui-btn ui-btn-secondary" type="button" data-dialog-open="transfer-asset"><x-icon name="transfers" /> Transfer asset</button>
        @endif
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="assign-asset"><x-icon name="plus" /> Assign asset</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

@if ($canRecordReturns)
    <p class="ui-note">Moving available stock between warehouses? For a Good or Fair asset, record a location assignment to its current warehouse, then record its return to the destination warehouse. The return closes the assignment and makes it Available at the destination.</p>
@endif

<x-tabs label="Asset operations" :tabs="$operationTabs" :counts="array_filter($operationCounts, fn ($count) => $count !== null)" />

@if ($showCurrentAssignments)
<x-card title="Currently assigned items" description="Assets currently held by an employee or location." id="current-assignments" data-tab-panel role="tabpanel" aria-labelledby="tab-current-assignments">
    <x-table caption="Currently assigned items">
        <x-slot:toolbar>
            <form class="ui-filters" method="GET" action="{{ route('operations.assignments') }}#current-assignments" data-filters>
                <x-form.field name="holder_type" label="Assigned to" type="select" :options="['employee' => 'Employee', 'location' => 'Location']" placeholder="All holders" :value="$currentAssignmentFilters['holder_type'] ?? ''" />
                <div class="ui-filter-summary ui-field-full">
                    <x-filter-summary :total="$currentAssignments->total()" noun="item" :filters="['Assigned to' => isset($currentAssignmentFilters['holder_type']) ? ucfirst($currentAssignmentFilters['holder_type']) : null]" />
                    <button class="ui-btn ui-btn-primary" type="submit">Filter items</button>
                    <a class="ui-btn ui-btn-ghost" href="{{ route('operations.assignments') }}#current-assignments">Clear</a>
                </div>
            </form>
        </x-slot:toolbar>
        <thead><tr><th>Asset</th><th>Assigned to</th><th>Location</th><th>Assigned</th><th>Assigned by</th></tr></thead>
        <tbody>
            @forelse ($currentAssignments as $assignment)
                <tr>
                    <td><x-asset-cell :asset="$assignment->asset" /></td>
                    <td><span class="ui-cell-main">{{ $assignment->holderLabel() }}</span><span class="ui-cell-sub">{{ ucfirst($assignment->assignment_type ?? 'employee') }}</span></td>
                    <td>{{ $assignment->assignment_type === 'location' ? ($assignment->location?->name ?? '—') : ($assignment->employee?->location?->name ?? '—') }}</td>
                    <td>{{ $assignment->assigned_at?->format('M j, Y') }}</td>
                    <td>{{ $assignment->assignedBy?->name ?? 'System' }}</td>
                </tr>
            @empty
                <x-table.empty colspan="5" title="No items are currently assigned." />
            @endforelse
        </tbody>
        <x-slot:footer>{{ $currentAssignments->links() }}</x-slot:footer>
    </x-table>
</x-card>
@endif

<x-card title="Assignment history" description="Every assignment, newest first." id="assignment-history" data-tab-panel role="tabpanel" aria-labelledby="tab-assignment-history">
    @php
        $assetOptions = $assignmentAssets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' - '.$asset->name])->all();
        $locationOptions = $assignmentLocations->pluck('name', 'id')->all();
        $itemOptions = $assignmentCategories->pluck('name', 'id')->all();
        $historyStatuses = ['active' => 'Active', 'returned' => 'Returned', 'transferred' => 'Transferred out', 'closed' => 'Closed'];
    @endphp
    <x-table caption="Assignment history">
        <x-slot:toolbar>
            <form class="ui-filters" method="GET" action="{{ route('operations.assignments') }}#assignment-history" data-filters>
                <x-form.field name="asset_id" label="Asset" type="select" :options="$assetOptions" placeholder="All assets" :value="$assignmentFilters['asset_id'] ?? ''" />
                <x-form.field name="location_id" label="Location" type="select" :options="$locationOptions" placeholder="All locations" :value="$assignmentFilters['location_id'] ?? ''" />
                <x-form.field name="category_id" label="Item" type="select" :options="$itemOptions" placeholder="All items" :value="$assignmentFilters['category_id'] ?? ''" />
                <x-form.field name="status" label="Status" type="select" :options="$historyStatuses" placeholder="All statuses" :value="$assignmentFilters['status'] ?? ''" />
                <div class="ui-filter-summary ui-field-full">
                    <x-filter-summary :total="$assignments->total()" noun="assignment" :filters="[
                        'Asset' => isset($assignmentFilters['asset_id']) ? ($assetOptions[$assignmentFilters['asset_id']] ?? null) : null,
                        'Location' => isset($assignmentFilters['location_id']) ? ($locationOptions[$assignmentFilters['location_id']] ?? null) : null,
                        'Item' => isset($assignmentFilters['category_id']) ? ($itemOptions[$assignmentFilters['category_id']] ?? null) : null,
                        'Status' => isset($assignmentFilters['status']) ? $historyStatuses[$assignmentFilters['status']] : null,
                    ]" />
                    <button class="ui-btn ui-btn-primary" type="submit">Filter history</button>
                    <a class="ui-btn ui-btn-ghost" href="{{ route('operations.assignments') }}#assignment-history">Clear</a>
                </div>
            </form>
        </x-slot:toolbar>
        <thead><tr><th>Asset</th><th>Assigned to</th><th>Assigned</th><th>Assignment state</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
            @forelse ($assignments as $assignment)
                <tr>
                    <td><x-asset-cell :asset="$assignment->asset" /></td>
                    <td><span class="ui-cell-main">{{ $assignment->assignment_type === 'location' ? $assignment->location?->name : $formatName($assignment->employee) }}</span><span class="ui-cell-sub">{{ $assignment->source_action === 'TRANSFER' ? 'Transfer assignment' : 'Initial assignment' }} - {{ ucfirst($assignment->assignment_type ?? 'employee') }}</span></td>
                    <td><span class="ui-cell-main">{{ $assignment->assigned_at?->format('M j, Y') }}</span><span class="ui-cell-sub">by {{ $assignment->assignedBy?->name ?? '—' }}</span></td>
                    <td>
                        @if ($next = $assignment->nextAssignments->first())
                            <x-badge tone="info">Transferred out</x-badge>
                            <span class="ui-cell-sub">To {{ $next->employee ? $formatName($next->employee) : $next->location?->name }} - {{ $assignment->closed_at?->format('M j, Y H:i') }}</span>
                        @elseif ($assignment->closed_at)
                            <x-badge tone="neutral">{{ $assignment->assetReturn ? 'Returned' : 'Closed' }}</x-badge>
                            <span class="ui-cell-sub">{{ $assignment->closed_at->format('M j, Y H:i') }}</span>
                        @else
                            <x-badge tone="primary">Active</x-badge>
                        @endif
                        @if ($assignment->source_action === 'TRANSFER')
                            <span class="ui-cell-sub">From {{ $assignment->previousAssignment?->employee ? $formatName($assignment->previousAssignment->employee) : ($assignment->previousAssignment?->location?->name ?? 'Unassigned') }}</span>
                            <span class="ui-cell-sub">{{ $assignment->transfer_reason }}</span>
                        @endif
                    </td>
                    <td class="ui-col-actions">
                        <div class="ui-actions">
                            @if ($assignment->source_action !== 'TRANSFER' && $assignment->nextAssignments->isEmpty() && $assignment->closed_at === null)
                            <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-assignment-{{ $assignment->id }}">Edit</button>
                            <x-delete-button :action="route('operations.records.destroy', ['type' => 'assignment', 'record' => $assignment->id])" label="Undo" title="Undo this assignment?" confirm="Use this only to correct a mistake. If there are no dependent transactions, the assignment is soft-deleted, the asset goes back to Available, and the change is kept in history. To take an asset back, use Record a return." />
                            @else
                                <span class="ui-cell-sub">{{ $assignment->source_action === 'TRANSFER' ? 'Transfer history' : 'Closed assignment history' }}</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <x-table.empty colspan="5" title="No assignments recorded yet." message="Assign an available asset to an employee or location to get started." />
            @endforelse
        </tbody>
        <x-slot:footer>{{ $assignments->links() }}</x-slot:footer>
    </x-table>
</x-card>

@include('operations.sections.returns', ['embedded' => true])
@if ($showTransfers)
    @include('operations.sections.transfers')
@endif
@if ($showRequests)
    @include('operations.sections.requests')
@endif

<x-dialog-form id="assign-asset" title="Assign available assets" description="Select one or more unassigned assets in Good or Fair condition." :action="route('operations.assignments.store')" submit="Assign assets" size="lg">
    <fieldset class="ui-field ui-field-full">
        <legend class="ui-label">Assets <span class="ui-required" aria-hidden="true">*</span></legend>
        <input class="ui-control" type="search" data-asset-search aria-label="Search available assets" placeholder="Search by asset code or name" autocomplete="off" style="margin-bottom: .5rem;">
        <div class="ui-control" style="max-height: 7rem; overflow-y: auto; height: auto;" role="group" aria-label="Available assets">
            @forelse ($availableAssets as $asset)
                <label data-asset-option style="display: block; padding: .35rem 0; cursor: pointer;">
                    <input type="checkbox" name="asset_ids[]" value="{{ $asset->id }}" @checked(old('_dialog') === 'assign-asset' && in_array($asset->id, old('asset_ids', [])))>
                    {{ $asset->asset_code }} - {{ $asset->name }}
                </label>
            @empty
                <span class="ui-muted">No assets are available for assignment.</span>
            @endforelse
            <span class="ui-muted" data-asset-no-results hidden>No matching assets found.</span>
        </div>
        <p class="ui-hint" data-asset-selected-count aria-live="polite"></p>
        <div data-asset-selected-list hidden style="max-height: 7rem; overflow-y: auto;">
            <strong class="ui-label">Selected assets</strong>
            <ul style="margin: .25rem 0 0; padding-left: 1.25rem;"></ul>
        </div>
        @if (old('_dialog') === 'assign-asset' && $errors->has('asset_ids'))
            <p class="ui-error">{{ $errors->first('asset_ids') }}</p>
        @endif
    </fieldset>
    <x-form.field scope="assign-asset" name="assignment_type" label="Assign to" type="select" :options="['employee' => 'Employee', 'location' => 'Location']" required :wide="true" />
    <div class="ui-field-full" data-assignment-target="employee">
        <div class="ui-form-grid">
            <x-form.field scope="assign-asset" name="employee_id" label="Employee" type="select" data-searchable :wide="true"
                :options="$employees->mapWithKeys(fn ($employee) => [$employee->id => $formatName($employee)])->all()" placeholder="Select an employee" />
        </div>
    </div>
    <div class="ui-field-full" data-assignment-target="location" hidden>
        <div class="ui-form-grid">
            <x-form.field scope="assign-asset" name="location_id" label="Location" type="select" data-searchable :wide="true"
                :options="$locations->mapWithKeys(fn ($location) => [$location->id => $location->name])->all()" placeholder="Select a location" />
        </div>
    </div>
    <x-form.field scope="assign-asset" name="assigned_at" label="Assignment date" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
    <x-form.field scope="assign-asset" name="remarks" label="Remarks" maxlength="5000" :wide="true" />
</x-dialog-form>



@foreach ($assignments as $assignment)
    @if ($assignment->source_action !== 'TRANSFER' && $assignment->nextAssignments->isEmpty() && $assignment->closed_at === null)
        @php($scope = 'edit-assignment-'.$assignment->id)
        <x-dialog-form :id="$scope" title="Edit assignment" :description="$assignment->asset?->asset_code.' · '.($assignment->assignment_type === 'location' ? $assignment->location?->name : $formatName($assignment->employee))" :action="route('operations.records.update', ['type' => 'assignment', 'record' => $assignment->id])" method="PUT" size="sm">
            <x-form.field :scope="$scope" name="assigned_at" label="Assigned date" type="datetime-local" :value="$assignment->assigned_at?->format('Y-m-d\TH:i')" required :wide="true" />
            <x-form.field :scope="$scope" name="remarks" label="Remarks" :value="$assignment->remarks" maxlength="5000" :wide="true" />
        </x-dialog-form>
    @endif
@endforeach

@include('operations.partials.assignment-target-script')
