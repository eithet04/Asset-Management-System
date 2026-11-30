<x-layouts.app title="Stock by model" section="Assets">
    <div class="ui-page">
        <x-page-header title="Stock by model" description="Asset counts grouped by item and model." />
        <x-flash-messages />
        <x-card title="Filter stock" description="Search models or narrow the counts by item, status and condition.">
            <form method="GET" action="{{ route('operations.stock-by-model') }}" class="ui-form">
                <div class="ui-form-grid">
                    <x-form.field name="q" label="Search item or model" type="search" :value="$filters['q'] ?? ''" placeholder="Model, brand or item name" />
                    <x-form.field name="category_id" label="Item" type="select" :options="$categories->pluck('name', 'id')->all()" :value="$filters['category_id'] ?? ''" placeholder="All items" />
                    <x-form.field name="status" label="Status" type="select" :options="['available' => 'Available', 'assigned' => 'Assigned', 'under_maintenance' => 'Under maintenance', 'disposed' => 'Disposed']" :value="$filters['status'] ?? ''" placeholder="All statuses" />
                    <x-form.field name="condition" label="Condition" type="select" :options="['good' => 'Good', 'fair' => 'Fair', 'damaged' => 'Damaged', 'under_maintenance' => 'Under maintenance']" :value="$filters['condition'] ?? ''" placeholder="All conditions" />
                </div>
                <div class="ui-actions"><button class="ui-btn ui-btn-primary" type="submit">Apply filters</button><a class="ui-btn ui-btn-secondary" href="{{ route('operations.stock-by-model') }}">Clear</a></div>
            </form>
        </x-card>
<x-card title="Stock by model" description="How many of each model there are, by status. Disposed assets are not counted in the total." id="stock">
    <x-table caption="Stock by model">
        <thead><tr><th>Item</th><th>Model</th><th class="ui-col-num">Total</th><th class="ui-col-num">Available</th><th class="ui-col-num">Assigned</th><th class="ui-col-num">Under maintenance</th><th class="ui-col-num">Damaged condition</th><th class="ui-col-num">Disposed</th></tr></thead>
        <tbody>
            @forelse ($stockSummary as $row)
                <tr>
                    <td>{{ $row['category'] }}</td>
                    <td><span class="ui-cell-main">{{ $row['label'] ?: 'Unnamed' }}</span></td>
                    <td class="ui-col-num"><strong>{{ $row['in_use_total'] }}</strong></td>
                    <td class="ui-col-num">{{ $row['available'] }}</td>
                    <td class="ui-col-num">{{ $row['assigned'] }}</td>
                    <td class="ui-col-num">{{ $row['under_maintenance'] }}</td>
                    <td class="ui-col-num">{{ $row['damaged'] }}</td>
                    <td class="ui-col-num">{{ $row['disposed'] }}</td>
                </tr>
            @empty
                <x-table.empty colspan="8" title="No models match these filters." />
            @endforelse
        </tbody>
    </x-table>
</x-card>

    </div>
</x-layouts.app>
