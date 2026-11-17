@php
    $isTechnician = $role === 'it_technician';
    $maintenanceStatusOptions = ['requested' => 'Requested', 'in_progress' => 'In progress', 'completed' => 'Completed'];
    $technicianOptions = $technicians->pluck('name', 'id')->all();
@endphp

<x-page-header :title="$pageTitle" :description="$descriptions['maintenance']">
    <x-slot:actions>
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="new-maintenance"><x-icon name="plus" /> New request</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<x-table caption="Maintenance requests">
    <x-slot:toolbar>
        <form class="ui-filters" method="GET" action="{{ route('operations.maintenance') }}">
            <x-form.field name="status" label="Status" type="select" :options="$maintenanceStatusOptions" placeholder="All statuses" :value="$maintenanceStatus ?? ''" id="filter-maintenance-status" />
            <div class="ui-filters-actions">
                <button class="ui-btn ui-btn-primary" type="submit">Apply filter</button>
                @if ($maintenanceStatus)<a class="ui-btn ui-btn-ghost" href="{{ route('operations.maintenance') }}">Clear</a>@endif
            </div>
        </form>
    </x-slot:toolbar>
    <thead><tr><th>Request</th><th>Asset / problem</th><th>Technician</th><th>Status</th><th class="ui-col-num">Cost</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($maintenanceRecords as $record)
            <tr>
                <td><span class="ui-cell-main">#{{ $record->id }}</span><span class="ui-cell-sub">{{ $record->reported_at?->format('M j, Y') }} · {{ $record->createdBy?->name ?? '—' }}</span></td>
                <td>
                    <span class="ui-cell-main">{{ $record->asset?->name }} <span class="ui-code">{{ $record->asset?->asset_code }}</span></span>
                    <span class="ui-cell-sub ui-clamp" title="{{ $record->description }}">{{ $record->description }}</span>
                    @if ($record->attachment_path && (! $isTechnician || in_array($record->assigned_to_user_id, [null, auth()->id()], true)))
                        <a class="ui-link ui-cell-sub" href="{{ route('operations.attachments.download', ['type' => 'maintenance', 'id' => $record->id]) }}">View photo</a>
                    @endif
                </td>
                <td>{{ $record->assignedTo?->name ?? 'Unassigned' }}</td>
                <td>
                    <x-badge :status="$record->status" />
                    @if ($record->outcome)<x-badge :tone="$record->outcome === 'repaired' ? 'success' : 'danger'">{{ $record->outcomeLabel() }}</x-badge>@endif
                    @if ($record->completed_at)<span class="ui-cell-sub">{{ $record->completed_at->format('M j, Y') }}</span>@endif
                </td>
                <td class="ui-col-num">{{ $record->cost !== null ? number_format((float) $record->cost, 2) : '—' }}</td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="update-maintenance-{{ $record->id }}">Update</button>
                        @if ($record->status === 'completed' && in_array($role, ['admin', 'manager', 'asset_controller'], true))
                            <x-delete-button :action="route('operations.records.destroy', ['type' => 'maintenance', 'record' => $record->id])" confirm="Permanently delete this completed maintenance record and attachment?" />
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="6" title="No maintenance requests yet." message="Report a problem with an asset to start a repair request."><button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="new-maintenance"><x-icon name="plus" /> New request</button></x-table.empty>
        @endforelse
    </tbody>
    <x-slot:footer>{{ $maintenanceRecords->links() }}</x-slot:footer>
</x-table>

<x-dialog-form id="new-maintenance" title="Submit a maintenance request" description="Describe the problem, attach a photo and assign a technician." :action="route('operations.maintenance.store')" submit="Create maintenance request" :files="true">
    <x-form.field scope="new-maintenance" name="asset_id" label="Asset" type="select" :options="$assets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' · '.$asset->name])->all()" placeholder="Select asset" required :wide="true" />
    @if ($isTechnician)
        <input type="hidden" name="assigned_to_user_id" value="{{ auth()->id() }}">
        <div class="ui-field ui-field-full"><span class="ui-label">Assigned technician</span><p class="ui-note">{{ auth()->user()->name }}</p></div>
    @else
        <x-form.field scope="new-maintenance" name="assigned_to_user_id" label="Technician" type="select" :options="$technicianOptions" placeholder="Unassigned" :wide="true" />
    @endif
    <x-form.field scope="new-maintenance" name="description" label="Problem description" type="textarea" required maxlength="5000" :wide="true" />
    <x-form.field scope="new-maintenance" name="photo" label="Photo attachment" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WebP." :wide="true" />
</x-dialog-form>

@foreach ($maintenanceRecords as $record)
    @php($scope = 'update-maintenance-'.$record->id)
    <x-dialog-form :id="$scope" title="Update maintenance #{{ $record->id }}" :description="$record->asset?->asset_code.' · '.$record->description" :action="route('operations.maintenance.update', $record)" method="PUT" submit="Save update">
        @if ($isTechnician)
            <input type="hidden" name="assigned_to_user_id" value="{{ auth()->id() }}">
            <div class="ui-field"><span class="ui-label">Technician</span><p class="ui-note">{{ auth()->user()->name }}</p></div>
        @else
            <x-form.field :scope="$scope" name="assigned_to_user_id" label="Technician" type="select" :options="$technicianOptions" placeholder="Unassigned" :value="$record->assigned_to_user_id" />
        @endif
        <x-form.field :scope="$scope" name="status" label="Repair status" type="select" :options="$maintenanceStatusOptions" :value="$record->status" />
        <x-form.field :scope="$scope" name="outcome" label="Outcome (when completed)" type="select" :options="\App\Models\MaintenanceRecord::OUTCOMES" :value="$record->outcome" placeholder="Choose when the work is done" hint="Needed when the status is Completed." />
        <x-form.field :scope="$scope" name="condition" label="Condition after repair" type="select" :options="['good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor']" placeholder="Leave as it is" />
        <x-form.field :scope="$scope" name="cost" label="Cost" type="number" min="0" step="0.01" :value="$record->cost" />
        <x-form.field :scope="$scope" name="completed_at" label="Completion date" type="datetime-local" :value="$record->completed_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')" />
        @if ($isTechnician)
            <x-form.field :scope="$scope" name="technical_notes" label="Technical notes" type="textarea" rows="2" required minlength="3" maxlength="5000" :wide="true" />
        @endif
    </x-dialog-form>
@endforeach
