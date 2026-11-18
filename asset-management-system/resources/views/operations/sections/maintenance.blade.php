@php
    // Phase 10 flow: reported → (Admin / Asset Controller) sent to IT → in repair → back from IT.
    $isTechnician = $role === 'it_technician';
    $canReview = in_array($role, ['admin', 'manager', 'asset_controller'], true);
    $repairStatusOptions = ['requested' => 'Sent to IT (waiting)', 'in_progress' => 'In repair', 'completed' => 'Back from IT (finished)'];
    $filterOptions = $isTechnician
        ? $repairStatusOptions
        : \Illuminate\Support\Arr::except(\App\Models\MaintenanceRecord::STATUSES, ['reported']);
    $technicianOptions = $technicians->pluck('name', 'id')->all();
@endphp

<x-page-header :title="$pageTitle" :description="$isTechnician ? 'Repairs sent to IT. Finish each one and choose whether the asset was repaired.' : 'Problems people report come here first. Send them to IT or turn them down, and follow each repair.'">
    <x-slot:actions>
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="new-maintenance"><x-icon name="plus" /> {{ $isTechnician ? 'New repair' : 'Send an asset to IT' }}</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

@if ($canReview)
    <x-card title="Reported problems" :description="$reportedRecords->isEmpty() ? 'Nothing is waiting.' : $reportedRecords->count().' waiting for you to send to IT or turn down.'" id="reported">
        <x-table caption="Reported problems">
            <thead><tr><th>Asset</th><th>Problem</th><th>Reported by</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @forelse ($reportedRecords as $record)
                    <tr>
                        <td><span class="ui-cell-main">{{ $record->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $record->asset?->asset_code }}</span></td>
                        <td>
                            <span class="ui-clamp" title="{{ $record->description }}">{{ $record->description }}</span>
                            @if ($record->attachment_path)<a class="ui-link ui-cell-sub" href="{{ route('operations.attachments.download', ['type' => 'maintenance', 'id' => $record->id]) }}">View photo</a>@endif
                        </td>
                        <td><span class="ui-cell-main">{{ $record->createdBy?->name ?? '—' }}</span><span class="ui-cell-sub">{{ $record->reported_at?->format('M j, Y H:i') }}</span></td>
                        <td class="ui-col-actions">
                            <div class="ui-actions">
                                <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="send-maintenance-{{ $record->id }}">Send to IT</button>
                                <button class="ui-btn ui-btn-ghost ui-btn-sm" type="button" data-dialog-open="reject-maintenance-{{ $record->id }}">Turn down</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="4" title="No problems are waiting." message="When someone reports a problem with an asset, it shows up here." icon="maintenance" />
                @endforelse
            </tbody>
        </x-table>
    </x-card>
@endif

<x-table caption="Repairs">
    <x-slot:toolbar>
        <form class="ui-filters" method="GET" action="{{ route('operations.maintenance') }}">
            <x-form.field name="status" label="Status" type="select" :options="$filterOptions" placeholder="All statuses" :value="$maintenanceStatus ?? ''" id="filter-maintenance-status" />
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
                <td>
                    <span class="ui-cell-main">#{{ $record->id }}</span>
                    <span class="ui-cell-sub">{{ $record->reported_at?->format('M j, Y') }} · {{ $record->createdBy?->name ?? '—' }}</span>
                    @if ($record->sentBy)<span class="ui-cell-sub">sent to IT by {{ $record->sentBy->name }}</span>@endif
                </td>
                <td>
                    <span class="ui-cell-main">{{ $record->asset?->name }} <span class="ui-code">{{ $record->asset?->asset_code }}</span></span>
                    <span class="ui-cell-sub ui-clamp" title="{{ $record->description }}">{{ $record->description }}</span>
                    @if ($record->rejection_reason)<span class="ui-cell-sub">Turned down: {{ $record->rejection_reason }}</span>@endif
                    @if ($record->attachment_path && (! $isTechnician || in_array($record->assigned_to_user_id, [null, auth()->id()], true)))
                        <a class="ui-link ui-cell-sub" href="{{ route('operations.attachments.download', ['type' => 'maintenance', 'id' => $record->id]) }}">View photo</a>
                    @endif
                </td>
                <td>{{ $record->assignedTo?->name ?? ($record->status === 'rejected' ? '—' : 'Unassigned') }}</td>
                <td>
                    <x-badge :status="$record->status">{{ $record->statusLabel() }}</x-badge>
                    @if ($record->outcome)<x-badge :tone="$record->outcome === 'repaired' ? 'success' : 'danger'">{{ $record->outcomeLabel() }}</x-badge>@endif
                    @if ($record->completed_at)<span class="ui-cell-sub">{{ $record->completed_at->format('M j, Y') }}</span>@endif
                </td>
                <td class="ui-col-num">{{ $record->cost !== null ? number_format((float) $record->cost, 2) : '—' }}</td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        @if ($record->status !== 'rejected')
                            <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="update-maintenance-{{ $record->id }}">Update</button>
                        @endif
                        @if (in_array($record->status, ['completed', 'rejected'], true) && $canReview)
                            <x-delete-button :action="route('operations.records.destroy', ['type' => 'maintenance', 'record' => $record->id])" confirm="Permanently delete this maintenance record and its photo?" />
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="6" title="No repairs yet." :message="$isTechnician ? 'Repairs sent to IT show up here.' : 'Send an asset to IT, or send a reported problem from the list above.'"><button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="new-maintenance"><x-icon name="plus" /> {{ $isTechnician ? 'New repair' : 'Send an asset to IT' }}</button></x-table.empty>
        @endforelse
    </tbody>
    <x-slot:footer>{{ $maintenanceRecords->links() }}</x-slot:footer>
