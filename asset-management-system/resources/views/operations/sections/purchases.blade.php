@php
    // Phase 10: a purchase line holds the asset details and a quantity; each unit is registered later.
    $categoryOptions = $categories->pluck('name', 'id')->all();
    $canRegister = in_array($role, ['admin', 'asset_controller'], true);
    $canImport = in_array($role, ['admin', 'asset_controller'], true);
@endphp

<x-page-header :title="$pageTitle" description="What was bought, from whom and for how much. The Asset Controller registers each item, with its own asset code and serial number.">
    <x-slot:actions>
        @if ($canImport)
            <a class="ui-btn ui-btn-secondary" href="{{ route('operations.purchases.import') }}">Import CSV</a>
        @endif
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="record-purchase"><x-icon name="plus" /> Record purchase</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<x-table caption="Purchase records">
    <thead><tr><th>Received</th><th>Item</th><th>Supplier</th><th class="ui-col-num">Qty</th><th class="ui-col-num">Unit cost</th><th class="ui-col-num">Total</th><th>Registered</th><th>Invoice</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($purchaseRecords as $purchase)
            @php($remaining = $purchase->remainingToRegister())
            <tr>
                <td><span class="ui-cell-main">{{ $purchase->received_at?->format('M j, Y') }}</span><span class="ui-cell-sub">by {{ $purchase->recordedBy?->name ?? '—' }}</span></td>
                <td>
                    <span class="ui-cell-main">{{ $purchase->itemLabel() }}</span>
                    <span class="ui-cell-sub">{{ collect([$purchase->category?->name, $purchase->brand, $purchase->model])->filter()->implode(' · ') ?: '—' }}</span>
                </td>
                <td><span class="ui-cell-main">{{ $purchase->supplier }}</span><span class="ui-cell-sub">PO {{ $purchase->purchase_order_reference ?? '—' }}</span></td>
                <td class="ui-col-num">{{ $purchase->quantity }}</td>
                <td class="ui-col-num">{{ number_format((float) $purchase->purchase_cost, 2) }}</td>
                <td class="ui-col-num">{{ number_format($purchase->totalCost(), 2) }}</td>
                <td>
                    @if ($remaining === 0)
                        <x-badge tone="success">Fully Registered</x-badge>
                    @elseif ((int) $purchase->registered_assets_count === 0)
                        <x-badge tone="neutral">Not Registered</x-badge>
                    @else
                        <x-badge tone="warning">Partially Registered</x-badge>
                    @endif
                    <span class="ui-cell-sub">{{ $purchase->registered_assets_count }} of {{ $purchase->quantity }} registered</span>
                    @if ($remaining > 0)<span class="ui-cell-sub">{{ $remaining }} remaining</span>@endif
                </td>
                <td>@if ($purchase->invoice_path)<a class="ui-link" href="{{ route('operations.attachments.download', ['type' => 'invoice', 'id' => $purchase->id]) }}">Download</a>@else<span class="ui-muted">—</span>@endif</td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        @if ($canRegister && $remaining > 0)
                            <a class="ui-btn ui-btn-primary ui-btn-sm" href="{{ route('operations.assets', ['purchase' => $purchase->id]) }}#register-asset">Register</a>
                        @endif
                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-purchase-{{ $purchase->id }}">Edit</button>
                        @if ($role !== 'finance_officer')
                            <x-delete-button :action="route('operations.records.destroy', ['type' => 'purchase', 'record' => $purchase->id])" confirm="Permanently delete this purchase record and its invoice? Assets already registered from it stay, without the purchase link." />
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="9" title="No purchase records have been added." message="Record what was bought, how many, from whom and for how much."><button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="record-purchase"><x-icon name="plus" /> Record purchase</button></x-table.empty>
        @endforelse
    </tbody>
    <x-slot:footer>{{ $purchaseRecords->links() }}</x-slot:footer>
</x-table>

