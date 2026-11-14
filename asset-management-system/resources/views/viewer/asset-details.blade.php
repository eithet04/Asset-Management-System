@extends('viewer.layout')

@section('title', 'Asset details')
@section('breadcrumb', 'Asset details')

@section('content')
    <section class="page-heading general-welcome">
        <div><p class="eyebrow">ASSET RECORD</p><h1>{{ $asset->name }}</h1><p class="page-subtitle">{{ $asset->asset_code }} · {{ $asset->category?->name ?? 'Uncategorized' }}</p></div>
        <a class="button button-secondary" href="{{ route('viewer.dashboard') }}#asset-overview">← Back to overview</a>
    </section>

    <section class="general-panel viewer-panel">
        <div class="general-panel-heading"><div><p class="eyebrow">PERMITTED INFORMATION</p><h2>Asset details</h2><p>Information shown here is limited by your viewer access permissions.</p></div><span class="viewer-status viewer-status-{{ $asset->status }}">{{ ucwords(str_replace('_', ' ', $asset->status)) }}</span></div>
        <dl class="viewer-detail-grid">
            <div><dt>Asset code</dt><dd>{{ $asset->asset_code }}</dd></div>
            <div><dt>Asset name</dt><dd>{{ $asset->name }}</dd></div>
            <div><dt>Category</dt><dd>{{ $asset->category?->name ?? '—' }}</dd></div>
            @if ($canViewSensitiveDetails)<div><dt>Serial number</dt><dd>{{ $asset->serial_number ?: '—' }}</dd></div>@endif
            @if ($canViewSensitiveDetails)<div><dt>Purchase date</dt><dd>{{ $asset->purchase_date?->format('M j, Y') ?? '—' }}</dd></div>@endif
            <div><dt>Department</dt><dd>{{ $departmentName ?? '—' }}</dd></div>
            <div><dt>Location</dt><dd>{{ $asset->location?->name ?? '—' }}</dd></div>
            <div><dt>Current condition</dt><dd><span class="viewer-condition viewer-condition-{{ $asset->condition }}">{{ ucfirst($asset->condition) }}</span></dd></div>
            <div><dt>Current status</dt><dd><span class="viewer-status viewer-status-{{ $asset->status }}">{{ ucwords(str_replace('_', ' ', $asset->status)) }}</span></dd></div>
            @if ($canViewCurrentHolder)<div><dt>Current holder</dt><dd>{{ $asset->currentEmployee?->user?->name ?? 'Unassigned' }}</dd></div>@endif
        </dl>
    </section>

    @if ($canViewHistory)
        <section class="general-panel viewer-panel">
            <div class="general-panel-heading"><div><p class="eyebrow">AUDIT TRAIL</p><h2>Asset history</h2><p>Status and condition changes recorded for this asset.</p></div></div>
            @if ($asset->statusHistories->isNotEmpty())
                <ol class="viewer-history-list">
                    @foreach ($asset->statusHistories as $history)
                        <li><span class="viewer-history-marker" aria-hidden="true"></span><div><strong>{{ ucwords(str_replace('_', ' ', $history->new_status)) }} · {{ ucfirst($history->new_condition) }}</strong><p>{{ ucfirst(str_replace('_', ' ', $history->old_status)) }} / {{ ucfirst($history->old_condition) }} → {{ ucfirst(str_replace('_', ' ', $history->new_status)) }} / {{ ucfirst($history->new_condition) }}</p>@if ($history->remarks)<p>{{ $history->remarks }}</p>@endif<time>{{ $history->changed_at?->format('M j, Y · g:i A') }}</time></div></li>
                    @endforeach
                </ol>
            @elseif ($asset->activities->isNotEmpty())
                <ol class="viewer-history-list">
                    @foreach ($asset->activities as $activity)
                        <li><span class="viewer-history-marker" aria-hidden="true"></span><div><strong>{{ ucfirst(str_replace('_', ' ', $activity->action_type)) }}</strong><p>{{ $activity->description ?: 'Asset activity recorded.' }}</p><time>{{ $activity->occurred_at?->format('M j, Y · g:i A') }}</time></div></li>
                    @endforeach
                </ol>
            @else
                <div class="general-empty-state"><strong>No asset history is available.</strong><p>New asset activity will appear here when recorded.</p></div>
            @endif
        </section>
    @endif
@endsection
