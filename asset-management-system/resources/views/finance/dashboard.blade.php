@php
    $money = fn (float $amount) => $currency.' '.number_format($amount, 2);
@endphp

<x-layouts.app title="Dashboard" section="Workspace">
    <div class="ui-page">
        <x-page-header :title="'Welcome back, '.auth()->user()->name" description="Purchase spending and warranties coming up for renewal.">
            <x-slot:actions>
                <a class="ui-btn ui-btn-secondary" href="{{ route('operations.reports') }}"><x-icon name="reports" /> Reports</a>
                <a class="ui-btn ui-btn-primary" href="{{ route('operations.purchases') }}#record-purchase"><x-icon name="plus" /> Record purchase</a>
            </x-slot:actions>
        </x-page-header>

        <x-flash-messages />

        <section class="ui-stat-grid" aria-label="Purchasing summary">
            <x-stat-card label="Purchases this month" :value="$monthPurchaseCount" icon="purchases" :hint="now()->format('F Y')" :href="route('operations.purchases')" />
            <x-stat-card label="Spent this month" :value="$money($monthSpend)" icon="wallet" tone="info" />
            <x-stat-card label="Spent this year" :value="$money($yearSpend)" icon="reports" tone="success" :hint="(string) now()->year" />
            <x-stat-card label="Warranties expiring" :value="$expiringWarrantyCount" icon="warranties" tone="warning" hint="In the next 30 days" />
        </section>

        <x-card title="Recent purchases" description="The latest items received.">
            <x-slot:actions><a class="ui-link" href="{{ route('operations.purchases') }}">All purchases</a></x-slot:actions>
            <x-table caption="Recent purchases">
                <thead><tr><th>Received</th><th>Item</th><th>Supplier</th><th class="ui-col-num">Cost</th></tr></thead>
                <tbody>
                    @forelse ($recentPurchases as $purchase)
                        <tr>
                            <td><span class="ui-cell-main">{{ $purchase->purchaseMaster->received_at?->format('M j, Y') }}</span><span class="ui-cell-sub">by {{ $purchase->purchaseMaster->recordedBy?->name ?? '—' }}</span></td>
                            <td><span class="ui-cell-main">{{ $purchase->quantity > 1 ? $purchase->quantity.' × ' : '' }}{{ $purchase->itemLabel() }}</span><span class="ui-cell-sub">{{ $purchase->registered_assets_count + $purchase->receivedConsumableQuantity() }} of {{ $purchase->quantity }} {{ $purchase->inventory_type === 'consumable' ? 'received' : 'registered' }}</span></td>
                            <td><span class="ui-cell-main">{{ $purchase->purchaseMaster->supplier }}</span><span class="ui-cell-sub">PO {{ $purchase->purchaseMaster->purchase_order_reference ?? '—' }}</span></td>
                            <td class="ui-col-num">{{ $money($purchase->totalCost()) }}</td>
                        </tr>
                    @empty
                        <x-table.empty colspan="4" title="No purchases recorded yet." message="Use Record purchase to add the first one." icon="purchases" />
                    @endforelse
                </tbody>
            </x-table>
        </x-card>

        <x-card title="Warranties expiring soon" description="Coverage that ends in the next 30 days.">
            <x-table caption="Warranties expiring soon">
                <thead><tr><th>Asset</th><th>Provider</th><th>Expires</th></tr></thead>
                <tbody>
                    @forelse ($expiringWarranties as $warranty)
                        <tr>
                            <td><span class="ui-cell-main">{{ $warranty->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $warranty->asset?->asset_code }}</span></td>
                            <td>{{ $warranty->provider }}</td>
                            <td><span class="ui-cell-main">{{ $warranty->expires_at?->format('M j, Y') }}</span><span class="ui-cell-sub">{{ $warranty->expires_at?->diffForHumans() }}</span></td>
                        </tr>
                    @empty
                        <x-table.empty colspan="3" title="No warranties expire in the next 30 days." icon="warranties" />
                    @endforelse
                </tbody>
            </x-table>
        </x-card>
    </div>
</x-layouts.app>
