@php
    $categoryOptions = $categories->pluck('name', 'id')->all();
    $supplierOptions = $suppliers->where('is_active', true)->pluck('name', 'id')->all();
    $canRegister = in_array($role, ['admin', 'asset_controller'], true);
    $canImport = in_array($role, ['admin', 'asset_controller'], true);
@endphp

<x-page-header :title="$pageTitle">
    <x-slot:actions>
        @if ($canImport)
            <a class="ui-btn ui-btn-secondary" href="{{ route('operations.purchases.import') }}">Import CSV</a>
        @endif
        <a class="ui-btn ui-btn-primary" href="{{ route('operations.purchases.create') }}"><x-icon name="plus" /> Record purchase</a>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

@if ($drafts->isNotEmpty())
    <section class="ui-card purchase-drafts" aria-label="Purchase drafts">
        <h2>Your drafts</h2>
        <div class="purchase-drafts-list">
            @foreach ($drafts as $draft)
                <div><span><strong>{{ $draft->purchase_order_reference ?: 'Untitled purchase' }}</strong><small>{{ $draft->supplier ?: 'Supplier not selected' }} · Updated {{ $draft->updated_at->format('M j, Y') }}</small></span><a class="ui-btn ui-btn-secondary ui-btn-sm" href="{{ route('operations.purchases.create', ['draft' => $draft->id]) }}">Continue draft</a></div>
            @endforeach
        </div>
    </section>
@endif

