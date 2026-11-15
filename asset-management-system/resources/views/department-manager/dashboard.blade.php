@php
    $user = auth()->user();
@endphp

<x-layouts.app title="Dashboard" :section="$department->name.' department'">
    <div class="ui-page">
        <x-page-header :title="$department->name.' department'" description="Department assets, employee allocations and requests in one place.">
            <x-slot:actions>
                <a class="ui-btn ui-btn-secondary" href="{{ route('operations.status') }}">All department assets</a>
                <a class="ui-btn ui-btn-primary" href="{{ route('operations.requests') }}">Review requests</a>
            </x-slot:actions>
        </x-page-header>

        <x-flash-messages />

        <section class="ui-stat-grid" aria-label="Department asset summary">
            @php
                $inRepair = $assets->where('status', 'under_maintenance')->count();
                $damaged = $assets->where('status', 'damaged')->count();
            @endphp
            <x-stat-card label="Department assets" :value="$assets->count()" icon="assets" :hint="$assets->where('status', 'available')->count().' available in the pool'" />
            <x-stat-card label="Assigned" :value="$assets->where('status', 'assigned')->count()" icon="assignments" tone="info" hint="With your employees" />
            <x-stat-card label="Needs attention" :value="$inRepair + $damaged" icon="alert" :tone="$inRepair + $damaged > 0 ? 'danger' : 'neutral'" :hint="$inRepair.' in repair · '.$damaged.' damaged'" />
            <x-stat-card label="Pending requests" :value="$pendingRequestCount" icon="requests" tone="warning" :href="route('operations.requests')" hint="Open the review list" />
        </section>

        <x-card title="Department assets" description="Assets assigned to this department and assets returned to its pool.">
            <x-slot:actions><a class="ui-link" href="{{ route('operations.status') }}">View all</a></x-slot:actions>
            <x-table caption="Department assets">
                <thead><tr><th>Asset</th><th>Category</th><th>Holder</th><th>Location</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($assets->take(8) as $asset)
                        <tr>
                            <td><x-asset-cell :asset="$asset" /></td>
                            <td>{{ $asset->category?->name ?? '—' }}</td>
                            <td>{{ $asset->currentEmployee ? trim($asset->currentEmployee->first_name.' '.$asset->currentEmployee->last_name) : 'Available' }}</td>
                            <td>{{ $asset->location?->name ?? '—' }}</td>
                            <td><x-badge :status="$asset->status" /><span class="ui-cell-sub">Condition: {{ ucfirst($asset->condition) }}</span></td>
                        </tr>
                    @empty
                        <x-table.empty colspan="5" title="No assets are currently recorded for this department." />
                    @endforelse
                </tbody>
            </x-table>
        </x-card>

        <x-card title="Recent asset requests" :description="$pendingRequestCount.' pending request(s) from your department.'">
            <x-slot:actions><a class="ui-link" href="{{ route('operations.requests') }}">Review requests</a></x-slot:actions>
            <x-table caption="Recent asset requests">
                <thead><tr><th>Employee</th><th>Request</th><th>Status</th><th>Review</th></tr></thead>
                <tbody>
                    @forelse ($recentRequests as $assetRequest)
                        <tr>
                            <td><span class="ui-cell-main">{{ $assetRequest->requester?->name }}</span><span class="ui-cell-sub">{{ $assetRequest->requester?->email }}</span></td>
                            <td><span class="ui-cell-main">{{ $assetRequest->category?->name ?? 'Any category' }}</span><span class="ui-cell-sub ui-clamp">{{ $assetRequest->business_reason }}</span></td>
                            <td><x-badge :status="$assetRequest->status" /></td>
                            <td><span class="ui-cell-main">{{ $assetRequest->reviewedBy?->name ?? 'Awaiting review' }}</span>@if ($assetRequest->reviewer_remarks)<span class="ui-cell-sub ui-clamp">{{ $assetRequest->reviewer_remarks }}</span>@endif</td>
                        </tr>
                    @empty
                        <x-table.empty colspan="4" title="There are no department requests yet." icon="requests" />
                    @endforelse
                </tbody>
            </x-table>
        </x-card>

        <x-card title="My profile" description="Your account and department details." id="profile">
            <div class="ui-profile">
                <span class="ui-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div><span class="ui-cell-main">{{ $user->name }}</span><span class="ui-cell-sub">Department Manager</span></div>
            </div>
            <dl class="ui-details">
                <div><dt>Email address</dt><dd>{{ $user->email }}</dd></div>
                <div><dt>Department</dt><dd>{{ $profileEmployee?->department?->name ?? $department->name }}</dd></div>
            </dl>
        </x-card>
    </div>
</x-layouts.app>
