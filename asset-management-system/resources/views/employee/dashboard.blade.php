@php
    $user = auth()->user();
    $returnableAssets = $assignedAssets->filter(fn ($asset) => $asset->assignments->first());
    // Phase 10: a problem can be reported when nothing is open for the asset yet.
    $reportableAssets = $assignedAssets->filter(fn ($asset) => $asset->maintenanceRecords->isEmpty());
@endphp

<x-layouts.app title="Dashboard" section="My workspace">
    <div class="ui-page">
        <x-page-header :title="'Welcome back, '.$user->name" description="The equipment assigned to you and the requests you have made.">
            <x-slot:actions>
                @if ($user->role?->slug === \App\Models\User::ROLE_EMPLOYEE)
                <button class="ui-btn ui-btn-secondary" type="button" data-dialog-open="employee-return" @disabled($returnableAssets->isEmpty())><x-icon name="returns" /> Return an asset</button>
                <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="asset-request"><x-icon name="plus" /> Request an asset</button>
                @endif
            </x-slot:actions>
        </x-page-header>

        <x-flash-messages />

        @if ($user->role?->slug === \App\Models\User::ROLE_EMPLOYEE)
        <section class="ui-stat-grid" aria-label="My workspace summary">
            <x-stat-card label="My assigned assets" :value="$assignedAssets->count()" icon="assets" :hint="Str::plural('unit', $assignedAssets->count()).' in your care'" />
            <x-stat-card label="Pending requests" :value="$pendingRequestCount" icon="clock" tone="warning" :href="route('employee.requests')" hint="Admin or Asset Controller review" />
            <x-stat-card label="Approved requests" :value="$approvedRequestCount" icon="check-circle" tone="success" :href="route('employee.requests')" />
        </section>
        @endif

        <x-card title="My assigned assets" description="Assets currently assigned to your account." id="my-assets">
            <x-table caption="My assigned assets">
                <thead><tr><th>Asset</th><th>Item</th><th>Brand / model</th><th>Serial number</th><th>Assigned</th><th>Location</th><th>Status</th><th class="ui-col-actions">Actions</th></tr></thead>
                <tbody>
                    @forelse ($assignedAssets as $asset)
                        <tr>
                            <td><x-asset-cell :asset="$asset" /></td>
                            <td>{{ $asset->category?->name ?? '—' }}</td>
                            <td>{{ collect([$asset->brand, $asset->model])->filter()->implode(' · ') ?: '—' }}</td>
                            <td><span class="ui-code">{{ $asset->serial_number ?? '—' }}</span></td>
                            <td>{{ $asset->assignments->first()?->assigned_at?->format('M j, Y') ?? '—' }}</td>
                            <td>{{ $asset->location?->name ?? '—' }}</td>
                            <td>
                                <x-badge :status="$asset->display_status" /><span class="ui-cell-sub">Condition: {{ ucfirst(str_replace('_', ' ', $asset->condition)) }}</span>
                                @if ($openRepair = $asset->maintenanceRecords->first())
                                    <x-badge tone="warning">{{ $openRepair->status === 'reported' ? 'Problem reported' : 'With IT for repair' }}</x-badge>
                                @endif
                            </td>
                            <td class="ui-col-actions">
                                {{-- Only the actions this asset's status allows (Phase 10). --}}
                                <div class="ui-actions">
                                    @if ($asset->assignments->first() && $asset->maintenanceRecords->isEmpty() && in_array($asset->condition, \App\Models\Asset::ASSIGNABLE_CONDITIONS, true) && $asset->status !== 'disposed')
                                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="employee-transfer" data-fill-asset_id="{{ $asset->id }}">Transfer</button>
                                    @endif
                                    <a class="ui-btn ui-btn-secondary ui-btn-sm" href="{{ route('assets.lifecycle', $asset) }}">Lifecycle Timeline</a>
                                    @if ($user->role?->slug === \App\Models\User::ROLE_EMPLOYEE && $asset->assignments->first() )
                                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="employee-return" data-fill-assignment_id="{{ $asset->assignments->first()->id }}">Return</button>
                                    @endif
                                    @if ($user->role?->slug === \App\Models\User::ROLE_EMPLOYEE && $asset->maintenanceRecords->isEmpty())
                                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="report-problem" data-fill-asset_id="{{ $asset->id }}">Report a problem</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty colspan="8" title="No assets are currently assigned to your account." :message="$user->role?->slug === \App\Models\User::ROLE_EMPLOYEE ? 'Request an asset if you need equipment for your work.' : 'Assigned equipment will appear here when it is issued to you.'">
                            @if ($user->role?->slug === \App\Models\User::ROLE_EMPLOYEE)
                                <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="asset-request"><x-icon name="plus" /> Request an asset</button>
                            @endif
                        </x-table.empty>
                    @endforelse
                </tbody>
            </x-table>
        </x-card>

        <x-card title="My consumable items" description="Supplies issued to you, grouped by item. These are received totals, not your remaining personal stock." id="my-consumables">
            <div class="ui-stat-grid" aria-label="My consumables summary">
                <x-stat-card label="Item types received" :value="$consumableByItem->count()" icon="assets" />
                <x-stat-card label="Handouts" :value="$consumableHandoutCount" icon="history" />
                <x-stat-card label="Last received" :value="$receivedConsumables->first()?->occurred_at?->format('M j, Y') ?? '—'" icon="clock" />
            </div>
            <h3 class="ui-card-title">Received by item</h3>
            <x-table caption="Consumables received by item">
                <thead><tr><th>Item</th><th class="ui-col-num">Total received</th><th>Unit</th><th class="ui-col-num">Handouts</th></tr></thead>
                <tbody>
                    @forelse($consumableByItem as $row)
                        <tr><td>{{ $row->item?->name ?? 'Former item' }}</td><td class="ui-col-num">{{ number_format((int) $row->received_quantity) }}</td><td>{{ $row->item?->unit_of_measure ?? '—' }}</td><td class="ui-col-num">{{ number_format((int) $row->handout_count) }}</td></tr>
                    @empty
                        <x-table.empty colspan="4" title="No consumables given to you yet." />
                    @endforelse
                </tbody>
            </x-table>
            <h3 class="ui-card-title">Recent handouts</h3>
            <x-table caption="Consumables given to me">
                <thead><tr><th>Date</th><th>Item</th><th>Quantity</th><th>Purpose</th><th>Given by</th></tr></thead>
                <tbody>@forelse($receivedConsumables as $tx)<tr><td>{{ $tx->occurred_at->format('M j, Y') }}</td><td><strong>{{ $tx->item?->name ?? 'Former item' }}</strong></td><td>{{ number_format(abs($tx->quantity_change)) }} {{ $tx->item?->unit_of_measure }}</td><td>{{ $tx->purpose ?: '—' }}</td><td>{{ $tx->recordedBy?->name ?? 'Former user' }}</td></tr>@empty<x-table.empty colspan="5" title="No consumables given to you yet." />@endforelse</tbody>
            </x-table>
            <p style="margin:12px 0 0"><a class="ui-link" href="{{ route('operations.my-consumables') }}">View all consumables received</a></p>
        </x-card>

        <x-card title="My transfer history" description="Transfers to and from you, recorded in assignment history.">
            <x-table caption="My transfer history">
                <thead><tr><th>Asset</th><th>From</th><th>To</th><th>Date / performed by</th><th>Reason</th></tr></thead>
                <tbody>
                    @forelse ($transferHistory as $transfer)
                        <tr>
                            <td>{{ $transfer->asset?->asset_code }} - {{ $transfer->asset?->name }}</td>
                            <td>{{ $transfer->previousAssignment?->employee ? trim($transfer->previousAssignment->employee->first_name.' '.$transfer->previousAssignment->employee->last_name) : ($transfer->previousAssignment?->location?->name ?? 'Unassigned') }}</td>
                            <td>{{ $transfer->employee ? trim($transfer->employee->first_name.' '.$transfer->employee->last_name) : $transfer->location?->name }}</td>
                            <td>{{ $transfer->assigned_at?->format('M j, Y H:i') }}<span class="ui-cell-sub">{{ $transfer->assignedBy?->name }}</span></td>
                            <td>{{ $transfer->transfer_reason }}</td>
                        </tr>
                    @empty
                        <x-table.empty colspan="5" title="No transfers recorded." />
                    @endforelse
                </tbody>
                <x-slot:footer>{{ $transferHistory->links() }}</x-slot:footer>
            </x-table>
        </x-card>

        <x-card title="Recent activities" description="Recent updates for your assigned assets.">
            <x-table caption="Recent activities">
                <thead><tr><th>Date</th><th>Asset</th><th>Activity</th></tr></thead>
                <tbody>
                    @forelse ($recentActivities as $activity)
                        <tr>
                            <td>{{ $activity->occurred_at?->format('M j, Y H:i') }}</td>
                            <td><span class="ui-cell-main">{{ $activity->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $activity->asset?->asset_code }}</span></td>
                            <td><span class="ui-cell-main">{{ ucfirst(str_replace('_', ' ', $activity->action_type)) }}</span><span class="ui-cell-sub">{{ \App\Support\ActivityText::description($activity->description, $activity->details) }}</span></td>
                        </tr>
                    @empty
                        <x-table.empty colspan="3" title="No recent asset activity." icon="history" />
                    @endforelse
                </tbody>
            </x-table>
        </x-card>
    </div>

    <x-dialog-form id="employee-transfer" title="Transfer an asset" description="Transfer one of your assigned assets to another employee or a location. The transfer takes effect immediately." :action="route('employee.transfers.store')" submit="Transfer asset">
        <x-form.field scope="employee-transfer" name="asset_id" label="Asset" type="select" required :wide="true" placeholder="Select your asset"
            :options="$assignedAssets->filter(fn ($asset) => $asset->assignments->first() && $asset->maintenanceRecords->isEmpty() && in_array($asset->condition, \App\Models\Asset::ASSIGNABLE_CONDITIONS, true) && $asset->status !== 'disposed')->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' - '.$asset->name])->all()" />
        <x-form.field scope="employee-transfer" name="to_employee_id" label="New employee" type="select" placeholder="Transfer to a location (no employee)"
            :options="$transferEmployees->mapWithKeys(fn ($employee) => [$employee->id => trim($employee->first_name.' '.$employee->last_name)])->all()" />
        <x-form.field scope="employee-transfer" name="to_location_id" label="New location" type="select" placeholder="Select only for a location transfer" :options="$transferLocations->pluck('name', 'id')->all()" />
        <x-form.field scope="employee-transfer" name="transferred_at" label="Transfer date" type="datetime-local" step="1" :value="now()->format('Y-m-d\TH:i:s')" required />
        <x-form.field scope="employee-transfer" name="reason" label="Transfer reason" type="textarea" required maxlength="5000" :wide="true" />
    </x-dialog-form>

    @if ($user->role?->slug === \App\Models\User::ROLE_EMPLOYEE)
    <x-dialog-form id="asset-request" title="Request an asset" description="Admin or the Asset Controller reviews your request. You’ll be notified of the decision; if approved, an available matching asset will be assigned to you." :action="route('employee.requests.store')" submit="Submit request">
        <x-form.field name="category_id" label="Asset item" type="select" :options="$categories->pluck('name', 'id')->all()" placeholder="Select an item" required scope="asset-request" />
        <x-form.field name="business_reason" label="Business reason" type="textarea" required minlength="10" maxlength="3500" :wide="true" scope="asset-request" />
        <x-form.field name="additional_remarks" label="Additional remarks" type="textarea" rows="2" maxlength="1000" :wide="true" scope="asset-request" />
    </x-dialog-form>

    <x-dialog-form id="report-problem" title="Report a problem" description="The Asset Controller decides whether to send it to IT. You are told when it goes." :action="route('employee.maintenance.report')" submit="Send report" :files="true">
        <x-form.field name="asset_id" label="Asset" type="select" required :wide="true" placeholder="Select one of your assets" scope="report-problem"
            :options="$reportableAssets->mapWithKeys(fn ($asset) => [$asset->id => $asset->asset_code.' · '.$asset->name])->all()" />
        <x-form.field name="problem_type" label="Problem type" type="select" :options="\App\Models\MaintenanceRecord::PROBLEM_TYPES" placeholder="Select problem type" scope="report-problem" />
        <x-form.field name="description" label="What is wrong?" type="textarea" required minlength="5" maxlength="5000" :wide="true" scope="report-problem" />
        <x-form.field name="photo" label="Photo (optional)" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WebP, up to 10 MB." :wide="true" scope="report-problem" />
    </x-dialog-form>

    <x-dialog-form id="employee-return" title="Return an asset" description="Record the return now. It will appear in Admin and Asset Controller return history." :action="route('employee.returns.store')" submit="Return asset">
        <x-form.field name="assignment_id" label="Assigned asset" type="select" required :wide="true" placeholder="Select an assigned asset" scope="employee-return"
            :options="$returnableAssets->mapWithKeys(fn ($asset) => [$asset->assignments->first()->id => $asset->asset_code.' - '.$asset->name])->all()" />
        <x-form.field name="return_location_id" label="Return location" type="select" required :wide="true" placeholder="Select location" scope="employee-return" :options="$transferLocations->pluck('name', 'id')->all()" />
        <x-form.field name="returned_condition" label="Condition on return" type="select" required scope="employee-return" :options="['good' => 'Good', 'fair' => 'Fair', 'damaged' => 'Damaged']" />
        <x-form.field name="returned_at" label="Returned at" type="datetime-local" required scope="employee-return" :value="now()->format('Y-m-d\TH:i')" />
        <input type="hidden" name="next_status" value="available">
        <x-form.field name="remarks" label="Remarks (optional)" type="textarea" maxlength="5000" :wide="true" scope="employee-return" />
    </x-dialog-form>
    @endif
</x-layouts.app>
