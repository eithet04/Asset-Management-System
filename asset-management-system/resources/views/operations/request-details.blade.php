@php
    $requester = $assetRequest->requester;
    $roleLabel = match ($requesterRole) {
        \App\Models\User::ROLE_EMPLOYEE => 'Employee',
        \App\Models\User::ROLE_DEPARTMENT_MANAGER => 'Department Manager',
        default => \Illuminate\Support\Str::headline($requesterRole ?? 'Unknown'),
    };
    $canReviewPending = $canManage && $assetRequest->status === 'pending';
    $canFulfillLegacy = $canManage && $assetRequest->status === 'approved' && ! $assetRequest->fulfilled_asset_id;
    $backRoute = ($canManage || auth()->user()->role?->slug === \App\Models\User::ROLE_MANAGER)
        ? route('operations.requests')
        : ($requesterRole === \App\Models\User::ROLE_EMPLOYEE ? route('employee.requests') : route('operations.my-requests'));
@endphp

<x-layouts.app :title="'Asset request #'.$assetRequest->id" section="Asset requests">
<div class="ui-page">
<x-page-header :title="'Asset request #'.$assetRequest->id" description="Request details, assigned assets, review decision and audit history.">
    <x-slot:actions>
        <a class="ui-btn ui-btn-secondary" href="{{ $backRoute }}">Back to requests</a>
        @if ($canReviewPending && $availableAssets->isNotEmpty())
            <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="approve-request">Approve and assign</button>
        @endif
        @if ($canReviewPending)
            <button class="ui-btn ui-btn-danger" type="button" data-dialog-open="cancel-request">Cancel request</button>
        @elseif ($canFulfillLegacy)
            <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="fulfill-request">Assign approved request</button>
        @endif
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<div class="ui-split">
    <x-card title="Request information">
        <dl class="ui-definition-list">
            <div><dt>Requester</dt><dd>{{ $requester?->name ?? 'Former user' }}</dd></div>
            <div><dt>Role</dt><dd>{{ $roleLabel }}</dd></div>
            <div><dt>Employee ID</dt><dd>{{ $requester?->employee?->employee_code ?? '—' }}</dd></div>
            <div><dt>Department</dt><dd>{{ $assetRequest->department?->name ?? '—' }}</dd></div>
            <div><dt>Category</dt><dd>{{ $assetRequest->category?->name ?? '—' }}</dd></div>
            <div><dt>Request date</dt><dd>{{ $assetRequest->created_at?->format('M j, Y H:i') }}</dd></div>
            <div><dt>Status</dt><dd><x-badge :status="$assetRequest->status" /></dd></div>
        </dl>
        <div class="ui-field ui-field-full"><span class="ui-label">Request reason</span><p class="ui-note">{{ $assetRequest->business_reason }}</p></div>
    </x-card>

    <x-card title="Decision details">
        @if ($assetRequest->status === 'cancelled')
            <dl class="ui-definition-list">
                <div><dt>Cancelled by</dt><dd>{{ $assetRequest->cancelledBy?->name ?? '—' }}</dd></div>
                <div><dt>Cancelled at</dt><dd>{{ $assetRequest->cancelled_at?->format('M j, Y H:i') ?? '—' }}</dd></div>
                <div><dt>Cancellation reason</dt><dd>{{ $assetRequest->cancellation_reason }}</dd></div>
            </dl>
        @elseif (in_array($assetRequest->status, ['approved', 'fulfilled'], true))
            <dl class="ui-definition-list">
                <div><dt>Approved by</dt><dd>{{ $assetRequest->reviewedBy?->name ?? '—' }}</dd></div>
                <div><dt>Approval date</dt><dd>{{ $assetRequest->reviewed_at?->format('M j, Y H:i') ?? '—' }}</dd></div>
                <div><dt>Assigned asset</dt><dd>{{ $assetRequest->fulfilledAsset ? $assetRequest->fulfilledAsset->asset_code.' · '.$assetRequest->fulfilledAsset->name : 'Awaiting assignment' }}</dd></div>
                <div><dt>Assignment date</dt><dd>{{ $assetRequest->fulfilledAsset?->currentAssignment?->assigned_at?->format('M j, Y H:i') ?? '—' }}</dd></div>
                @if ($assetRequest->reviewer_remarks)<div><dt>Approval remarks</dt><dd>{{ $assetRequest->reviewer_remarks }}</dd></div>@endif
            </dl>
        @else
            <p class="ui-muted">This request is waiting for review.</p>
        @endif
    </x-card>
</div>

