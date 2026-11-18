@php
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening');
@endphp

<x-layouts.app title="Dashboard" section="Workspace">
    <div class="ui-page">
        <x-page-header :title="'Good '.$greeting.', '.auth()->user()->name" description="Assets, approvals and work waiting for you across the company.">
            <x-slot:actions>
                <a class="ui-btn ui-btn-secondary" href="{{ route('operations.reports') }}"><x-icon name="reports" /> Reports</a>
                <a class="ui-btn ui-btn-primary" href="{{ route('operations.assignments') }}#assign-asset"><x-icon name="plus" /> Assign asset</a>
            </x-slot:actions>
        </x-page-header>

        <x-flash-messages />

        <section class="ui-stat-grid" aria-label="Waiting for you">
            <x-stat-card label="Pending requests" :value="$pendingRequestCount" icon="requests" tone="warning" hint="Waiting for a decision" :href="route('operations.requests')" />
            <x-stat-card label="Open maintenance" :value="$openMaintenanceCount" icon="maintenance" tone="info" hint="Requested or in progress" :href="route('operations.maintenance')" />
            <x-stat-card label="Pending disposals" :value="$pendingDisposalCount" icon="disposals" tone="danger" hint="Waiting for approval" :href="route('operations.disposals')" />
            <x-stat-card label="Warranties expiring" :value="$expiringWarrantyCount" icon="warranties" tone="neutral" hint="In the next 30 days" :href="route('operations.warranties')" />
        </section>

        <div class="ui-split">
            <x-card title="Assets by status" :description="number_format($statusCounts->sum()).' assets in the register.'">
                <x-slot:actions><a class="ui-link" href="{{ route('operations.status') }}">Status & condition</a></x-slot:actions>
                <x-status-meters :counts="$statusCounts" />
            </x-card>

            <x-card title="Requests awaiting admin review" description="The newest pending asset requests.">
                <x-slot:actions><a class="ui-link" href="{{ route('operations.requests') }}">View request list</a></x-slot:actions>
                @if ($pendingRequests->isEmpty())
                    <x-empty-state title="No pending requests." message="New asset requests appear here." icon="requests" />
                @else
                    <ul class="ui-feed">
                        @foreach ($pendingRequests as $assetRequest)
                            <li>
                                <span class="ui-feed-dot" aria-hidden="true"></span>
                                <div>
                                    <span class="ui-cell-main">{{ $assetRequest->requester?->name }} · {{ $assetRequest->category?->name ?? 'Any category' }}</span>
                                    <span class="ui-cell-sub ui-clamp">{{ $assetRequest->business_reason }}</span>
                                </div>
                                <time datetime="{{ $assetRequest->created_at?->toIso8601String() }}">{{ $assetRequest->created_at?->diffForHumans() }}</time>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        <x-card title="Recent activities" description="Latest registrations, assignments, returns, transfers and status changes.">
            <x-slot:actions><a class="ui-link" href="{{ route('operations.history') }}">View all history</a></x-slot:actions>
            <x-activity-feed :activities="$recentActivities" />
        </x-card>
    </div>
</x-layouts.app>
