@php
    $user = auth()->user();
    // Assets that can still be returned: assigned to me and without a pending return request.
    $returnableAssets = $assignedAssets->filter(fn ($asset) => $asset->assignments->first() && ! $asset->assignments->first()->pendingReturnRequest);
    // Phase 10: a problem can be reported when nothing is open for the asset yet.
    $reportableAssets = $assignedAssets->filter(fn ($asset) => $asset->maintenanceRecords->isEmpty());
@endphp

<x-layouts.app title="Dashboard" section="My workspace">
    <div class="ui-page">
        <x-page-header :title="'Welcome back, '.$user->name" description="The equipment assigned to you and the requests you have made.">
            <x-slot:actions>
                <button class="ui-btn ui-btn-secondary" type="button" data-dialog-open="return-request" @disabled($returnableAssets->isEmpty())><x-icon name="returns" /> Return an asset</button>
                <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="asset-request"><x-icon name="plus" /> Request an asset</button>
            </x-slot:actions>
        </x-page-header>

        <x-flash-messages />

        <section class="ui-stat-grid" aria-label="My workspace summary">
            <x-stat-card label="My assigned assets" :value="$assignedAssets->count()" icon="assets" :hint="Str::plural('unit', $assignedAssets->count()).' in your care'" />
            <x-stat-card label="Pending requests" :value="$pendingRequestCount" icon="clock" tone="warning" :href="route('employee.requests')" hint="Admin or Asset Controller review" />
            <x-stat-card label="Approved requests" :value="$approvedRequestCount" icon="check-circle" tone="success" :href="route('employee.requests')" />
        </section>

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
                                <x-badge :status="$asset->status" /><span class="ui-cell-sub">Condition: {{ ucfirst($asset->condition) }}</span>
                                @if ($pendingReturn = $asset->assignments->first()?->pendingReturnRequest)
                                    <x-badge tone="warning">Return requested</x-badge>
                                    <span class="ui-cell-sub">{{ $pendingReturn->reasonLabel() }} · {{ $pendingReturn->created_at?->format('M j, Y') }}</span>
                                    <form method="POST" action="{{ route('employee.returns.cancel', $pendingReturn) }}" data-confirm="Cancel your request to return {{ $asset->asset_code }}?" data-confirm-button="Cancel request" data-confirm-title="Cancel return request?">
                                        @csrf
                                        <button class="ui-btn ui-btn-ghost ui-btn-sm" type="submit">Cancel request</button>
                                    </form>
                                @endif
                                @if ($openRepair = $asset->maintenanceRecords->first())
                                    <x-badge tone="warning">{{ $openRepair->status === 'reported' ? 'Problem reported' : 'With IT for repair' }}</x-badge>
                                @endif
                            </td>
                            <td class="ui-col-actions">
                                {{-- Only the actions this asset's status allows (Phase 10). --}}
                                <div class="ui-actions">
                                    @if ($asset->assignments->first() && ! $asset->assignments->first()->pendingReturnRequest)
                                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="return-request" data-fill-assignment_id="{{ $asset->assignments->first()->id }}">Return</button>
                                    @endif
                                    @if ($asset->maintenanceRecords->isEmpty())
                                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="report-problem" data-fill-asset_id="{{ $asset->id }}">Report a problem</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty colspan="8" title="No assets are currently assigned to your account." message="Request an asset if you need equipment for your work."><button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-dialog-open="asset-request"><x-icon name="plus" /> Request an asset</button></x-table.empty>
                    @endforelse
                </tbody>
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
                            <td><span class="ui-cell-main">{{ ucfirst(str_replace('_', ' ', $activity->action_type)) }}</span><span class="ui-cell-sub">{{ \App\Support\ActivityText::description($activity->description) }}</span></td>
                        </tr>
                    @empty
                        <x-table.empty colspan="3" title="No recent asset activity." icon="history" />
                    @endforelse
                </tbody>
            </x-table>
        </x-card>
    </div>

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

    <x-dialog-form id="return-request" title="Return an asset" description="Tell the Asset Controller which asset you are returning and why, then bring it to them." :action="route('employee.returns.store')" submit="Submit return request" :files="true">
        <x-form.field name="assignment_id" label="Assigned asset" type="select" required :wide="true" placeholder="Select an assigned asset" scope="return-request"
            :options="$returnableAssets->mapWithKeys(fn ($asset) => [$asset->assignments->first()->id => $asset->asset_code.' · '.$asset->name])->all()" />
        <x-form.field name="reason_type" label="Why are you returning it?" type="select" required :wide="true" placeholder="Select a reason" scope="return-request"
            :options="\App\Models\AssetReturnRequest::REASON_TYPES" />
        <x-form.field name="return_reason" label="Details" type="textarea" required minlength="5" maxlength="2000" :wide="true" scope="return-request" hint="If it is broken, say what happened and what does not work." />
        <x-form.field name="photo" label="Photo (optional)" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WebP, up to 10 MB." :wide="true" scope="return-request" />
    </x-dialog-form>
</x-layouts.app>
