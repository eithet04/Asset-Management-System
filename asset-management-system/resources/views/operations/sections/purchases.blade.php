@php
    $categoryOptions = $categories->pluck('name', 'id')->all();
    $canRegister = in_array($role, ['admin', 'asset_controller'], true);
    $canImport = in_array($role, ['admin', 'asset_controller'], true);
@endphp

<x-page-header :title="$pageTitle" description="Record each purchase once, then register assets or receive consumables from its item lines.">
    <x-slot:actions>
        @if ($canImport)
            <a class="ui-btn ui-btn-secondary" href="{{ route('operations.purchases.import') }}">Import CSV</a>
        @endif
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="record-purchase"><x-icon name="plus" /> Record purchase</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<form class="ui-filters" method="GET" action="{{ route('operations.purchases') }}" aria-label="Filter purchases">
    <div class="ui-field"><label class="ui-label" for="purchase-brand-filter">Brand</label><select class="ui-control" id="purchase-brand-filter" name="brand_id"><option value="">All brands</option>@foreach ($brands as $brand)<option value="{{ $brand->id }}" @selected((string) request('brand_id') === (string) $brand->id)>{{ $brand->name }}</option>@endforeach</select></div>
    <div class="ui-filters-actions"><button class="ui-btn ui-btn-secondary" type="submit">Apply filter</button></div>
</form>

<div class="purchase-intro" role="note">
    <div class="purchase-intro-icon"><x-icon name="purchases" /></div>
    <div><strong>Purchase first, receive into inventory</strong><p>Save one supplier and voucher with all its item lines. Register asset units or receive consumable quantities from the recorded purchase.</p></div>
</div>

<x-table caption="Purchase items">
    <thead><tr><th>Purchase date</th><th>Item</th><th>Supplier / reference</th><th class="ui-col-num">Qty</th><th class="ui-col-num">Unit cost</th><th class="ui-col-num">Subtotal</th><th>Inventory progress</th><th>Invoice</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($purchaseRecords as $purchase)
            @php($remaining = $purchase->remainingToRegister())
            @php($master = $purchase->purchaseMaster)
            <tr>
                <td><span class="ui-cell-main">{{ $master->received_at?->format('M j, Y') }}</span><span class="ui-cell-sub">by {{ $master->recordedBy?->name ?? '—' }}</span></td>
                <td><span class="ui-cell-main">{{ $purchase->itemLabel() }}</span><span class="ui-cell-sub">{{ $purchase->inventory_type === 'consumable' ? 'Consumable stock' : 'Asset registration' }}</span><span class="ui-cell-sub">{{ collect([$purchase->category?->name, $purchase->brand, $purchase->model])->filter()->implode(' · ') ?: '—' }}</span></td>
                <td><span class="ui-cell-main">{{ $master->supplier }}</span><span class="ui-cell-sub">{{ $master->purchase_order_reference ?: 'No voucher reference' }}</span></td>
                <td class="ui-col-num">{{ $purchase->quantity }}</td>
                <td class="ui-col-num">{{ number_format((float) $purchase->purchase_cost, 2) }}</td>
                <td class="ui-col-num">{{ number_format($purchase->totalCost(), 2) }}</td>
                <td>
                    @if ($remaining === 0)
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
                    @if ($canRegister && $remaining > 0 && $purchase->inventory_type === 'asset')<a class="ui-btn ui-btn-primary ui-btn-sm" href="{{ route('operations.assets', ['purchase' => $purchase->id]) }}#register-asset">Register</a>@endif
                    @if ($canRegister && $remaining > 0 && $purchase->inventory_type === 'consumable')
                        <a class="ui-btn ui-btn-primary ui-btn-sm" href="{{ route('operations.consumables.index', ['q' => $purchase->category?->name, 'item_id' => $purchase->category_id, 'brand_id' => $purchase->brand_id, 'purchase' => $purchase->id]) }}">Receive stock</a>
                    @endif
                    <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-purchase-{{ $purchase->id }}">Edit</button>
                    @if ($role !== 'finance_officer' && $purchase->receivedConsumableQuantity() === 0)
                        <x-delete-button :action="route('operations.records.destroy', ['type' => 'purchase', 'record' => $purchase->id])" confirm="Delete this purchase item? Registered assets will remain and lose their purchase item link. The master and invoice are removed only when this is its last item." />
                    @endif
                </div></td>
            </tr>
        @empty
            <x-table.empty colspan="9" title="No purchase items have been added." message="Record one purchase with one or more item lines."><button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="record-purchase"><x-icon name="plus" /> Record purchase</button></x-table.empty>
        @endforelse
    </tbody>
    <x-slot:footer>{{ $purchaseRecords->links() }}</x-slot:footer>
