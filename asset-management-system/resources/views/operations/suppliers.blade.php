<x-layouts.app title="Suppliers">
    <div class="ui-page">
        <x-page-header title="Suppliers">
            <x-slot:actions><button class="ui-btn ui-btn-primary" type="button" data-dialog-open="add-supplier"><x-icon name="plus" /> Add supplier</button></x-slot:actions>
        </x-page-header>
        <x-flash-messages />
        <form method="GET" action="{{ route('operations.suppliers') }}" class="ui-filters" aria-label="Filter suppliers">
            <x-form.field name="supplier_id" id="supplier-search" label="Search suppliers" type="select" :options="$supplierOptions" :value="$selectedSupplierId" placeholder="All suppliers" :wide="true" data-searchable data-display-selected data-search-label="Search suppliers" />
            <div class="ui-field"><label class="ui-label" for="supplier-status">Status</label><select class="ui-control" id="supplier-status" name="status"><option value="all">All statuses</option><option value="active" @selected($status === 'active')>Active</option><option value="inactive" @selected($status === 'inactive')>Inactive</option></select></div>
            <div class="ui-filters-actions"><button class="ui-btn ui-btn-secondary" type="submit">Apply filters</button></div>
        </form>
        <x-table caption="Supplier master">
            <thead><tr><th>Supplier</th><th>Status</th><th class="ui-col-num">Purchases</th><th>Created</th><th class="ui-col-actions">Actions</th></tr></thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                    <tr>
                        <td><span class="ui-cell-main">{{ $supplier->name }}</span><span class="ui-cell-sub">{{ $supplier->description ?: '—' }}</span></td>
                        <td><x-badge :tone="$supplier->is_active ? 'success' : 'neutral'">{{ $supplier->is_active ? 'Active' : 'Inactive' }}</x-badge></td>
                        <td class="ui-col-num">{{ $supplier->purchase_masters_count }}</td>
                        <td>{{ $supplier->created_at?->format('M j, Y') }}</td>
                        <td class="ui-col-actions">
                            @if (auth()->user()->role?->slug === \App\Models\User::ROLE_ADMIN)
                                <div class="ui-actions">
                                    <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-supplier-{{ $supplier->id }}">Edit</button>
                                    <form method="POST" action="{{ route('operations.suppliers.toggle', $supplier) }}">
                                        @csrf @method('PATCH')
                                        <button class="ui-btn ui-btn-ghost ui-btn-sm" type="submit">{{ $supplier->is_active ? 'Deactivate' : 'Activate' }}</button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="5" title="No suppliers found." message="Add a supplier or adjust your filters." />
                @endforelse
            </tbody>
            <x-slot:footer>{{ $suppliers->links() }}</x-slot:footer>
        </x-table>
        <x-dialog-form id="add-supplier" title="Add supplier" :action="route('operations.suppliers.store')" submit="Save supplier" size="sm">
            <x-form.field scope="add-supplier" name="name" label="Supplier name" :value="request('name')" required maxlength="255" :wide="true" />
            <x-form.field scope="add-supplier" name="description" label="Description" type="textarea" rows="2" maxlength="2000" :wide="true" />
            <x-form.field scope="add-supplier" name="is_active" label="Status" type="select" :options="[1 => 'Active', 0 => 'Inactive']" value="1" :wide="true" />
        </x-dialog-form>
        @if (auth()->user()->role?->slug === \App\Models\User::ROLE_ADMIN)
            @foreach ($suppliers as $supplier)
                <x-dialog-form :id="'edit-supplier-'.$supplier->id" title="Edit supplier" :action="route('operations.suppliers.update', $supplier)" method="PUT" size="sm">
                    <x-form.field :scope="'edit-supplier-'.$supplier->id" name="name" label="Supplier name" :value="$supplier->name" required maxlength="255" :wide="true" />
                    <x-form.field :scope="'edit-supplier-'.$supplier->id" name="description" label="Description" type="textarea" :value="$supplier->description" rows="2" maxlength="2000" :wide="true" />
                    <x-form.field :scope="'edit-supplier-'.$supplier->id" name="is_active" label="Status" type="select" :options="[1 => 'Active', 0 => 'Inactive']" :value="$supplier->is_active ? 1 : 0" :wide="true" />
                </x-dialog-form>
            @endforeach
        @endif
    </div>
</x-layouts.app>
