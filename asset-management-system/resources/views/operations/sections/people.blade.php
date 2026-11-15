<x-page-header :title="$pageTitle" :description="$descriptions['people']" />

<x-flash-messages />

<x-table caption="Employee asset register">
    <thead><tr><th>Employee</th><th>Department</th><th class="ui-col-num">Assets</th><th>Assigned assets</th></tr></thead>
    <tbody>
        @forelse ($employees as $employee)
            <tr>
                <td><span class="ui-cell-main">{{ $formatName($employee) }}</span><span class="ui-cell-sub">{{ $employee->email }}</span></td>
                <td><span class="ui-cell-main">{{ $employee->department?->name ?? '—' }}</span><span class="ui-cell-sub">{{ $employee->job_title ?? '' }}</span></td>
                <td class="ui-col-num">{{ $employee->assets->count() }}</td>
                <td>
                    @forelse ($employee->assets as $asset)
                        <span class="ui-cell-sub"><span class="ui-code">{{ $asset->asset_code }}</span> {{ $asset->name }} · {{ ucfirst(str_replace('_', ' ', $asset->status)) }}</span>
                    @empty
                        <span class="ui-muted">—</span>
                    @endforelse
                </td>
            </tr>
        @empty
            <x-table.empty colspan="4" title="No active employee profiles found." />
        @endforelse
    </tbody>
    <x-slot:footer>{{ $employees->links() }}</x-slot:footer>
</x-table>
