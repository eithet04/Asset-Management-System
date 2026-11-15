<x-layouts.app title="Dashboard" section="Asset operations">
        <div class="page-content management-page asset-controller-dashboard">
            <section class="page-heading"><div><p class="eyebrow">DAILY OPERATIONS</p><h1>Asset Controller Dashboard</h1><p class="page-subtitle">A live overview of the company asset register and recent work.</p></div><a class="button button-primary" href="{{ route('operations.assets') }}#register-asset">Register asset</a></section>
            @include('components.flash-messages')
            <section class="stats-grid" aria-label="Asset summary">
                @foreach ([['Total assets', $totalAssets, 'All registered assets', 'total', '▦'], ['Available', $availableAssets, 'Ready for assignment', 'available', '✓'], ['Assigned', $assignedAssets, 'Currently with employees', 'assigned', '↗'], ['Under maintenance', $maintenanceAssets, 'In active repair', 'maintenance', '⚙'], ['Damaged', $damagedAssets, 'Needs review', 'damaged', '!'], ['Disposed', $disposedAssets, 'Retired from service', 'disposed', '−']] as [$label, $value, $hint, $tone, $icon])
                    <article class="asset-metric asset-metric-{{ $tone }}">
                        <div class="asset-metric-header"><span class="asset-metric-label">{{ $label }}</span><span class="asset-metric-icon" aria-hidden="true">{{ $icon }}</span></div>
                        <strong class="asset-metric-value">{{ number_format($value) }}</strong>
                        <span class="asset-metric-hint">{{ $hint }}</span>
                    </article>
                @endforeach
            </section>
            <section class="management-section activity-section">
                <div class="management-section-heading"><div><h2>Recent asset activities</h2><p>Search and filter the latest asset events.</p></div></div>
                <form method="GET" action="{{ route('asset-controller.dashboard') }}" class="management-create-form activity-filters">
                    <label class="form-field">Asset search<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Asset code or name"></label>
                    <label class="form-field">Activity type<select name="type"><option value="">All activities</option>@foreach (['registered' => 'Asset registered', 'assigned' => 'Asset assigned', 'returned' => 'Asset returned', 'transferred' => 'Asset transferred', 'status_changed' => 'Status or condition updated', 'updated' => 'Asset information updated'] as $type => $label)<option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ $label }}</option>@endforeach</select></label>
                    <label class="form-field">From<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label><label class="form-field">To<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
                    <button class="button button-primary" type="submit">Filter</button><a class="button button-secondary" href="{{ route('asset-controller.dashboard') }}">Clear</a>
                </form>
                <div class="management-table-wrap"><table class="management-table"><thead><tr><th>Asset code</th><th>Asset name</th><th>Activity type</th><th>Previous status</th><th>New status</th><th>Performed by</th><th>Date &amp; time</th><th>Details</th></tr></thead><tbody>
                    @forelse ($activities as $activity)
                        @php($details = $activity->details ?? [])
                        <tr><td>{{ $activity->asset?->asset_code ?? '—' }}</td><td>{{ $activity->asset?->name ?? '—' }}</td><td>{{ match ($activity->action_type) { 'registered' => 'Asset registered', 'assigned' => 'Asset assigned', 'returned' => 'Asset returned', 'transferred' => 'Asset transferred', 'status_changed' => (($details['previous_status'] ?? null) === ($details['status'] ?? null) ? 'Condition updated' : 'Status updated'), default => 'Asset information updated' } }}</td><td>{{ ucfirst(str_replace('_', ' ', $details['previous_status'] ?? '—')) }}</td><td>{{ ucfirst(str_replace('_', ' ', $details['status'] ?? $details['new_status'] ?? '—')) }}</td><td>{{ $activity->user?->name ?? 'System' }}</td><td>{{ $activity->occurred_at?->format('M j, Y H:i') }}</td><td><details><summary>View details</summary><p>{{ $activity->description }}</p>@if ($details)<ul>@foreach ($details as $key => $value)<li><strong>{{ str($key)->replace('_', ' ')->title() }}:</strong> {{ is_scalar($value) ? $value : json_encode($value) }}</li>@endforeach</ul>@endif</details></td></tr>
                    @empty<tr><td colspan="8">No activities match your filters.</td></tr>@endforelse
                </tbody></table></div>
                {{ $activities->links() }}
            </section>
        </div>
</x-layouts.app>
