@props(['activities'])

{{-- A short list of asset activities. Expects $activities (AssetActivity with asset and user loaded). --}}
@if ($activities->isEmpty())
    <x-empty-state title="No recent activities yet." message="Business activity appears here as assets are assigned, transferred, returned and disposed." icon="history" />
@else
    <ul class="ui-feed">
        @foreach ($activities as $activity)
            <li>
                <span class="ui-feed-dot" aria-hidden="true"></span>
                <div>
                    <span class="ui-cell-main">{{ \App\Support\ActivityText::description($activity->description, $activity->details) ?: str($activity->action_type)->replace('_', ' ')->title() }}</span>
                    <span class="ui-cell-sub"><span class="ui-code">{{ $activity->asset?->asset_code ?? 'Asset activity' }}</span> · {{ $activity->user?->name ?? 'System' }}</span>
                </div>
                <time datetime="{{ $activity->occurred_at?->toIso8601String() }}" title="{{ $activity->occurred_at?->format('M j, Y H:i') }}">{{ $activity->occurred_at?->diffForHumans() ?? 'Unknown time' }}</time>
            </li>
        @endforeach
    </ul>
@endif
