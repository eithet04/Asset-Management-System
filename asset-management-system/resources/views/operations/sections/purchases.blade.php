@php
    $assetOptions = $assets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' · '.$asset->name])->all();
@endphp

<x-page-header :title="$pageTitle" :description="$descriptions['purchases']">
    <x-slot:actions>
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="record-purchase"><x-icon name="plus" /> Record purchase</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<x-table caption="Purchase records">
    <thead><tr><th>Received</th><th>Asset</th><th>Supplier</th><th class="ui-col-num">Cost</th><th>Invoice</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($purchaseRecords as $purchase)
            <tr>
                <td><span class="ui-cell-main">{{ $purchase->received_at?->format('M j, Y') }}</span><span class="ui-cell-sub">by {{ $purchase->recordedBy?->name ?? '—' }}</span></td>
                <td><span class="ui-cell-main">{{ $purchase->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $purchase->asset?->asset_code }}</span></td>
                <td><span class="ui-cell-main">{{ $purchase->supplier }}</span><span class="ui-cell-sub">PO {{ $purchase->purchase_order_reference ?? '—' }}</span></td>
                <td class="ui-col-num">{{ number_format((float) $purchase->purchase_cost, 2) }}</td>
                <td>@if ($purchase->invoice_path)<a class="ui-link" href="{{ route('operations.attachments.download', ['type' => 'invoice', 'id' => $purchase->id]) }}">Download invoice</a>@else<span class="ui-muted">—</span>@endif</td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-purchase-{{ $purchase->id }}">Edit</button>
                        @if ($role !== 'finance_officer')
                            <x-delete-button :action="route('operations.records.destroy', ['type' => 'purchase', 'record' => $purchase->id])" confirm="Permanently delete this purchase record and its invoice?" />
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="6" title="No purchase records have been added." message="Record what was bought, from whom and for how much."><button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="record-purchase"><x-icon name="plus" /> Record purchase</button></x-table.empty>
        @endforelse
    </tbody>
    <x-slot:footer>{{ $purchaseRecords->links() }}</x-slot:footer>
</x-table>

<x-dialog-form id="record-purchase" title="Record a purchase" :action="route('operations.purchases.store')" submit="Save purchase" :files="true">
    <x-form.field scope="record-purchase" name="asset_id" label="Asset" type="select" :options="$assetOptions" placeholder="Select asset" required :wide="true" />
    <x-form.field scope="record-purchase" name="supplier" label="Supplier" required maxlength="255" />
    <x-form.field scope="record-purchase" name="purchase_order_reference" label="Purchase order reference" maxlength="255" />
    <x-form.field scope="record-purchase" name="purchase_cost" label="Purchase cost" type="number" min="0" step="0.01" required />
    <x-form.field scope="record-purchase" name="received_at" label="Received date" type="date" :value="today()->toDateString()" required />
    <x-form.field scope="record-purchase" name="invoice" label="Invoice attachment" type="file" accept=".pdf,.jpg,.jpeg,.png" hint="PDF, JPG or PNG." :wide="true" />
</x-dialog-form>

@foreach ($purchaseRecords as $purchase)
    @php($scope = 'edit-purchase-'.$purchase->id)
    <x-dialog-form :id="$scope" title="Edit purchase" :description="$purchase->asset?->asset_code.' · '.$purchase->asset?->name" :action="route('operations.records.update', ['type' => 'purchase', 'record' => $purchase->id])" method="PUT">
        <x-form.field :scope="$scope" name="supplier" label="Supplier" :value="$purchase->supplier" required maxlength="255" />
        <x-form.field :scope="$scope" name="purchase_order_reference" label="PO reference" :value="$purchase->purchase_order_reference" maxlength="255" />
        <x-form.field :scope="$scope" name="purchase_cost" label="Cost" type="number" min="0" step="0.01" :value="$purchase->purchase_cost" required />
        <x-form.field :scope="$scope" name="received_at" label="Received date" type="date" :value="$purchase->received_at?->format('Y-m-d')" required />
    </x-dialog-form>
@endforeach
