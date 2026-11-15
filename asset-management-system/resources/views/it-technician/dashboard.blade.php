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
        @endphp
        <x-stat-card label="IT assets" :value="number_format($statusCounts->sum())" icon="assets" :hint="number_format((int) $statusCounts->get('assigned', 0)).' in use'" :href="route('it.assets')" />
        <x-stat-card label="Available" :value="number_format((int) $statusCounts->get('available', 0))" icon="check-circle" tone="success" hint="Ready for use" :href="route('it.assets', ['status' => 'available'])" />
        <x-stat-card label="Needs attention" :value="number_format($damagedCount + $poorCount)" icon="alert" :tone="$damagedCount + $poorCount > 0 ? 'danger' : 'neutral'" :hint="$damagedCount.' damaged · '.$poorCount.' in poor condition'" :href="route('it.assets', ['status' => 'damaged'])" />
        <x-stat-card label="Open maintenance" :value="number_format($pendingWork + $workInProgress)" icon="maintenance" tone="warning" :hint="$pendingWork.' waiting · '.$workInProgress.' in progress'" :href="route('operations.maintenance')" />
    </section>

    <x-card title="IT asset status" :description="number_format($statusCounts->sum()).' assets in the technical inventory.'">
        <x-slot:actions><a class="ui-link" href="{{ route('it.assets') }}">All IT assets</a></x-slot:actions>
        <x-status-meters :counts="$statusCounts" label="IT asset count by status" />
    </x-card>

    <x-card title="Open maintenance work" description="IT maintenance assigned to you or not yet assigned." id="maintenance">
        <x-slot:actions><a class="ui-link" href="{{ route('operations.maintenance') }}">Manage requests</a></x-slot:actions>
        <x-table caption="Open maintenance work">
            <thead><tr><th>Request</th><th>Asset / problem</th><th>Technician</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($openMaintenanceRecords as $record)
                    <tr>
                        <td><span class="ui-cell-main">#{{ $record->id }}</span><span class="ui-cell-sub">{{ $record->reported_at?->format('M j, Y') }} · {{ $record->createdBy?->name ?? '—' }}</span></td>
                        <td><a class="ui-link" href="{{ route('it.assets.show', $record->asset) }}">{{ $record->asset?->name }}</a> <span class="ui-code">{{ $record->asset?->asset_code }}</span><span class="ui-cell-sub ui-clamp">{{ $record->description }}</span></td>
                        <td>{{ $record->assignedTo?->name ?? 'Unassigned' }}</td>
                        <td><x-badge :status="$record->status" /></td>
                    </tr>
                @empty
                    <x-table.empty colspan="4" title="No open IT maintenance requests." icon="maintenance" />
                @endforelse
            </tbody>
        </x-table>
    </x-card>

    <x-profile-form :user="$user" :avatar-url="$avatarUrl" :profile-action="route('it.profile.update')" :password-action="route('it.password.update')" />
@endsection
