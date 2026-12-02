<x-layouts.app title="Asset lifecycle">
    <div class="ui-page">
        <x-page-header title="Asset lifecycle" :description="$asset->asset_code.' · '.$asset->name">
            <x-slot:actions><a class="ui-btn ui-btn-secondary" href="{{ url()->previous() }}"><x-icon name="chevron-left" /> Back</a></x-slot:actions>
        </x-page-header>
        <section class="ui-card lifecycle-summary" aria-label="Current asset details">
            <div class="lifecycle-identity">
                <span class="lifecycle-asset-icon" aria-hidden="true"><x-icon name="assets" /></span>
                <div class="lifecycle-identity-text">
                    <span class="lifecycle-eyebrow">Asset overview</span>
                    <h2>{{ $asset->name }}</h2>
                    <span class="lifecycle-asset-code">{{ $asset->asset_code }}</span>
                </div>
                <div class="lifecycle-state" aria-label="Status and condition">
                    <x-badge :status="$asset->display_status" />
                    <x-badge :status="$asset->condition" />
                </div>
            </div>
            <dl class="lifecycle-details">
                <div class="lifecycle-detail">
                    <span class="lifecycle-detail-icon" aria-hidden="true"><x-icon name="categories" /></span>
                    <div><dt>Brand / model</dt><dd>{{ $asset->brandMaster?->name ?? $asset->brand ?? '—' }}<span class="lifecycle-secondary-value">{{ $asset->model ?: 'Model not recorded' }}</span></dd></div>
                </div>
                <div class="lifecycle-detail">
                    <span class="lifecycle-detail-icon" aria-hidden="true"><x-icon name="people" /></span>
                    <div><dt>Current assignment</dt><dd>{{ $asset->currentAssignment?->holderLabel() ?? 'Unassigned' }}</dd></div>
                </div>
                <div class="lifecycle-detail">
                    <span class="lifecycle-detail-icon" aria-hidden="true"><x-icon name="locations" /></span>
                    <div><dt>Location</dt><dd>{{ $asset->location?->name ?? 'No location recorded' }}</dd></div>
                </div>
                <div class="lifecycle-detail">
                    <span class="lifecycle-detail-icon" aria-hidden="true"><x-icon name="purchases" /></span>
                    <div><dt>Purchase date</dt><dd>{{ $asset->purchaseRecord?->purchaseMaster?->received_at?->format('M j, Y') ?? $asset->purchase_date?->format('M j, Y') ?? 'Not recorded' }}</dd></div>
                </div>
            </dl>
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
            <div class="lifecycle-panel-head">
                <div>
                    <h2 id="timeline-title">Asset activities</h2>
                    <p>Business transactions and lifecycle state changes. Record-level create, update, and delete audit remains in Audit Logs.</p>
                </div>
                <span>{{ number_format($events->total()) }} events</span>
            </div>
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
        .lifecycle-summary { margin-bottom: 24px; padding: 0; overflow: hidden; }
        .lifecycle-identity { display: flex; align-items: center; gap: 16px; padding: 26px 28px; background: linear-gradient(110deg, var(--color-primary-soft), transparent 75%); border-bottom: 1px solid var(--color-border); }
        .lifecycle-asset-icon { display: grid; place-items: center; flex: 0 0 56px; height: 56px; border: 1px solid var(--color-border); border-radius: 16px; color: var(--color-primary); background: var(--color-primary-soft); }
        .lifecycle-asset-icon .icon { width: 28px; height: 28px; }
        .lifecycle-identity-text { min-width: 0; }
        .lifecycle-eyebrow { color: var(--color-muted); font-size: 10px; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; }
        .lifecycle-identity h2 { margin: 4px 0 6px; color: var(--color-ink); font-size: clamp(18px, 2vw, 24px); line-height: 1.25; letter-spacing: -.025em; overflow-wrap: anywhere; }
        .lifecycle-asset-code { color: var(--color-muted); font-size: var(--text-xs); font-variant-numeric: tabular-nums; }
        .lifecycle-state { display: flex; flex-wrap: wrap; gap: 8px; margin-left: auto; padding-left: 16px; }
        .lifecycle-details { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin: 0; padding: 24px 28px; gap: 24px; }
        .lifecycle-detail { display: flex; align-items: flex-start; gap: 10px; min-width: 0; }
        .lifecycle-detail > div { min-width: 0; }
        .lifecycle-detail-icon { color: var(--color-muted); padding-top: 1px; }
        .lifecycle-detail-icon .icon { width: 17px; height: 17px; }
        .lifecycle-detail dt { margin-bottom: 7px; color: var(--color-muted); font-size: var(--text-xs); }
        .lifecycle-detail dd { margin: 0; color: var(--color-ink); font-size: var(--text-sm); font-weight: 600; line-height: 1.5; overflow-wrap: anywhere; }
        .lifecycle-secondary-value { display: block; margin-top: 2px; color: var(--color-muted); font-size: var(--text-xs); font-weight: 400; }
        .lifecycle-user { color: var(--color-muted); font-size: var(--text-xs); }
        @media (max-width: 1000px) { .lifecycle-details { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 600px) { .lifecycle-identity { flex-wrap: wrap; padding: 20px; gap: 12px; } .lifecycle-state { width: 100%; margin-left: 68px; padding-left: 0; } .lifecycle-details { padding: 20px; gap: 24px 16px; } }
        @media (max-width: 380px) { .lifecycle-details { grid-template-columns: 1fr; } .lifecycle-state { margin-left: 0; } }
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
