@php
    $categoryOptions = $categories->pluck('name', 'id')->all();
    $locationOptions = $locations->pluck('name', 'id')->all();
    $departmentOptions = $departments->pluck('name', 'id')->all();
@endphp

<x-page-header :title="$pageTitle" :description="$descriptions['assets']">
    <x-slot:actions>
        @if ($role === 'admin')
            <a class="ui-btn ui-btn-secondary" href="{{ route('admin.assets.export.pdf', array_filter($filters ?? [])) }}" target="_blank" rel="noopener"><x-icon name="download" /> Export PDF</a>
            <button class="ui-btn ui-btn-secondary" type="button" data-dialog-open="import-assets"><x-icon name="upload" /> Import CSV</button>
        @endif
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="register-asset"><x-icon name="plus" /> Register asset</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

{{-- Phase 10: purchased items the Asset Controller still has to register, one asset per unit. --}}
@if ($purchasesToRegister->isNotEmpty())
    <x-card title="Waiting for registration" :description="$purchasesToRegister->sum(fn ($purchase) => $purchase->remainingToRegister()).' purchased items still need an asset code and serial number.'" id="purchased">
        <x-table caption="Purchased items to register">
            <thead><tr><th>Item</th><th>Supplier</th><th>Received</th><th>Registered</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($purchasesToRegister as $purchase)
                    <tr>
                        <td><span class="ui-cell-main">{{ $purchase->itemLabel() }}</span><span class="ui-cell-sub">{{ collect([$purchase->category?->name, $purchase->brand, $purchase->model])->filter()->implode(' · ') }}</span></td>
                        <td><span class="ui-cell-main">{{ $purchase->purchaseMaster->supplier }}</span><span class="ui-cell-sub">PO {{ $purchase->purchaseMaster->purchase_order_reference ?? '—' }}</span></td>
                        <td>{{ $purchase->purchaseMaster->received_at?->format('M j, Y') }}</td>
                        <td><x-badge tone="warning">{{ $purchase->registered_assets_count }} of {{ $purchase->quantity }}</x-badge></td>
                        <td class="ui-col-actions"><button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="register-asset" data-fill-purchase_record_id="{{ $purchase->id }}">Register quantity</button></td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    </x-card>
@endif

