@php
    $assetOptions = $assets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' · '.$asset->name])->all();
    $claimStatusOptions = ['submitted' => 'Submitted', 'in_review' => 'In review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'completed' => 'Completed'];
@endphp

<x-page-header :title="$pageTitle" :description="$descriptions['warranties']">
    <x-slot:actions>
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="register-warranty"><x-icon name="plus" /> Register warranty</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<x-table caption="Warranties">
    <thead><tr><th>Asset</th><th>Provider</th><th>Coverage</th><th>Document</th><th>Claims</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($warranties as $warranty)
            @php($isExpired = $warranty->expires_at?->lt(today()))
            <tr>
                <td><span class="ui-cell-main">{{ $warranty->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $warranty->asset?->asset_code }}</span></td>
                <td>{{ $warranty->provider }}</td>
                <td><span class="ui-cell-main">{{ $warranty->starts_at?->format('M j, Y') }} – {{ $warranty->expires_at?->format('M j, Y') }}</span>@if ($isExpired)<x-badge status="expired" />@endif</td>
                <td>@if ($warranty->document_path)<a class="ui-link" href="{{ route('operations.attachments.download', ['type' => 'warranty', 'id' => $warranty->id]) }}">Download document</a>@else<span class="ui-muted">—</span>@endif</td>
                <td><button class="ui-btn ui-btn-ghost ui-btn-sm" type="button" data-dialog-open="claims-{{ $warranty->id }}">{{ $warranty->claims->count() }} {{ Str::plural('claim', $warranty->claims->count()) }}</button></td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-warranty-{{ $warranty->id }}">Edit</button>
                        <x-delete-button :action="route('operations.records.destroy', ['type' => 'warranty', 'record' => $warranty->id])" confirm="Permanently delete this warranty and its claims?" />
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="6" title="No warranty records have been added." message="Add a warranty to get reminders 30, 7 and 1 day before it expires."><button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="register-warranty"><x-icon name="plus" /> Register warranty</button></x-table.empty>
        @endforelse
    </tbody>
    <x-slot:footer>{{ $warranties->links() }}</x-slot:footer>
</x-table>

<x-dialog-form id="register-warranty" title="Register a warranty" :action="route('operations.warranties.store')" submit="Save warranty" :files="true">
    <x-form.field scope="register-warranty" name="asset_id" label="Asset" type="select" data-searchable :options="$assetOptions" placeholder="Select asset" required :wide="true" />
    <x-form.field scope="register-warranty" name="provider" label="Warranty provider" required maxlength="255" :wide="true" />
    <x-form.field scope="register-warranty" name="starts_at" label="Start date" type="date" required />
    <x-form.field scope="register-warranty" name="expires_at" label="Expiry date" type="date" required />
    <x-form.field scope="register-warranty" name="document" label="Warranty document" type="file" accept=".pdf,.jpg,.jpeg,.png" hint="PDF, JPG or PNG." :wide="true" />
</x-dialog-form>

@foreach ($warranties as $warranty)
    @php($scope = 'edit-warranty-'.$warranty->id)
    <x-dialog-form :id="$scope" title="Edit warranty" :description="$warranty->asset?->asset_code.' · '.$warranty->asset?->name" :action="route('operations.records.update', ['type' => 'warranty', 'record' => $warranty->id])" method="PUT">
        <x-form.field :scope="$scope" name="provider" label="Provider" :value="$warranty->provider" maxlength="255" required :wide="true" />
        <x-form.field :scope="$scope" name="starts_at" label="Starts" type="date" :value="$warranty->starts_at?->format('Y-m-d')" required />
        <x-form.field :scope="$scope" name="expires_at" label="Expires" type="date" :value="$warranty->expires_at?->format('Y-m-d')" required />
    </x-dialog-form>

    {{-- Claims: list, update and add, all in one dialog --}}
    @php($claimsScope = 'claims-'.$warranty->id)
    <x-dialog :id="$claimsScope" title="Warranty claims" :description="$warranty->asset?->asset_code.' · '.$warranty->provider" size="lg" :open="str_starts_with((string) old('_dialog'), $claimsScope.'-') && ($errors->any() || session('error'))">
        @forelse ($warranty->claims as $claim)
            @php($claimScope = $claimsScope.'-claim-'.$claim->id)
            <form method="POST" action="{{ route('operations.warranties.claims.update', $claim) }}">
                @csrf @method('PUT')
                <input type="hidden" name="_dialog" value="{{ $claimScope }}">
                <h3 class="ui-section-title">{{ $claim->claim_reference ?? 'Claim #'.$claim->id }}</h3>
                <p class="ui-note">{{ $claim->description }}</p>
                <div class="ui-form-grid">
                    <x-form.field :scope="$claimScope" name="status" label="Status" type="select" :options="$claimStatusOptions" :value="$claim->status" />
                    <x-form.field :scope="$claimScope" name="resolution" label="Resolution" :value="$claim->resolution" maxlength="5000" />
                </div>
                <div class="ui-form-actions">
                    <button class="ui-btn ui-btn-secondary ui-btn-sm" type="submit">Update claim</button>
                </div>
            </form>
            <div class="ui-actions">
                <x-delete-button :action="route('operations.records.destroy', ['type' => 'claim', 'record' => $claim->id])" confirm="Permanently delete this warranty claim?" label="Delete claim" />
            </div>
        @empty
            <p class="ui-note">No claims yet.</p>
        @endforelse

        @php($newClaimScope = $claimsScope.'-new')
        <form method="POST" action="{{ route('operations.warranties.claims.store', $warranty) }}">
            @csrf
            <input type="hidden" name="_dialog" value="{{ $newClaimScope }}">
            <h3 class="ui-section-title">Add a claim</h3>
            <div class="ui-form-grid">
                <x-form.field :scope="$newClaimScope" name="claim_reference" label="Claim reference" maxlength="255" />
                <x-form.field :scope="$newClaimScope" name="submitted_at" label="Submitted date" type="date" :value="today()->toDateString()" required />
                <x-form.field :scope="$newClaimScope" name="description" label="Claim description" required maxlength="5000" :wide="true" />
            </div>
            <div class="ui-form-actions">
                <button class="ui-btn ui-btn-primary" type="submit">Add claim</button>
            </div>
        </form>
    </x-dialog>
@endforeach
