<x-page-header :title="$pageTitle" :description="$descriptions['history']">
    <x-slot:actions>
        @if (request('asset_id') && $assets->contains('id', (int) request('asset_id')))
            <a class="ui-btn ui-btn-primary" href="{{ route('assets.lifecycle', request('asset_id')) }}">View Lifecycle Timeline</a>
        @endif
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<x-card title="Assignment and transfer history" description="Initial assignments and every subsequent transfer, taken directly from the assignment records.">
    <x-table caption="Assignment and transfer history">
        <thead><tr><th>Date</th><th>Asset</th><th>Movement</th><th>State</th><th>Performed by / reason</th></tr></thead>
        <tbody>
            @forelse ($assignmentHistory as $assignment)
                <tr>
                    <td>{{ $assignment->assigned_at?->format('M j, Y H:i') }}</td>
                    <td>{{ $assignment->asset?->asset_code }}</td>
                    <td>{{ $assignment->historyDescription() }}<span class="ui-cell-sub">{{ $assignment->source_action === 'TRANSFER' ? 'Transfer' : 'Initial assignment' }}</span></td>
                    <td>{{ ! $assignment->closed_at ? 'Active' : ($assignment->nextAssignments->isNotEmpty() ? 'Transferred out' : ($assignment->assetReturn ? 'Returned' : 'Closed')) }}</td>
                    <td>{{ $assignment->assignedBy?->name ?? 'System' }}<span class="ui-cell-sub">{{ $assignment->transfer_reason }}</span></td>
                </tr>
            @empty
                <x-table.empty colspan="5" title="No assignments or transfers found." />
            @endforelse
        </tbody>
        <x-slot:footer>{{ $assignmentHistory->links() }}</x-slot:footer>
    </x-table>
</x-card>

<x-card title="Asset activity history">
    <x-table caption="Asset activity history">
        <x-slot:toolbar>
            <form class="ui-filters" method="GET" action="{{ route('operations.history') }}">
                <x-form.field name="asset_id" label="Asset" type="select" id="filter-asset"
                    :options="$assets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' — '.$asset->name])->all()" placeholder="All assets" :value="request('asset_id')" />
                <div class="ui-filters-actions">
                    <button class="ui-btn ui-btn-primary" type="submit">Filter history</button>
                    @if (request('asset_id'))<a class="ui-btn ui-btn-ghost" href="{{ route('operations.history') }}">Clear</a>@endif
                </div>
            </form>
        </x-slot:toolbar>
        <thead><tr><th>Date</th><th>Asset</th><th>Event / performed by</th><th>Reference</th><th>Previous state</th><th>New state</th><th>Details</th></tr></thead>
        <tbody>
            @forelse ($activities as $activity)
                <tr>
                    <td><span class="ui-cell-main">{{ $activity->occurred_at?->format('M j, Y') }}</span><span class="ui-cell-sub">{{ $activity->occurred_at?->format('H:i') }}</span></td>
                    <td><span class="ui-cell-main">{{ $activity->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $activity->asset?->asset_code }}</span></td>
                    <td><span class="ui-cell-main">{{ ucfirst(str_replace('_', ' ', $activity->action_type)) }}</span><span class="ui-cell-sub">{{ $activity->user?->name ?? 'System' }}</span></td>
                    <td>{{ $activity->referenceLabel() }}</td>
                    <td>{{ $activity->previous_status ? str($activity->previous_status)->headline() : 'Unknown' }} / {{ $activity->previous_condition ? ucfirst(str_replace('_', ' ', $activity->previous_condition)) : 'Unknown' }}</td>
                    <td>{{ $activity->new_status ? str($activity->new_status)->headline() : 'Unknown' }} / {{ $activity->new_condition ? ucfirst(str_replace('_', ' ', $activity->new_condition)) : 'Unknown' }}</td>
                    <td>
                        {{ \App\Support\ActivityText::description($activity->description, $activity->details) }}
                        @php($detailParts = \App\Support\ActivityText::details($activity->details))
                        @if ($detailParts)
                            <span class="ui-cell-sub">{{ implode(' · ', $detailParts) }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <x-table.empty colspan="7" title="No history events match this filter." />
            @endforelse
        </tbody>
        <x-slot:footer>{{ $activities->links() }}</x-slot:footer>
    </x-table>
</x-card>

<x-card title="Status and condition changes">
    <x-table caption="Status and condition changes">
        <thead><tr><th>Date</th><th>Asset</th><th>Before</th><th>After</th><th>Remarks</th></tr></thead>
        <tbody>
            @forelse ($statusHistories as $history)
                <tr>
                    <td><span class="ui-cell-main">{{ $history->changed_at?->format('M j, Y') }}</span><span class="ui-cell-sub">{{ $history->changed_at?->format('H:i') }} · {{ $history->changedBy?->name ?? 'System' }}</span></td>
                    <td><span class="ui-cell-main">{{ $history->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $history->asset?->asset_code }}</span></td>
                    <td>{{ ucfirst(str_replace('_', ' ', $history->old_status ?? '—')) }} / {{ ucfirst($history->old_condition ?? '—') }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $history->new_status)) }} / {{ ucfirst($history->new_condition ?? '—') }}</td>
                    <td>{{ $history->remarks ?? '—' }}</td>
                </tr>
            @empty
                <x-table.empty colspan="5" title="No status or condition changes found." />
            @endforelse
        </tbody>
        <x-slot:footer>{{ $statusHistories->links() }}</x-slot:footer>
    </x-table>
</x-card>
