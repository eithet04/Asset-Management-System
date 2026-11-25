<x-page-header title="My maintenance requests" description="Report problems with assets you are authorized to access and follow repair progress." />
<x-flash-messages />

<x-card title="Report an asset problem" description="Admin or the Asset Controller reviews your report. If approved, it is assigned to IT; you can follow its progress below.">
    @if ($reportableAssets->isEmpty())
        <x-empty-state title="No reportable assets" message="You can report problems for assets assigned to you. Department managers can also report department assets." icon="maintenance" />
    @else
        <form method="POST" action="{{ auth()->user()->role?->slug === 'employee' ? route('employee.maintenance.report') : route('operations.my-maintenance.store') }}" enctype="multipart/form-data" class="ui-form-grid">
            @csrf
            <x-form.field name="asset_id" label="Asset" type="select" required :wide="true" placeholder="Select an authorized asset"
                :options="$reportableAssets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' · '.$asset->name])->all()" />
            <x-form.field name="problem_type" label="Problem type" type="select" :options="\App\Models\MaintenanceRecord::PROBLEM_TYPES" placeholder="Select problem type" />
            <x-form.field name="description" label="Problem description" type="textarea" required minlength="5" maxlength="5000" :wide="true"
                hint="Include the symptoms and when the problem started." />
            <x-form.field name="photo" label="Damage photo (optional)" type="file" accept="image/jpeg,image/png,image/webp" :wide="true" />
            <div class="ui-field ui-field-full"><button class="ui-btn ui-btn-primary" type="submit">Submit maintenance request</button></div>
        </form>
    @endif
</x-card>

<x-table caption="My maintenance requests">
    <thead><tr><th>Request</th><th>Asset</th><th>Problem type / description</th><th>Assigned technician</th><th>Submitted</th><th>Status</th><th class="ui-col-actions">Actions</th></tr></thead>
    <tbody>
        @forelse ($maintenanceRecords as $record)
            <tr>
                <td><span class="ui-code">#{{ $record->id }}</span></td>
                <td><span class="ui-cell-main">{{ $record->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $record->asset?->asset_code }}</span></td>
                <td>{{ \App\Models\MaintenanceRecord::PROBLEM_TYPES[$record->problem_type] ?? '—' }}<span class="ui-cell-sub ui-clamp" title="{{ $record->description }}">{{ $record->description }}</span></td>
                <td>{{ $record->assignedTo?->name ?? 'Not assigned yet' }}</td>
                <td>{{ $record->reported_at?->format('M j, Y H:i') }}</td>
                <td><x-badge :status="$record->status">{{ $record->statusLabel() }}</x-badge></td>
                <td class="ui-col-actions"><a class="ui-btn ui-btn-secondary ui-btn-sm" href="{{ auth()->user()->role?->slug === 'employee' ? route('employee.maintenance.show', $record) : route('operations.maintenance.show', $record) }}">View progress</a></td>
            </tr>
        @empty
            <x-table.empty colspan="7" title="No maintenance requests yet." message="Your submitted requests and their progress will appear here." icon="maintenance" />
        @endforelse
    </tbody>
    <x-slot:footer>{{ $maintenanceRecords->links() }}</x-slot:footer>
</x-table>
