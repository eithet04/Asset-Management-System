@php
    $categoryOptions = $categories->pluck('name', 'id')->all();
    $departmentOptions = $departments->pluck('name', 'id')->all();
@endphp

<x-page-header :title="$pageTitle" :description="$descriptions['my-requests']">
    <x-slot:actions>
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="new-request"><x-icon name="plus" /> New request</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<x-table caption="My request history">
    <thead><tr><th>Request</th><th>Status</th><th>Review</th><th>Submitted</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($requests as $assetRequest)
            <tr>
                <td><span class="ui-cell-main">{{ $assetRequest->category?->name ?? 'Any category' }}@if ($assetRequest->department) · {{ $assetRequest->department->name }}@endif</span><span class="ui-cell-sub ui-clamp" title="{{ $assetRequest->business_reason }}">{{ $assetRequest->business_reason }}</span></td>
                <td><x-badge :status="$assetRequest->status" />@if ($assetRequest->fulfilledAsset)<span class="ui-cell-sub ui-code">{{ $assetRequest->fulfilledAsset->asset_code }}</span>@endif</td>
                <td><span class="ui-cell-main">{{ $assetRequest->reviewedBy?->name ?? '—' }}</span>@if ($assetRequest->reviewer_remarks)<span class="ui-cell-sub ui-clamp">{{ $assetRequest->reviewer_remarks }}</span>@endif</td>
                <td>{{ $assetRequest->created_at?->format('M j, Y') }}</td>
                <td class="ui-col-actions">
                    @if ($assetRequest->status === 'pending')
                        <div class="ui-actions">
                            <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-request-{{ $assetRequest->id }}">Edit</button>
                            <x-delete-button :action="route('employee.requests.destroy', $assetRequest)" confirm="Permanently delete this request?" />
                        </div>
                    @endif
                </td>
            </tr>
        @empty
            <x-table.empty colspan="5" title="You have not requested an asset yet." message="Use New request to ask for the equipment you need." />
        @endforelse
    </tbody>
    <x-slot:footer>{{ $requests->links() }}</x-slot:footer>
</x-table>

<x-dialog-form id="new-request" title="Submit an asset request" description="Explain the business reason. A manager reviews every request." :action="route('employee.requests.store')" submit="Submit request">
    <x-form.field scope="new-request" name="category_id" label="Category" type="select" :options="$categoryOptions" placeholder="No preference" />
    <x-form.field scope="new-request" name="department_id" label="Department" type="select" :options="$departmentOptions" placeholder="Not specified" />
    <x-form.field scope="new-request" name="requested_asset" label="Requested asset" maxlength="255" required placeholder="Asset or equipment name" :wide="true" />
    <x-form.field scope="new-request" name="business_reason" label="Business reason" type="textarea" minlength="10" maxlength="3500" required placeholder="Explain what equipment is needed and why" :wide="true" />
    <x-form.field scope="new-request" name="additional_remarks" label="Additional remarks" type="textarea" rows="2" maxlength="1000" :wide="true" />
</x-dialog-form>

@foreach ($requests->where('status', 'pending') as $assetRequest)
    @php($scope = 'edit-request-'.$assetRequest->id)
    <x-dialog-form :id="$scope" title="Edit request" :action="route('employee.requests.update', $assetRequest)" method="PUT">
        <x-form.field :scope="$scope" name="category_id" label="Category" type="select" :options="$categoryOptions" placeholder="No preference" :value="$assetRequest->category_id" />
        <x-form.field :scope="$scope" name="department_id" label="Department" type="select" :options="$departmentOptions" placeholder="Not specified" :value="$assetRequest->department_id" />
        <x-form.field :scope="$scope" name="business_reason" label="Business reason" type="textarea" :value="$assetRequest->business_reason" minlength="10" maxlength="5000" required :wide="true" />
    </x-dialog-form>
@endforeach