<x-dialog-form id="record-purchase" title="Record a purchase" description="One line per kind of item. Buying 5 of the same laptop? Enter quantity 5; each laptop is registered separately later." :action="route('operations.purchases.store')" submit="Save purchase" :files="true" size="lg">
    <x-form.field scope="record-purchase" name="item_name" label="Item name" required maxlength="255" placeholder="e.g. Dell Latitude 5440" />
    <x-form.field scope="record-purchase" name="category_id" label="Category" type="select" :options="$categoryOptions" placeholder="Select category" required />
    <x-form.field scope="record-purchase" name="brand" label="Brand" maxlength="255" placeholder="e.g. Dell" />
    <x-form.field scope="record-purchase" name="model" label="Model" maxlength="255" placeholder="e.g. Latitude 5440" />
    <x-form.field scope="record-purchase" name="quantity" label="Quantity" type="number" min="1" max="1000" value="1" required />
    <x-form.field scope="record-purchase" name="purchase_cost" label="Unit cost" type="number" min="0" step="0.01" required hint="Cost of one item." />
    <x-form.field scope="record-purchase" name="supplier" label="Supplier" required maxlength="255" />
    <x-form.field scope="record-purchase" name="purchase_order_reference" label="Purchase order reference" maxlength="255" />
    <x-form.field scope="record-purchase" name="received_at" label="Received date" type="date" :value="today()->toDateString()" :max="today()->toDateString()" required />
    <x-form.field scope="record-purchase" name="warranty_expiry_date" label="Warranty expiry" type="date" />
    <x-form.field scope="record-purchase" name="description" label="Description" type="textarea" rows="2" maxlength="5000" :wide="true" />
    <x-form.field scope="record-purchase" name="invoice" label="Invoice attachment" type="file" accept=".pdf,.jpg,.jpeg,.png" hint="PDF, JPG or PNG." :wide="true" />
</x-dialog-form>

@foreach ($purchaseRecords as $purchase)
    @php($scope = 'edit-purchase-'.$purchase->id)
    <x-dialog-form :id="$scope" title="Edit purchase" :description="$purchase->itemLabel().' · '.$purchase->supplier" :action="route('operations.records.update', ['type' => 'purchase', 'record' => $purchase->id])" method="PUT" size="lg">
        <x-form.field :scope="$scope" name="item_name" label="Item name" :value="$purchase->itemLabel()" required maxlength="255" />
        <x-form.field :scope="$scope" name="category_id" label="Category" type="select" :options="$categoryOptions" :value="$purchase->category_id" placeholder="Select category" required />
        <x-form.field :scope="$scope" name="brand" label="Brand" :value="$purchase->brand" maxlength="255" />
        <x-form.field :scope="$scope" name="model" label="Model" :value="$purchase->model" maxlength="255" />
        <x-form.field :scope="$scope" name="quantity" label="Quantity" type="number" :min="max(1, $purchase->registered_assets_count)" max="1000" :value="$purchase->quantity" required :hint="$purchase->registered_assets_count ? $purchase->registered_assets_count.' already registered.' : null" />
        <x-form.field :scope="$scope" name="purchase_cost" label="Unit cost" type="number" min="0" step="0.01" :value="$purchase->purchase_cost" required />
        <x-form.field :scope="$scope" name="supplier" label="Supplier" :value="$purchase->supplier" required maxlength="255" />
        <x-form.field :scope="$scope" name="purchase_order_reference" label="PO reference" :value="$purchase->purchase_order_reference" maxlength="255" />
        <x-form.field :scope="$scope" name="received_at" label="Received date" type="date" :value="$purchase->received_at?->format('Y-m-d')" :max="today()->toDateString()" required />
        <x-form.field :scope="$scope" name="warranty_expiry_date" label="Warranty expiry" type="date" :value="$purchase->warranty_expiry_date?->format('Y-m-d')" />
        <x-form.field :scope="$scope" name="description" label="Description" type="textarea" rows="2" maxlength="5000" :value="$purchase->description" :wide="true" />
    </x-dialog-form>
@endforeach
