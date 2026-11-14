@extends('it-technician.layout')

@section('title', 'IT Reports')
@section('breadcrumb', 'IT reports')
@section('content')
    <section class="page-heading it-page-heading">
        <div><p class="eyebrow">TECHNICAL INSIGHTS</p><h1>IT Reports</h1><p class="page-subtitle">Search, filter, print, or export authorized IT inventory and activity.</p></div>
    </section>

    <section class="general-panel it-panel it-report-filters">
        <form class="viewer-filter-form" method="GET" action="{{ route('it.reports') }}">
            <label>Report<select name="type">@foreach ($reportTypes as $key => $label)<option value="{{ $key }}" @selected($reportType === $key)>{{ $label }}</option>@endforeach</select></label>
            <label class="viewer-search-field">Search<input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Asset code, name, serial, or category"></label>
            <label>From<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
            <label>To<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
            <div class="viewer-filter-actions"><button class="button button-primary" type="submit">Run report</button><a class="button button-secondary" href="{{ route('it.reports', ['type' => $reportType]) }}">Clear</a></div>
        </form>
        <div class="it-report-actions">
            <a class="button button-secondary" href="{{ route('it.reports.export', request()->query()) }}">Export CSV</a>
            <button class="button button-secondary" type="button" onclick="window.print()">Print report</button>
        </div>
    </section>

    <section class="general-panel it-panel" id="report-results">
        <div class="general-panel-heading"><div><p class="eyebrow">REPORT RESULTS</p><h2>{{ $reportTypes[$reportType] }}</h2><p>{{ number_format($rows->total()) }} records</p></div></div>
        <div class="viewer-table-wrap"><table class="viewer-table">
            @if (in_array($reportType, ['department', 'location', 'condition'], true))
                <thead><tr><th>{{ $reportType === 'department' ? 'Department' : ($reportType === 'location' ? 'Location' : 'Condition') }}</th><th>IT assets</th>@if ($reportType === 'department')<th>Assigned</th><th>Available</th>@endif</tr></thead>
                <tbody>@forelse ($rows as $row)<tr><td data-label="Group">{{ $row->label }}</td><td data-label="IT assets">{{ number_format($row->total) }}</td>@if ($reportType === 'department')<td data-label="Assigned">{{ number_format($row->assigned) }}</td><td data-label="Available">{{ number_format($row->available) }}</td>@endif</tr>@empty<tr><td colspan="{{ $reportType === 'department' ? 4 : 2 }}"><div class="general-empty-state"><strong>No report rows found.</strong></div></td></tr>@endforelse</tbody>
            @elseif ($reportType === 'inspections')
                <thead><tr><th>Inspection date</th><th>Asset</th><th>Previous condition</th><th>Updated condition</th><th>Technical notes</th><th>Inspected by</th></tr></thead>
                <tbody>@forelse ($rows as $row)<tr><td data-label="Inspection date">{{ $row->occurred_at?->format('M j, Y H:i') }}</td><td data-label="Asset">{{ $row->asset?->asset_code }} · {{ $row->asset?->name }}</td><td data-label="Previous condition">{{ ucfirst($row->details['previous_condition'] ?? '—') }}</td><td data-label="Updated condition">{{ ucfirst($row->details['updated_condition'] ?? '—') }}</td><td data-label="Technical notes">{{ $row->details['technical_notes'] ?? '—' }}</td><td data-label="Inspected by">{{ $row->user?->name ?? '—' }}</td></tr>@empty<tr><td colspan="6"><div class="general-empty-state"><strong>No inspection records found.</strong></div></td></tr>@endforelse</tbody>
            @elseif ($reportType === 'maintenance')
                <thead><tr><th>Maintenance ID</th><th>Asset</th><th>Problem</th><th>Reported by</th><th>Technician</th><th>Request date</th><th>Status</th><th>Cost</th><th>Completed</th></tr></thead>
                <tbody>@forelse ($rows as $row)<tr><td data-label="Maintenance ID">#{{ $row->id }}</td><td data-label="Asset">{{ $row->asset?->asset_code }} · {{ $row->asset?->name }}</td><td data-label="Problem">{{ $row->description }}</td><td data-label="Reported by">{{ $row->createdBy?->name ?? '—' }}</td><td data-label="Technician">{{ $row->assignedTo?->name ?? 'Unassigned' }}</td><td data-label="Request date">{{ $row->reported_at?->format('M j, Y') }}</td><td data-label="Status">{{ ucwords(str_replace('_', ' ', $row->status)) }}</td><td data-label="Cost">{{ $row->cost ?? '—' }}</td><td data-label="Completed">{{ $row->completed_at?->format('M j, Y') ?? '—' }}</td></tr>@empty<tr><td colspan="9"><div class="general-empty-state"><strong>No maintenance records found.</strong></div></td></tr>@endforelse</tbody>
            @else
                <thead><tr><th>Asset code</th><th>Asset name</th><th>Category</th><th>Serial number</th><th>Department</th><th>Location</th><th>Condition</th><th>Status</th></tr></thead>
                <tbody>@forelse ($rows as $row)<tr><td data-label="Asset code">{{ $row->asset_code }}</td><td data-label="Asset name">{{ $row->name }}</td><td data-label="Category">{{ $row->category?->name ?? '—' }}</td><td data-label="Serial number">{{ $row->serial_number ?? '—' }}</td><td data-label="Department">{{ $row->currentEmployee?->department?->name ?? $row->currentAssignment?->department?->name ?? '—' }}</td><td data-label="Location">{{ $row->location?->name ?? '—' }}</td><td data-label="Condition">{{ ucfirst($row->condition) }}</td><td data-label="Status">{{ ucwords(str_replace('_', ' ', $row->status)) }}</td></tr>@empty<tr><td colspan="8"><div class="general-empty-state"><strong>No IT assets found.</strong></div></td></tr>@endforelse</tbody>
            @endif
        </table></div>
        @if ($rows->hasPages())<div class="viewer-pagination">{{ $rows->links() }}</div>@endif
    </section>
@endsection
