@php($record = $maintenanceRecord)
<x-layouts.app title="Maintenance #{{ $record->id }}" section="Maintenance">
    <div class="ui-page">
        <x-page-header :title="'Maintenance #'.$record->id" :description="$record->asset?->asset_code.' · '.$record->asset?->name">
            <x-slot:actions><a class="ui-btn ui-btn-secondary" href="{{ $canManage ? route('operations.maintenance') : route('operations.my-maintenance') }}">Back to maintenance</a></x-slot:actions>
        </x-page-header>
        <x-flash-messages />

        <x-card title="Request and repair details" description="Submitted {{ $record->reported_at?->format('M j, Y H:i') }}">
            <dl class="ui-definition-list">
                <div><dt>Requester</dt><dd>{{ $record->createdBy?->name ?? '—' }} · {{ str($record->createdBy?->role?->name ?? '')->headline() }}</dd></div>
                <div><dt>Department</dt><dd>{{ $record->createdBy?->employee?->department?->name ?? '—' }}</dd></div>
                <div><dt>Asset</dt><dd>{{ $record->asset?->name }} <span class="ui-code">{{ $record->asset?->asset_code }}</span></dd></div>
                <div><dt>Item / condition</dt><dd>{{ $record->asset?->category?->name ?? '—' }} / {{ str($record->asset?->condition ?? '—')->headline() }}</dd></div>
                <div><dt>Status</dt><dd><x-badge :status="$record->status">{{ $record->statusLabel() }}</x-badge> · Asset: <x-badge :status="$record->asset?->status ?? 'unknown'" /></dd></div>
                <div><dt>Assigned IT staff</dt><dd>{{ $record->assignedTo?->name ?? 'Not assigned' }}</dd></div>
                <div><dt>Problem description</dt><dd>{{ $record->description }}</dd></div>
                <div><dt>Problem type</dt><dd>{{ \App\Models\MaintenanceRecord::PROBLEM_TYPES[$record->problem_type] ?? '—' }}</dd></div>
                @if ($record->attachment_path)
                    <div><dt>Attachment</dt><dd><a class="ui-link" href="{{ route('operations.attachments.download', ['type' => 'maintenance', 'id' => $record->id]) }}">View damage photo</a></dd></div>
                @endif
                @if ($record->repair_description)<div><dt>Repair performed</dt><dd>{{ $record->repair_description }}</dd></div>@endif
                @if ($record->technical_notes)<div><dt>Technical notes</dt><dd>{{ $record->technical_notes }}</dd></div>@endif
                @if ($record->replaced_parts)<div><dt>Replaced parts</dt><dd>{{ $record->replaced_parts }}</dd></div>@endif
                @if ($record->cost !== null)<div><dt>Repair cost</dt><dd>{{ number_format((float) $record->cost, 2) }}</dd></div>@endif
                @if ($record->returned_at)<div><dt>Returned by IT</dt><dd>{{ $record->assignedTo?->name }} · {{ $record->returned_at->format('M j, Y H:i') }}. Asset remains Under maintenance until receipt is confirmed.</dd></div>@endif
                @if ($record->received_at)<div><dt>Receipt confirmed by</dt><dd>{{ $record->receivedBy?->name }} · {{ $record->received_at->format('M j, Y H:i') }}</dd></div>@endif
                @if ($record->handover_remarks)<div><dt>Handover remarks</dt><dd>{{ $record->handover_remarks }}</dd></div>@endif
            </dl>
        </x-card>

        @if (auth()->user()->role?->slug === \App\Models\User::ROLE_IT_TECHNICIAN && in_array($record->status, ['requested', 'in_progress'], true))
            <x-card title="Repair progress" description="Submitting a completed repair returns the asset to Admin or Asset Controller. The asset stays Damaged until receipt is confirmed.">
                <form method="POST" action="{{ route('operations.maintenance.update', $record) }}" class="ui-form-grid">
                    @csrf @method('PUT')
                    <x-form.field name="status" label="Progress" type="select" required :options="['in_progress' => 'In progress', 'awaiting_receipt' => 'Repair complete · return to Admin / Asset Controller']" :value="$record->status" />
                    <x-form.field name="outcome" label="Repair outcome" type="select" :options="\App\Models\MaintenanceRecord::OUTCOMES" :value="$record->outcome" placeholder="Choose at completion" />
                    <x-form.field name="condition" label="Final condition" type="select" :options="['good' => 'Good', 'fair' => 'Fair', 'damaged' => 'Damaged']" :value="$record->final_condition" placeholder="Choose at completion" />
                    <x-form.field name="cost" label="Repair cost" type="number" min="0" step="0.01" :value="$record->cost" />
                    <x-form.field name="repair_description" label="Repair performed" type="textarea" maxlength="5000" :value="$record->repair_description" :wide="true" />
                    <x-form.field name="technical_notes" label="Technical notes / progress" type="textarea" required minlength="3" maxlength="5000" :value="$record->technical_notes" :wide="true" />
                    <x-form.field name="replaced_parts" label="Replaced parts (optional)" type="textarea" maxlength="2000" :value="$record->replaced_parts" :wide="true" />
                    <div class="ui-field ui-field-full"><button class="ui-btn ui-btn-primary" type="submit">Save repair progress</button></div>
                </form>
            </x-card>
        @endif

        @if ($canManage && $record->status === 'awaiting_receipt')
            <x-card title="Confirm repaired asset receipt" description="Confirm the physical handover from IT. This is when a repaired asset becomes Available.">
                <form method="POST" action="{{ route('operations.maintenance.confirm-receipt', $record) }}" class="ui-form-grid">
                    @csrf @method('PUT')
                    <x-form.field name="handover_remarks" label="Handover remarks (optional)" type="textarea" maxlength="2000" :wide="true" />
                    <div class="ui-field ui-field-full"><button class="ui-btn ui-btn-primary" type="submit" data-confirm="Confirm receipt of this repaired asset?">Confirm receipt</button></div>
                </form>
            </x-card>
        @endif

        <x-table caption="Maintenance history">
            <thead><tr><th>Date and time</th><th>Action</th><th>Previous status</th><th>New status</th><th>Performed by</th><th>Remarks</th></tr></thead>
            <tbody>
                @forelse ($record->history as $entry)
                    <tr><td>{{ $entry->occurred_at?->format('M j, Y H:i') }}</td><td>{{ str($entry->action)->replace('_', ' ')->headline() }}</td><td>{{ $entry->previous_status ? str($entry->previous_status)->replace('_', ' ')->headline() : '—' }}</td><td>{{ str($entry->new_status)->replace('_', ' ')->headline() }}</td><td>{{ $entry->performedBy?->name ?? 'System' }}</td><td>{{ $entry->remarks ?? '—' }}</td></tr>
                @empty
                    <x-table.empty colspan="6" title="No history recorded." />
                @endforelse
            </tbody>
        </x-table>
    </div>
</x-layouts.app>