@if ($errors->import->any())
    <x-alert tone="danger">
        <strong>The CSV file could not be imported:</strong>
        <ul>@foreach ($errors->import->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </x-alert>
@endif

<x-table caption="Assets">
    <x-slot:toolbar>
        @php
            $moreActive = collect(['department_id', 'location_id', 'condition'])->filter(fn ($key) => filled($filters[$key] ?? null))->count();
        @endphp
        <x-filter-bar :action="route('operations.assets')" :more-active="$moreActive" :active="collect($filters ?? [])->filter(fn ($value) => filled($value))->isNotEmpty()" id="asset-filters">
            <x-form.field name="q" label="Search" :value="$filters['q'] ?? ''" placeholder="Code, name, serial or item" type="search" id="filter-q" />
            <x-form.field name="category_id" label="Item" type="select" :options="$categoryOptions" placeholder="All items" :value="$filters['category_id'] ?? ''" id="filter-category" />
            <x-form.field name="status" label="Status" type="select" :options="$statusOptions" placeholder="All statuses" :value="$filters['status'] ?? ''" id="filter-status" />
            <x-slot:more>
                <x-form.field name="department_id" label="Department" type="select" :options="$departmentOptions" placeholder="All departments" :value="$filters['department_id'] ?? ''" id="filter-department" />
                <x-form.field name="location_id" label="Location" type="select" :options="$locationOptions" placeholder="All locations" :value="$filters['location_id'] ?? ''" id="filter-location" />
                <x-form.field name="condition" label="Condition" type="select" :options="$conditionOptions" placeholder="All conditions" :value="$filters['condition'] ?? ''" id="filter-condition" />
            </x-slot:more>
        </x-filter-bar>
    </x-slot:toolbar>

    <thead>
        <tr><th>Asset</th><th>Item</th><th>Holder</th><th>Location</th><th>Status</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr>
    </thead>
    <tbody>
        @forelse ($assets as $asset)
            @php
                $department = $asset->currentEmployee?->department?->name ?? $asset->assignments->sortByDesc('assigned_at')->first()?->department?->name;
                $activeAssignment = $asset->assignments->firstWhere('closed_at', null);
                $holderName = $activeAssignment?->assignment_type === 'location'
                    ? $activeAssignment->location?->name
                    : ($formatName($asset->currentEmployee) ?? '—');
            @endphp
            <tr>
                <td><x-asset-cell :asset="$asset" :sub="$asset->asset_code.($asset->serial_number ? ' · SN '.$asset->serial_number : '')" /></td>
                <td><span class="ui-cell-main">{{ $asset->category?->name ?? '—' }}</span>@if ($asset->brand || $asset->model)<span class="ui-cell-sub">{{ collect([$asset->brand, $asset->model])->filter()->implode(' ') }}</span>@endif</td>
                <td><span class="ui-cell-main">{{ $holderName }}</span>@if ($activeAssignment)<span class="ui-cell-sub">{{ ucfirst($activeAssignment->assignment_type ?? 'employee') }}</span>@elseif ($department)<span class="ui-cell-sub">{{ $department }}</span>@endif</td>
                <td>{{ $asset->location?->name ?? '—' }}</td>
                <td><x-badge :status="$asset->status" /><span class="ui-cell-sub">Condition: {{ ucfirst($asset->condition) }}</span></td>
                <td class="ui-col-actions">
                    @php
                        // Phase 10: only the actions this asset's status allows.
                        $label = $asset->asset_code.' · '.$asset->name;
                        $openAssignment = $asset->assignments->whereNull('closed_at')->first();
                        $openRepair = $asset->maintenanceRecords->first();
                        $returnReason = $openAssignment?->pendingReturnRequest ? $openAssignment->pendingReturnRequest->reasonLabel().': '.$openAssignment->pendingReturnRequest->reason : null;
                    @endphp
                    <div class="ui-actions">
                        @if ($asset->status === 'available')
                            <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="asset-assign" data-fill-asset_id="{{ $asset->id }}" data-fill-text-asset="{{ $label }}">Assign</button>
                        @elseif ($asset->status === 'assigned' && $openAssignment)
                            <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="asset-return" data-fill-asset_id="{{ $asset->id }}" data-fill-text-asset="{{ $label.' from '.($holderName ?? '—') }}"
                                @if ($returnReason) data-fill-text-reason="{{ $returnReason }}" data-fill-show-reason="1" @else data-fill-hide-reason="1" @endif>Return</button>
                        @endif
                        @if (in_array($asset->status, ['available', 'assigned'], true) && ! ($openRepair && in_array($openRepair->status, ['requested', 'in_progress'], true)))
                            <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="asset-transfer" data-fill-asset_id="{{ $asset->id }}" data-fill-text-asset="{{ $label }}">Transfer</button>
                        @endif
                        @if ($openRepair)
                            <a class="ui-btn ui-btn-ghost ui-btn-sm" href="{{ route('operations.maintenance') }}{{ $openRepair->status === 'reported' ? '#reported' : '' }}">{{ $openRepair->status === 'reported' ? 'Problem reported' : 'With IT' }}</a>
                        @elseif (in_array($asset->status, ['available', 'assigned', 'damaged'], true))
                            <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="asset-send" data-fill-asset_id="{{ $asset->id }}" data-fill-text-asset="{{ $label }}">Send to IT</button>
                        @endif
                        <a class="ui-btn ui-btn-ghost ui-btn-sm" href="{{ route('operations.history', ['asset_id' => $asset->id]) }}">History</a>
                        <button class="ui-btn ui-btn-ghost ui-btn-sm" type="button" data-dialog-open="edit-asset-{{ $asset->id }}">Edit</button>
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="6" title="No assets match these filters." message="Try a different search, or clear the filters." />
        @endforelse
    </tbody>

    <x-slot:footer>{{ $assets->links() }}</x-slot:footer>
</x-table>

{{-- Register --}}
<x-dialog-form id="register-asset" title="Register assets" description="Choose how many items from the selected purchase to register. Each asset receives its own unique code." :action="route('operations.assets.store')" submit="Register selected quantity" size="lg" data-next-asset-code="{{ $nextAssetCode }}" data-confirm="Register the selected quantity of assets? Each item will be created as its own asset record.">
    @php($selectedPurchase = old('_dialog') === 'register-asset' ? old('purchase_record_id') : $prefillPurchaseId)
    <x-form.field scope="register-asset" name="purchase_record_id" label="From a purchase (optional)" :wide="true" id="register-purchase"
        hint="Pick a purchased item to fill in its details; each unit gets its own code and serial number. Leave empty to register an asset on its own.">
        <select class="ui-control" id="register-purchase" name="purchase_record_id" data-purchase-picker>
            <option value="">Not from a purchase</option>
            @foreach ($purchasesToRegister as $purchase)
                <option value="{{ $purchase->id }}" @selected((string) $selectedPurchase === (string) $purchase->id)
                    data-name="{{ $purchase->itemLabel() }}" data-category="{{ $purchase->category_id }}" data-brand="{{ $purchase->brand }}"
                    data-model="{{ $purchase->model }}" data-date="{{ $purchase->purchaseMaster->received_at?->format('Y-m-d') }}" data-cost="{{ $purchase->purchase_cost }}"
                    data-warranty="{{ $purchase->warranty_expiry_date?->format('Y-m-d') }}" data-supplier="{{ $purchase->purchaseMaster->supplier }}"
                    data-category-name="{{ $purchase->category?->name }}" data-reference="{{ $purchase->purchaseMaster->purchase_order_reference }}"
                    data-quantity="{{ $purchase->quantity }}" data-registered="{{ $purchase->registered_assets_count }}" data-remaining="{{ $purchase->remainingToRegister() }}">
                    {{ $purchase->itemLabel() }} · {{ $purchase->purchaseMaster->supplier }} ({{ $purchase->registered_assets_count }} of {{ $purchase->quantity }} registered)
                </option>
            @endforeach
        </select>
    </x-form.field>
    <div class="ui-field ui-field-full purchase-registration-summary" data-purchase-registration-summary hidden role="status">
        <strong>Purchase information <span class="ui-hint">Read only · correct these details in Purchases</span></strong>
        <div class="purchase-registration-facts">
            <div><span>Item name</span><strong data-purchase-name></strong></div><div><span>Item type</span><strong data-purchase-category></strong></div>
            <div><span>Brand</span><strong data-purchase-brand></strong></div><div><span>Model</span><strong data-purchase-model></strong></div>
            <div><span>Purchase date</span><strong data-purchase-date></strong></div><div><span>Unit price</span><strong data-purchase-cost></strong></div>
            <div><span>Voucher / PO</span><strong data-purchase-reference></strong></div><div><span>Supplier</span><strong data-purchase-supplier></strong></div>
            <div><span>Purchase warranty expiry</span><strong data-purchase-warranty></strong></div>
        </div>
        <div class="purchase-registration-counts">
            <span>Purchased <strong data-purchased-quantity>0</strong></span>
            <span>Already registered <strong data-registered-quantity>0</strong></span>
            <span>Remaining <strong data-remaining-quantity>0</strong></span>
        </div>
        <div class="purchase-code-preview" data-batch-code-preview hidden>
            <strong>Asset codes</strong>
            <span class="ui-hint">Generated automatically for each item. Preview only; codes may change before saving.</span>
            <ul data-batch-code-list></ul>
        </div>
    </div>
    <div data-purchase-quantity-field hidden>
        <x-form.field scope="register-asset" name="registration_quantity" label="Quantity to register" type="number" min="1" max="1" value="1" required data-registration-quantity disabled hint="Select the number of purchased items to register now." />
    </div>
    <div data-asset-code-field>
        <x-form.field scope="register-asset" name="asset_code" label="Asset code" maxlength="255" :placeholder="'Auto: '.$nextAssetCode" :hint="'Leave blank to use '.$nextAssetCode.', or type your own code.'" />
    </div>
    <div data-standalone-purchase-field><x-form.field scope="register-asset" name="name" label="Asset name" required maxlength="255" /></div>
    <div data-standalone-purchase-field><x-form.field scope="register-asset" name="category_id" label="Item" type="select" :options="$categoryOptions" placeholder="Select item" required /></div>
    <div data-standalone-purchase-field><x-form.field scope="register-asset" name="brand" label="Brand" maxlength="255" placeholder="e.g. Dell" /></div>
    <div data-standalone-purchase-field><x-form.field scope="register-asset" name="model" label="Model" maxlength="255" placeholder="e.g. Latitude 5440" /></div>
    <div data-single-serial-field>
        <x-form.field scope="register-asset" name="serial_number" label="Serial number" maxlength="255" />
    </div>
    <div @class(['ui-field', 'ui-field-full', 'has-error' => old('_dialog') === 'register-asset' && $errors->has('registration_serial_numbers')]) data-batch-serial-field hidden>
        <label class="ui-label" for="register-serial-numbers">Serial numbers</label>
        <textarea class="ui-control" id="register-serial-numbers" name="registration_serial_numbers" rows="4" maxlength="256000" disabled aria-describedby="register-serial-numbers-hint">{{ old('_dialog') === 'register-asset' ? old('registration_serial_numbers') : '' }}</textarea>
        <p class="ui-hint" id="register-serial-numbers-hint">Enter one serial number per line, in the same order as the items. Leave empty if serial numbers do not apply.</p>
        @if (old('_dialog') === 'register-asset' && $errors->has('registration_serial_numbers'))
            <p class="ui-error">{{ $errors->first('registration_serial_numbers') }}</p>
        @endif
    </div>
    <div class="ui-field ui-field-full" data-batch-unit-details hidden><label class="ui-label">Individual unit details</label><p class="ui-hint">Set a location and condition for each registered unit. Serial numbers follow the same order.</p><div class="registration-unit-list" data-unit-list></div></div>
    <template id="registration-unit-template"><div class="registration-unit-card"><strong data-unit-heading></strong><div class="ui-form-grid"><div class="ui-field"><label class="ui-label">Location</label><select class="ui-control" data-unit-location><option value="">No location</option>@foreach ($locationOptions as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select></div><div class="ui-field"><label class="ui-label">Condition</label><select class="ui-control" data-unit-condition>@foreach ($conditionOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div></div></div></template>
    <div data-standalone-purchase-field><x-form.field scope="register-asset" name="purchase_date" label="Purchase date" type="date" :max="now()->toDateString()" /></div>
    <div data-standalone-purchase-field><x-form.field scope="register-asset" name="purchase_cost" label="Purchase cost" type="number" min="0" step="0.01" /></div>
    <x-form.field scope="register-asset" name="warranty_expiry_date" label="Individual asset warranty expiry" type="date" hint="Optional. This date belongs to this asset and does not change the purchase item." />
    <x-form.field scope="register-asset" name="location_id" label="Location" type="select" :options="$locationOptions" placeholder="No location" />
    <x-form.field scope="register-asset" name="condition" label="Condition" type="select" :options="$conditionOptions" value="good" required />
    <x-form.field scope="register-asset" name="status" label="Status" type="select" :options="['available' => 'Available', 'damaged' => 'Damaged (arrived broken)']" value="available" required />
    <x-form.field scope="register-asset" name="description" :wide="true" label="Description" type="textarea" rows="2" maxlength="10000" />
    <x-form.field scope="register-asset" name="remarks" label="Remarks" maxlength="5000" />
</x-dialog-form>

<style>
    #register-asset [hidden] { display: none !important; }
    #register-asset .purchase-registration-summary { padding: 12px 14px; border: 1px solid var(--color-border); border-radius: var(--radius-md); background: var(--color-surface-muted); }
    #register-asset .purchase-registration-summary > strong { color: var(--color-ink); }
    #register-asset .purchase-registration-facts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px 18px; margin: 14px 0; }
    #register-asset .purchase-registration-facts > div { display: grid; min-width: 0; gap: 3px; }
    #register-asset .purchase-registration-facts span { color: var(--color-muted); font-size: var(--text-xs); }
    #register-asset .purchase-registration-facts strong { overflow-wrap: anywhere; color: var(--color-ink); font-size: var(--text-sm); font-weight: 600; }
    @media (max-width: 600px) { #register-asset .purchase-registration-facts { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    #register-asset .purchase-registration-counts { display: flex; flex-wrap: wrap; gap: 10px 20px; color: var(--color-muted); font-size: var(--text-sm); }
    #register-asset .purchase-registration-counts strong { color: var(--color-ink); }
    #register-asset .purchase-code-preview { display: grid; gap: 6px; padding-top: 4px; }
    #register-asset .purchase-code-preview ul { display: flex; flex-wrap: wrap; gap: 6px; margin: 0; padding: 0; list-style: none; }
    #register-asset .purchase-code-preview li { padding: 4px 8px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); color: var(--color-ink); background: var(--color-surface); font-family: var(--font-mono); font-size: var(--text-xs); }
    #register-asset .registration-unit-list { display: grid; gap: 10px; margin-top: 10px; }
    #register-asset .registration-unit-card { padding: 12px; border: 1px solid var(--color-border); border-radius: var(--radius-md); background: var(--color-surface-muted); }
    #register-asset .registration-unit-card > strong { display: block; margin-bottom: 10px; }
</style>

<script>
    // The chosen purchase controls the allowed quantity and per-unit serial fields.
    (() => {
        const picker = document.querySelector('[data-purchase-picker]');
        if (!picker) return;
        const form = picker.form;
        const purchaseFacts = { name: 'name', category: 'categoryName', brand: 'brand', model: 'model', date: 'date', cost: 'cost', reference: 'reference', supplier: 'supplier', warranty: 'warranty' };
        const purchaseFields = ['name', 'category_id', 'brand', 'model', 'purchase_date', 'purchase_cost'];
        const quantityField = form.elements.namedItem('registration_quantity');
        const summary = form.querySelector('[data-purchase-registration-summary]');
        const quantityWrapper = form.querySelector('[data-purchase-quantity-field]');
        const codeWrapper = form.querySelector('[data-asset-code-field]');
        const codeField = form.elements.namedItem('asset_code');
        const codePreview = form.querySelector('[data-batch-code-preview]');
        const codeList = form.querySelector('[data-batch-code-list]');
        const singleSerialWrapper = form.querySelector('[data-single-serial-field]');
        const singleSerialField = form.elements.namedItem('serial_number');
        const batchSerialWrapper = form.querySelector('[data-batch-serial-field]');
        const batchSerialField = form.elements.namedItem('registration_serial_numbers');
        const unitWrapper = form.querySelector('[data-batch-unit-details]');
        const unitList = form.querySelector('[data-unit-list]');
        const unitTemplate = document.querySelector('#registration-unit-template');

        const syncRegistrationFields = () => {
            const option = picker.selectedOptions[0];
            const hasPurchase = Boolean(option?.value);
            const remaining = hasPurchase ? Number(option.dataset.remaining) : 0;
            summary.hidden = !hasPurchase;
            form.querySelectorAll('[data-standalone-purchase-field]').forEach((wrapper) => { wrapper.hidden = hasPurchase; });
            purchaseFields.forEach((name) => { const field = form.elements.namedItem(name); if (field) field.disabled = hasPurchase; });
            quantityWrapper.hidden = !hasPurchase;
            quantityField.disabled = !hasPurchase;
            if (hasPurchase) {
                Object.entries(purchaseFacts).forEach(([label, key]) => {
                    summary.querySelector(`[data-purchase-${label}]`).textContent = option.dataset[key] || '—';
                });
                summary.querySelector('[data-purchased-quantity]').textContent = option.dataset.quantity;
                summary.querySelector('[data-registered-quantity]').textContent = option.dataset.registered;
                summary.querySelector('[data-remaining-quantity]').textContent = option.dataset.remaining;
                quantityField.max = String(remaining);
                if (!quantityField.value || Number(quantityField.value) > remaining) quantityField.value = '1';
            }
            const batch = hasPurchase && Number(quantityField.value || 1) > 1;
            const single = !batch;
            codeWrapper.hidden = batch;
            codeField.disabled = batch;
            if (batch) codeField.value = '';
            codePreview.hidden = !batch;
            codePreview.style.display = batch ? 'grid' : 'none';
            codeList.replaceChildren();
            if (batch) {
                const match = (form.dataset.nextAssetCode || '').match(/^(.*?)(\d+)$/);
                if (match) {
                    const visibleCodes = Math.min(Number(quantityField.value), 5);
                    for (let index = 0; index < visibleCodes; index++) {
                        const item = document.createElement('li');
                        item.textContent = `${match[1]}${String(Number(match[2]) + index).padStart(match[2].length, '0')}`;
                        codeList.append(item);
                    }
                    const remainingCodes = Number(quantityField.value) - visibleCodes;
                    if (remainingCodes > 0) {
                        const more = document.createElement('li');
                        more.textContent = `and ${remainingCodes} more`;
                        codeList.append(more);
                    }
                }
            }
            singleSerialWrapper.hidden = !single;
            singleSerialField.disabled = !single;
            batchSerialWrapper.hidden = !batch;
            batchSerialField.disabled = !batch;
            unitWrapper.hidden = !batch;
            if (batch) {
                const count = Math.min(Number(quantityField.value || 1), remaining);
                while (unitList.children.length > count) unitList.lastElementChild.remove();
                while (unitList.children.length < count) {
                    const index = unitList.children.length;
                    const row = unitTemplate.content.firstElementChild.cloneNode(true);
                    row.querySelector('[data-unit-heading]').textContent = `Unit ${index + 1}`;
                    row.querySelector('[data-unit-location]').name = `unit_details[${index}][location_id]`;
                    row.querySelector('[data-unit-condition]').name = `unit_details[${index}][condition]`;
                    unitList.append(row);
                }
            } else unitList.replaceChildren();
            form.dataset.confirm = hasPurchase
                ? `Register ${quantityField.value || 1} item${Number(quantityField.value || 1) === 1 ? '' : 's'} from ${option.dataset.name}? Each item will be created as a separate asset.`
                : 'Register this asset? It will be created as its own asset record.';
            form.querySelector('button[type="submit"]').textContent = hasPurchase
                ? `Register ${quantityField.value || 1} item${Number(quantityField.value || 1) === 1 ? '' : 's'}`
                : 'Register asset';
        };

        const fill = () => {
            const option = picker.selectedOptions[0];
            if (option?.value) {
                form.elements.namedItem('warranty_expiry_date').value = option.dataset.warranty || '';
                quantityField.value = '1';
            }
            syncRegistrationFields();
            if (option?.value) (Number(quantityField.value) > 1 ? batchSerialField : singleSerialField).focus();
        };
        picker.addEventListener('change', fill);
        quantityField.addEventListener('input', syncRegistrationFields);
        if (picker.value && !document.querySelector('#register-asset .has-error')) fill();
        else syncRegistrationFields();
    })();
</script>

{{-- Stock by model (Phase 10): how many of each laptop, phone... there are. --}}
<x-card title="Stock by model" description="How many of each model there are, by status. Disposed assets are not counted in the total." id="stock">
    <x-table caption="Stock by model">
        <thead><tr><th>Item</th><th>Model</th><th class="ui-col-num">Total</th><th class="ui-col-num">Available</th><th class="ui-col-num">Assigned</th><th class="ui-col-num">Damaged</th><th class="ui-col-num">Disposed</th></tr></thead>
        <tbody>
            @forelse ($stockSummary as $row)
                <tr>
                    <td>{{ $row['category'] }}</td>
                    <td><span class="ui-cell-main">{{ $row['label'] ?: 'Unnamed' }}</span></td>
                    <td class="ui-col-num"><strong>{{ $row['in_use_total'] }}</strong></td>
                    <td class="ui-col-num">{{ $row['available'] }}</td>
                    <td class="ui-col-num">{{ $row['assigned'] }}</td>
                    <td class="ui-col-num">{{ $row['damaged'] }}</td>
                    <td class="ui-col-num">{{ $row['disposed'] }}</td>
                </tr>
            @empty
                <x-table.empty colspan="7" title="No assets yet." />
            @endforelse
        </tbody>
    </x-table>
</x-card>

@include('operations.partials.asset-action-dialogs', [
    'actionDialogs' => ['assign', 'return', 'transfer', 'send'],
    'redirectTo' => 'assets',
    'actionEmployees' => $employees,
    'actionDepartments' => $departments,
    'actionLocations' => $locations,
    'actionTechnicians' => $technicians,
])

{{-- Import (admin) --}}
@if ($role === 'admin')
    <x-dialog-form id="import-assets" title="Import assets from CSV" description="Import Asset, Asset code, Item, Serial number, Location, Purchase Date, Purchase Cost, Warranty expiry, Condition, and Status. Brand and Model are optional. Each row needs an asset code." :action="route('admin.assets.import')" submit="Import CSV" :files="true" size="sm">
        <x-form.field scope="import-assets" name="csv_file" label="CSV file" type="file" accept=".csv,text/csv" required />
    </x-dialog-form>
@endif

{{-- Edit, one dialog per row --}}
@foreach ($assets as $asset)
    @php($scope = 'edit-asset-'.$asset->id)
    <x-dialog-form :id="$scope" title="Edit asset" :description="$asset->asset_code.' · '.$asset->name" :action="route('operations.assets.update', $asset)" method="PUT" size="lg">
        <x-form.field :scope="$scope" name="asset_code" label="Asset code" :value="$asset->asset_code" required maxlength="255" />
        <x-form.field :scope="$scope" name="name" label="Asset name" :value="$asset->name" required maxlength="255" />
        <x-form.field :scope="$scope" name="category_id" label="Item" type="select" :options="$categoryOptions" :value="$asset->category_id" required />
        <x-form.field :scope="$scope" name="brand" label="Brand" :value="$asset->brand" maxlength="255" />
        <x-form.field :scope="$scope" name="model" label="Model" :value="$asset->model" maxlength="255" />
        <x-form.field :scope="$scope" name="serial_number" label="Serial number" :value="$asset->serial_number" maxlength="255" />
        <x-form.field :scope="$scope" name="purchase_date" label="Purchase date" type="date" :value="$asset->purchase_date?->format('Y-m-d')" />
        <x-form.field :scope="$scope" name="purchase_cost" label="Purchase cost" type="number" min="0" step="0.01" :value="$asset->purchase_cost" />
        <x-form.field :scope="$scope" name="warranty_expiry_date" label="Warranty expiry" type="date" :value="$asset->warranty_expiry_date?->format('Y-m-d')" />
        <x-form.field :scope="$scope" name="condition" label="Condition" type="select" :options="$conditionOptions" :value="$asset->condition" />
        <x-form.field :scope="$scope" name="location_id" label="Location" type="select" :options="$locationOptions" placeholder="No location" :value="$asset->location_id" />
        <x-form.field :scope="$scope" name="description" label="Description" :wide="true" type="textarea" rows="2" :value="$asset->description" />
        <x-form.field :scope="$scope" name="remarks" :wide="true" label="Reason for the change" maxlength="5000" hint="Required when you change the condition. Saved in the asset history." />
    </x-dialog-form>
@endforeach
