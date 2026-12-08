@php
    $reportTypes = $role === 'department_manager'
        ? ['assets' => 'Department asset register', 'employee_allocation' => 'Employee asset allocation', 'available' => 'Available assets', 'movements' => 'Asset movement history', 'department_summary' => 'Department asset summary']
        : ['assets' => 'Asset inventory', 'current_assignments' => 'Current assignments', 'assignments' => 'Assignment history', 'available' => 'Available assets', 'status_condition' => 'Status / condition summary', 'disposals' => 'Disposal records', 'department' => 'By department', 'location' => 'By location', 'category' => 'By item', 'movements' => 'Asset activity history'];
    $chartRows = $reportType === 'department_summary' ? collect() : $reportRows->getCollection();
    $chartTitle = match ($reportType) {
        'department_summary' => 'Department overview',
        'department', 'location', 'category' => 'Assets by '.($reportType === 'category' ? 'item' : $reportType),
        'assignments', 'current_assignments', 'employee_allocation' => 'Assignment types',
        'status_condition' => 'Status and condition',
        'disposals' => 'Disposal methods',
        'movements' => 'Movement types',
        default => 'Asset status',
    };
    $chartItems = match ($reportType) {
        'department_summary' => collect($departmentSummary)->except('department')->mapWithKeys(fn ($value, $key) => [ucfirst(str_replace('_', ' ', $key)) => (int) $value]),
        'department', 'location', 'category' => $chartRows->mapWithKeys(fn ($row) => [$row->name => (int) ($reportType === 'department' ? $row->assigned_assets_count : $row->assets_count)]),
        'assignments', 'current_assignments', 'employee_allocation' => $chartRows->countBy(fn ($row) => ucfirst($row->assignment_type ?? 'employee')),
        'status_condition' => $chartRows->mapWithKeys(fn ($row) => [str($row->status)->headline().' / '.str($row->condition)->headline() => (int) $row->asset_count]),
        'disposals' => $chartRows->countBy(fn ($row) => ucfirst($row->method ?? 'Not recorded')),
        'movements' => $chartRows->countBy(fn ($row) => ucfirst(str_replace('_', ' ', $row->action_type))),
        default => $chartRows->countBy(fn ($row) => ucfirst(str_replace('_', ' ', $row->display_status))),
    };
    $chartItems = $chartItems->sortDesc()->take(6);
    $chartMaximum = max(1, (int) $chartItems->max());
@endphp

<x-page-header :title="$pageTitle" :description="$descriptions['reports']">
    <x-slot:actions>
        <a class="ui-btn ui-btn-secondary" href="{{ route('operations.reports', ['type' => $reportType, 'download' => 'pdf']) }}" target="_blank" rel="noopener"><x-icon name="download" /> Export PDF</a>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<section class="report-overview" aria-label="Report overview">
    <div class="report-overview-copy"><span class="report-eyebrow">REPORT VIEW</span><h2>{{ $reportTypes[$reportType] ?? 'Report' }}</h2><p>Explore the breakdown below, review the detailed records, or export this report as a PDF.</p></div>
    <div class="report-overview-count"><strong>{{ $reportType === 'department_summary' ? count($departmentSummary) - 1 : number_format($reportRows->total()) }}</strong><span>{{ $reportType === 'department_summary' ? 'summary measures' : 'records' }}</span></div>
</section>

<nav class="ui-tabs" aria-label="Report types">
    @foreach ($reportTypes as $type => $label)
        <a href="{{ route('operations.reports', ['type' => $type]) }}" @if ($reportType === $type) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

<section class="report-chart ui-card" aria-labelledby="report-chart-title">
    <div class="report-chart-heading"><div><h2 id="report-chart-title">{{ $chartTitle }}</h2><p>{{ $reportType === 'department_summary' ? 'Current summary' : 'Breakdown of records shown on this page' }}</p></div><span class="report-chart-total">{{ $chartItems->sum() }} total</span></div>
    @if ($chartItems->isEmpty())
        <p class="report-chart-empty">No data to chart yet.</p>
    @else
        <div class="report-chart-bars">
            @foreach ($chartItems as $label => $value)
                <div class="report-chart-row">
                    <span class="report-chart-label" title="{{ $label }}">{{ $label }}</span>
                    <div class="report-chart-track" role="img" aria-label="{{ $label }}: {{ $value }}"><span style="width: {{ round($value / $chartMaximum * 100, 1) }}%"></span></div>
                    <strong>{{ number_format($value) }}</strong>
                </div>
            @endforeach
        </div>
    @endif
</section>

@if ($reportType === 'department_summary')
    <section class="ui-stat-grid" aria-label="Department asset summary">
        @foreach ($departmentSummary as $metric => $value)
            @if ($metric !== 'department')
                <x-stat-card :label="ucfirst(str_replace('_', ' ', $metric))" :value="$value" />
            @endif
        @endforeach
    </section>
