<x-layouts.app title="Brands">
    <div class="ui-page">
        <x-page-header title="Brands">
            <x-slot:actions><button class="ui-btn ui-btn-primary" type="button" data-dialog-open="add-brand"><x-icon name="plus" /> Add brand</button></x-slot:actions>
        </x-page-header>
        <x-flash-messages />
        <form method="GET" action="{{ route('operations.brands') }}" class="ui-filters" aria-label="Filter brands">
            <x-form.field name="brand_id" id="brand-search" label="Search brands" type="select" :options="$brandOptions" :value="$selectedBrandId" placeholder="All brands" :wide="true" data-searchable data-display-selected data-search-label="Search brands" />
            <div class="ui-field"><label class="ui-label" for="brand-status">Status</label><select class="ui-control" id="brand-status" name="status"><option value="all">All statuses</option><option value="active" @selected($status === 'active')>Active</option><option value="inactive" @selected($status === 'inactive')>Inactive</option></select></div>
            <div class="ui-filters-actions"><button class="ui-btn ui-btn-secondary" type="submit">Apply filters</button></div>
        </form>
        <x-table caption="Brand master">
            <thead><tr><th>Brand</th><th>Status</th><th class="ui-col-num">Assets</th><th class="ui-col-num">Registered asset cost ({{ $currency }})</th><th class="ui-col-num">Purchase lines</th><th class="ui-col-num">Purchase order total ({{ $currency }})</th><th>Created</th><th class="ui-col-actions">Actions</th></tr></thead>
            <tbody>@forelse ($brands as $brand)
                <tr><td><span class="ui-cell-main">{{ $brand->name }}</span><span class="ui-cell-sub">{{ $brand->description ?: '—' }}</span></td><td><x-badge :tone="$brand->is_active ? 'success' : 'neutral'">{{ $brand->is_active ? 'Active' : 'Inactive' }}</x-badge></td><td class="ui-col-num">{{ $brand->assets_count }}</td><td class="ui-col-num">{{ $brand->registered_asset_cost === null ? '—' : number_format((float) $brand->registered_asset_cost, 2) }}</td><td class="ui-col-num">{{ $brand->purchase_items_count }} {{ \Illuminate\Support\Str::plural('line', $brand->purchase_items_count) }}<span class="ui-cell-sub">{{ number_format((int) $brand->purchased_units) }} units</span>@if($brand->purchase_items_count)<a class="ui-cell-sub ui-link" href="{{ route('operations.purchases', ['brand_id' => $brand->id]) }}">View lines</a>@endif</td><td class="ui-col-num">{{ $brand->purchase_items_count ? number_format((float) ($purchaseValues[$brand->id] ?? 0), 2) : '—' }}</td><td>{{ $brand->created_at?->format('M j, Y') }}</td><td class="ui-col-actions"><div class="ui-actions">@if (auth()->user()->role?->slug === \App\Models\User::ROLE_ADMIN)<button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-brand-{{ $brand->id }}">Edit</button><form method="POST" action="{{ route('operations.brands.toggle', $brand) }}">@csrf @method('PATCH')<button class="ui-btn ui-btn-ghost ui-btn-sm" type="submit">{{ $brand->is_active ? 'Deactivate' : 'Activate' }}</button></form>@endif</div></td></tr>
            @empty <x-table.empty colspan="8" title="No brands found." message="Add a brand or adjust your filters." /> @endforelse</tbody>
            <x-slot:footer>{{ $brands->links() }}</x-slot:footer>
        </x-table>
        <x-dialog-form id="add-brand" title="Add brand" :action="route('operations.brands.store')" submit="Save brand" size="sm">
            <x-form.field scope="add-brand" name="name" label="Brand name" :value="request('name')" required maxlength="255" :wide="true" />
            <x-form.field scope="add-brand" name="description" label="Description" type="textarea" rows="2" maxlength="2000" :wide="true" />
            <x-form.field scope="add-brand" name="is_active" label="Status" type="select" :options="[1 => 'Active', 0 => 'Inactive']" value="1" :wide="true" />
        </x-dialog-form>
        @if (auth()->user()->role?->slug === \App\Models\User::ROLE_ADMIN)
            @foreach ($brands as $brand)
                <x-dialog-form :id="'edit-brand-'.$brand->id" title="Edit brand" :action="route('operations.brands.update', $brand)" method="PUT" size="sm">
                    <x-form.field :scope="'edit-brand-'.$brand->id" name="name" label="Brand name" :value="$brand->name" required maxlength="255" :wide="true" />
                    <x-form.field :scope="'edit-brand-'.$brand->id" name="description" label="Description" type="textarea" :value="$brand->description" rows="2" maxlength="2000" :wide="true" />
                    <x-form.field :scope="'edit-brand-'.$brand->id" name="is_active" label="Status" type="select" :options="[1 => 'Active', 0 => 'Inactive']" :value="$brand->is_active ? 1 : 0" :wide="true" />
                </x-dialog-form>
            @endforeach
        @endif
    </div>
</x-layouts.app>
