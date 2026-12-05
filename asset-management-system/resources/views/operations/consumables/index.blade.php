<x-layouts.app title="Consumable inventory">
    <div class="ui-page consumables-page">
        <x-page-header title="Consumable inventory" description="Receive purchased supplies, track stock, and record what is given out.">
            <x-slot:actions>
                <a class="ui-btn ui-btn-secondary" href="{{ route('operations.consumables.reports') }}">Inventory reports</a>
                @if($canManage)
                    <a class="ui-btn ui-btn-secondary" href="{{ route('operations.consumables.import.index') }}">Import CSV</a>
                    <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="consumable-create"><x-icon name="plus" /> Add item</button>
                @endif
            </x-slot:actions>
        </x-page-header>
        <x-flash-messages />
        <form method="GET" action="{{ route('operations.consumables.index') }}" class="ui-card consumables-filters" aria-label="Filter consumable items">
            <label class="ui-field"><span class="ui-label">Search items</span><input class="ui-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Item or brand"></label>
            <label class="ui-field"><span class="ui-label">Item type</span><select class="ui-control" name="category_id"><option value="">All item types</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
            <label class="ui-field"><span class="ui-label">Stock status</span><select class="ui-control" name="stock_status"><option value="">All stock</option><option value="healthy" @selected(($filters['stock_status'] ?? '') === 'healthy')>In stock</option><option value="low" @selected(($filters['stock_status'] ?? '') === 'low')>Low stock</option><option value="out" @selected(($filters['stock_status'] ?? '') === 'out')>Out of stock</option></select></label>
            <label class="ui-field"><span class="ui-label">Item status</span><select class="ui-control" name="active"><option value="">All</option><option value="1" @selected(($filters['active'] ?? '') === '1')>Active</option><option value="0" @selected(($filters['active'] ?? '') === '0')>Inactive</option></select></label>
            <button class="ui-btn ui-btn-primary" type="submit">Apply filters</button>
            @if(count(array_filter($filters)))<a class="ui-btn ui-btn-secondary" href="{{ route('operations.consumables.index') }}">Clear filters</a>@endif
        </form>
        <div class="purchase-intro consumables-guide" role="note">
            <div class="purchase-intro-icon"><x-icon name="assets" /></div>
            <div><strong>One item, one stock count</strong><p>Record a purchase, then use Stock in to receive it. Give out issues supplies; More lets you adjust a count or see its history.</p></div>
        </div>
        <div class="consumables-list-heading">
            <div><span class="consumables-eyebrow">Inventory</span><h2>Consumable items</h2><p>{{ number_format($items->total()) }} {{ \Illuminate\Support\Str::plural('item', $items->total()) }} match your filters</p></div>
            <div class="consumables-list-links"><a href="{{ route('operations.consumables.index', ['stock_status' => 'low']) }}" @class(['is-active' => ($filters['stock_status'] ?? '') === 'low'])>Low stock</a><a href="{{ route('operations.consumables.index', ['stock_status' => 'out']) }}" @class(['is-active' => ($filters['stock_status'] ?? '') === 'out'])>Out of stock</a></div>
        </div>
        <x-table caption="Consumable items" class="consumables-table">
            <thead><tr><th>Item</th><th>Storage</th><th>Stock</th><th class="ui-col-num">Unit cost</th><th>Status</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>@forelse($items as $item)<tr class="consumables-row-{{ $item->stockStatus() }}">
                <td><a class="ui-cell-main ui-link" href="{{ route('operations.consumables.show', $item) }}">{{ $item->name }}</a><span class="ui-cell-sub">{{ collect([$item->category?->name, $item->brand?->name])->filter()->implode(' · ') ?: 'No item type or brand' }}</span><span class="ui-cell-sub">#{{ $item->id }} · {{ $item->unit_of_measure }}</span></td>
                <td>@if($item->storageLocation)<span class="consumables-storage">{{ $item->storageLocation->name }}</span>@else<span class="ui-muted">No storage location</span>@endif</td>
                <td><span class="consumables-stock-count">{{ number_format($item->current_stock) }} <small>{{ $item->unit_of_measure }}</small></span><span class="ui-cell-sub">Minimum {{ number_format($item->minimum_stock) }}</span><span class="consumables-status consumables-status-{{ $item->stockStatus() }}">{{ ['healthy' => 'In stock', 'low' => 'Low stock', 'out' => 'Out of stock'][$item->stockStatus()] }}</span>@if($item->stockStatus() !== 'healthy')<span class="ui-cell-sub">Need {{ number_format(max(1, $item->minimum_stock - $item->current_stock + 1)) }} more to exceed minimum</span>@endif</td>
                <td class="ui-col-num">{{ $item->unit_cost === null ? '—' : $currency.' '.number_format((float)$item->unit_cost, 2) }}</td>
                <td><x-badge :status="$item->is_active ? 'active' : 'inactive'" /></td>
                <td class="ui-col-actions"><div class="consumables-actions">
                    @if($canManage)
                        @if($item->is_active)
                            <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="consumable-in-{{ $item->id }}">Stock in</button>
                            <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="consumable-out-{{ $item->id }}" @disabled($item->current_stock === 0) title="{{ $item->current_stock === 0 ? 'Record stock in before giving out items' : 'Give items to an employee or location' }}">Give out</button>
                        @endif
                        <details class="consumables-more"><summary class="ui-btn ui-btn-secondary ui-btn-sm" aria-label="More actions for {{ $item->name }}">More</summary><div>
                            <a href="{{ route('operations.consumables.show', $item) }}">View details & history</a>
                            <button type="button" data-dialog-open="consumable-edit-{{ $item->id }}">Edit item</button>
                            @if($item->is_active)<button type="button" data-dialog-open="consumable-adjustment-{{ $item->id }}">Adjust stock</button>@endif
                        </div></details>
                    @else
                        <a class="ui-btn ui-btn-secondary ui-btn-sm" href="{{ route('operations.consumables.show', $item) }}">View details</a>
                    @endif
                </div></td>
            </tr>@empty<tr><td colspan="6" class="consumables-empty"><strong>No consumable items found</strong><span>{{ count(array_filter($filters)) ? 'Try clearing the filters to see all items.' : 'Start by adding an item, then record its first delivery with Stock in.' }}</span>@if($canManage && !count(array_filter($filters)))<button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="consumable-create">Add your first item</button>@endif</td></tr>@endforelse</tbody>
            <x-slot:footer>{{ $items->links() }}</x-slot:footer>
        </x-table>
        <section class="consumables-summary" aria-label="Inventory overview">
            <h2>Inventory overview</h2>
            <div class="ui-stat-grid">
                <x-stat-card label="Consumable items" :value="number_format($totalItems)" />
                <x-stat-card label="Units in stock" :value="number_format($totalStock)" tone="info" />
                <x-stat-card label="Low stock" :value="number_format($lowStock)" tone="warning" />
                <x-stat-card label="Out of stock" :value="number_format($outOfStock)" tone="danger" />
            </div>
            <div class="consumables-shortcuts"><span>Need to restock?</span><a href="{{ route('operations.consumables.reports', ['report' => 'low']) }}">Open reorder list</a></div>
            <div class="consumables-overview">
                <section class="ui-card consumables-value"><span class="ui-hint">Known stock value</span><strong>{{ $currency }} {{ number_format($knownValue, 2) }}</strong><small>{{ $unknownValueCount ? $unknownValueCount.' stocked items have no recorded unit cost and are excluded.' : 'Based on recorded unit costs.' }}</small></section>
                <section class="ui-card consumables-graph"><h3>Stock by item type</h3>@forelse($byCategory as $name => $quantity)<div class="consumables-bar"><span>{{ $name }}</span><div><i style="width: {{ $totalStock ? round($quantity / $totalStock * 100) : 0 }}%"></i></div><b>{{ number_format($quantity) }}</b></div>@empty<p>No stock recorded yet.</p>@endforelse</section>
                <section class="ui-card consumables-graph"><h3>Stock status distribution</h3>@foreach(['healthy' => ['In stock', $totalItems - $lowStock], 'low' => ['Low stock', $lowStock - $outOfStock], 'out' => ['Out of stock', $outOfStock]] as $status => $group)<div class="consumables-bar"><span>{{ $group[0] }}</span><div><i class="consumables-bar-{{ $status }}" style="width: {{ $totalItems ? round($group[1] / $totalItems * 100) : 0 }}%"></i></div><b>{{ $group[1] }}</b></div>@endforeach</section>
                <section class="ui-card consumables-graph consumables-movement"><h3>Monthly stock movement</h3>@php($maxMovement = max(1, $monthly->max(fn($month) => max($month['in'], $month['out']))))@foreach($monthly as $month)<div class="consumables-month"><span>{{ $month['label'] }}</span><div class="consumables-month-bars"><i style="width: {{ round($month['in'] / $maxMovement * 100) }}%"></i><i style="width: {{ round($month['out'] / $maxMovement * 100) }}%"></i></div><b>+{{ number_format($month['in']) }} / −{{ number_format($month['out']) }}</b></div>@endforeach<small>Green: received · Orange: given out · Recent deliveries: {{ $recentIn }} · Recent handouts: {{ $recentOut }}</small></section>
            </div>
        </section>
        <section class="ui-card consumables-recent" aria-labelledby="recent-stock-title">
            <header class="consumables-recent-head">
                <div><span class="consumables-eyebrow">Stock activity</span><h2 id="recent-stock-title">Recent transactions</h2><p>Latest deliveries, handouts, and adjustments across your inventory.</p></div>
                <a class="ui-btn ui-btn-secondary ui-btn-sm" href="{{ route('operations.consumables.reports') }}">View all reports <span aria-hidden="true">↗</span></a>
            </header>
            <div class="consumables-activity-list">
                @forelse($recent as $tx)
                    @php($activityTone = $tx->type === 'in' ? 'in' : ($tx->type === 'out' ? 'out' : 'adjustment'))
                    <article class="consumables-activity-row">
                        <span class="consumables-activity-icon consumables-activity-icon-{{ $activityTone }}" aria-hidden="true">{{ $tx->type === 'in' ? '+' : ($tx->type === 'out' ? '−' : '±') }}</span>
                        <div class="consumables-activity-main">
                            @if($tx->item)<a href="{{ route('operations.consumables.show', $tx->item) }}">{{ $tx->item->name }}</a>@else<strong>Former item</strong>@endif
                            <span>{{ ['in' => 'Stock received', 'out' => 'Given out', 'adjustment' => 'Stock adjusted'][$tx->type] ?? str($tx->type)->headline() }}
                                @if($tx->supplier) · {{ $tx->supplier }}
                                @elseif($tx->recipientEmployee) · {{ trim($tx->recipientEmployee->first_name.' '.$tx->recipientEmployee->last_name) }}
                                @elseif($tx->recipientLocation) · {{ $tx->recipientLocation->name }}
                                @elseif($tx->reason) · {{ str($tx->reason)->headline() }}
                                @endif
                            </span>
                        </div>
                        <div class="consumables-activity-date"><time datetime="{{ $tx->occurred_at->toIso8601String() }}">{{ $tx->occurred_at->format('M j, Y · g:i A') }}</time><span>by {{ $tx->recordedBy?->name ?? 'Former user' }}</span></div>
                        <div class="consumables-activity-amount"><strong class="consumables-activity-change consumables-activity-change-{{ $activityTone }}">{{ $tx->quantity_change > 0 ? '+' : '' }}{{ number_format($tx->quantity_change) }}</strong><span>{{ number_format($tx->previous_stock) }} → {{ number_format($tx->new_stock) }} in stock</span></div>
                    </article>
                @empty
                    <div class="consumables-activity-empty"><span aria-hidden="true">↗</span><strong>No stock activity yet</strong><p>Record a delivery with Stock in to see the first transaction here.</p></div>
                @endforelse
            </div>
        </section>
    </div>
    @if($canManage)
        <x-dialog-form id="consumable-create" title="Add consumable item" description="Choose an existing Item, then receive its recorded purchases into stock." :action="route('operations.consumables.store')" submit="Create item" size="lg">
            <input type="hidden" name="purchase" value="{{ request('purchase') }}">
            <x-form.field scope="consumable-create" name="item_id" label="Item" type="select" :options="$categories->pluck('name', 'id')->all()" placeholder="Select an existing Item" :value="request('item_id')" required />
            <div class="ui-field ui-field-full"><a class="ui-link" href="{{ route('operations.categories') }}">Manage the main Item list</a></div>
            <x-form.field scope="consumable-create" name="brand_id" label="Brand" :value="request('brand_id')" type="select" :options="$brands->pluck('name', 'id')->all()" placeholder="No brand" />
            <x-form.field scope="consumable-create" name="unit_of_measure" label="Unit of measurement" placeholder="piece, box, cartridge..." required />
            <x-form.field scope="consumable-create" name="minimum_stock" label="Minimum stock" type="number" min="0" :value="0" required />
            <x-form.field scope="consumable-create" name="unit_cost" label="Initial unit cost" type="number" min="0" step="0.01" hint="Optional. Stock in also records its own actual unit cost." />
            <x-form.field scope="consumable-create" name="storage_location_id" label="Storage location" type="select" :options="$locations->pluck('name', 'id')->all()" placeholder="Select location" />
            <x-form.field scope="consumable-create" name="description" label="Description" type="textarea" :wide="true" />
        </x-dialog-form>
        @foreach($items as $item)
            <x-dialog-form :id="'consumable-edit-'.$item->id" :title="'Edit · '.$item->name" description="Update the item details here. Use a stock transaction to change quantity." :action="route('operations.consumables.update', $item)" method="PUT" size="lg">
                <x-form.field :scope="'consumable-edit-'.$item->id" name="item_id" label="Item" type="select" :options="$categories->pluck('name', 'id')->all()" :value="$item->item_id" required />
                <x-form.field :scope="'consumable-edit-'.$item->id" name="brand_id" label="Brand" type="select" :options="$brands->pluck('name', 'id')->all()" :value="$item->brand_id" placeholder="No brand" />
                <x-form.field :scope="'consumable-edit-'.$item->id" name="unit_of_measure" label="Unit of measurement" :value="$item->unit_of_measure" required />
                <x-form.field :scope="'consumable-edit-'.$item->id" name="minimum_stock" label="Minimum stock" type="number" min="0" :value="$item->minimum_stock" required />
                <x-form.field :scope="'consumable-edit-'.$item->id" name="unit_cost" label="Known unit cost" type="number" min="0" step="0.01" :value="$item->unit_cost" />
                <x-form.field :scope="'consumable-edit-'.$item->id" name="storage_location_id" label="Storage location" type="select" :options="$locations->pluck('name', 'id')->all()" :value="$item->storage_location_id" placeholder="No location" />
                <x-form.field :scope="'consumable-edit-'.$item->id" name="description" label="Description" type="textarea" :value="$item->description" :wide="true" />
                <div class="ui-field ui-field-full"><span class="ui-hint">Stock quantity is changed only through Stock in, Give out, or Adjust.</span></div>
            </x-dialog-form>
            @if($item->is_active)
                <x-dialog-form :id="'consumable-in-'.$item->id" :title="'Stock in · '.$item->name" :description="'Record a delivery. Current stock: '.number_format($item->current_stock).' '.$item->unit_of_measure.'.'" :action="route('operations.consumables.transact', $item)" submit="Record stock in" size="lg">
                    <input type="hidden" name="type" value="in">
                    <x-form.field :scope="'consumable-in-'.$item->id" name="quantity" label="Quantity received" type="number" min="1" data-stock-quantity required />
                    <x-form.field :scope="'consumable-in-'.$item->id" name="purchase_record_id" label="Purchase item to receive" type="select" :value="request('purchase')" required placeholder="Select a recorded consumable purchase"
                        :options="$purchaseLines->filter(fn ($line) => $line->category_id === $item->item_id && $line->brand_id === $item->brand_id)->mapWithKeys(fn ($line) => [$line->id => 'Purchase #'.$line->purchase_master_id.' - '.$line->itemLabel().' - '.($line->purchaseMaster->purchase_order_reference ?: 'No voucher reference').' - '.$line->purchaseMaster->supplier.' - '.$line->remainingToRegister().' units remaining @ '.number_format((float) $line->purchase_cost, 2)])->all()" />
                    <div class="ui-field ui-field-full"><a class="ui-link" href="{{ route('operations.purchases') }}">Record a purchase</a><span class="ui-hint">Unit cost, supplier, and reference come from the selected purchase.</span></div>
                    <x-form.field :scope="'consumable-in-'.$item->id" name="storage_location_id" label="Storage location" type="select" :options="$locations->pluck('name', 'id')->all()" :value="$item->storage_location_id" placeholder="No location" />
                    <x-form.field :scope="'consumable-in-'.$item->id" name="occurred_at" label="Received date and time" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
                    <x-form.field :scope="'consumable-in-'.$item->id" name="notes" label="Notes" type="textarea" :wide="true" />
                    <div class="ui-field ui-field-full consumables-preview" data-stock-preview data-current-stock="{{ $item->current_stock }}" aria-live="polite">Enter a quantity to preview the new balance.</div>
                </x-dialog-form>
                <x-dialog-form :id="'consumable-out-'.$item->id" :title="'Give out · '.$item->name" description="Give available supplies to an employee or location. This reduces stock and is saved in history." :action="route('operations.consumables.transact', $item)" submit="Give out stock" size="lg">
                    <input type="hidden" name="type" value="out">
                    <div class="ui-field ui-field-full"><span class="ui-hint">{{ number_format($item->current_stock) }} {{ $item->unit_of_measure }} currently available.</span></div>
                    <x-form.field :scope="'consumable-out-'.$item->id" name="quantity" label="Quantity to give" type="number" min="1" :max="$item->current_stock" data-stock-quantity required />
                    <x-form.field :scope="'consumable-out-'.$item->id" name="recipient_type" label="Give to" type="select" :options="['employee' => 'Employee', 'location' => 'Location']" data-consumable-recipient required />
                    <x-form.field :scope="'consumable-out-'.$item->id" name="recipient_employee_id" label="Employee (if selected)" type="select" :options="$employees->mapWithKeys(fn($employee) => [$employee->id => trim($employee->first_name.' '.$employee->last_name)])->all()" placeholder="Select employee" />
                    <x-form.field :scope="'consumable-out-'.$item->id" name="recipient_location_id" label="Location (if selected)" type="select" :options="$locations->pluck('name', 'id')->all()" placeholder="Select location" />
                    <x-form.field :scope="'consumable-out-'.$item->id" name="recipient_manager_user_id" label="Department Manager to notify" type="select" :options="$departmentManagers->pluck('name', 'id')->all()" placeholder="Select Department Manager" hint="Required when giving items to a location." />
                    <x-form.field :scope="'consumable-out-'.$item->id" name="purpose" label="Purpose" required />
                    <x-form.field :scope="'consumable-out-'.$item->id" name="reference" label="Reference" />
                    <x-form.field :scope="'consumable-out-'.$item->id" name="occurred_at" label="Date and time given" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
                    <x-form.field :scope="'consumable-out-'.$item->id" name="notes" label="Notes" type="textarea" :wide="true" />
                    <div class="ui-field ui-field-full consumables-preview" data-stock-preview data-current-stock="{{ $item->current_stock }}" aria-live="polite">Enter a quantity to preview the remaining stock.</div>
                </x-dialog-form>
                <x-dialog-form :id="'consumable-adjustment-'.$item->id" :title="'Adjust stock · '.$item->name" description="Use this for damaged, lost, expired, or miscounted items. A reason is required." :action="route('operations.consumables.transact', $item)" submit="Record adjustment" size="lg">
                    <input type="hidden" name="type" value="adjustment">
                    <div class="ui-field ui-field-full"><span class="ui-hint">Current stock: {{ number_format($item->current_stock) }}. Every correction is kept in the history.</span></div>
                    <x-form.field :scope="'consumable-adjustment-'.$item->id" name="direction" label="Direction" type="select" :options="['decrease' => 'Decrease stock', 'increase' => 'Increase stock']" data-stock-direction required />
                    <x-form.field :scope="'consumable-adjustment-'.$item->id" name="quantity" label="Adjustment quantity" type="number" min="1" data-stock-quantity required />
                    <x-form.field :scope="'consumable-adjustment-'.$item->id" name="reason" label="Reason" type="select" :options="['damaged' => 'Damaged', 'lost' => 'Lost', 'count_correction' => 'Stock count correction', 'expired' => 'Expired', 'other' => 'Other approved adjustment']" required />
                    <x-form.field :scope="'consumable-adjustment-'.$item->id" name="reference" label="Reference" />
                    <x-form.field :scope="'consumable-adjustment-'.$item->id" name="occurred_at" label="Adjustment date and time" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
                    <x-form.field :scope="'consumable-adjustment-'.$item->id" name="notes" label="Explanation" type="textarea" :wide="true" required />
                    <div class="ui-field ui-field-full consumables-preview" data-stock-preview data-current-stock="{{ $item->current_stock }}" aria-live="polite">Enter a quantity to preview the corrected balance.</div>
                </x-dialog-form>
            @endif
        @endforeach
    @endif
    <script>
        document.querySelectorAll('[data-stock-preview]').forEach((preview) => {
            const form = preview.closest('form');
            const quantity = form?.querySelector('[data-stock-quantity]');
            const direction = form?.querySelector('[data-stock-direction]');
            const type = form?.querySelector('[name="type"]')?.value;
            const current = Number(preview.dataset.currentStock);
            const submit = form?.querySelector('[type="submit"]');
            const update = () => {
                const amount = Number(quantity?.value);
                if (!quantity?.value || !Number.isInteger(amount) || amount < 1) {
                    preview.textContent = 'Enter a quantity to preview the new balance.';
                    preview.classList.remove('is-error');
                    if (submit) submit.disabled = false;
                    return;
                }
                const decrease = type === 'out' || (type === 'adjustment' && direction?.value === 'decrease');
                const next = current + (decrease ? -amount : amount);
                const invalid = next < 0;
                preview.textContent = invalid
                    ? `Only ${current.toLocaleString()} units are available. Reduce the quantity.`
                    : `Stock after saving: ${current.toLocaleString()} → ${next.toLocaleString()} units`;
                preview.classList.toggle('is-error', invalid);
                if (submit) submit.disabled = invalid;
            };
            quantity?.addEventListener('input', update);
            direction?.addEventListener('change', update);
            update();
        });
        document.querySelectorAll('[data-consumable-recipient]').forEach((selector) => {
            const form = selector.closest('form');
            const employee = form?.querySelector('[name="recipient_employee_id"]');
            const location = form?.querySelector('[name="recipient_location_id"]');
            const manager = form?.querySelector('[name="recipient_manager_user_id"]');
            const update = () => {
                for (const [control, visible] of [[employee, selector.value === 'employee'], [location, selector.value === 'location'], [manager, selector.value === 'location']]) {
                    if (!control) continue;
                    control.closest('.ui-field').hidden = !visible;
                    control.disabled = !visible;
                    control.required = visible;
                }
            };
            selector.addEventListener('change', update);
            update();
        });
        document.addEventListener('click', (event) => {
            document.querySelectorAll('.consumables-more[open]').forEach((menu) => {
                if (!menu.contains(event.target) || event.target.closest('[data-dialog-open]')) menu.open = false;
            });
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') document.querySelectorAll('.consumables-more[open]').forEach((menu) => { menu.open = false; });
        });
    </script>
    <style>
        .consumables-intro{display:grid;grid-template-columns:minmax(230px,.85fr) 1.5fr;gap:22px;padding:22px;margin:0 0 20px;background:linear-gradient(120deg,#f8faff,#fff)}.consumables-eyebrow{color:#3f61c9;text-transform:uppercase;letter-spacing:.1em;font-size:.7rem;font-weight:800}.consumables-intro h2{margin:6px 0 8px;font-size:1.18rem}.consumables-intro p{max-width:440px;margin:0;color:var(--color-muted);line-height:1.5}.consumables-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:0;padding:0;list-style:none}.consumables-steps li{display:flex;align-items:flex-start;gap:10px;padding:13px;border:1px solid var(--color-border);border-radius:12px;background:#fff}.consumables-steps b{display:grid;place-items:center;flex:none;width:24px;height:24px;border-radius:8px;background:#e9eeff;color:#3457c7}.consumables-steps span{display:grid;gap:4px}.consumables-steps strong{font-size:.84rem}.consumables-steps small{color:var(--color-muted);line-height:1.4}.consumables-shortcuts{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:12px 0 18px;font-size:.82rem;color:var(--color-muted)}.consumables-shortcuts a{padding:5px 10px;border:1px solid var(--color-border);border-radius:99px;text-decoration:none;color:inherit;background:#fff}.consumables-shortcuts a:hover{border-color:#6680db;color:#3655b8}
        .consumables-more summary{cursor:pointer;list-style:none;padding:6px 9px;border-radius:8px;border:1px solid var(--color-border);font-size:.79rem;font-weight:600}.consumables-more summary::-webkit-details-marker{display:none}.consumables-more[open]>div{min-width:150px;margin-top:5px;padding:5px;border-radius:10px;border:1px solid var(--color-border);background:#fff}.consumables-more a,.consumables-more button{display:block;width:100%;padding:8px 9px;text-align:left;border:0;border-radius:6px;background:transparent;color:inherit;text-decoration:none;font:inherit;font-size:.79rem;cursor:pointer}.consumables-more a:hover,.consumables-more button:hover{background:#f2f5fb}.consumables-empty{text-align:center;padding:38px 16px!important}.consumables-empty strong,.consumables-empty span{display:block;margin-bottom:8px}.consumables-empty span{color:var(--color-muted)}.consumables-preview{padding:11px 13px;border-radius:10px;background:#edf6f2;color:#11684a;font-weight:700;font-size:.84rem}.consumables-preview.is-error{background:#fff0ee;color:#a43628}
        .consumables-toolbar{display:flex;justify-content:space-between;align-items:center;gap:16px;margin:14px 0 20px}.consumables-toolbar p{margin:0;color:var(--color-muted)}.consumables-toolbar>div,.consumables-actions{display:flex;gap:8px;flex-wrap:wrap}
        .consumables-overview{display:grid;grid-template-columns:repeat(2,minmax(240px,1fr));gap:16px;margin:18px 0}.consumables-overview section{padding:20px}.consumables-overview h2,.consumables-recent h2{margin:0 0 14px;font-size:1rem}.consumables-value{display:flex;flex-direction:column;gap:8px}.consumables-value strong{font-size:1.5rem}.consumables-value small,.consumables-graph small{color:var(--color-muted)}.consumables-bar,.consumables-month{display:grid;grid-template-columns:100px 1fr 50px;align-items:center;gap:8px;margin:9px 0;font-size:.82rem}.consumables-bar>div{height:8px;border-radius:99px;background:#e5eaf3;overflow:hidden}.consumables-bar i{display:block;height:100%;border-radius:inherit;background:#4569db}.consumables-bar .consumables-bar-healthy{background:#16835a}.consumables-bar .consumables-bar-low{background:#d78a19}.consumables-bar .consumables-bar-out{background:#c84a4a}.consumables-month{grid-template-columns:75px 1fr 100px}.consumables-month-bars{display:grid;gap:3px}.consumables-month-bars i{height:6px;border-radius:99px;background:#17875c}.consumables-month-bars i:last-child{background:#d48a2c}.consumables-movement{grid-column:span 2}
        .consumables-filters{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));align-items:end;gap:12px;padding:18px;margin-bottom:18px}.consumables-status{display:inline-block;border-radius:99px;padding:4px 9px;font-size:.76rem;font-weight:700}.consumables-status-healthy{background:#e2f4eb;color:#14633e}.consumables-status-low{background:#fff1d6;color:#8e5900}.consumables-status-out{background:#fce5e5;color:#a52727}.consumables-recent{padding:18px;margin-top:18px}.consumables-recent>div{margin-top:12px}.consumables-recent p{margin:0;padding:9px 0;border-top:1px solid var(--color-border);font-size:.84rem}@media(max-width:1000px){.consumables-intro{grid-template-columns:1fr}.consumables-overview{grid-template-columns:1fr}}@media(max-width:600px){.consumables-toolbar{align-items:flex-start;flex-direction:column}.consumables-steps{grid-template-columns:1fr}}
        .consumables-recent{padding:0;overflow:hidden}.consumables-recent-head{display:flex;justify-content:space-between;align-items:center;gap:18px;padding:21px 24px;border-bottom:1px solid var(--color-border);background:linear-gradient(110deg,#fff,#f8faff)}.consumables-recent h2{margin:4px 0 5px;font-size:1.08rem;letter-spacing:-.01em}.consumables-recent-head p{margin:0;padding:0;border:0;color:var(--color-muted);font-size:.83rem}.consumables-recent-head .ui-btn{flex:none}.consumables-activity-list{margin:0!important}.consumables-activity-row{display:grid;grid-template-columns:40px minmax(170px,1fr) minmax(145px,auto) minmax(112px,auto);align-items:center;gap:15px;padding:15px 24px;border-bottom:1px solid var(--color-border)}.consumables-activity-row:last-child{border-bottom:0}.consumables-activity-row:hover{background:#fafbfe}.consumables-activity-icon{display:grid;place-items:center;width:38px;height:38px;border-radius:12px;font-size:1.25rem;font-weight:700}.consumables-activity-icon-in{color:#16805a;background:#e4f5ed}.consumables-activity-icon-out{color:#c56c22;background:#fff0df}.consumables-activity-icon-adjustment{color:#4266cb;background:#eaf0ff}.consumables-activity-main,.consumables-activity-date,.consumables-activity-amount{display:grid;gap:4px;min-width:0}.consumables-activity-main a,.consumables-activity-main strong{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--color-text);font-size:.9rem;font-weight:700;text-decoration:none}.consumables-activity-main a:hover{color:#3158cd;text-decoration:underline}.consumables-activity-main span,.consumables-activity-date span,.consumables-activity-amount span{color:var(--color-muted);font-size:.78rem}.consumables-activity-main span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.consumables-activity-date time{font-size:.82rem;font-weight:600;white-space:nowrap}.consumables-activity-amount{text-align:right;justify-items:end}.consumables-activity-change{padding:4px 10px;border-radius:99px;font-size:.85rem;font-weight:800}.consumables-activity-change-in{color:#137047;background:#e4f5ed}.consumables-activity-change-out{color:#a75314;background:#fff0df}.consumables-activity-change-adjustment{color:#365cba;background:#eaf0ff}.consumables-activity-empty{display:grid;justify-items:center;gap:6px;padding:35px 20px;text-align:center}.consumables-activity-empty>span{font-size:1.5rem;color:#5d78c7}.consumables-activity-empty p{margin:0;padding:0;border:0;color:var(--color-muted)}
        @media(max-width:760px){.consumables-recent-head{align-items:flex-start;flex-direction:column;padding:18px}.consumables-activity-row{grid-template-columns:38px minmax(0,1fr) auto;gap:10px;padding:13px 18px}.consumables-activity-date{grid-column:2;grid-row:2}.consumables-activity-amount{grid-column:3;grid-row:1 / span 2}.consumables-activity-amount span{max-width:96px;line-height:1.3}.consumables-activity-main span{white-space:normal}}
        .consumables-activity-main a,.consumables-activity-main strong{color:var(--color-ink)}
        .consumables-filters{grid-template-columns:minmax(180px,1.3fr) repeat(3,minmax(140px,1fr)) auto;margin:0 0 16px}
        .consumables-filters>.ui-btn{white-space:nowrap}
        .consumables-guide{margin-bottom:16px}
        .consumables-table .ui-table{min-width:880px}
        .consumables-table .ui-table th,.consumables-table .ui-table td{padding:11px 10px}
        .consumables-table td:first-child{min-width:175px}
        .consumables-table td:nth-child(2){min-width:105px}
        .consumables-table td:nth-child(3){min-width:150px}
        .consumables-table td.ui-col-actions{min-width:235px}
        .consumables-stock-count{display:block;font-size:1rem;font-weight:750;white-space:nowrap}
        .consumables-stock-count small{color:var(--color-muted);font-size:.76rem;font-weight:500}
        .consumables-table .consumables-status{margin-top:6px}
        .consumables-actions{display:flex;align-items:center;justify-content:flex-end;gap:6px;flex-wrap:nowrap}
        .consumables-actions>.ui-btn,.consumables-more>summary{white-space:nowrap}
        .consumables-summary{margin-top:28px}
        .consumables-summary>h2{margin:0 0 14px;font-size:1.08rem}
        .consumables-overview h3{margin:0 0 14px;font-size:1rem}
        @media(max-width:1100px){.consumables-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.consumables-filters>.ui-btn{justify-self:start}}
        @media(max-width:600px){.consumables-filters{grid-template-columns:1fr}.consumables-table .ui-table{min-width:850px}}
        .consumables-page .ui-page-header{margin-bottom:20px}
        .consumables-filters{border-color:var(--color-border-strong);border-radius:16px;background:linear-gradient(135deg,var(--color-surface),var(--color-surface-muted));box-shadow:var(--shadow-sm)}
        .consumables-filters .ui-control{background:var(--color-surface)}
        .consumables-guide{align-items:center;border-color:color-mix(in srgb,var(--color-primary) 22%,var(--color-border));background:var(--color-primary-soft)}
        .consumables-guide .purchase-intro-icon{width:38px;height:38px;color:var(--color-primary);background:var(--color-surface)}
        .consumables-guide strong{font-size:.91rem}
        .consumables-guide p{line-height:1.45}
        .consumables-list-heading{display:flex;align-items:end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin:20px 0 12px}
        .consumables-list-heading h2{margin:4px 0 2px;color:var(--color-ink);font-size:1.2rem;letter-spacing:-.02em}
        .consumables-list-heading p{margin:0;color:var(--color-muted);font-size:.81rem}
        .consumables-list-links{display:flex;gap:7px;flex-wrap:wrap}
        .consumables-list-links a{padding:7px 11px;border:1px solid var(--color-border);border-radius:999px;color:var(--color-muted);background:var(--color-surface);font-size:.78rem;font-weight:650;text-decoration:none}
        .consumables-list-links a:hover,.consumables-list-links a.is-active{border-color:var(--color-primary);color:var(--color-primary-ink);background:var(--color-primary-soft)}
        .consumables-list-links a:focus-visible,.consumables-more summary:focus-visible,.consumables-more a:focus-visible,.consumables-more button:focus-visible{outline:2px solid var(--color-primary);outline-offset:2px}
        .consumables-table{border-radius:16px}
        .consumables-table .ui-table th{background:var(--color-surface-muted);font-size:.7rem;letter-spacing:.055em}
        .consumables-table .ui-table tbody tr:nth-child(even) td{background:color-mix(in srgb,var(--color-surface-muted) 55%,var(--color-surface))}
        .consumables-table .ui-table tbody tr:hover td{background:var(--color-primary-soft)}
        .consumables-table .consumables-row-low td:first-child{box-shadow:inset 3px 0 var(--color-warning)}
        .consumables-table .consumables-row-out td:first-child{box-shadow:inset 3px 0 var(--color-danger)}
        .consumables-table .ui-cell-main{font-weight:700}
        .consumables-storage{font-weight:600}
        .consumables-actions .ui-btn{font-weight:650}
        .consumables-more[open]>div{box-shadow:var(--shadow-sm)}
        .consumables-summary>h2{font-size:1.18rem;letter-spacing:-.02em}
        .consumables-summary .ui-stat-grid{margin-bottom:14px}
        .consumables-overview .ui-card{border-radius:14px}
        @media(max-width:650px){.consumables-list-heading{align-items:flex-start}.consumables-guide{align-items:flex-start}}
    </style>
</x-layouts.app>
