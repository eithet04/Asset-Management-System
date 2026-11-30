<x-layouts.app title="Consumables given out">
    <div class="ui-page">
        <x-page-header title="Consumables received" description="Items given to you or to a location you were selected to manage." />
        <section class="ui-card" style="padding:20px;margin:20px 0">
            <h2 style="margin:0 0 8px;font-size:1.1rem">Given to me</h2>
            <p class="ui-hint">These items are quantity-based supplies, not individually registered assets.</p>
            <x-table caption="Consumables given to me">
                <thead><tr><th>Date</th><th>Item</th><th>Quantity</th><th>Purpose</th><th>Given by</th></tr></thead>
                <tbody>@forelse($received as $tx)<tr><td>{{ $tx->occurred_at->format('M j, Y H:i') }}</td><td><strong>{{ $tx->item?->name ?? 'Former item' }}</strong></td><td>{{ number_format(abs($tx->quantity_change)) }} {{ $tx->item?->unit_of_measure }}</td><td>{{ $tx->purpose ?: '—' }}</td><td>{{ $tx->recordedBy?->name ?? 'Former user' }}</td></tr>@empty<x-table.empty colspan="5" title="Nothing has been given to you yet." />@endforelse</tbody>
                <x-slot:footer>{{ $received->links() }}</x-slot:footer>
            </x-table>
        </section>
        @if($locations->total() > 0)
            <section class="ui-card" style="padding:20px;margin:20px 0">
                <h2 style="margin:0 0 8px;font-size:1.1rem">Given to locations I manage</h2>
                <p class="ui-hint">You were selected as the Department Manager to notify for these handouts.</p>
                <x-table caption="Consumables given to locations I manage">
                    <thead><tr><th>Date</th><th>Location</th><th>Item</th><th>Quantity</th><th>Purpose</th><th>Given by</th></tr></thead>
                    <tbody>@foreach($locations as $tx)<tr><td>{{ $tx->occurred_at->format('M j, Y H:i') }}</td><td>{{ $tx->recipientLocation?->name ?? 'Former location' }}</td><td><strong>{{ $tx->item?->name ?? 'Former item' }}</strong></td><td>{{ number_format(abs($tx->quantity_change)) }} {{ $tx->item?->unit_of_measure }}</td><td>{{ $tx->purpose ?: '—' }}</td><td>{{ $tx->recordedBy?->name ?? 'Former user' }}</td></tr>@endforeach</tbody>
                    <x-slot:footer>{{ $locations->links() }}</x-slot:footer>
                </x-table>
            </section>
        @endif
    </div>
</x-layouts.app>
