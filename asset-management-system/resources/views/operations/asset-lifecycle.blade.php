<x-layouts.app title="Asset lifecycle">
    <div class="ui-page">
        <x-page-header title="Asset lifecycle" :description="$asset->asset_code.' · '.$asset->name">
            <x-slot:actions><a class="ui-btn ui-btn-secondary" href="{{ url()->previous() }}">Back</a></x-slot:actions>
        </x-page-header>
        <section class="ui-card lifecycle-summary" aria-label="Current asset details">
            <div><span>Asset</span><strong>{{ $asset->asset_code }} · {{ $asset->name }}</strong></div>
            <div><span>Brand / model</span><strong>{{ $asset->brandMaster?->name ?? $asset->brand ?? '—' }} · {{ $asset->model ?: '—' }}</strong></div>
            <div><span>Status / condition</span><strong>{{ str($asset->display_status)->headline() }} · {{ ucfirst(str_replace('_', ' ', $asset->condition)) }}</strong></div>
            <div><span>Location</span><strong>{{ $asset->location?->name ?? '—' }}</strong></div>
            <div><span>Current assignment</span><strong>{{ $asset->currentAssignment?->holderLabel() ?? 'Unassigned' }}</strong></div>
            <div><span>Purchase date</span><strong>{{ $asset->purchaseRecord?->purchaseMaster?->received_at?->format('M j, Y') ?? $asset->purchase_date?->format('M j, Y') ?? '—' }}</strong></div>
        </section>
        <form class="ui-card lifecycle-filters" method="GET" action="{{ route('assets.lifecycle', $asset) }}" aria-label="Filter timeline">
            <label class="ui-field"><span class="ui-label">Event type</span><select class="ui-control" name="type"><option value="">All events</option>@foreach ($types as $type)<option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ str($type)->replace('_', ' ')->title() }}</option>@endforeach</select></label>
            <label class="ui-field"><span class="ui-label">From</span><input class="ui-control" type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
            <label class="ui-field"><span class="ui-label">To</span><input class="ui-control" type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
            <label class="ui-field"><span class="ui-label">User</span><select class="ui-control" name="user_id"><option value="">All users</option>@foreach ($users as $user)<option value="{{ $user->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="ui-field"><span class="ui-label">Status</span><select class="ui-control" name="status"><option value="">All statuses</option>@foreach (['available', 'assigned', 'disposed'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ str($status)->headline() }}</option>@endforeach</select></label>
            <div class="lifecycle-filter-actions"><button class="ui-btn ui-btn-primary" type="submit">Apply</button><a class="ui-btn ui-btn-ghost" href="{{ route('assets.lifecycle', $asset) }}">Clear</a></div>
        </form>
        <section class="ui-card lifecycle-panel" aria-labelledby="timeline-title">
            <div class="lifecycle-panel-head"><h2 id="timeline-title">Timeline</h2><span>{{ number_format($events->total()) }} events</span></div>
            @forelse ($events as $event)
                @php($eventIcon = match (true) { $event['type'] === 'purchased' => 'purchases', $event['type'] === 'registered' => 'assets', str_starts_with($event['type'], 'maintenance_') => 'maintenance', str_contains($event['type'], 'verified') => 'inspection', $event['type'] === 'status_changed' => 'status', default => 'history' })
                <article class="lifecycle-event">
                    <span class="lifecycle-dot" aria-hidden="true"><x-icon :name="$eventIcon" /></span>
                    <div class="lifecycle-event-content">
                        <div class="lifecycle-event-head"><h3>{{ $event['title'] }}</h3><time datetime="{{ $event['date']?->toIso8601String() }}">{{ $event['date']?->format('M j, Y · g:i A') ?? 'Date unavailable' }}</time></div>
                        @if ($event['description'])<p>{{ $event['description'] }}</p>@endif
                        @if ($event['details'])<p class="lifecycle-meta">{{ implode(' · ', array_filter($event['details'])) }}</p>@endif
                        <span class="lifecycle-user">{{ $event['user'] }}</span>
                    </div>
                </article>
            @empty
                <x-empty-state title="No lifecycle events match these filters." message="Change the filters to see more of this asset's history." icon="history" />
            @endforelse
            <div class="lifecycle-pagination">{{ $events->links() }}</div>
        </section>
    </div>
    <style>
        .lifecycle-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 18px; margin-bottom: 20px; padding: 20px; }
        .lifecycle-summary > div { display: grid; gap: 4px; min-width: 0; }
        .lifecycle-summary span, .lifecycle-user { color: var(--color-muted); font-size: var(--text-xs); }
        .lifecycle-summary strong { overflow-wrap: anywhere; color: var(--color-ink); font-size: var(--text-sm); }
        .lifecycle-filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(145px, 1fr)); align-items: end; gap: 12px; margin-bottom: 20px; padding: 18px; }
        .lifecycle-filter-actions { display: flex; gap: 6px; }
        .lifecycle-panel { padding: 22px; }
        .lifecycle-panel-head, .lifecycle-event-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; }
        .lifecycle-panel-head { margin-bottom: 20px; }
        .lifecycle-panel-head h2 { margin: 0; font-size: var(--text-lg); }
        .lifecycle-panel-head span, .lifecycle-event time { color: var(--color-muted); font-size: var(--text-xs); }
        .lifecycle-event { display: grid; grid-template-columns: 28px minmax(0, 1fr); gap: 12px; }
        .lifecycle-event:not(:last-of-type) .lifecycle-event-content { border-bottom: 1px solid var(--color-border); }
        .lifecycle-dot { display: grid; width: 28px; height: 28px; place-items: center; border-radius: 50%; color: var(--color-primary); background: var(--color-primary-soft); }
        .lifecycle-dot .icon { width: 15px; height: 15px; }
        .lifecycle-event-content { min-width: 0; padding-bottom: 18px; margin-bottom: 18px; }
        .lifecycle-event h3 { margin: 0; color: var(--color-ink); font-size: var(--text-base); }
        .lifecycle-event p { margin: 6px 0 0; color: var(--color-ink); font-size: var(--text-sm); }
        .lifecycle-event .lifecycle-meta { color: var(--color-muted); }
        .lifecycle-user { display: inline-block; margin-top: 8px; }
        .lifecycle-pagination { padding-top: 8px; }
        @media (max-width: 600px) { .lifecycle-event-head { align-items: flex-start; flex-direction: column; gap: 3px; } .lifecycle-panel { padding: 16px; } }
    </style>
</x-layouts.app>
