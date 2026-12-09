@php($canDispose = in_array($role, ['admin', 'asset_controller'], true))

<x-page-header :title="$pageTitle" description="Record a disposal for a Damaged asset after all assignments and maintenance are closed.">
    @if ($canDispose)
        <x-slot:actions>
            <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="record-disposal"><x-icon name="plus" /> Record disposal</button>
        </x-slot:actions>
    @endif
</x-page-header>

<x-flash-messages />

<x-table caption="Asset disposals">
    <thead><tr><th>Asset</th><th>Reason</th><th>Method</th><th>Date</th><th>Performed by</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($disposals as $disposal)
            <tr>
                <td><span class="ui-cell-main">{{ $disposal->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $disposal->asset?->asset_code }}</span></td>
                <td>{{ $disposal->reason }}</td>
                <td>{{ $disposal->method ? ucfirst($disposal->method) : '—' }}</td>
                <td>{{ $disposal->disposed_at?->format('M j, Y') ?? '—' }}</td>
                <td>{{ $disposal->performedBy?->name ?? $disposal->reviewedBy?->name ?? '—' }}</td>
                <td class="ui-col-actions">
                    @if ($canDispose)
                        <div class="ui-actions">
                            <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-disposal-{{ $disposal->id }}">Edit</button>
                            <x-delete-button :action="route('operations.records.destroy', ['type' => 'disposal', 'record' => $disposal->id])" label="Delete" title="Soft-delete this disposal?" confirm="The disposal is removed from current totals, but its original record remains in audit history." />
                        </div>
                    @endif
                </td>
            </tr>
        @empty
            <x-table.empty colspan="6" title="No disposals recorded.">
                @if ($canDispose)<button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="record-disposal"><x-icon name="plus" /> Record disposal</button>@endif
            </x-table.empty>
        @endforelse
    </tbody>
    <x-slot:footer>{{ $disposals->links() }}</x-slot:footer>
</x-table>

@if ($canDispose)
    @foreach ($disposals as $disposal)
        @php($scope = 'edit-disposal-'.$disposal->id)
        <x-dialog-form :id="$scope" title="Edit disposal" :description="$disposal->asset?->asset_code.' · '.$disposal->asset?->name" :action="route('operations.records.update', ['type' => 'disposal', 'record' => $disposal->id])" method="PUT">
            <x-form.field :scope="$scope" name="reason" label="Disposal reason" type="textarea" :value="$disposal->reason" required maxlength="5000" :wide="true" />
            <x-form.field :scope="$scope" name="method" label="How was it handled?" type="select" :options="['sale' => 'Sale', 'donation' => 'Donation', 'recycling' => 'Recycling', 'destruction' => 'Destruction', 'other' => 'Other']" :value="$disposal->method" hint="Records what happened to the asset after it left the register." required />
            <x-form.field :scope="$scope" name="disposed_at" label="Disposal date" type="date" :value="$disposal->disposed_at?->format('Y-m-d')" required />
        </x-dialog-form>
    @endforeach
    <x-dialog-form id="record-disposal" title="Record asset disposal" description="Disposal is final. Confirm the details before recording it." :action="route('operations.disposals.store')" submit="Confirm disposal">
        <x-alert tone="warning" class="ui-field-full">
            <strong>Before disposing of an asset:</strong>
            <ul>
                <li>Select only an Available asset in Damaged condition.</li>
                <li>Return any assigned asset and close its active assignment first.</li>
                <li>Complete and close any open maintenance before disposal.</li>
                <li>Enter why the asset is being disposed of and how it will be handled afterward.</li>
                <li>No approval workflow is required. Confirm the final action.</li>
            </ul>
        </x-alert>
        <x-form.field scope="record-disposal" name="asset_id" label="Damaged asset" type="select" :options="$assets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' · '.$asset->name])->all()" placeholder="Select a damaged asset" required :wide="true" data-searchable />
        <x-form.field scope="record-disposal" name="reason" label="Disposal reason" type="textarea" required maxlength="5000" :wide="true" />
        <x-form.field scope="record-disposal" name="method" label="How will it be handled?" type="select" :options="['sale' => 'Sale', 'donation' => 'Donation', 'recycling' => 'Recycling', 'destruction' => 'Destruction', 'other' => 'Other']" hint="For example, recycled or destroyed. This is separate from the asset's Damaged condition." required />
        <x-form.field scope="record-disposal" name="disposed_at" label="Disposal date" type="date" :value="now()->toDateString()" required />
        <label class="ui-field ui-field-full"><input type="checkbox" name="confirm" value="1" required> I confirm this asset is being disposed of.</label>
    </x-dialog-form>
@endif
