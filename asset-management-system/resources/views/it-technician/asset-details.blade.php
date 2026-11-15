@extends('it-technician.layout')

@section('title', 'IT Asset Details')
@section('breadcrumb', 'Asset details')
@section('content')
    <section class="page-heading it-page-heading">
        <div><p class="eyebrow">IT ASSET DETAILS</p><h1>{{ $asset->name }}</h1><p class="page-subtitle">{{ $asset->asset_code }} · {{ $asset->category?->name }}</p></div>
        <a class="button button-secondary" href="{{ route('it.dashboard') }}#asset-overview">← Back to IT assets</a>
    </section>

    <section class="general-panel it-panel">
        <div class="general-panel-heading"><div><p class="eyebrow">GENERAL INFORMATION</p><h2>Asset record</h2></div></div>
        <dl class="it-detail-grid">
            <div><dt>Asset code</dt><dd>{{ $asset->asset_code }}</dd></div>
            <div><dt>Asset name</dt><dd>{{ $asset->name }}</dd></div>
            <div><dt>Category</dt><dd>{{ $asset->category?->name ?? '—' }}</dd></div>
            @if ($canViewSensitiveDetails)<div><dt>Serial number</dt><dd>{{ $asset->serial_number ?? '—' }}</dd></div>@endif
            <div><dt>Department</dt><dd>{{ $departmentName ?? '—' }}</dd></div>
            <div><dt>Location</dt><dd>{{ $asset->location?->name ?? '—' }}</dd></div>
            @if ($canViewCurrentHolder)<div><dt>Current holder</dt><dd>{{ $asset->currentEmployee ? trim($asset->currentEmployee->first_name.' '.$asset->currentEmployee->last_name) : '—' }}</dd></div>@endif
            @if ($canViewSensitiveDetails)<div><dt>Purchase date</dt><dd>{{ $asset->purchase_date?->format('M j, Y') ?? '—' }}</dd></div>@endif
        </dl>
    </section>

    <section class="general-panel it-panel">
        <div class="general-panel-heading"><div><p class="eyebrow">TECHNICAL INFORMATION</p><h2>Condition and status</h2></div></div>
        <dl class="it-detail-grid">
            <div><dt>Current condition</dt><dd><span class="viewer-condition viewer-condition-{{ $asset->condition }}">{{ ucfirst($asset->condition) }}</span></dd></div>
            <div><dt>Current status</dt><dd><span class="viewer-status viewer-status-{{ $asset->status }}">{{ ucwords(str_replace('_', ' ', $asset->status)) }}</span></dd></div>
            <div><dt>Last inspection</dt><dd>{{ $lastInspection?->occurred_at?->format('M j, Y H:i') ?? 'No inspection recorded' }}</dd></div>
            <div><dt>Last technical note</dt><dd>{{ $lastInspection?->details['technical_notes'] ?? '—' }}</dd></div>
        </dl>
        <div class="it-inspection-form-wrap" id="inspect">
            <h3>Record technical inspection</h3>
            <p>Every inspection is retained in asset history. Asset status cannot be changed from this form.</p>
            <form class="management-create-form" method="POST" action="{{ route('it.inspections.store', $asset) }}">
                @csrf
                <label class="form-field">Updated condition<select name="condition" required>@foreach (['good', 'fair', 'poor'] as $condition)<option value="{{ $condition }}" @selected(old('condition', $asset->condition) === $condition)>{{ ucfirst($condition) }}</option>@endforeach</select></label>
                <label class="form-field it-notes-field">Technical notes / reason<textarea name="technical_notes" rows="3" maxlength="5000" required>{{ old('technical_notes') }}</textarea></label>
                <button class="button button-primary" type="submit" data-confirm="Record this technical inspection?" data-confirm-title="Record inspection?" data-confirm-button="Record inspection" data-confirm-tone="primary">Save inspection</button>
            </form>
        </div>
    </section>

    @if ($canViewHistory)
    <section class="general-panel it-panel" id="asset-history">
        <div class="general-panel-heading"><div><p class="eyebrow">AUDIT TRAIL</p><h2>Technical and asset history</h2><p>Inspection, maintenance, registration, and other permitted events for this asset.</p></div></div>
        <div class="viewer-table-wrap"><table class="viewer-table">
            <thead><tr><th>Date</th><th>Event</th><th>Details</th><th>Recorded by</th></tr></thead>
            <tbody>
                @forelse ($historyRows as $history)
                    <tr><td data-label="Date">{{ $history['date']?->format('M j, Y H:i') }}</td><td data-label="Event">{{ ucwords($history['event']) }}</td><td data-label="Details">{{ is_array($history['details']) ? implode(' · ', $history['details']) : $history['details'] }}</td><td data-label="Recorded by">{{ $history['user'] ?? '—' }}</td></tr>
                @empty
                    <tr><td colspan="4"><div class="general-empty-state"><strong>No history recorded for this asset.</strong></div></td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>
    @endif
@endsection
