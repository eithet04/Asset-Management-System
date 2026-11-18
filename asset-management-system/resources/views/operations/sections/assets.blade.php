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
                        <td><span class="ui-cell-main">{{ $purchase->supplier }}</span><span class="ui-cell-sub">PO {{ $purchase->purchase_order_reference ?? '—' }}</span></td>
                        <td>{{ $purchase->received_at?->format('M j, Y') }}</td>
                        <td><x-badge tone="warning">{{ $purchase->registered_assets_count }} of {{ $purchase->quantity }}</x-badge></td>
                        <td class="ui-col-actions"><button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="register-asset" data-fill-purchase_record_id="{{ $purchase->id }}">Register next</button></td>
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
            <x-form.field name="q" label="Search" :value="$filters['q'] ?? ''" placeholder="Code, name, serial or category" type="search" id="filter-q" />
            <x-form.field name="category_id" label="Category" type="select" :options="$categoryOptions" placeholder="All categories" :value="$filters['category_id'] ?? ''" id="filter-category" />
            <x-form.field name="status" label="Status" type="select" :options="$statusOptions" placeholder="All statuses" :value="$filters['status'] ?? ''" id="filter-status" />
            <x-slot:more>
                <x-form.field name="department_id" label="Department" type="select" :options="$departmentOptions" placeholder="All departments" :value="$filters['department_id'] ?? ''" id="filter-department" />
                <x-form.field name="location_id" label="Location" type="select" :options="$locationOptions" placeholder="All locations" :value="$filters['location_id'] ?? ''" id="filter-location" />
                <x-form.field name="condition" label="Condition" type="select" :options="$conditionOptions" placeholder="All conditions" :value="$filters['condition'] ?? ''" id="filter-condition" />
            </x-slot:more>
        </x-filter-bar>
    </x-slot:toolbar>

    <thead>
        <tr><th>Asset</th><th>Category</th><th>Holder</th><th>Location</th><th>Status</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr>
    </thead>
    <tbody>
        @forelse ($assets as $asset)
            @php
                $department = $asset->currentEmployee?->department?->name ?? $asset->assignments->sortByDesc('assigned_at')->first()?->department?->name;
            @endphp
            <tr>
                <td><x-asset-cell :asset="$asset" :sub="$asset->asset_code.($asset->serial_number ? ' · SN '.$asset->serial_number : '')" /></td>
                <td><span class="ui-cell-main">{{ $asset->category?->name ?? '—' }}</span>@if ($asset->brand || $asset->model)<span class="ui-cell-sub">{{ collect([$asset->brand, $asset->model])->filter()->implode(' ') }}</span>@endif</td>
                <td><span class="ui-cell-main">{{ $formatName($asset->currentEmployee) ?? '—' }}</span>@if ($department)<span class="ui-cell-sub">{{ $department }}</span>@endif</td>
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
                            <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="asset-return" data-fill-asset_id="{{ $asset->id }}" data-fill-text-asset="{{ $label.' from '.($formatName($asset->currentEmployee) ?? '—') }}"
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
<x-dialog-form id="register-asset" title="Register a new asset" description="Leave the asset code blank and one is generated for you. Codes and serial numbers must be unique." :action="route('operations.assets.store')" submit="Register asset" size="lg">
    @php($selectedPurchase = old('_dialog') === 'register-asset' ? old('purchase_record_id') : $prefillPurchaseId)
    <x-form.field scope="register-asset" name="purchase_record_id" label="From a purchase (optional)" :wide="true" id="register-purchase"
        hint="Pick a purchased item to fill in its details; each unit gets its own code and serial number. Leave empty to register an asset on its own.">
        <select class="ui-control" id="register-purchase" name="purchase_record_id" data-purchase-picker>
            <option value="">Not from a purchase</option>
            @foreach ($purchasesToRegister as $purchase)
                <option value="{{ $purchase->id }}" @selected((string) $selectedPurchase === (string) $purchase->id)
                    data-name="{{ $purchase->itemLabel() }}" data-category="{{ $purchase->category_id }}" data-brand="{{ $purchase->brand }}"
                    data-model="{{ $purchase->model }}" data-date="{{ $purchase->received_at?->format('Y-m-d') }}" data-cost="{{ $purchase->purchase_cost }}"
                    data-warranty="{{ $purchase->warranty_expiry_date?->format('Y-m-d') }}">
                    {{ $purchase->itemLabel() }} · {{ $purchase->supplier }} ({{ $purchase->registered_assets_count }} of {{ $purchase->quantity }} registered)
                </option>
            @endforeach
        </select>
    </x-form.field>
    <x-form.field scope="register-asset" name="asset_code" label="Asset code" maxlength="255" :placeholder="'Auto: '.$nextAssetCode" :hint="'Leave blank to use '.$nextAssetCode.', or type your own code.'" />
    <x-form.field scope="register-asset" name="name" label="Asset name" required maxlength="255" />
    <x-form.field scope="register-asset" name="category_id" label="Category" type="select" :options="$categoryOptions" placeholder="Select category" required />
    <x-form.field scope="register-asset" name="brand" label="Brand" maxlength="255" placeholder="e.g. Dell" />
    <x-form.field scope="register-asset" name="model" label="Model" maxlength="255" placeholder="e.g. Latitude 5440" />
    <x-form.field scope="register-asset" name="serial_number" label="Serial number" maxlength="255" />
    <x-form.field scope="register-asset" name="purchase_date" label="Purchase date" type="date" :max="now()->toDateString()" />
    <x-form.field scope="register-asset" name="purchase_cost" label="Purchase cost" type="number" min="0" step="0.01" />
    <x-form.field scope="register-asset" name="warranty_expiry_date" label="Warranty expiry" type="date" />
    <x-form.field scope="register-asset" name="location_id" label="Location" type="select" :options="$locationOptions" placeholder="No location" />
    <x-form.field scope="register-asset" name="condition" label="Condition" type="select" :options="$conditionOptions" value="good" required />
    <x-form.field scope="register-asset" name="status" label="Status" type="select" :options="['available' => 'Available', 'damaged' => 'Damaged (arrived broken)']" value="available" required />
    <x-form.field scope="register-asset" name="description" :wide="true" label="Description" type="textarea" rows="2" maxlength="10000" />
    <x-form.field scope="register-asset" name="remarks" label="Remarks" maxlength="5000" />