</x-table>

<x-dialog-form id="record-purchase" title="Record a purchase" description="Enter the purchase details, then add every item on the same voucher." :action="route('operations.purchases.store')" submit="Save purchase" :files="true" size="lg" class="purchase-form">
    <div class="purchase-section ui-field-full">
        <div class="purchase-section-heading"><div><h3>Purchase details</h3><p>These details apply to every item below.</p></div></div>
        <div class="purchase-details-grid">
            <x-form.field scope="record-purchase" name="supplier" label="Supplier" required maxlength="255" placeholder="Supplier name" />
            <x-form.field scope="record-purchase" name="purchase_order_reference" label="Voucher / PO reference" maxlength="255" placeholder="e.g. PO-2026-001" />
            <x-form.field scope="record-purchase" name="received_at" label="Purchase date" type="date" :value="today()->toDateString()" :max="today()->toDateString()" required />
            <x-form.field scope="record-purchase" name="invoice" label="Invoice attachment" type="file" accept=".pdf,.jpg,.jpeg,.png" hint="Optional · PDF, JPG or PNG" />
        </div>
    </div>

    <div class="purchase-section-heading purchase-items-heading ui-field-full"><div><h3>Purchase items</h3><p>Add one line for each kind of item. Quantity is the number of units purchased.</p></div><button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-purchase-add><x-icon name="plus" /> Add item</button></div>
    <div class="purchase-items-list ui-field-full" data-purchase-items>
        @foreach (old('items', [[]]) as $index => $item)
            <div class="ui-card purchase-line-card" data-purchase-item>
                <div class="purchase-line-heading"><strong>Item <span data-item-number>{{ $index + 1 }}</span></strong><button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-purchase-remove aria-label="Remove item {{ $index + 1 }}">Remove</button></div>
                <div class="ui-form-grid">
                    <x-form.field scope="record-purchase" :name="'items['.$index.'][inventory_type]'" label="Inventory use" type="select" :options="['asset' => 'Asset registration', 'consumable' => 'Consumable stock']" :value="$item['inventory_type'] ?? 'asset'" data-field="inventory_type" required />
                    <x-form.field scope="record-purchase" :name="'items['.$index.'][item_name]'" label="Item name" :value="$item['item_name'] ?? ''" required maxlength="255" placeholder="e.g. Dell Latitude 5440" data-field="item_name" />
                    <x-form.field scope="record-purchase" :name="'items['.$index.'][category_id]'" label="Item type" type="select" :options="$categoryOptions" placeholder="Select item type" :value="$item['category_id'] ?? ''" required data-field="category_id" />
                    <x-form.brand-picker :name="'items['.$index.'][brand_id]'" :value="$item['brand_id'] ?? null" :brands="$brands" />
                    <x-form.field scope="record-purchase" :name="'items['.$index.'][model]'" label="Model" :value="$item['model'] ?? ''" maxlength="255" data-field="model" />
                    <x-form.field scope="record-purchase" :name="'items['.$index.'][quantity]'" label="Quantity" type="number" min="1" max="1000" :value="$item['quantity'] ?? 1" required data-field="quantity" />
                    <x-form.field scope="record-purchase" :name="'items['.$index.'][purchase_cost]'" label="Unit price" type="number" min="0" max="9999999999.99" step="0.01" :value="$item['purchase_cost'] ?? ''" required data-field="purchase_cost" />
                    <x-form.field scope="record-purchase" :name="'items['.$index.'][warranty_expiry_date]'" label="Warranty expiry" type="date" :value="$item['warranty_expiry_date'] ?? ''" data-field="warranty_expiry_date" />
                    <x-form.field scope="record-purchase" :name="'items['.$index.'][description]'" label="Description" type="textarea" rows="2" maxlength="5000" :value="$item['description'] ?? ''" data-field="description" />
                </div>
                <div class="purchase-line-subtotal"><span>Line subtotal</span><strong data-item-subtotal>0.00</strong></div>
            </div>
        @endforeach
    </div>
    <div class="purchase-total-bar ui-field-full"><div><strong>Purchase total</strong><span data-purchase-summary>1 item line</span></div><strong data-purchase-total>0.00</strong></div>
