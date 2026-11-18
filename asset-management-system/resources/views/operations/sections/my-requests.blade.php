@php
    $categoryOptions = $categories->pluck('name', 'id')->all();
    $isEmployee = auth()->user()->role?->slug === \App\Models\User::ROLE_EMPLOYEE;
    $storeRoute = $isEmployee ? 'employee.requests.store' : 'operations.my-requests.store';
    $updateRoute = $isEmployee ? 'employee.requests.update' : 'operations.my-requests.update';
    $detailsRoute = $isEmployee ? 'employee.requests.show' : 'operations.requests.show';
@endphp

<x-page-header :title="$pageTitle" :description="$descriptions['my-requests']">
    <x-slot:actions>
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="new-request"><x-icon name="plus" /> New request</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<x-table caption="My request history">
    <thead><tr><th>Request</th><th>Category</th><th>Status</th><th>Review</th><th>Submitted</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($requests as $assetRequest)
            <tr>
                <td><span class="ui-cell-main">#{{ $assetRequest->id }}</span><span class="ui-cell-sub ui-clamp" title="{{ $assetRequest->business_reason }}">{{ $assetRequest->business_reason }}</span></td>
                <td>{{ $assetRequest->category?->name ?? '—' }}</td>
                <td><x-badge :status="$assetRequest->status" />@if ($assetRequest->fulfilledAsset)<span class="ui-cell-sub ui-code">{{ $assetRequest->fulfilledAsset->asset_code }}</span>@endif</td>
                <td>
                    <span class="ui-cell-main">{{ $assetRequest->reviewedBy?->name ?? $assetRequest->cancelledBy?->name ?? 'Awaiting review' }}</span>
                    @if ($assetRequest->reviewed_at)<span class="ui-cell-sub">{{ $assetRequest->reviewed_at->format('M j, Y') }}</span>@endif
                    @if ($assetRequest->cancellation_reason)<span class="ui-cell-sub ui-clamp">Reason: {{ $assetRequest->cancellation_reason }}</span>@elseif ($assetRequest->reviewer_remarks)<span class="ui-cell-sub ui-clamp">{{ $assetRequest->reviewer_remarks }}</span>@endif
                </td>
                <td>{{ $assetRequest->created_at?->format('M j, Y') }}</td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        <a class="ui-btn ui-btn-ghost ui-btn-sm" href="{{ route($detailsRoute, $assetRequest) }}">Details</a>
                        @if ($assetRequest->status === 'pending')
                            <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-request-{{ $assetRequest->id }}">Edit</button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="6" title="You have not requested an asset yet." message="Use New request to ask for the equipment you need." />
        @endforelse
    </tbody>
    <x-slot:footer>{{ $requests->links() }}</x-slot:footer>
</x-table>

<x-dialog-form id="new-request" title="Submit an asset request" description="Choose a category and explain the business need. Your request will be sent for review." :action="route($storeRoute)" submit="Submit request">
    <x-form.field scope="new-request" name="category_id" label="Category" type="select" :options="$categoryOptions" placeholder="Select a category" required />
    <x-form.field scope="new-request" name="business_reason" label="Request reason" type="textarea" minlength="10" maxlength="3500" required placeholder="Explain what you need and why" :wide="true" />
</x-dialog-form>

@foreach ($requests->where('status', 'pending') as $assetRequest)
    @php($scope = 'edit-request-'.$assetRequest->id)
    <x-dialog-form :id="$scope" title="Edit request" :action="route($updateRoute, $assetRequest)" method="PUT">
        <x-form.field :scope="$scope" name="category_id" label="Category" type="select" :options="$categoryOptions" :value="$assetRequest->category_id" required />
        <x-form.field :scope="$scope" name="business_reason" label="Request reason" type="textarea" :value="$assetRequest->business_reason" minlength="10" maxlength="5000" required :wide="true" />
    </x-dialog-form>
@endforeach
