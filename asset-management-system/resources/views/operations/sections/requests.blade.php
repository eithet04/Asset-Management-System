<x-page-header :title="$pageTitle" :description="$descriptions['requests']" />

<x-flash-messages />

<x-table caption="Employee asset requests">
    <thead><tr><th>Requester</th><th>Request</th><th>Status</th><th>Review</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($requests as $assetRequest)
            <tr>
                <td>
                    <span class="ui-cell-main">{{ $assetRequest->requester?->name }}</span>
                    <span class="ui-cell-sub">{{ $assetRequest->requester?->employee?->job_title ?? 'Employee' }} · {{ $assetRequest->department?->name ?? 'No department' }}</span>
                    <span class="ui-cell-sub">{{ $assetRequest->requester?->email }}@if ($assetRequest->requester?->phone) · {{ $assetRequest->requester->phone }}@endif</span>
                </td>
                <td><span class="ui-cell-main">{{ $assetRequest->category?->name ?? 'Any category' }}</span><span class="ui-cell-sub ui-clamp" title="{{ $assetRequest->business_reason }}">{{ $assetRequest->business_reason }}</span></td>
                <td><x-badge :status="$assetRequest->status" />@if ($assetRequest->fulfilledAsset)<span class="ui-cell-sub ui-code">{{ $assetRequest->fulfilledAsset->asset_code }}</span>@endif</td>
                <td>
                    @if ($assetRequest->reviewed_at)
                        <span class="ui-cell-main">{{ $assetRequest->reviewedBy?->name ?? 'Reviewed' }}</span>
                        <span class="ui-cell-sub">{{ $assetRequest->reviewed_at->format('M j, Y') }}</span>
                        @if ($assetRequest->reviewer_remarks)<span class="ui-cell-sub ui-clamp">{{ $assetRequest->reviewer_remarks }}</span>@endif
                    @else
                        <span class="ui-muted">Awaiting review</span>
                    @endif
                </td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        @if ($assetRequest->status === 'pending')
                            <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="review-request-{{ $assetRequest->id }}">Review</button>
                        @elseif ($assetRequest->status === 'approved')
                            <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="fulfill-request-{{ $assetRequest->id }}">Fulfill</button>
                        @endif
                        <x-delete-button :action="route('operations.records.destroy', ['type' => 'request', 'record' => $assetRequest->id])" confirm="Permanently delete this asset request?" />
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="5" title="No asset requests have been submitted." message="When employees ask for equipment, their requests appear here for review." icon="requests" />
        @endforelse
    </tbody>
    <x-slot:footer>{{ $requests->links() }}</x-slot:footer>
</x-table>

@foreach ($requests as $assetRequest)
    @if ($assetRequest->status === 'pending')
        @php($scope = 'review-request-'.$assetRequest->id)
        <x-dialog-form :id="$scope" title="Review request" :description="$assetRequest->requester?->name.' · '.($assetRequest->category?->name ?? 'Any category')" :action="route('operations.requests.review', $assetRequest)" method="PUT" submit="Save decision">
            <div class="ui-field ui-field-full"><span class="ui-label">Business reason</span><p class="ui-note">{{ $assetRequest->business_reason }}</p></div>
            <x-form.field :scope="$scope" name="decision" label="Decision" type="select" :options="['approve' => 'Approve', 'reject' => 'Reject']" required :wide="true" />
            <x-form.field :scope="$scope" name="asset_id" label="Assign available asset (optional)" :id="$scope.'-asset'" :wide="true" hint="Assets from other categories can’t be picked.">
                <select class="ui-control" id="{{ $scope }}-asset" name="asset_id">
                    <option value="">Approve without assignment</option>
                    @foreach ($availableAssets as $asset)
                        <option value="{{ $asset->id }}" @disabled($assetRequest->category_id && $asset->category_id !== $assetRequest->category_id) @selected(old('_dialog') === $scope && old('asset_id') == $asset->id)>{{ $asset->asset_code }} — {{ $asset->name }}</option>
                    @endforeach
                </select>
            </x-form.field>
            <x-form.field :scope="$scope" name="reviewer_remarks" label="Approval comment / rejection reason" maxlength="5000" placeholder="Required when rejecting" :wide="true" />
        </x-dialog-form>
    @elseif ($assetRequest->status === 'approved')
        @php($scope = 'fulfill-request-'.$assetRequest->id)
        <x-dialog-form :id="$scope" title="Fulfill request" :description="$assetRequest->requester?->name.' · '.($assetRequest->category?->name ?? 'Any category')" :action="route('operations.requests.fulfill', $assetRequest)" submit="Fulfill request" size="sm">
            @if ($assetRequest->reviewer_remarks)
                <div class="ui-field ui-field-full"><span class="ui-label">Approval comment</span><p class="ui-note">{{ $assetRequest->reviewer_remarks }}</p></div>
            @endif
            <x-form.field :scope="$scope" name="asset_id" label="Assign available asset" :id="$scope.'-asset'" :wide="true" required>
                <select class="ui-control" id="{{ $scope }}-asset" name="asset_id" required>
                    <option value="">Select asset</option>
                    @foreach ($availableAssets as $asset)
                        <option value="{{ $asset->id }}" @disabled($assetRequest->category_id && $asset->category_id !== $assetRequest->category_id)>{{ $asset->asset_code }} — {{ $asset->name }}</option>
                    @endforeach
                </select>
            </x-form.field>
        </x-dialog-form>
    @endif
@endforeach
