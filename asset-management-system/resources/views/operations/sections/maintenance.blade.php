@php
    $isTechnician = $role === \App\Models\User::ROLE_IT_TECHNICIAN;
    $canReview = in_array($role, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_ASSET_CONTROLLER], true);
    $statusOptions = \App\Models\MaintenanceRecord::STATUSES;
@endphp

<x-page-header :title="$pageTitle" :description="$isTechnician ? 'Tasks assigned to you. Complete repairs and hand assets back for receipt confirmation.' : 'Review maintenance requests, assign approved work to IT, and confirm repaired asset handovers.'">
    <x-slot:actions>
        @if (! $isTechnician)<a class="ui-btn ui-btn-secondary" href="{{ route('operations.my-maintenance') }}">My maintenance requests</a>@endif
    </x-slot:actions>
</x-page-header>
<x-flash-messages />

@if ($canReview)
    <x-card title="Pending requests" description="Review each request before assigning it to a technician." id="reported">
        <div class="ui-table-scroll">
            <table class="ui-table">
                <thead><tr><th>Request</th><th>Requester / department</th><th>Asset</th><th>Problem</th><th>Reported</th><th class="ui-col-actions">Actions</th></tr></thead>
                <tbody>
                    @forelse ($reportedRecords as $record)
                        <tr>
                            <td><a class="ui-link ui-code" href="{{ route('operations.maintenance.show', $record) }}">#{{ $record->id }}</a></td>
                            <td>{{ $record->createdBy?->name ?? '—' }}<span class="ui-cell-sub">{{ $record->createdBy?->employee?->department?->name ?? '—' }}</span></td>
                            <td>{{ $record->asset?->name }}<span class="ui-cell-sub ui-code">{{ $record->asset?->asset_code }} · {{ $record->asset?->category?->name }}</span></td>
                            <td><span class="ui-clamp" title="{{ $record->description }}">{{ $record->description }}</span>
                                @if ($record->attachment_path)<a class="ui-link ui-cell-sub" href="{{ route('operations.attachments.download', ['type' => 'maintenance', 'id' => $record->id]) }}">View damage photo</a>@endif
                            </td>
                            <td>{{ $record->reported_at?->format('M j, Y H:i') }}</td>
                            <td class="ui-col-actions">
                                <div class="ui-actions">
                                    <form method="POST" action="{{ route('operations.maintenance.approve', $record) }}" data-confirm="Approve request #{{ $record->id }}?">
                                        @csrf @method('PUT')<button class="ui-btn ui-btn-primary ui-btn-sm" type="submit">Approve</button>
                                    </form>
                                    <button class="ui-btn ui-btn-ghost ui-btn-sm" type="button" data-dialog-open="reject-maintenance-{{ $record->id }}">Reject</button>
                                    <x-delete-button :action="route('operations.records.destroy', ['type' => 'maintenance', 'record' => $record->id])" label="Delete" confirm="Delete this unprocessed maintenance request? Only records without workflow history can be deleted; the record will be soft-deleted." />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty colspan="6" title="No pending requests." message="New requests from employees and department staff will appear here." icon="maintenance" />
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $reportedRecords->links() }}
    </x-card>
@endif