<form class="ui-filters" method="GET" action="{{ route('operations.purchases') }}" aria-label="Filter purchases">
    <div class="ui-field"><label class="ui-label" for="purchase-brand-filter">Brand</label><select class="ui-control" id="purchase-brand-filter" name="brand_id"><option value="">All brands</option>@foreach ($brands as $brand)<option value="{{ $brand->id }}" @selected((string) request('brand_id') === (string) $brand->id)>{{ $brand->name }}</option>@endforeach</select></div>
    <div class="ui-field"><label class="ui-label" for="purchase-supplier-filter">Supplier</label><select class="ui-control" id="purchase-supplier-filter" name="supplier_id"><option value="">All suppliers</option>@foreach ($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected((string) request('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></div>
    <div class="ui-filters-actions"><button class="ui-btn ui-btn-secondary" type="submit">Apply filter</button></div>
</form>


<x-table class="purchase-table" caption="Purchase items">
    <thead><tr><th>Purchase date</th><th>Item</th><th>Supplier / reference</th><th class="ui-col-num">Qty</th><th class="ui-col-num">Unit cost</th><th class="ui-col-num">Subtotal</th><th>Inventory progress</th><th>Invoice</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($purchaseRecords as $purchase)
            @php($remaining = $purchase->remainingToRegister())
            @php($master = $purchase->purchaseMaster)
            @php($itemMetadata = collect([$purchase->category?->name, $purchase->brand, $purchase->model])->filter()->implode(' · ') ?: '—')
            <tr>
                <td><span class="ui-cell-main">{{ $master->received_at?->format('M j, Y') }}</span><span class="ui-cell-sub">by {{ $master->recordedBy?->name ?? '—' }}</span></td>
                <td><span class="ui-cell-main" title="{{ $purchase->itemLabel() }}">{{ $purchase->itemLabel() }}</span><span class="ui-cell-sub">{{ $purchase->inventory_type === 'consumable' ? 'Consumable stock' : 'Asset registration' }}</span><span class="ui-cell-sub purchase-item-meta" title="{{ $itemMetadata }}">{{ $itemMetadata }}</span></td>
                <td><span class="ui-cell-main">{{ $master->supplier }}</span><span class="ui-cell-sub">{{ $master->purchase_order_reference ?: 'No voucher reference' }}</span></td>
                <td class="ui-col-num">{{ $purchase->quantity }}</td>
                <td class="ui-col-num">{{ rtrim(rtrim(number_format((float) $purchase->purchase_cost, 2, '.', ','), '0'), '.') }}</td>
                <td class="ui-col-num">{{ rtrim(rtrim(number_format($purchase->totalCost(), 2, '.', ','), '0'), '.') }}</td>
                <td>
                    @if ($master->status === 'draft')
                        <x-badge tone="neutral">Awaiting submission</x-badge>
                    @elseif ($remaining === 0)
                        <x-badge tone="success">{{ $purchase->inventory_type === 'consumable' ? 'Fully Received' : 'Fully Registered' }}</x-badge>
                    @elseif (((int) $purchase->registered_assets_count + $purchase->receivedConsumableQuantity()) === 0)
                        <x-badge tone="neutral">{{ $purchase->inventory_type === 'consumable' ? 'Not Received' : 'Not Registered' }}</x-badge>
                    @else
                        <x-badge tone="warning">{{ $purchase->inventory_type === 'consumable' ? 'Partially Received' : 'Partially Registered' }}</x-badge>
                    @endif
                    <span class="ui-cell-sub">{{ $purchase->registered_assets_count + $purchase->receivedConsumableQuantity() }} of {{ $purchase->quantity }} allocated</span>
                    @if ($remaining > 0)<span class="ui-cell-sub">{{ $remaining }} remaining</span>@endif
                </td>
                <td>@if ($master->invoice_path)<a class="ui-link" href="{{ route('operations.attachments.download', ['type' => 'invoice', 'id' => $master->id]) }}">Download</a>@else<span class="ui-muted">—</span>@endif</td>
                <td class="ui-col-actions"><div class="ui-actions">
                    @if ($master->status === 'draft' && $master->recorded_by_user_id === auth()->id())<a class="ui-btn ui-btn-secondary ui-btn-sm purchase-action-icon" href="{{ route('operations.purchases.create', ['draft' => $master->id]) }}" title="Continue draft" aria-label="Continue draft"><x-icon name="edit" /></a>@endif
                    @if ($canRegister && $master->status !== 'draft' && $remaining > 0 && $purchase->inventory_type === 'asset')<a class="ui-btn ui-btn-primary ui-btn-sm purchase-action-icon" href="{{ route('operations.assets', ['purchase' => $purchase->id]) }}#register-asset" title="Register assets" aria-label="Register assets"><x-icon name="verification" /></a>@endif
                    @if ($canRegister && $master->status !== 'draft' && $remaining > 0 && $purchase->inventory_type === 'consumable')
                        <a class="ui-btn ui-btn-primary ui-btn-sm purchase-action-icon" href="{{ route('operations.consumables.index', ['q' => $purchase->category?->name, 'item_id' => $purchase->category_id, 'brand_id' => $purchase->brand_id, 'purchase' => $purchase->id]) }}" title="Receive stock" aria-label="Receive stock"><x-icon name="download" /></a>
                    @endif
                    @if ($master->status !== 'draft')<button class="ui-btn ui-btn-secondary ui-btn-sm purchase-action-icon" type="button" data-dialog-open="edit-purchase-{{ $purchase->id }}" title="Edit purchase item" aria-label="Edit purchase item"><x-icon name="edit" /></button>@endif
                    @if ($role !== 'finance_officer' && $purchase->receivedConsumableQuantity() === 0)
                        <x-delete-button :action="route('operations.records.destroy', ['type' => 'purchase', 'record' => $purchase->id])" confirm="Delete this purchase item? It will be soft-deleted; registered assets and invoice references remain available in history." icon="disposals" tooltip="Delete purchase item" aria-label="Delete purchase item" class="purchase-action-icon" />
                    @endif
                </div></td>
            </tr>
        @empty
            <x-table.empty colspan="9" title="No purchase items have been added." message="Record one purchase with one or more item lines."><a class="ui-btn ui-btn-primary ui-btn-sm" href="{{ route('operations.purchases.create') }}"><x-icon name="plus" /> Record purchase</a></x-table.empty>
        @endforelse
    </tbody>
    <x-slot:footer>{{ $purchaseRecords->links() }}</x-slot:footer>
</x-table>

@foreach ($purchaseRecords as $purchase)
    @php($scope = 'edit-purchase-'.$purchase->id)
    @php($master = $purchase->purchaseMaster)
    @php($editSupplierOptions = $supplierOptions)
    @if ($master->supplier_id && ! ($suppliers->firstWhere('id', $master->supplier_id)?->is_active ?? false))
        @php($editSupplierOptions[$master->supplier_id] = $master->supplier)
    @endif
    <x-dialog-form :id="$scope" title="Edit purchase item" :action="route('operations.records.update', ['type' => 'purchase', 'record' => $purchase->id])" method="PUT" size="lg">
        <x-form.field :scope="$scope" name="inventory_type" label="Inventory use" type="select" :options="['asset' => 'Asset registration', 'consumable' => 'Consumable stock']" :value="$purchase->inventory_type" required />
        <x-form.field :scope="$scope" name="item_name" label="Item name" :value="$purchase->itemLabel()" required maxlength="255" />
        <x-form.field :scope="$scope" name="category_id" label="Item type" type="select" :options="$categoryOptions" :value="$purchase->category_id" required />
        <x-form.brand-picker name="brand_id" :value="$purchase->brand_id" :brands="$brands" />
        <x-form.field :scope="$scope" name="model" label="Model" :value="$purchase->model" maxlength="255" />
        <x-form.field :scope="$scope" name="quantity" label="Quantity" type="number" :min="max(1, $purchase->registered_assets_count + $purchase->receivedConsumableQuantity())" max="1000" :value="$purchase->quantity" required />
        <x-form.field :scope="$scope" name="purchase_cost" label="Unit price" type="number" min="0" step="0.01" :value="$purchase->purchase_cost" required />
        <x-form.field :scope="$scope" name="supplier_id" label="Supplier" type="select" :options="$editSupplierOptions" :value="$master->supplier_id" required />
        <x-form.field :scope="$scope" name="purchase_order_reference" label="Purchase reference" :value="$master->purchase_order_reference" maxlength="255" />
        <x-form.field :scope="$scope" name="received_at" label="Purchase date" type="date" :value="$master->received_at?->format('Y-m-d')" :max="today()->toDateString()" required />
        <x-form.field :scope="$scope" name="description" label="Description" type="textarea" rows="2" maxlength="5000" :value="$purchase->description" :wide="true" />
    </x-dialog-form>
@endforeach
