<x-layouts.app :title="$item->name.' · Consumable inventory'">
    <div class="ui-page">
        <x-page-header :title="$item->name" description="Consumable item details and complete stock transaction history." />
        <p><a class="ui-link" href="{{ route('operations.consumables.index') }}">← Back to inventory</a></p>
        <p class="ui-hint">Each transaction below shows how the stock count changed. To receive, give out, or adjust this item, open its row in the inventory list.</p>
        <div class="ui-stat-grid">
            <x-stat-card label="Current stock" :value="number_format($item->current_stock).' '.$item->unit_of_measure" />
            <x-stat-card label="Minimum stock" :value="number_format($item->minimum_stock)" />
            <x-stat-card label="Stock status" :value="['healthy' => 'In stock', 'low' => 'Low stock', 'out' => 'Out of stock'][$item->stockStatus()]" />
        </div>
        <section class="ui-card" style="padding:20px;margin:18px 0">
            <h2 style="margin-top:0">Item details</h2>
            <div class="consumable-detail-grid">
                <p><span>Item ID</span><strong>#{{ $item->item_id }}</strong></p><p><span>Item type</span><strong>{{ $item->category?->name ?? '—' }}</strong></p>
                <p><span>Brand</span><strong>{{ $item->brand?->name ?? '—' }}</strong></p><p><span>Storage location</span><strong>{{ $item->storageLocation?->name ?? '—' }}</strong></p>
                <p><span>Known unit cost</span><strong>{{ $item->unit_cost === null ? 'Unknown' : $currency.' '.number_format((float)$item->unit_cost, 2) }}</strong></p>
                <p><span>Status</span><strong>{{ $item->is_active ? 'Active' : 'Inactive' }}</strong></p>
                <p><span>Created</span><strong>{{ $item->created_at->format('M j, Y') }}</strong></p><p><span>Updated</span><strong>{{ $item->updated_at->format('M j, Y') }}</strong></p>
            </div>
            @if($item->description)<p>{{ $item->description }}</p>@endif
            @if(in_array(auth()->user()->role?->slug, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_ASSET_CONTROLLER], true))
                <form method="POST" action="{{ route('operations.consumables.status', $item) }}">@csrf @method('PUT')<button class="ui-btn ui-btn-secondary ui-btn-sm" type="submit">{{ $item->is_active ? 'Deactivate item' : 'Activate item' }}</button></form>
            @endif
        </section>
        <x-table caption="Stock transaction history">
            <thead><tr><th>Date</th><th>Type</th><th>Change</th><th>Previous → new</th><th>Recipient / supplier</th><th>Reference / reason</th><th>Recorded by</th></tr></thead>
            <tbody>@forelse($transactions as $tx)<tr>
                <td>{{ $tx->occurred_at->format('M j, Y H:i') }}</td><td>{{ str($tx->type)->headline() }}</td>
                <td><strong>{{ $tx->quantity_change > 0 ? '+' : '' }}{{ $tx->quantity_change }}</strong></td><td>{{ $tx->previous_stock }} → {{ $tx->new_stock }}</td>
                <td>{{ $tx->supplier ?? ($tx->recipientEmployee ? trim($tx->recipientEmployee->first_name.' '.$tx->recipientEmployee->last_name) : $tx->recipientLocation?->name) ?? '—' }}@if($tx->recipientManager)<span class="ui-cell-sub">Manager notified: {{ $tx->recipientManager->name }}</span>@endif</td>
                <td>@if($tx->purchaseRecord)<a class="ui-link" href="{{ route('operations.purchases', ['purchase' => $tx->purchase_record_id]) }}">Purchase #{{ $tx->purchaseRecord->purchase_master_id }} / line #{{ $tx->purchase_record_id }}</a><br>@endif{{ $tx->reference ?? $tx->reason ?? '—' }}@if($tx->purpose)<span class="ui-cell-sub">{{ $tx->purpose }}</span>@endif @if($tx->notes)<span class="ui-cell-sub">{{ $tx->notes }}</span>@endif</td>
                <td>{{ $tx->recordedBy?->name ?? 'Former user' }}</td>
            </tr>@empty<x-table.empty colspan="7" title="No stock transactions yet." />@endforelse</tbody>
            <x-slot:footer>{{ $transactions->links() }}</x-slot:footer>
        </x-table>
    </div>
    <style>.consumable-detail-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px 18px}.consumable-detail-grid p{display:grid;gap:4px;margin:0 0 8px}.consumable-detail-grid span{color:var(--color-muted);font-size:.8rem}</style>
</x-layouts.app>
