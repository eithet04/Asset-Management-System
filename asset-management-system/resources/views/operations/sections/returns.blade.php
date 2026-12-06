{{-- Returns. Shown on its own, or under Assignments ($embedded = true). --}}
@php
    // What happens to the asset after the return (status rules: docs/CHANGELOG.md, Phases 8 and 10).
    $returnStatusOptions = [
        'available' => 'Available: no active assignment',
        'send_to_it' => 'Report for maintenance review',
    ];
    $editReturnStatusOptions = ['available' => 'Available (not assigned)'];
    // Assets an employee has asked to return come first, oldest request first.
    $openAssignments = $openAssignments->sortBy(fn ($assignment) => $assignment->pendingReturnRequest
        ? '0-'.$assignment->pendingReturnRequest->created_at?->format('YmdHis')
        : '1')->values();
@endphp

@unless ($embedded ?? false)
    <x-page-header :title="$pageTitle" :description="$descriptions['returns']" />
    <x-flash-messages />
@endunless

@if ($canRecordReturns)
<x-card title="Record a return" description="Close an active assignment and set the asset’s next status." id="returns" data-tab-panel role="tabpanel" aria-labelledby="tab-returns">
    <x-table caption="Active assignments">
        <thead><tr><th>Asset</th><th>Holder</th><th>Assigned</th><th>Return request</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
            @forelse ($openAssignments as $assignment)
                <tr>
                    <td><span class="ui-cell-main">{{ $assignment->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $assignment->asset?->asset_code }}</span></td>
                    <td><span class="ui-cell-main">{{ $assignment->assignment_type === 'location' ? $assignment->location?->name : $formatName($assignment->employee) }}</span><span class="ui-cell-sub">{{ ucfirst($assignment->assignment_type ?? 'employee') }} assignment</span></td>
                    <td>{{ $assignment->assigned_at?->format('M j, Y') }}</td>
                    <td>
                        @if ($returnRequest = $assignment->pendingReturnRequest)
                            <x-badge :tone="$returnRequest->reportsAProblem() ? 'danger' : 'warning'">{{ $returnRequest->reasonLabel() }}</x-badge>
                            <span class="ui-cell-sub ui-clamp" title="{{ $returnRequest->reason }}">{{ $returnRequest->reason }}</span>
                            <span class="ui-cell-sub">Asked {{ $returnRequest->created_at?->format('M j, Y') }}@if ($returnRequest->photo_path) · <a class="ui-link" href="{{ route('operations.attachments.download', ['type' => 'return-request', 'id' => $returnRequest->id]) }}">View photo</a>@endif</span>
                        @else
                            <span class="ui-cell-sub">—</span>
                        @endif
                    </td>
                    <td class="ui-col-actions">
                        <button class="ui-btn {{ $assignment->pendingReturnRequest ? 'ui-btn-primary' : 'ui-btn-secondary' }} ui-btn-sm" type="button" data-dialog-open="return-{{ $assignment->id }}">{{ $assignment->pendingReturnRequest ? 'Receive return' : 'Record return' }}</button>
                    </td>
                </tr>
            @empty
                <x-table.empty colspan="5" title="There are no active assignments to return." />
            @endforelse
        </tbody>
    </x-table>
</x-card>

@endif