<x-card title="Requester's currently assigned assets" description="Review these assets before deciding whether the request is appropriate.">
    <x-table caption="Assets currently assigned to requester">
        <thead><tr><th>Asset code</th><th>Asset name</th><th>Category</th><th>Brand / model</th><th>Serial number</th><th>Assignment date</th><th>Condition</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($assignedAssets as $asset)
                <tr>
                    <td class="ui-code">{{ $asset->asset_code }}</td><td>{{ $asset->name }}</td><td>{{ $asset->category?->name ?? '—' }}</td>
                    <td>{{ trim(($asset->brand ?? '').' '.($asset->model ?? '')) ?: '—' }}</td><td class="ui-code">{{ $asset->serial_number ?? '—' }}</td>
                    <td>{{ $asset->currentAssignment?->assigned_at?->format('M j, Y') ?? '—' }}</td><td>{{ \Illuminate\Support\Str::headline($asset->condition) }}</td><td><x-badge :status="$asset->status" /></td>
                </tr>
            @empty
                <x-table.empty colspan="8" title="No assets are currently assigned to this requester." />
            @endforelse
        </tbody>
    </x-table>
</x-card>

@if ($canReviewPending || $canFulfillLegacy)
    <x-card title="Available assets" :description="$assetRequest->category ? 'Only available '.$assetRequest->category->name.' assets can be selected.' : 'Available assets matching this request.'">
        <x-table caption="Available assets matching requested category">
            <thead><tr><th>Asset code</th><th>Asset name</th><th>Category</th><th>Brand / model</th><th>Serial number</th><th>Condition</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($availableAssets as $asset)
                    <tr><td class="ui-code">{{ $asset->asset_code }}</td><td>{{ $asset->name }}</td><td>{{ $asset->category?->name ?? '—' }}</td><td>{{ trim(($asset->brand ?? '').' '.($asset->model ?? '')) ?: '—' }}</td><td class="ui-code">{{ $asset->serial_number ?? '—' }}</td><td>{{ \Illuminate\Support\Str::headline($asset->condition) }}</td><td><x-badge :status="$asset->status" /></td></tr>
                @empty
                    <x-table.empty colspan="7" title="No matching assets are available." message="The request cannot be approved until an asset in this category is available." />
                @endforelse
            </tbody>
        </x-table>
    </x-card>
@endif

<x-card title="Request history" description="Recorded submission, review and assignment actions.">
    <x-table caption="Asset request audit history">
        <thead><tr><th>Date and time</th><th>Action</th><th>Status change</th><th>Performed by</th><th>Asset</th><th>Remarks</th></tr></thead>
        <tbody>
            @forelse ($assetRequest->history as $entry)
                <tr>
                    <td>{{ $entry->created_at?->format('M j, Y H:i') }}</td><td>{{ \Illuminate\Support\Str::headline($entry->action) }}</td>
                    <td>{{ $entry->previous_status ? \Illuminate\Support\Str::headline($entry->previous_status).' → ' : '' }}{{ \Illuminate\Support\Str::headline($entry->new_status) }}</td>
                    <td>{{ $entry->performedBy?->name ?? 'System' }}</td><td>{{ $entry->asset ? $entry->asset->asset_code.' · '.$entry->asset->name : '—' }}</td><td>{{ $entry->remarks ?? '—' }}</td>
                </tr>
            @empty
                <x-table.empty colspan="6" title="No history entries are available." />
            @endforelse
        </tbody>
    </x-table>
</x-card>

@if ($canReviewPending)
    @if ($availableAssets->isNotEmpty())
        <x-dialog-form id="approve-request" title="Approve and assign asset" :description="'Request #'.$assetRequest->id.' · '.$assetRequest->category?->name" :action="route('operations.requests.review', $assetRequest)" method="PUT" submit="Approve and assign">
            <input type="hidden" name="decision" value="approve">
            <x-form.field scope="approve-request" name="asset_id" label="Available asset" type="select" data-searchable :options="$availableAssets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' · '.$asset->name.' · '.trim(($asset->brand ?? '').' '.($asset->model ?? ''))])->all()" placeholder="Select a matching asset" required :wide="true" />
            <x-form.field scope="approve-request" name="reviewer_remarks" label="Approval remarks" type="textarea" maxlength="5000" :wide="true" />
        </x-dialog-form>
    @endif

    <x-dialog-form id="cancel-request" title="Cancel asset request" description="A cancellation reason is required and will be visible to the requester." :action="route('operations.requests.review', $assetRequest)" method="PUT" submit="Cancel request">
        <input type="hidden" name="decision" value="cancel">
        <x-form.field scope="cancel-request" name="cancellation_reason" label="Cancellation reason" type="textarea" minlength="5" maxlength="5000" required :wide="true" placeholder="Explain why this request is being cancelled" />
    </x-dialog-form>
@elseif ($canFulfillLegacy)
    <x-dialog-form id="fulfill-request" title="Assign asset to approved request" :description="'Request #'.$assetRequest->id" :action="route('operations.requests.fulfill', $assetRequest)" submit="Assign asset">
        <x-form.field scope="fulfill-request" name="asset_id" label="Available asset" type="select" data-searchable :options="$availableAssets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' · '.$asset->name])->all()" placeholder="Select a matching asset" required :wide="true" />
    </x-dialog-form>
@endif
</div>
</x-layouts.app>
