@php
    // Phase 11: one page for assignments, returns, transfers and asset requests. Tabs follow the role.
    $operationTabs = ['assignment-history' => 'Assignments', 'returns' => 'Record a return', 'return-history' => 'Return history'];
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

<x-tabs label="Asset operations" :tabs="$operationTabs" :counts="array_filter($operationCounts, fn ($count) => $count !== null)" />

<x-card title="Assignment history" description="Every assignment, newest first." id="assignment-history" data-tab-panel role="tabpanel" aria-labelledby="tab-assignment-history">
    <x-table caption="Assignment history">
        <thead><tr><th>Asset</th><th>Assigned to</th><th>Assigned</th><th>Returned</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
            @forelse ($assignments as $assignment)
                <tr>
                    <td><x-asset-cell :asset="$assignment->asset" /></td>
                    <td><span class="ui-cell-main">{{ $assignment->assignment_type === 'location' ? $assignment->location?->name : $formatName($assignment->employee) }}</span><span class="ui-cell-sub">{{ ucfirst($assignment->assignment_type ?? 'employee') }} assignment</span></td>
                    <td><span class="ui-cell-main">{{ $assignment->assigned_at?->format('M j, Y') }}</span><span class="ui-cell-sub">by {{ $assignment->assignedBy?->name ?? '—' }}</span></td>
                    <td>@if ($assignment->closed_at){{ $assignment->closed_at->format('M j, Y') }}@else<x-badge tone="primary">Active</x-badge>@endif</td>
                    <td class="ui-col-actions">
                        <div class="ui-actions">
                            <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-assignment-{{ $assignment->id }}">Edit</button>
                            @unless ($assignment->assetReturn)
                                <x-delete-button :action="route('operations.records.destroy', ['type' => 'assignment', 'record' => $assignment->id])" label="Undo" title="Undo this assignment?" confirm="Use this only to fix a mistake. The record is removed and the asset goes back to Available. To take an asset back from someone, use Record a return instead." />
                            @endunless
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

<x-dialog-form id="assign-asset" title="Assign an available asset" description="Only assets marked Available can be assigned." :action="route('operations.assignments.store')" submit="Assign asset">
    <x-form.field scope="assign-asset" name="asset_id" label="Asset" type="select" data-searchable :wide="true" required
        :options="$availableAssets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' — '.$asset->name])->all()" placeholder="Select an available asset" />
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

<script>
document.addEventListener('change', (event) => {
    if (event.target.name !== 'assignment_type') return;
    updateAssignmentTarget(event.target.form, event.target.value);
});
function updateAssignmentTarget(form, type) {
    form?.querySelectorAll('[data-assignment-target]').forEach((group) => {
        const active = group.dataset.assignmentTarget === type;
        group.hidden = !active;
        group.querySelectorAll('select,input,textarea').forEach((field) => {
            field.disabled = !active;
            field.required = active;
        });
    });
}
document.querySelectorAll('#assign-asset [name="assignment_type"]').forEach((field) => updateAssignmentTarget(field.form, field.value));
</script>

@foreach ($assignments as $assignment)
    @php($scope = 'edit-assignment-'.$assignment->id)
    <x-dialog-form :id="$scope" title="Edit assignment" :description="$assignment->asset?->asset_code.' · '.($assignment->assignment_type === 'location' ? $assignment->location?->name : $formatName($assignment->employee))" :action="route('operations.records.update', ['type' => 'assignment', 'record' => $assignment->id])" method="PUT" size="sm">
        <x-form.field :scope="$scope" name="assigned_at" label="Assigned date" type="datetime-local" :value="$assignment->assigned_at?->format('Y-m-d\TH:i')" required :wide="true" />
        <x-form.field :scope="$scope" name="remarks" label="Remarks" :value="$assignment->remarks" maxlength="5000" :wide="true" />
    </x-dialog-form>
@endforeach