<x-card title="Return history" description="Every recorded return, newest first." id="return-history" data-tab-panel role="tabpanel" aria-labelledby="tab-return-history">
    <x-table caption="Return history">
        <thead><tr><th>Asset</th><th>Previous holder</th><th>Return destination</th><th>Recorded by</th><th>Returned</th><th>Condition</th><th>Next status</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
            @forelse ($returns as $return)
                <tr>
                    <td><span class="ui-cell-main">{{ $return->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $return->asset?->asset_code }}</span></td>
                    <td>{{ $return->assetAssignment?->location?->name ?? $formatName($return->assetAssignment?->employee) ?? '—' }}</td>
                    <td>{{ $return->returnLocation?->name ?? '—' }}</td>
                    <td>{{ $return->receivedBy?->name ?? '—' }}</td>
                    <td>{{ $return->returned_at?->format('M j, Y') }}</td>
                    <td><x-badge :status="$return->returned_condition" /></td>
                    <td><x-badge :status="$return->next_status" /></td>
                    <td class="ui-col-actions">
                        @if ($canRecordReturns)
                        <div class="ui-actions">
                            <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-return-{{ $return->id }}">Edit</button>
                            <x-delete-button :action="route('operations.records.destroy', ['type' => 'return', 'record' => $return->id])" label="Undo" confirm="Undo this return? If there are no dependent transactions, the return is soft-deleted and the asset's prior assignment is restored." />
                        </div>
                        @endif
                    </td>
                </tr>
            @empty
                <x-table.empty colspan="8" title="No asset returns have been recorded." />
            @endforelse
        </tbody>
        <x-slot:footer>{{ $returns->links() }}</x-slot:footer>
    </x-table>
</x-card>

@if ($canRecordReturns)
@foreach ($openAssignments as $assignment)
    @php($scope = 'return-'.$assignment->id)
    <x-dialog-form :id="$scope" title="Record return" :description="$assignment->asset?->asset_code.' · '.$assignment->asset?->name.' from '.($assignment->assignment_type === 'location' ? ($assignment->location?->name ?? 'location') : ($formatName($assignment->employee) ?? 'employee'))" :action="route('operations.returns.store', $assignment)" submit="Record return">
        @if ($returnRequest = $assignment->pendingReturnRequest)
            <div class="ui-field ui-field-full">
                <span class="ui-label">Employee says</span>
                <p class="ui-note"><strong>{{ $returnRequest->reasonLabel() }}</strong>: {{ $returnRequest->reason }}</p>
            </div>
        @endif
        <x-form.field :scope="$scope" name="returned_at" label="Returned" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
        <x-form.field :scope="$scope" name="return_location_id" label="Return location" type="select" :options="$locations->pluck('name', 'id')->all()" :value="$assignment->location_id" placeholder="Select location" required />
        <x-form.field :scope="$scope" name="returned_condition" label="Condition" type="select" :options="array_intersect_key($conditionOptions, array_flip(['good', 'fair', 'damaged']))" required />
        <x-form.field :scope="$scope" name="next_status" label="What happens next" type="select" :options="$returnStatusOptions" placeholder="Choose what happens next" required :wide="true" />
        <x-form.field :scope="$scope" name="remarks" label="Remarks" maxlength="5000" :wide="true" hint="When you send it to IT, this becomes the problem description. If left empty, the employee's reason is used." />
    </x-dialog-form>
@endforeach

@foreach ($returns as $return)
    @php($scope = 'edit-return-'.$return->id)
    <x-dialog-form :id="$scope" title="Edit return" :description="$return->asset?->asset_code.' · '.$return->asset?->name" :action="route('operations.records.update', ['type' => 'return', 'record' => $return->id])" method="PUT">
        <x-form.field :scope="$scope" name="returned_at" label="Returned" type="datetime-local" :value="$return->returned_at?->format('Y-m-d\TH:i')" required />
        <x-form.field :scope="$scope" name="return_location_id" label="Return location" type="select" :options="$locations->pluck('name', 'id')->all()" :value="$return->return_location_id" placeholder="Select location" required />
        <x-form.field :scope="$scope" name="returned_condition" label="Condition" type="select" :options="$conditionOptions" :value="$return->returned_condition" />
        <x-form.field :scope="$scope" name="next_status" label="Next status" type="select" :options="$editReturnStatusOptions" :value="$return->next_status" />
        <x-form.field :scope="$scope" name="remarks" label="Remarks" :value="$return->remarks" maxlength="5000" :wide="true" />
    </x-dialog-form>
@endforeach

@endif