<x-table caption="Maintenance requests and tasks">
    <x-slot:toolbar>
        <form class="ui-filters" method="GET" action="{{ route('operations.maintenance') }}">
            <x-form.field name="q" label="Search" type="search" :value="$maintenanceFilters['q'] ?? ''" placeholder="Request ID, requester or asset code" />
            @if ($canReview)
                <x-form.field name="department_id" label="Department" type="select" :options="$maintenanceDepartments" :value="$maintenanceFilters['department_id'] ?? ''" placeholder="All departments" />
                <x-form.field name="category_id" label="Item" type="select" :options="$maintenanceCategories" :value="$maintenanceFilters['category_id'] ?? ''" placeholder="All items" />
            @endif
            <x-form.field name="status" label="Status" type="select" :options="$statusOptions" :value="$maintenanceFilters['status'] ?? ''" placeholder="All statuses" />
            <div class="ui-filters-actions"><button class="ui-btn ui-btn-primary" type="submit">Filter</button><a class="ui-btn ui-btn-ghost" href="{{ route('operations.maintenance') }}">Clear</a></div>
        </form>
    </x-slot:toolbar>
    <thead><tr><th>Maintenance / request</th><th>Requester</th><th>Role</th><th>Department</th><th>Asset</th><th>Item</th><th>Problem description</th><th>Request date</th><th>Status</th><th>Assigned IT staff</th><th class="ui-col-actions">Actions</th></tr></thead>
    <tbody>
        @forelse ($maintenanceRecords as $record)
            <tr>
                <td><a class="ui-link ui-cell-main" href="{{ route('operations.maintenance.show', $record) }}">#{{ $record->id }}</a>
                    @if ($record->sent_to_it_at)<span class="ui-cell-sub">Sent {{ $record->sent_to_it_at->format('M j, Y H:i') }} by {{ $record->sentBy?->name ?? '—' }}</span>@endif
                </td>
                <td>{{ $record->createdBy?->name ?? '—' }}</td>
                <td>{{ str($record->createdBy?->role?->slug ?? '—')->replace('_', ' ')->headline() }}</td>
                <td>{{ $record->createdBy?->employee?->department?->name ?? '—' }}</td>
                <td><span class="ui-cell-main">{{ $record->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $record->asset?->asset_code }}</span></td>
                <td>{{ $record->asset?->category?->name ?? '—' }}</td>
                <td><span class="ui-clamp" title="{{ $record->description }}">{{ $record->description }}</span></td>
                <td>{{ $record->reported_at?->format('M j, Y H:i') }}</td>
                <td><x-badge :status="$record->status">{{ $record->statusLabel() }}</x-badge><span class="ui-cell-sub">Asset: {{ \Illuminate\Support\Str::headline($record->asset?->status ?? 'unknown') }}</span></td>
                <td>{{ $record->assignedTo?->name ?? '—' }}</td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        <a class="ui-btn ui-btn-secondary ui-btn-sm" href="{{ route('operations.maintenance.show', $record) }}">{{ $isTechnician ? 'Open task' : 'Details' }}</a>
                        @if ($canReview && $record->status === 'approved')
                            <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="send-maintenance-{{ $record->id }}">Assign to IT</button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="11" title="No maintenance tasks found." :message="$isTechnician ? 'Tasks assigned to you will appear here after the Admin or Asset Controller sends them to IT.' : 'Approved and forwarded requests will appear here.'" icon="maintenance" />
        @endforelse
    </tbody>
    <x-slot:footer>{{ $maintenanceRecords->links() }}</x-slot:footer>
</x-table>

@foreach ($reportedRecords as $record)
    <x-dialog-form :id="'reject-maintenance-'.$record->id" title="Reject maintenance request" :description="'Request #'.$record->id.' · '.$record->asset?->asset_code" :action="route('operations.maintenance.reject', $record)" method="PUT" submit="Reject request" size="sm">
        <x-form.field name="rejection_reason" label="Reason for rejection" type="textarea" required minlength="3" maxlength="2000" :wide="true" />
    </x-dialog-form>
@endforeach

@foreach ($maintenanceRecords->where('status', 'approved') as $record)
    <x-dialog-form :id="'send-maintenance-'.$record->id" title="Forward approved request to IT" :description="'Request #'.$record->id.' · '.$record->asset?->asset_code.' · '.$record->asset?->name" :action="route('operations.maintenance.send', $record)" method="PUT" submit="Send to IT">
        <div class="ui-field ui-field-full"><span class="ui-label">Requester problem</span><p class="ui-note">{{ $record->description }}</p></div>
        <x-form.field name="assigned_to_user_id" label="IT staff / technician" type="select" required :options="$technicians->pluck('name', 'id')->all()" placeholder="Select technician" :wide="true" />
        <x-form.field name="note" label="Admin / Asset Controller remarks (optional)" type="textarea" maxlength="2000" :wide="true" />
    </x-dialog-form>
@endforeach