</x-dialog-form>

<template id="purchase-item-template">
    <div class="ui-card purchase-line-card" data-purchase-item>
        <div class="purchase-line-heading"><strong>Item <span data-item-number></span></strong><button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-purchase-remove>Remove</button></div>
        <div class="ui-form-grid">
            <div class="ui-field"><label class="ui-label">Inventory use</label><select class="ui-control" data-field="inventory_type"><option value="asset">Asset registration</option><option value="consumable">Consumable stock</option></select></div>
            <div class="ui-field"><label class="ui-label">Item name <span class="ui-required">*</span></label><input class="ui-control" data-field="item_name" maxlength="255" required></div>
            <div class="ui-field"><label class="ui-label">Item type <span class="ui-required">*</span></label><select class="ui-control" data-field="category_id" required><option value="">Select item type</option>@foreach ($categoryOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
            <div class="ui-field brand-picker" data-brand-picker data-brand-options-url="{{ route('operations.brands.options') }}"><label class="ui-label">Brand</label><input class="ui-control" type="search" data-brand-search aria-label="Search brands" placeholder="Type to search brands" autocomplete="off"><select class="ui-control" data-brand-select data-field="brand_id"><option value="">No brand</option>@foreach ($brands as $brand)<option value="{{ $brand->id }}" @disabled(! $brand->is_active)>{{ $brand->name }}{{ $brand->is_active ? '' : ' (inactive)' }}</option>@endforeach</select>@if (in_array($role, ['admin', 'asset_controller'], true))<a class="ui-link brand-picker-add" data-brand-add data-brand-add-url="{{ route('operations.brands') }}" href="{{ route('operations.brands') }}#add-brand" target="_blank" rel="noopener">Add a new brand</a>@endif</div>
            <div class="ui-field"><label class="ui-label">Model</label><input class="ui-control" data-field="model" maxlength="255"></div>
            <div class="ui-field"><label class="ui-label">Quantity <span class="ui-required">*</span></label><input class="ui-control" type="number" data-field="quantity" min="1" max="1000" value="1" required></div>
            <div class="ui-field"><label class="ui-label">Unit price <span class="ui-required">*</span></label><input class="ui-control" type="number" data-field="purchase_cost" min="0" max="9999999999.99" step="0.01" required></div>
            <div class="ui-field"><label class="ui-label">Warranty expiry</label><input class="ui-control" type="date" data-field="warranty_expiry_date"></div>
            <div class="ui-field"><label class="ui-label">Description</label><textarea class="ui-control" data-field="description" rows="2" maxlength="5000"></textarea></div>
        </div>
        <div class="purchase-line-subtotal"><span>Line subtotal</span><strong data-item-subtotal>0.00</strong></div>
    </div>
</template>

@foreach ($purchaseRecords as $purchase)
    @php($scope = 'edit-purchase-'.$purchase->id)
    @php($master = $purchase->purchaseMaster)
    <x-dialog-form :id="$scope" title="Edit purchase item" :description="$purchase->itemLabel().' · '.$master->supplier" :action="route('operations.records.update', ['type' => 'purchase', 'record' => $purchase->id])" method="PUT" size="lg">
        <x-form.field :scope="$scope" name="inventory_type" label="Inventory use" type="select" :options="['asset' => 'Asset registration', 'consumable' => 'Consumable stock']" :value="$purchase->inventory_type" required />
        <x-form.field :scope="$scope" name="item_name" label="Item name" :value="$purchase->itemLabel()" required maxlength="255" />
        <x-form.field :scope="$scope" name="category_id" label="Item type" type="select" :options="$categoryOptions" :value="$purchase->category_id" placeholder="Select item type" required />
        <x-form.brand-picker name="brand_id" :value="$purchase->brand_id" :brands="$brands" />
        <x-form.field :scope="$scope" name="model" label="Model" :value="$purchase->model" maxlength="255" />
        <x-form.field :scope="$scope" name="quantity" label="Quantity" type="number" :min="max(1, $purchase->registered_assets_count + $purchase->receivedConsumableQuantity())" max="1000" :value="$purchase->quantity" required />
        <x-form.field :scope="$scope" name="purchase_cost" label="Unit price" type="number" min="0" step="0.01" :value="$purchase->purchase_cost" required />
        <x-form.field :scope="$scope" name="supplier" label="Supplier" :value="$master->supplier" required maxlength="255" />
        <x-form.field :scope="$scope" name="purchase_order_reference" label="Purchase reference" :value="$master->purchase_order_reference" maxlength="255" />
        <x-form.field :scope="$scope" name="received_at" label="Purchase date" type="date" :value="$master->received_at?->format('Y-m-d')" :max="today()->toDateString()" required />
        <x-form.field :scope="$scope" name="warranty_expiry_date" label="Warranty expiry" type="date" :value="$purchase->warranty_expiry_date?->format('Y-m-d')" />
        <x-form.field :scope="$scope" name="description" label="Description" type="textarea" rows="2" maxlength="5000" :value="$purchase->description" :wide="true" />
    </x-dialog-form>
@endforeach

<script>
(() => {
    const list = document.querySelector('[data-purchase-items]');
    const template = document.querySelector('#purchase-item-template');
    if (!list || !template) return;
    const usedIndexes = [...list.querySelectorAll('[data-purchase-item] [data-field]')]
        .map((field) => Number(field.name.match(/^items\[(\d+)\]/)?.[1] ?? -1));
    let nextIndex = Math.max(-1, ...usedIndexes) + 1;
    const recalculate = () => {
        let total = 0;
        const rows = list.querySelectorAll('[data-purchase-item]');
        rows.forEach((row, index) => {
            row.querySelector('[data-item-number]').textContent = String(index + 1);
            row.querySelector('[data-purchase-remove]').disabled = rows.length === 1;
            row.querySelector('[data-purchase-remove]').setAttribute('aria-label', `Remove item ${index + 1}`);
            const inventoryType = row.querySelector('[data-field="inventory_type"]')?.value;
            const name = row.querySelector('[data-field="item_name"]');
            const item = row.querySelector('[data-field="category_id"]');
            if (name) {
                name.closest('.ui-field').hidden = inventoryType === 'consumable';
                name.required = inventoryType !== 'consumable';
                if (inventoryType === 'consumable') name.value = item?.selectedOptions[0]?.textContent?.trim() || '';
            }
            const quantity = Number(row.querySelector('[data-field="quantity"]')?.value || row.querySelector('input[name$="[quantity]"]')?.value || 0);
            const price = Number(row.querySelector('[data-field="purchase_cost"]')?.value || row.querySelector('input[name$="[purchase_cost]"]')?.value || 0);
            const subtotal = quantity * price;
            total += subtotal;
            row.querySelector('[data-item-subtotal]').textContent = subtotal.toFixed(2);
        });
        document.querySelector('[data-purchase-total]').textContent = total.toFixed(2);
        document.querySelector('[data-purchase-summary]').textContent = `${rows.length} item ${rows.length === 1 ? 'line' : 'lines'}`;
    };
    const add = () => {
        const row = template.content.firstElementChild.cloneNode(true);
        row.querySelectorAll('[data-field]').forEach((field) => {
            field.name = `items[${nextIndex}][${field.dataset.field}]`;
            field.id = `purchase-item-${nextIndex}-${field.dataset.field}`;
        });
        nextIndex++;
        list.append(row);
        recalculate();
        row.querySelector('[data-field="item_name"]').focus();
    };
    document.querySelector('[data-purchase-add]')?.addEventListener('click', add);
    list.addEventListener('click', (event) => {
        if (!event.target.closest('[data-purchase-remove]')) return;
        const rows = list.querySelectorAll('[data-purchase-item]');
        if (rows.length <= 1) return;
        event.target.closest('[data-purchase-item]').remove();
        recalculate();
    });
    list.addEventListener('input', recalculate);
    list.addEventListener('change', recalculate);
    recalculate();
})();
</script>
