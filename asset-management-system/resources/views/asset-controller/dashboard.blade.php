@php
    $activityTypes = ['registered' => 'Asset registered', 'assigned' => 'Asset assigned', 'returned' => 'Asset returned', 'transferred' => 'Asset transferred', 'status_changed' => 'Status or condition updated', 'updated' => 'Asset information updated'];
    $statusLabel = fn (?string $status) => $status ? ucfirst(str_replace('_', ' ', $status)) : '—';
@endphp

<x-layouts.app title="Dashboard" section="Asset operations">
    <div class="ui-page">
        <x-page-header title="Asset Controller Dashboard" description="A live overview of the company asset register and recent work.">
            <x-slot:actions>
                <a class="ui-btn ui-btn-secondary" href="{{ route('operations.assets') }}">Open asset register</a>
                <a class="ui-btn ui-btn-primary" href="{{ route('operations.assets') }}#register-asset"><x-icon name="plus" /> Register asset</a>
            </x-slot:actions>
        </x-page-header>

        <x-flash-messages />

        <x-asset-stat-cards :total="$totalAssets" :available="$availableAssets" :assigned="$assignedAssets"
            :maintenance="$maintenanceAssets" :damaged="$damagedAssets" :disposed="$disposedAssets" filter-route="operations.assets" />

        <x-card title="Recent asset activities" description="Search and filter the latest asset events.">
            <x-table caption="Recent asset activities">
                <x-slot:toolbar>
                    <form class="ui-filters" method="GET" action="{{ route('asset-controller.dashboard') }}">
                        <x-form.field name="q" label="Asset" type="search" :value="$filters['q'] ?? ''" placeholder="Code or name" id="filter-q" />
                        <x-form.field name="type" label="Activity type" type="select" :options="$activityTypes" placeholder="All activities" :value="$filters['type'] ?? ''" id="filter-type" />
                        <x-form.field name="from" label="From" type="date" :value="$filters['from'] ?? ''" id="filter-from" />
                        <x-form.field name="to" label="To" type="date" :value="$filters['to'] ?? ''" id="filter-to" />
                        <div class="ui-filters-actions">
                            <button class="ui-btn ui-btn-primary" type="submit">Filter</button>
                            <a class="ui-btn ui-btn-ghost" href="{{ route('asset-controller.dashboard') }}">Clear</a>
                        </div>
                    </form>
                </x-slot:toolbar>
                <thead><tr><th>Asset</th><th>Activity</th><th>Status change</th><th>When</th><th class="ui-col-actions"><span class="sr-only">Details</span></th></tr></thead>
                <tbody>
                    @forelse ($activities as $activity)
                        @php
                            $details = $activity->details ?? [];
                            $activityLabel = match ($activity->action_type) {
                                'status_changed' => (($details['previous_status'] ?? null) === ($details['status'] ?? null) ? 'Condition updated' : 'Status updated'),
                                default => $activityTypes[$activity->action_type] ?? 'Asset information updated',
                            };
                            $newStatus = $details['status'] ?? $details['new_status'] ?? null;
                        @endphp
                        <tr>
                            <td><span class="ui-cell-main">{{ $activity->asset?->name ?? '—' }}</span><span class="ui-cell-sub ui-code">{{ $activity->asset?->asset_code ?? '—' }}</span></td>
                            <td><span class="ui-cell-main">{{ $activityLabel }}</span><span class="ui-cell-sub">{{ $activity->user?->name ?? 'System' }}</span></td>
                            <td>@if ($newStatus || isset($details['previous_status'])){{ $statusLabel($details['previous_status'] ?? null) }} → {{ $statusLabel($newStatus) }}@else<span class="ui-muted">—</span>@endif</td>
                            <td>{{ $activity->occurred_at?->format('M j, Y H:i') }}</td>
                            <td class="ui-col-actions"><button class="ui-btn ui-btn-ghost ui-btn-sm" type="button" data-dialog-open="activity-{{ $activity->id }}">Details</button></td>
                        </tr>
                    @empty
                        <x-table.empty colspan="5" title="No activities match your filters." icon="history" />
                    @endforelse
                </tbody>
                <x-slot:footer>{{ $activities->links() }}</x-slot:footer>
            </x-table>
        </x-card>

        @foreach ($activities as $activity)
            <x-dialog :id="'activity-'.$activity->id" title="Activity details" :description="($activity->asset?->asset_code ?? '').' · '.$activity->occurred_at?->format('M j, Y H:i')">
                <p>{{ \App\Support\ActivityText::description($activity->description) }}</p>
                @if ($activity->details)
                    <dl class="ui-details">
                        @foreach ($activity->details as $key => $value)
                            <div><dt>{{ str($key)->replace('_', ' ')->title() }}</dt><dd>{{ is_scalar($value) ? $value : json_encode($value) }}</dd></div>
                        @endforeach
                    </dl>
                @endif
            </x-dialog>
        @endforeach

        <x-profile-form :user="$user" :avatar-url="$avatarUrl" :profile-action="route('asset-controller.profile.update')" :password-action="route('asset-controller.password.update')" />
    </div>
</x-layouts.app>
