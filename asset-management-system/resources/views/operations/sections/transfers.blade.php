{{-- Transfers: a tab on the Asset operations page (Phase 11). Admin and Asset Controller only. --}}
<x-card title="Transfers" description="Move an asset to another holder or location. Every transfer is kept in the asset's history." id="transfers" data-tab-panel role="tabpanel" aria-labelledby="tab-transfers">
    <x-slot:actions>
        <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="transfer-asset"><x-icon name="transfers" /> Transfer asset</button>
    </x-slot:actions>
<x-table caption="Transfer history" id="transfer-history">
    <thead><tr><th>Asset</th><th>From</th><th>To</th><th>Date</th><th>Reason</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($transfers as $transfer)
            <tr>
                <td><span class="ui-cell-main">{{ $transfer->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $transfer->asset?->asset_code }}</span></td>
                <td><span class="ui-cell-main">{{ $formatName($transfer->previousAssignment?->employee) ?: '—' }}</span><span class="ui-cell-sub">{{ $transfer->previousAssignment?->location?->name ?? 'No location' }}</span></td>
                <td><span class="ui-cell-main">{{ $formatName($transfer->employee) ?: '—' }}</span><span class="ui-cell-sub">{{ $transfer->location?->name ?? 'No location' }}</span></td>
                <td><span class="ui-cell-main">{{ $transfer->assigned_at?->format('M j, Y') }}</span><span class="ui-cell-sub">by {{ $transfer->assignedBy?->name ?? '—' }}</span></td>
                <td><span class="ui-clamp" title="{{ $transfer->transfer_reason }}">{{ $transfer->transfer_reason }}</span></td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-transfer-{{ $transfer->id }}">Edit</button>
                        <x-delete-button :action="route('operations.records.destroy', ['type' => 'transfer', 'record' => $transfer->id])" label="Delete" confirm="Delete this transfer? If it has no later transactions, the asset will return to its previous holder. The record will remain in history." />
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="6" title="No asset transfers have been recorded." message="Move an asset to a new holder or location and it will be listed here."><button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="transfer-asset"><x-icon name="transfers" /> Transfer asset</button></x-table.empty>
        @endforelse
    </tbody>
    <x-slot:footer>{{ $transfers->links() }}</x-slot:footer>
</x-table>
</x-card>

<x-dialog-form id="transfer-asset" title="Transfer an asset" description="Transfers apply straight away and are kept in the asset’s movement history." :action="route('operations.transfers.store')" submit="Record transfer">
    <x-form.field scope="transfer-asset" name="asset_id" label="Asset" type="select" data-searchable :wide="true" required
        :options="$transferAssets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' — '.$asset->name])->all()" placeholder="Select asset" />
    <x-form.field scope="transfer-asset" name="to_employee_id" label="New holder" type="select" data-searchable
        :options="$employees->mapWithKeys(fn ($employee) => [$employee->id => $formatName($employee)])->all()" placeholder="Assign to location (no employee)" />
    <x-form.field scope="transfer-asset" name="to_location_id" label="New location" type="select" :options="$locations->pluck('name', 'id')->all()" placeholder="Select only for a location transfer" />
    <x-form.field scope="transfer-asset" name="transferred_at" label="Transfer date" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
    <x-form.field scope="transfer-asset" name="reason" label="Reason" maxlength="5000" required :wide="true" />
</x-dialog-form>

@foreach ($transfers as $transfer)
    @php($scope = 'edit-transfer-'.$transfer->id)
    <x-dialog-form :id="$scope" title="Edit transfer" :description="$transfer->asset?->asset_code.' · '.$transfer->asset?->name" :action="route('operations.records.update', ['type' => 'transfer', 'record' => $transfer->id])" method="PUT">
        <x-form.field :scope="$scope" name="to_employee_id" label="New holder" type="select" data-searchable :options="$employees->mapWithKeys(fn ($employee) => [$employee->id => $formatName($employee)])->all()" :value="$transfer->employee_id" placeholder="Assign to location (no employee)" />
        <x-form.field :scope="$scope" name="to_location_id" label="New location" type="select" :options="$locations->pluck('name', 'id')->all()" :value="$transfer->location_id" placeholder="Select only for a location transfer" />
        <x-form.field :scope="$scope" name="transferred_at" label="Transfer date" type="datetime-local" :value="$transfer->assigned_at?->format('Y-m-d\TH:i')" required />
        <x-form.field :scope="$scope" name="reason" label="Reason" :value="$transfer->transfer_reason" maxlength="5000" required :wide="true" />
    </x-dialog-form>
@endforeach
