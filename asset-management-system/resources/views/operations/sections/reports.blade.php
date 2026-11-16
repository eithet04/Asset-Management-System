@php
    $reportTypes = $role === 'department_manager'
        ? ['assets' => 'Department asset register', 'employee_allocation' => 'Employee asset allocation', 'available' => 'Available assets', 'movements' => 'Asset movement history', 'department_summary' => 'Department asset summary']
        : ['assets' => 'Asset register', 'assignments' => 'Assignments', 'available' => 'Available assets', 'department' => 'By department', 'location' => 'By location', 'category' => 'By category', 'movements' => 'Movement history'];
@endphp

<x-page-header :title="$pageTitle" :description="$descriptions['reports']">
    <x-slot:actions>
        <a class="ui-btn ui-btn-secondary" href="{{ route('operations.reports', ['type' => $reportType, 'download' => 'pdf']) }}" target="_blank" rel="noopener"><x-icon name="download" /> Export PDF</a>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<nav class="ui-tabs" aria-label="Report types">
    @foreach ($reportTypes as $type => $label)
        <a href="{{ route('operations.reports', ['type' => $type]) }}" @if ($reportType === $type) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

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
        @if (in_array($reportType, ['assignments', 'employee_allocation'], true))
            <thead><tr><th>Asset</th><th>Employee</th><th>Assigned</th><th>Returned</th></tr></thead>
            <tbody>
                @forelse ($reportRows as $row)
                    <tr>
                        <td><span class="ui-cell-main">{{ $row->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $row->asset?->asset_code }}</span></td>
                        <td><span class="ui-cell-main">{{ $formatName($row->employee) }}</span><span class="ui-cell-sub">{{ $row->department?->name ?? 'No department' }}</span></td>
                        <td><span class="ui-cell-main">{{ $row->assigned_at?->format('M j, Y') }}</span><span class="ui-cell-sub">by {{ $row->assignedBy?->name ?? '—' }}</span></td>
                        <td>@if ($row->closed_at){{ $row->closed_at->format('M j, Y') }}@else<x-badge tone="primary">Active</x-badge>@endif</td>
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
                        <td>{{ \App\Support\ActivityText::description($row->description) }}</td>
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
            <thead><tr><th>Asset</th><th>Category</th><th>Location</th><th>Holder</th><th>Status</th><th>Condition</th></tr></thead>
            <tbody>
                @forelse ($reportRows as $row)
                    <tr>
                        <td><span class="ui-cell-main">{{ $row->name }}</span><span class="ui-cell-sub ui-code">{{ $row->asset_code }}</span></td>
                        <td>{{ $row->category?->name }}</td>
                        <td>{{ $row->location?->name ?? '—' }}</td>
                        <td>{{ $formatName($row->currentEmployee) ?? '—' }}</td>
                        <td><x-badge :status="$row->status" /></td>
                        <td>{{ ucfirst($row->condition) }}</td>
                    </tr>
                @empty
                    <x-table.empty colspan="6" title="No assets found." />
                @endforelse
            </tbody>
        @endif
        <x-slot:footer>@if ($reportRows){{ $reportRows->links() }}@endif</x-slot:footer>
    </x-table>
@endif
