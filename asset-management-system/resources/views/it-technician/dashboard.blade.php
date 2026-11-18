@extends('it-technician.layout')

@section('content')
    @php
        $greeting = now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening');
    @endphp

    <x-page-header :title="'Good '.$greeting.', '.$user->name" description="Monitor IT equipment, inspections and maintenance work.">
        <x-slot:actions>
            <a class="ui-btn ui-btn-secondary" href="{{ route('it.reports') }}"><x-icon name="reports" /> IT reports</a>
            <a class="ui-btn ui-btn-primary" href="{{ route('operations.maintenance') }}"><x-icon name="maintenance" /> Maintenance requests</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash-messages />

    <section class="ui-stat-grid" aria-label="IT asset statistics">
        @php
            $damagedCount = (int) $statusCounts->get('damaged', 0);
            $poorCount = (int) $conditionCounts->get('poor', 0);
            $pendingWork = (int) $maintenanceCounts->get('requested', 0);
            $workInProgress = (int) $maintenanceCounts->get('in_progress', 0);
            $awaitingReceipt = (int) $maintenanceCounts->get('awaiting_receipt', 0);
        @endphp
        <x-stat-card label="IT assets" :value="number_format($statusCounts->sum())" icon="assets" :hint="number_format((int) $statusCounts->get('assigned', 0)).' in use'" :href="route('it.assets')" />
        <x-stat-card label="Available" :value="number_format((int) $statusCounts->get('available', 0))" icon="check-circle" tone="success" hint="Ready for use" :href="route('it.assets', ['status' => 'available'])" />
        <x-stat-card label="Needs attention" :value="number_format($damagedCount + $poorCount)" icon="alert" :tone="$damagedCount + $poorCount > 0 ? 'danger' : 'neutral'" :hint="$damagedCount.' damaged · '.$poorCount.' in poor condition'" :href="route('it.assets', ['status' => 'damaged'])" />
        <x-stat-card label="Assigned maintenance" :value="number_format($pendingWork + $workInProgress + $awaitingReceipt)" icon="maintenance" tone="warning" :hint="$pendingWork.' waiting · '.$workInProgress.' in progress · '.$awaitingReceipt.' returned for receipt'" :href="route('operations.maintenance')" />
    </section>

    <x-card title="IT asset status" :description="number_format($statusCounts->sum()).' assets in the technical inventory.'">
        <x-slot:actions><a class="ui-link" href="{{ route('it.assets') }}">All IT assets</a></x-slot:actions>
        <x-status-meters :counts="$statusCounts" label="IT asset count by status" />
    </x-card>

    <x-card title="Your maintenance tasks" description="Only tasks assigned to your technician account appear here." id="maintenance">
        <x-slot:actions><a class="ui-link" href="{{ route('operations.maintenance') }}">View assigned tasks</a></x-slot:actions>
        <x-table caption="Open maintenance work">
            <thead><tr><th>Maintenance ID / request ID</th><th>Asset code / name</th><th>Requester</th><th>Department</th><th>Problem</th><th>Date received</th><th>Status</th><th class="ui-col-actions">Actions</th></tr></thead>
            <tbody>
                @forelse ($openMaintenanceRecords as $record)
                    <tr>
                        <td><span class="ui-cell-main">#{{ $record->id }}</span><span class="ui-cell-sub">Request #{{ $record->id }}</span></td>
                        <td><span class="ui-cell-main">{{ $record->asset?->name }}</span><span class="ui-code">{{ $record->asset?->asset_code }}</span></td>
                        <td>{{ $record->createdBy?->name ?? '—' }}</td>
                        <td>{{ $record->createdBy?->employee?->department?->name ?? '—' }}</td>
                        <td><span class="ui-clamp">{{ $record->description }}</span></td>
                        <td>{{ $record->sent_to_it_at?->format('M j, Y H:i') ?? '—' }}</td>
                        <td><x-badge :status="$record->status" /></td>
                        <td class="ui-col-actions"><a class="ui-btn ui-btn-secondary ui-btn-sm" href="{{ route('operations.maintenance.show', $record) }}">Open task</a></td>
                    </tr>
                @empty
                    <x-table.empty colspan="8" title="No maintenance tasks assigned to you." icon="maintenance" />
                @endforelse
            </tbody>
        </x-table>
    </x-card>
@endsection