</x-dialog-form>

<script>
    // Phase 10: choosing a purchased item fills in its details (the serial number stays for you to type).
    (() => {
        const picker = document.querySelector('[data-purchase-picker]');
        if (!picker) return;
        const form = picker.form;
        const fields = { name: 'name', category: 'category_id', brand: 'brand', model: 'model', date: 'purchase_date', cost: 'purchase_cost', warranty: 'warranty_expiry_date' };
        const fill = () => {
            const option = picker.selectedOptions[0];
            if (!option || !option.value) return;
            Object.entries(fields).forEach(([key, name]) => {
                const field = form.elements.namedItem(name);
                if (field) field.value = option.dataset[key] || '';
            });
            form.elements.namedItem('serial_number')?.focus();
        };
        picker.addEventListener('change', fill);
        if (picker.value && !document.querySelector('#register-asset .has-error')) fill();
    })();
</script>

{{-- Stock by model (Phase 10): how many of each laptop, phone... there are. --}}
<x-card title="Stock by model" description="How many of each model there are, by status. Disposed assets are not counted in the total." id="stock">
    <x-table caption="Stock by model">
        <thead><tr><th>Category</th><th>Brand / model</th><th class="ui-col-num">Total</th><th class="ui-col-num">Available</th><th class="ui-col-num">Assigned</th><th class="ui-col-num">Damaged</th><th class="ui-col-num">Disposed</th></tr></thead>
        <tbody>
            @forelse ($stockSummary as $row)
                <tr>
                    <td>{{ $row['category'] }}</td>
                    <td><span class="ui-cell-main">{{ collect([$row['brand'], $row['model']])->filter()->implode(' ') ?: 'No brand or model' }}</span></td>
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
    <x-dialog-form id="import-assets" title="Import assets from CSV" description="Import Asset, Asset code, Category, Serial number, Location, Purchase Date, Purchase Cost, Warranty expiry, Condition, and Status. Brand and Model are optional. Each row needs an asset code." :action="route('admin.assets.import')" submit="Import CSV" :files="true" size="sm">
        <x-form.field scope="import-assets" name="csv_file" label="CSV file" type="file" accept=".csv,text/csv" required />
    </x-dialog-form>
@endif

{{-- Edit, one dialog per row --}}
@foreach ($assets as $asset)
    @php($scope = 'edit-asset-'.$asset->id)
    <x-dialog-form :id="$scope" title="Edit asset" :description="$asset->asset_code.' · '.$asset->name" :action="route('operations.assets.update', $asset)" method="PUT" size="lg">
        <x-form.field :scope="$scope" name="asset_code" label="Asset code" :value="$asset->asset_code" required maxlength="255" />
        <x-form.field :scope="$scope" name="name" label="Asset name" :value="$asset->name" required maxlength="255" />
        <x-form.field :scope="$scope" name="category_id" label="Category" type="select" :options="$categoryOptions" :value="$asset->category_id" required />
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
