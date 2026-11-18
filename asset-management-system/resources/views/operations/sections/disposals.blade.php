@php
    // Phase 10: IT technicians ask for disposal; the Asset Controller records it. Admin can only look.
    $canRequestDisposal = $role === 'it_technician';
    $canRecordDisposal = $role === 'asset_controller';
@endphp

<x-page-header :title="$pageTitle" :description="$canRequestDisposal ? 'Ask the Asset Controller to dispose of an asset that cannot be repaired.' : ($canRecordDisposal ? 'Disposal requests from IT. Record the ones that are disposed.' : $descriptions['disposals'])">
    @if ($canRequestDisposal)
        <x-slot:actions>
            <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="request-disposal"><x-icon name="plus" /> Request disposal</button>
        </x-slot:actions>
    @endif
</x-page-header>

<x-flash-messages />

<x-table caption="Disposal requests">
    <thead><tr><th>Asset</th><th>Reason</th><th>Status</th><th>Review</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($disposals as $disposal)
            <tr>
                <td><span class="ui-cell-main">{{ $disposal->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $disposal->asset?->asset_code }}</span></td>
                <td><span class="ui-clamp" title="{{ $disposal->reason }}">{{ $disposal->reason }}</span><span class="ui-cell-sub">requested by {{ $disposal->requestedBy?->name }}</span></td>
                <td><x-badge :status="$disposal->status" /></td>
                <td>
                    @if ($disposal->status === 'pending')
                        <span class="ui-muted">Awaiting review</span>
                    @else
                        <span class="ui-cell-main">{{ $disposal->reviewedBy?->name }}</span>
                        <span class="ui-cell-sub">{{ $disposal->disposed_at?->format('M j, Y') ?? 'Not disposed' }}</span>
                        @if ($disposal->reviewer_remarks)<span class="ui-cell-sub ui-clamp">{{ $disposal->reviewer_remarks }}</span>@endif
                    @endif
                </td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        @if ($disposal->status === 'pending' && $canRecordDisposal)
                            <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="review-disposal-{{ $disposal->id }}">Record</button>
                        @endif
                        @if (($canRecordDisposal && in_array($disposal->status, ['pending', 'rejected'], true))
                            || ($canRequestDisposal && $disposal->status === 'pending' && $disposal->requested_by_user_id === auth()->id()))
                            <x-delete-button :action="route('operations.records.destroy', ['type' => 'disposal', 'record' => $disposal->id])" confirm="Permanently delete this disposal request?" />
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="5" title="No disposal requests recorded." message="IT technicians ask for disposal of assets that cannot be repaired; the Asset Controller records it.">@if ($canRequestDisposal)<button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="request-disposal"><x-icon name="plus" /> Request disposal</button>@endif</x-table.empty>
        @endforelse
    </tbody>
    <x-slot:footer>{{ $disposals->links() }}</x-slot:footer>
</x-table>

@if ($canRequestDisposal)
<x-dialog-form id="request-disposal" title="Request asset disposal" description="Only damaged assets that nobody holds are listed. The Asset Controller records the disposal." :action="route('operations.disposals.store')" submit="Send to Asset Controller">
    <x-form.field scope="request-disposal" name="asset_id" label="Asset" type="select" :options="$assets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' · '.$asset->name])->all()" placeholder="Select a damaged asset" required :wide="true" data-searchable />
    <x-form.field scope="request-disposal" name="reason" label="Why it cannot be repaired" type="textarea" required minlength="10" maxlength="5000" :wide="true" />
</x-dialog-form>
@endif

@foreach ($canRecordDisposal ? $disposals->where('status', 'pending') : [] as $disposal)
    @php($scope = 'review-disposal-'.$disposal->id)
    <x-dialog-form :id="$scope" title="Record disposal" :description="$disposal->asset?->asset_code.' · '.$disposal->asset?->name" :action="route('operations.disposals.review', $disposal)" method="PUT" submit="Save">
        <div class="ui-field ui-field-full"><span class="ui-label">IT says</span><p class="ui-note">{{ $disposal->reason }}</p></div>
        <x-form.field :scope="$scope" name="decision" label="Decision" type="select" :options="['approve' => 'Disposed: record it', 'reject' => 'Not disposed: send back']" required />
        <x-form.field :scope="$scope" name="disposed_at" label="Disposal date" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" />
        <x-form.field :scope="$scope" name="reviewer_remarks" label="Review remarks" maxlength="5000" :wide="true" />
    </x-dialog-form>
@endforeach
