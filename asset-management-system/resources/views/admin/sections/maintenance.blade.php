{{-- Not reachable while /admin/maintenance redirects to /operations/maintenance (Phase 3 merge). --}}
@php
    $statusOptions = ['requested' => 'Requested', 'in_progress' => 'In progress', 'completed' => 'Completed'];
    $technicianOptions = $technicians->pluck('name', 'id')->all();
@endphp

<x-page-header :title="$pageTitle" :description="$descriptions['maintenance']">
    <x-slot:actions>
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="new-maintenance"><x-icon name="plus" /> New request</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<x-table caption="Maintenance">
    <thead><tr><th>Reported</th><th>Asset / problem</th><th>Technician</th><th>Status</th><th class="ui-col-num">Cost</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($maintenanceRecords as $record)
            <tr>
                <td>{{ $record->reported_at->format('M j, Y') }}</td>
                <td>
                    <span class="ui-cell-main">{{ $record->asset->name }} <span class="ui-code">{{ $record->asset->asset_code }}</span></span>
                    <span class="ui-cell-sub ui-clamp">{{ $record->description }}</span>
                    @if ($record->attachment_path)<a class="ui-link ui-cell-sub" href="{{ route('operations.attachments.download', ['type' => 'maintenance', 'id' => $record->id]) }}">View photo</a>@endif
                </td>
                <td>{{ $record->assignedTo?->name ?? 'Unassigned' }}</td>
                <td><x-badge :status="$record->status" /></td>
                <td class="ui-col-num">{{ $record->cost !== null ? number_format((float) $record->cost, 2) : '—' }}</td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="update-maintenance-{{ $record->id }}">Update</button>
                        @if ($record->status === 'completed')
                            <x-delete-button :action="route('admin.maintenance.destroy', $record)" confirm="Delete this completed maintenance record from active lists? Its history will remain stored." />
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="6" title="No maintenance requests yet." />
        @endforelse
    </tbody>
</x-table>

<x-dialog-form id="new-maintenance" title="Create maintenance request" :action="route('admin.maintenance.store')" submit="Create request" :files="true">
    <x-form.field scope="new-maintenance" name="asset_id" label="Asset" type="select" required :wide="true" placeholder="Select asset"
        :options="$assets->whereNotIn('status', ['disposed', 'under_maintenance'])->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' · '.$asset->name])->all()" />
    <x-form.field scope="new-maintenance" name="assigned_to_user_id" label="Assign technician" type="select" :options="$technicianOptions" placeholder="Unassigned" :wide="true" />
    <x-form.field scope="new-maintenance" name="description" label="Problem description" type="textarea" required maxlength="5000" placeholder="Describe the issue" :wide="true" />
    <x-form.field scope="new-maintenance" name="photo" label="Photo attachment" type="file" accept="image/jpeg,image/png,image/webp" :wide="true" />
</x-dialog-form>

@foreach ($maintenanceRecords as $record)
    @php($scope = 'update-maintenance-'.$record->id)
    <x-dialog-form :id="$scope" title="Update maintenance" :description="$record->asset->asset_code.' · '.$record->description" :action="route('admin.maintenance.update', $record)" method="PUT">
        <x-form.field :scope="$scope" name="assigned_to_user_id" label="Technician" type="select" :options="$technicianOptions" placeholder="Unassigned" :value="$record->assigned_to_user_id" />
        <x-form.field :scope="$scope" name="status" label="Status" type="select" :options="$statusOptions" :value="$record->status" />
        <x-form.field :scope="$scope" name="cost" label="Cost" type="number" min="0" step="0.01" :value="$record->cost" />
        <x-form.field :scope="$scope" name="completed_at" label="Completion date" type="datetime-local" :value="$record->completed_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')" />
    </x-dialog-form>
@endforeach
