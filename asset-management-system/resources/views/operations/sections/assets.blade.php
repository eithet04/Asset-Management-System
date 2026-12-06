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

<x-table caption="Assets" :id="session('edited_asset_id') && ! $assets->contains('id', session('edited_asset_id')) ? 'asset-row-'.session('edited_asset_id') : null">
    <x-slot:toolbar>
        @php
            $moreActive = collect(['department_id', 'location_id', 'condition'])->filter(fn ($key) => filled($filters[$key] ?? null))->count();
        @endphp
        <x-filter-bar :action="route('operations.assets')" :more-active="$moreActive" :active="collect($filters ?? [])->filter(fn ($value) => filled($value))->isNotEmpty()" id="asset-filters">
            <x-form.field name="q" label="Search" :value="$filters['q'] ?? ''" placeholder="Code, name, serial or item" type="search" id="filter-q" />
            <x-form.field name="category_id" label="Item" type="select" :options="$categoryOptions" placeholder="All items" :value="$filters['category_id'] ?? ''" id="filter-category" />
            <x-form.field name="brand_id" label="Brand" type="select" :options="$brands->pluck('name', 'id')->all()" placeholder="All brands" :value="$filters['brand_id'] ?? ''" id="filter-brand" />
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
            <tr id="asset-row-{{ $asset->id }}">
                <td><x-asset-cell :asset="$asset" :sub="$asset->asset_code.($asset->serial_number ? ' · '.$asset->serial_number : '')" /></td>
                <td><span class="ui-cell-main">{{ $asset->category?->name ?? '—' }}</span>@if ($asset->brand || $asset->model)<span class="ui-cell-sub">{{ collect([$asset->brand, $asset->model])->filter()->implode(' ') }}</span>@endif</td>
                <td><span class="ui-cell-main">{{ $holderName }}</span>@if ($activeAssignment)<span class="ui-cell-sub">{{ ucfirst($activeAssignment->assignment_type ?? 'employee') }}</span>@elseif ($department)<span class="ui-cell-sub">{{ $department }}</span>@endif</td>
                <td>{{ $asset->location?->name ?? '—' }}</td>
                <td><x-badge :status="$asset->display_status" /><span class="ui-cell-sub">Condition: {{ ucfirst(str_replace('_', ' ', $asset->condition)) }}</span></td>
                <td class="ui-col-actions">
                    @php
                        // Phase 10: only the actions this asset's status allows.
                        $label = $asset->asset_code.' · '.$asset->name;
                        $openAssignment = $asset->assignments->whereNull('closed_at')->first();
                        $openRepair = $asset->maintenanceRecords->first();
                        $returnReason = $openAssignment?->pendingReturnRequest ? $openAssignment->pendingReturnRequest->reasonLabel().': '.$openAssignment->pendingReturnRequest->reason : null;
                    @endphp
                    <div class="ui-actions">
                        @if ($asset->status === 'available' && in_array($asset->condition, \App\Models\Asset::ASSIGNABLE_CONDITIONS, true) && ! $openRepair)
                            <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="asset-assign" data-fill-asset_id="{{ $asset->id }}" data-fill-text-asset="{{ $label }}">Assign</button>
                        @elseif ($canRecordReturns && $asset->status === 'assigned' && $openAssignment)
                            <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="asset-return" data-fill-asset_id="{{ $asset->id }}" data-fill-text-asset="{{ $label.' from '.($holderName ?? '—') }}"
                                @if ($returnReason) data-fill-text-reason="{{ $returnReason }}" data-fill-show-reason="1" @else data-fill-hide-reason="1" @endif>Return</button>
                        @endif
                        @if ($asset->status !== 'disposed' && in_array($asset->condition, \App\Models\Asset::ASSIGNABLE_CONDITIONS, true) && ! ($openRepair && in_array($openRepair->status, ['requested', 'in_progress'], true)))
                            <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="asset-transfer" data-fill-asset_id="{{ $asset->id }}" data-fill-text-asset="{{ $label }}">Transfer</button>
                        @endif
                        @if ($openRepair)
                            <a class="ui-btn ui-btn-ghost ui-btn-sm" href="{{ route('operations.maintenance') }}{{ $openRepair->status === 'reported' ? '#reported' : '' }}">{{ $openRepair->status === 'reported' ? 'Problem reported' : 'With IT' }}</a>
                        @elseif (in_array($asset->status, ['available', 'assigned'], true))
                            <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="asset-send" data-fill-asset_id="{{ $asset->id }}" data-fill-text-asset="{{ $label }}">Send to IT</button>
                        @endif
                        <a class="ui-btn ui-btn-ghost ui-btn-sm" href="{{ route('operations.history', ['asset_id' => $asset->id]) }}">History</a>
                        <a class="ui-btn ui-btn-secondary ui-btn-sm" href="{{ route('assets.lifecycle', $asset) }}">Lifecycle Timeline</a>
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
<x-dialog-form id="register-asset" title="Register assets" description="Create one asset record per unit. Required fields are marked in the form." :action="route('operations.assets.store')" submit="Register selected quantity" size="lg" data-next-asset-code="{{ $nextAssetCode }}" data-next-serial-number="{{ $nextSerialNumber }}" data-confirm="Register the selected quantity of assets? Each item will be created as its own asset record.">
    <div class="registration-section-title ui-field-full"><strong>Source</strong><span>Link a purchase item when this asset came from purchasing.</span></div>
    @php($selectedPurchase = old('_dialog') === 'register-asset' ? old('purchase_record_id') : $prefillPurchaseId)
    <x-form.field scope="register-asset" name="purchase_record_id" label="From a purchase (optional)" :wide="true" id="register-purchase"
        hint="Choose a saved purchase item, or select “Not from a purchase” to register independently.">
        <select class="ui-control" id="register-purchase" name="purchase_record_id" data-purchase-picker>
            <option value="">Not from a purchase</option>
            @foreach ($purchasesToRegister as $purchase)
                <option value="{{ $purchase->id }}" @selected((string) $selectedPurchase === (string) $purchase->id)
                    data-name="{{ $purchase->itemLabel() }}" data-category="{{ $purchase->category_id }}" data-brand="{{ $purchase->brand }}"
                    data-model="{{ $purchase->model }}" data-date="{{ $purchase->purchaseMaster->received_at?->format('Y-m-d') }}" data-cost="{{ $purchase->purchase_cost }}"
                    data-supplier="{{ $purchase->purchaseMaster->supplier }}"
                    data-category-name="{{ $purchase->category?->name }}" data-reference="{{ $purchase->purchaseMaster->purchase_order_reference }}"
                    data-quantity="{{ $purchase->quantity }}" data-registered="{{ $purchase->registered_assets_count }}" data-remaining="{{ $purchase->remainingToRegister() }}">
                    {{ $purchase->itemLabel() }} · {{ $purchase->purchaseMaster->supplier }} ({{ $purchase->registered_assets_count }} of {{ $purchase->quantity }} registered)
                </option>
            @endforeach
        </select>
    </x-form.field>
    <div class="ui-field ui-field-full purchase-registration-summary" data-purchase-registration-summary hidden role="status">
        <div class="purchase-registration-heading"><div><strong>Purchase information</strong><span>Details from the saved purchase</span></div><span class="purchase-readonly-badge">Read only</span></div>
        <div class="purchase-registration-facts">
            <div><span>Item name</span><strong data-purchase-name></strong></div><div><span>Item type</span><strong data-purchase-category></strong></div>
            <div><span>Brand</span><strong data-purchase-brand></strong></div><div><span>Model</span><strong data-purchase-model></strong></div>
            <div><span>Purchase date</span><strong data-purchase-date></strong></div><div><span>Unit price</span><strong data-purchase-cost></strong></div>
            <div><span>Voucher / PO</span><strong data-purchase-reference></strong></div><div><span>Supplier</span><strong data-purchase-supplier></strong></div>
        </div>
        <div class="purchase-registration-counts" aria-label="Purchase registration progress">
            <span><strong data-purchased-quantity>0</strong> purchased</span>
            <span><strong data-registered-quantity>0</strong> registered</span>
            <span><strong data-remaining-quantity>0</strong> remaining</span>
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
    <div class="registration-section-title ui-field-full"><strong>Asset details</strong><span>Asset codes and serial numbers can be generated automatically. Purchased details are filled from the selected purchase.</span></div>
    <div data-asset-code-field>
        <x-form.field scope="register-asset" name="asset_code" label="Asset code" maxlength="255" :placeholder="'Auto: '.$nextAssetCode" :hint="'Leave blank to use '.$nextAssetCode.', or type your own code.'" />
    </div>
    <div data-standalone-purchase-field><x-form.field scope="register-asset" name="name" label="Asset name" required maxlength="255" /></div>
    <div data-standalone-purchase-field><x-form.field scope="register-asset" name="category_id" label="Item" type="select" :options="$categoryOptions" placeholder="Select item" required /></div>
    <div data-standalone-purchase-field><x-form.brand-picker name="brand_id" :value="old('brand_id')" :brands="$brands" /></div>
    <div data-standalone-purchase-field><x-form.field scope="register-asset" name="model" label="Model" maxlength="255" placeholder="e.g. Latitude 5440" /></div>
    <div data-single-serial-field>
        <x-form.field scope="register-asset" name="serial_number" label="Serial number" maxlength="255" :placeholder="'Auto: '.$nextSerialNumber" hint="Leave blank to generate a unique serial number, or enter a manufacturer serial number. Preview may change before saving." />
    </div>
    <div @class(['ui-field', 'ui-field-full', 'has-error' => old('_dialog') === 'register-asset' && $errors->hasAny(['registration_serial_numbers', 'serial_number'])]) data-batch-serial-field hidden>
        <label class="ui-label" for="register-serial-numbers">Serial numbers</label>
        <textarea class="ui-control" id="register-serial-numbers" name="registration_serial_numbers" rows="4" maxlength="256000" disabled aria-describedby="register-serial-numbers-hint">{{ old('_dialog') === 'register-asset' ? old('registration_serial_numbers') : '' }}</textarea>
        <p class="ui-hint" id="register-serial-numbers-hint">Enter one serial number per line, in the same order as the items. Leave empty to generate a unique serial number for every item. Preview numbers may change before saving.</p>
        @if (old('_dialog') === 'register-asset' && $errors->hasAny(['registration_serial_numbers', 'serial_number']))
            <p class="ui-error">{{ $errors->first('registration_serial_numbers') ?: $errors->first('serial_number') }}</p>
        @endif
    </div>
    <div class="ui-field ui-field-full" data-batch-unit-details hidden><label class="ui-label">Individual unit details</label><p class="ui-hint">Set a location and condition for each registered unit. Serial numbers follow the same order.</p><div class="registration-unit-list" data-unit-list></div></div>
    <template id="registration-unit-template"><div class="registration-unit-card"><strong data-unit-heading></strong><div class="ui-form-grid"><div class="ui-field"><label class="ui-label">Location</label><select class="ui-control" data-unit-location><option value="">No location</option>@foreach ($locationOptions as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select></div><div class="ui-field"><label class="ui-label">Condition</label><select class="ui-control" data-unit-condition>@foreach ($conditionOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div></div></div></template>
    <div class="registration-section-title ui-field-full" data-standalone-purchase-field><strong>Purchase details</strong><span>Complete these fields for an asset registered without a purchase record.</span></div>
    <div data-standalone-purchase-field><x-form.field scope="register-asset" name="purchase_date" label="Purchase date" type="date" :max="now()->toDateString()" /></div>
    <div data-standalone-purchase-field><x-form.field scope="register-asset" name="purchase_cost" label="Purchase cost" type="number" min="0" step="0.01" /></div>
    <div class="registration-section-title ui-field-full"><strong>Condition and storage</strong><span>Set where the asset is stored and its condition at registration.</span></div>
    <div class="registration-storage-fields ui-field-full">
        <x-form.field scope="register-asset" name="location_id" label="Storage location" type="select" :options="$locationOptions" placeholder="No location" hint="Optional. Choose where this asset is stored." />
        <x-form.field scope="register-asset" name="condition" label="Condition" type="select" :options="$conditionOptions" value="good" required />
    </div>
    <div class="registration-status-note ui-field-full"><strong>Starting status: Available</strong><span>Stored assets remain unassigned. Use Assign to allocate an asset to an employee or location.</span><input type="hidden" name="status" value="available"></div>
    <div class="registration-section-title ui-field-full"><strong>Notes</strong><span>Add any details that will help identify or manage this asset later.</span></div>
    <x-form.field scope="register-asset" name="description" :wide="true" label="Description" type="textarea" rows="2" maxlength="10000" />
    <x-form.field scope="register-asset" name="remarks" label="Remarks" maxlength="5000" />
</x-dialog-form>

<style>
    #register-asset [hidden] { display: none !important; }
    #register-asset { width: min(100% - 32px, 820px); max-height: min(92dvh, 900px); overflow: hidden; }
    #register-asset .ui-dialog-panel { max-height: min(92dvh, 900px); }
    #register-asset .ui-dialog-head { align-items: center; padding-bottom: 18px; }
    #register-asset .ui-dialog-body { min-height: 0; overflow-y: auto; overscroll-behavior: contain; scrollbar-width: thin; scrollbar-color: var(--color-border-strong) transparent; }
    #register-asset .ui-dialog-body::-webkit-scrollbar { width: 9px; }
    #register-asset .ui-dialog-body::-webkit-scrollbar-track { background: transparent; }
    #register-asset .ui-dialog-body::-webkit-scrollbar-thumb { border: 2px solid var(--color-surface); border-radius: 9px; background: var(--color-border-strong); }
    #register-asset .ui-dialog-body::-webkit-scrollbar-thumb:hover { background: var(--color-muted); }
    #register-asset .ui-form-grid { gap: 18px 16px; }
    #register-asset .purchase-registration-summary { display: block; padding: 18px 20px; border: 1px solid var(--color-border); border-radius: var(--radius-lg); background: var(--color-surface-muted); }
    #register-asset .purchase-registration-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding-bottom: 14px; border-bottom: 1px solid var(--color-border); }
    #register-asset .purchase-registration-heading > div { display: grid; gap: 2px; }
    #register-asset .purchase-registration-heading strong { color: var(--color-ink); font-size: var(--text-base); }
    #register-asset .purchase-registration-heading span:not(.purchase-readonly-badge) { color: var(--color-muted); font-size: var(--text-xs); }
    #register-asset .purchase-readonly-badge { flex: none; padding: 4px 9px; border-radius: var(--radius-full); background: var(--color-neutral-soft); color: var(--color-muted); font-size: var(--text-xs); font-weight: 600; }
    #register-asset .purchase-registration-facts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px 20px; margin: 16px 0; }
    #register-asset .purchase-registration-facts > div { display: grid; min-width: 0; gap: 3px; }
    #register-asset .purchase-registration-facts span { color: var(--color-muted); font-size: var(--text-xs); }
    #register-asset .purchase-registration-facts strong { overflow-wrap: anywhere; color: var(--color-ink); font-size: var(--text-sm); font-weight: 600; }
    #register-asset .purchase-registration-counts { display: flex; flex-wrap: wrap; gap: 8px; padding-top: 14px; border-top: 1px solid var(--color-border); color: var(--color-muted); font-size: var(--text-xs); }
    #register-asset .purchase-registration-counts > span { padding: 6px 10px; border-radius: var(--radius-sm); background: var(--color-surface); }
    #register-asset .purchase-registration-counts strong { color: var(--color-ink); font-size: var(--text-sm); font-variant-numeric: tabular-nums; }
    #register-asset .registration-storage-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: start; }
    #register-asset .registration-storage-fields .ui-field { align-self: start; align-content: start; grid-template-rows: auto 42px auto; }
    #register-asset .registration-storage-fields .ui-control { min-height: 42px; height: 42px; }
    #register-asset .registration-status-note { display: grid; gap: 3px; padding: 12px 14px; border: 1px solid var(--color-border); border-radius: var(--radius-md); background: var(--color-surface-muted); }
    #register-asset .registration-status-note strong { color: var(--color-ink); font-size: var(--text-sm); }
    #register-asset .registration-status-note span { color: var(--color-muted); font-size: var(--text-sm); line-height: 1.45; }
    #register-asset .registration-section-title { display: grid; gap: 3px; margin-top: 8px; padding: 18px 0 2px; border-top: 1px solid var(--color-border); }
    #register-asset .registration-section-title strong { color: var(--color-ink); font-size: var(--text-md); font-weight: 700; }
    #register-asset .registration-section-title span { color: var(--color-muted); font-size: var(--text-sm); }
    #register-asset .purchase-code-preview { display: grid; gap: 6px; padding-top: 4px; }
    #register-asset .purchase-code-preview ul { display: flex; flex-wrap: wrap; gap: 6px; margin: 0; padding: 0; list-style: none; }
    #register-asset .purchase-code-preview li { padding: 4px 8px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); color: var(--color-ink); background: var(--color-surface); font-family: var(--font-mono); font-size: var(--text-xs); }
    #register-asset .registration-unit-list { display: grid; gap: 10px; margin-top: 10px; }
    #register-asset .registration-unit-card { padding: 12px; border: 1px solid var(--color-border); border-radius: var(--radius-md); background: var(--color-surface-muted); }
    #register-asset .registration-unit-card > strong { display: block; margin-bottom: 10px; }
    @media (max-width: 600px) {
        #register-asset { width: min(100% - 16px, 820px); max-height: calc(100dvh - 16px); }
        #register-asset .ui-dialog-panel { max-height: calc(100dvh - 16px); }
        #register-asset .purchase-registration-summary { padding: 16px; }
        #register-asset .registration-storage-fields { grid-template-columns: minmax(0, 1fr); }
        #register-asset .purchase-registration-facts { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    }
</style>

<script>
    // The chosen purchase controls the allowed quantity and per-unit serial fields.
    (() => {
        const picker = document.querySelector('[data-purchase-picker]');
        if (!picker) return;
        const form = picker.form;
        const purchaseFacts = { name: 'name', category: 'categoryName', brand: 'brand', model: 'model', date: 'date', cost: 'cost', reference: 'reference', supplier: 'supplier' };
        const purchaseFields = ['name', 'category_id', 'brand_id', 'model', 'purchase_date', 'purchase_cost'];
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
                    let value = option.dataset[key] || '—';
                    if (label === 'cost' && value !== '—') value = Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    if (label === 'date' && value !== '—') value = new Date(`${value}T00:00:00`).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
                    summary.querySelector(`[data-purchase-${label}]`).textContent = value;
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
            const serialMatch = (form.dataset.nextSerialNumber || '').match(/^(.*?)(\d+)$/);
            if (serialMatch) {
                const count = Math.min(Number(quantityField.value || 1), 5);
                batchSerialField.placeholder = Array.from({ length: count }, (_, index) =>
                    `Auto: ${serialMatch[1]}${String(Number(serialMatch[2]) + index).padStart(serialMatch[2].length, '0')}`
                ).join('\n') + (Number(quantityField.value) > 5 ? '\nand more' : '');
            }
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

@include('operations.partials.asset-action-dialogs', [
    'actionDialogs' => $canRecordReturns ? ['assign', 'return', 'transfer', 'send'] : ['assign', 'transfer', 'send'],
    'redirectTo' => 'assets',
    'actionEmployees' => $employees,
    'actionDepartments' => $departments,
    'actionLocations' => $locations,
    'actionTechnicians' => $technicians,
])

{{-- Import (admin) --}}
@if ($role === 'admin')
    <x-dialog-form id="import-assets" title="Import assets from CSV" description="Import Asset, Asset code, Item, Serial number, Location, Purchase Date, Purchase Cost, Condition, and Status. Brand and Model are optional. Each row needs an asset code." :action="route('admin.assets.import')" submit="Import CSV" :files="true" size="sm">
        <x-form.field scope="import-assets" name="csv_file" label="CSV file" type="file" accept=".csv,text/csv" required />
    </x-dialog-form>
@endif

{{-- Edit, one dialog per row --}}
@foreach ($assets as $asset)
    @php($scope = 'edit-asset-'.$asset->id)
    <x-dialog-form :id="$scope" title="Edit asset" :description="$asset->asset_code.' · '.$asset->name" :action="route('operations.assets.update', ['asset' => $asset, 'list' => [...$filters, 'page' => $assets->currentPage()]])" method="PUT" size="lg">
        <x-form.field :scope="$scope" name="asset_code" label="Asset code" :value="$asset->asset_code" required maxlength="255" />
        <x-form.field :scope="$scope" name="name" label="Asset name" :value="$asset->name" required maxlength="255" />
        <x-form.field :scope="$scope" name="category_id" label="Item" type="select" :options="$categoryOptions" :value="$asset->category_id" required />
        <x-form.brand-picker name="brand_id" :value="$asset->brand_id" :brands="$brands" />
        <x-form.field :scope="$scope" name="model" label="Model" :value="$asset->model" maxlength="255" />
        <x-form.field :scope="$scope" name="serial_number" label="Serial number" :value="$asset->serial_number" maxlength="255" />
        <x-form.field :scope="$scope" name="purchase_date" label="Purchase date" type="date" :value="$asset->purchase_date?->format('Y-m-d')" />
        <x-form.field :scope="$scope" name="purchase_cost" label="Purchase cost" type="number" min="0" step="0.01" :value="$asset->purchase_cost" />
        <x-form.field :scope="$scope" name="condition" label="Condition" type="select" :options="$conditionOptions" :value="$asset->condition" />
        <div class="ui-field"><span class="ui-label">Current location</span><strong>{{ $asset->location?->name ?? 'No location' }}</strong><p class="ui-help">Use assignment and return to change the location.</p></div>
        <x-form.field :scope="$scope" name="description" label="Description" :wide="true" type="textarea" rows="2" :value="$asset->description" />
        <x-form.field :scope="$scope" name="remarks" :wide="true" label="Reason for the change" maxlength="5000" hint="Required when you change the condition. Saved in the asset history." />
    </x-dialog-form>
@endforeach