</x-table>

<x-dialog-form id="new-maintenance" :title="$isTechnician ? 'New repair' : 'Send an asset to IT'" description="The asset shows Damaged until IT sends it back." :action="route('operations.maintenance.store')" :submit="$isTechnician ? 'Create repair' : 'Send to IT'" :files="true">
    <x-form.field scope="new-maintenance" name="asset_id" label="Asset" type="select" :options="$assets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' · '.$asset->name])->all()" placeholder="Select asset" required :wide="true" data-searchable />
    @if ($isTechnician)
        <input type="hidden" name="assigned_to_user_id" value="{{ auth()->id() }}">
        <div class="ui-field ui-field-full"><span class="ui-label">Assigned technician</span><p class="ui-note">{{ auth()->user()->name }}</p></div>
    @else
        <x-form.field scope="new-maintenance" name="assigned_to_user_id" label="IT technician" type="select" :options="$technicianOptions" placeholder="Any IT technician" :wide="true" />
    @endif
    <x-form.field scope="new-maintenance" name="description" label="Problem description" type="textarea" required maxlength="5000" :wide="true" />
    <x-form.field scope="new-maintenance" name="photo" label="Photo attachment" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WebP." :wide="true" />
</x-dialog-form>

@foreach ($reportedRecords as $record)
    @php($scope = 'send-maintenance-'.$record->id)
    <x-dialog-form :id="$scope" title="Send to IT" :description="$record->asset?->asset_code.' · '.$record->asset?->name" :action="route('operations.maintenance.send', $record)" method="PUT" submit="Send to IT">
        <div class="ui-field ui-field-full"><span class="ui-label">{{ $record->createdBy?->name ?? 'Reported' }} says</span><p class="ui-note">{{ $record->description }}</p></div>
        <x-form.field :scope="$scope" name="assigned_to_user_id" label="IT technician" type="select" :options="$technicianOptions" placeholder="Any IT technician" :wide="true" />
        <x-form.field :scope="$scope" name="note" label="Note for IT (optional)" type="textarea" rows="2" maxlength="2000" :wide="true" hint="The asset shows Damaged until IT sends it back. The person who reported it is told." />
    </x-dialog-form>
    @php($scope = 'reject-maintenance-'.$record->id)
    <x-dialog-form :id="$scope" title="Turn down this report" :description="$record->asset?->asset_code.' · '.$record->asset?->name" :action="route('operations.maintenance.reject', $record)" method="PUT" submit="Turn down" size="sm">
        <x-form.field :scope="$scope" name="rejection_reason" label="Reason" type="textarea" rows="3" required minlength="3" maxlength="2000" :wide="true" hint="The person who reported it sees this reason." />
    </x-dialog-form>
@endforeach

@foreach ($maintenanceRecords->where('status', '!=', 'rejected') as $record)
    @php($scope = 'update-maintenance-'.$record->id)
    <x-dialog-form :id="$scope" title="Update repair #{{ $record->id }}" :description="$record->asset?->asset_code.' · '.$record->description" :action="route('operations.maintenance.update', $record)" method="PUT" submit="Save update">
        @if ($isTechnician)
            <input type="hidden" name="assigned_to_user_id" value="{{ auth()->id() }}">
            <div class="ui-field"><span class="ui-label">Technician</span><p class="ui-note">{{ auth()->user()->name }}</p></div>
        @else
            <x-form.field :scope="$scope" name="assigned_to_user_id" label="IT technician" type="select" :options="$technicianOptions" placeholder="Any IT technician" :value="$record->assigned_to_user_id" />
        @endif
        <x-form.field :scope="$scope" name="status" label="Repair status" type="select" :options="$repairStatusOptions" :value="$record->status" />
        <x-form.field :scope="$scope" name="outcome" label="Outcome (when finished)" type="select" :options="\App\Models\MaintenanceRecord::OUTCOMES" :value="$record->outcome" placeholder="Choose when the work is done" hint="When finished, the asset goes back to the Asset Controller: Available (or to its holder), or Damaged if it cannot be repaired." />
        <x-form.field :scope="$scope" name="condition" label="Condition after repair" type="select" :options="['good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor']" placeholder="Leave as it is" />
        <x-form.field :scope="$scope" name="cost" label="Cost" type="number" min="0" step="0.01" :value="$record->cost" />
        <x-form.field :scope="$scope" name="completed_at" label="Completion date" type="datetime-local" :value="$record->completed_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')" />
        @if ($isTechnician)
            <x-form.field :scope="$scope" name="technical_notes" label="Technical notes" type="textarea" rows="2" required minlength="3" maxlength="5000" :wide="true" />
        @endif
    </x-dialog-form>
@endforeach