@else
    <x-table :caption="$reportTypes[$reportType] ?? 'Report'">
        @if ($reportType === 'status_condition')
            <thead><tr><th>Status</th><th>Condition</th><th>Assets</th></tr></thead>
            <tbody>
                @forelse ($reportRows as $row)
                    <tr><td><x-badge :status="$row->display_status" /></td><td><x-badge :status="$row->condition" /></td><td>{{ number_format($row->asset_count) }}</td></tr>
                @empty
                    <x-table.empty colspan="3" title="No assets found." />
                @endforelse
            </tbody>
        @elseif ($reportType === 'disposals')
            <thead><tr><th>Asset</th><th>Reason</th><th>Method</th><th>Disposal date</th><th>Performed by</th></tr></thead>
            <tbody>
                @forelse ($reportRows as $row)
                    <tr>
                        <td><a class="ui-cell-main" href="{{ route('assets.lifecycle', $row->asset_id) }}">{{ $row->asset?->asset_code }} · {{ $row->asset?->name }}</a></td>
                        <td>{{ $row->reason }}</td><td>{{ ucfirst($row->method ?? 'Not recorded') }}</td>
                        <td>{{ $row->disposed_at?->format('M j, Y H:i') }}</td><td>{{ $row->performedBy?->name ?? $row->reviewedBy?->name ?? 'Not recorded' }}</td>
                    </tr>
                @empty
                    <x-table.empty colspan="5" title="No disposal records." />
                @endforelse
            </tbody>
        @elseif (in_array($reportType, ['assignments', 'current_assignments', 'employee_allocation'], true))
            <thead><tr><th>Asset</th><th>Assigned to</th><th>Assigned</th><th>Assignment closed</th></tr></thead>
            <tbody>
                @forelse ($reportRows as $row)
                    <tr>
                        <td><a class="ui-cell-main" href="{{ route('assets.lifecycle', $row->asset_id) }}">{{ $row->asset?->name }}</a><span class="ui-cell-sub ui-code">{{ $row->asset?->asset_code }}</span></td>
                        <td><span class="ui-cell-main">{{ $row->holderLabel() }}</span><span class="ui-cell-sub">{{ ucfirst($row->assignment_type ?? 'employee') }} assignment</span>@if ($reportType === 'assignments' && $row->previousAssignment)<span class="ui-cell-sub">Transferred from {{ $row->previousAssignment->holderLabel() }}</span>@endif</td>
                        <td><span class="ui-cell-main">{{ $row->assigned_at?->format('M j, Y H:i') }}</span><span class="ui-cell-sub">by {{ $row->assignedBy?->name ?? '—' }}</span></td>
                        <td>@if ($row->closed_at){{ $row->closed_at->format('M j, Y H:i') }}@else<x-badge tone="primary">Active</x-badge>@endif @if ($reportType === 'assignments' && $row->assetReturn)<span class="ui-cell-sub">Returned {{ $row->assetReturn->returned_at?->format('M j, Y H:i') }} to {{ $row->assetReturn->returnLocation?->name }}</span>@endif</td>
                    </tr>
                @empty
                    <x-table.empty colspan="4" title="No assignment records." />
                @endforelse
            </tbody>
        @elseif ($reportType === 'movements')
            <thead><tr><th>Date</th><th>Asset</th><th>Action</th><th>Description</th></tr></thead>
            <tbody>
                @forelse ($reportRows as $row)
                    <tr>
                        <td><span class="ui-cell-main">{{ $row->occurred_at?->format('M j, Y') }}</span><span class="ui-cell-sub">{{ $row->occurred_at?->format('H:i') }}</span></td>
                        <td><span class="ui-cell-main">{{ $row->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $row->asset?->asset_code }}</span></td>
                        <td><span class="ui-cell-main">{{ ucfirst(str_replace('_', ' ', $row->action_type)) }}</span><span class="ui-cell-sub">{{ $row->user?->name ?? 'System' }}</span></td>
                        <td>{{ \App\Support\ActivityText::description($row->description, $row->details) }}<span class="ui-cell-sub">{{ $row->referenceLabel() }} · {{ $row->previous_status }} → {{ $row->new_status }} · {{ $row->previous_condition }} → {{ $row->new_condition }}</span></td>
                    </tr>
                @empty
                    <x-table.empty colspan="4" title="No asset movements found." />
                @endforelse
            </tbody>
        @elseif (in_array($reportType, ['department', 'location', 'category'], true))
            <thead><tr><th>{{ ucfirst($reportType) }}</th><th class="ui-col-num">{{ $reportType === 'department' ? 'Current assignments' : 'Assets' }}</th></tr></thead>
            <tbody>
                @forelse ($reportRows as $row)
                    <tr><td>{{ $row->name }}</td><td class="ui-col-num">{{ $reportType === 'department' ? $row->assigned_assets_count : $row->assets_count }}</td></tr>
                @empty
                    <x-table.empty colspan="2" title="No group records found." />
                @endforelse
            </tbody>
        @else
            <thead><tr><th>Asset</th><th>Item</th><th>Location</th><th>Holder</th><th>Status</th><th>Condition</th></tr></thead>
            <tbody>
                @forelse ($reportRows as $row)
                    <tr>
                        <td><a class="ui-cell-main" href="{{ route('assets.lifecycle', $row->id) }}">{{ $row->name }}</a><span class="ui-cell-sub ui-code">{{ $row->asset_code }}</span></td>
                        <td><span class="ui-cell-main">{{ $row->category?->name }}</span><span class="ui-cell-sub">{{ $row->brandMaster?->name ?? $row->brand ?? '—' }}</span></td>
                        <td>{{ $row->location?->name ?? '—' }}</td>
                        <td>{{ $row->currentAssignment?->holderLabel() ?? $formatName($row->currentEmployee) ?? '—' }}</td>
                        <td><x-badge :status="$row->display_status" /></td>
                        <td>{{ ucfirst(str_replace('_', ' ', $row->condition)) }}</td>
                    </tr>
                @empty
                    <x-table.empty colspan="6" title="No assets found." />
                @endforelse
            </tbody>
        @endif
        <x-slot:footer>@if ($reportRows){{ $reportRows->links() }}@endif</x-slot:footer>
    </x-table>
@endif
