@php
    $user = auth()->user();
@endphp

<x-layouts.app title="Dashboard" section="My workspace">
    <div class="ui-page">
        <x-page-header :title="'Welcome back, '.$user->name" description="Your assigned equipment and requests at a glance.">
            <x-slot:actions>
                <a class="ui-btn ui-btn-secondary" href="#return-request"><x-icon name="returns" /> Return an asset</a>
                <a class="ui-btn ui-btn-primary" href="#asset-request"><x-icon name="plus" /> Request an asset</a>
            </x-slot:actions>
        </x-page-header>

        <x-flash-messages />

        <section class="ui-stat-grid" aria-label="My workspace summary">
            <x-stat-card label="My assigned assets" :value="$assignedAssets->count()" icon="assets" :hint="Str::plural('unit', $assignedAssets->count()).' in your care'" />
            <x-stat-card label="Pending requests" :value="$pendingRequestCount" icon="clock" tone="warning" :href="route('employee.requests')" hint="Waiting for a manager" />
            <x-stat-card label="Approved requests" :value="$approvedRequestCount" icon="check-circle" tone="success" :href="route('employee.requests')" />
        </section>

        <x-card title="My assigned assets" description="Assets currently assigned to your account." id="my-assets">
            <x-table caption="My assigned assets">
                <thead><tr><th>Asset</th><th>Category</th><th>Brand / model</th><th>Serial number</th><th>Assigned</th><th>Location</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($assignedAssets as $asset)
                        <tr>
                            <td><span class="ui-cell-main">{{ $asset->name }}</span><span class="ui-cell-sub ui-code">{{ $asset->asset_code }}</span></td>
                            <td>{{ $asset->category?->name ?? '—' }}</td>
                            <td>{{ collect([$asset->brand, $asset->model])->filter()->implode(' · ') ?: '—' }}</td>
                            <td><span class="ui-code">{{ $asset->serial_number ?? '—' }}</span></td>
                            <td>{{ $asset->assignments->first()?->assigned_at?->format('M j, Y') ?? '—' }}</td>
                            <td>{{ $asset->location?->name ?? '—' }}</td>
                            <td><x-badge :status="$asset->status" /><span class="ui-cell-sub">Condition: {{ ucfirst($asset->condition) }}</span></td>
                        </tr>
                    @empty
                        <x-table.empty colspan="7" title="No assets are currently assigned to your account." message="Request an asset if you need equipment for your work." />
                    @endforelse
                </tbody>
            </x-table>
        </x-card>

        <div class="ui-split">
            <x-card title="Request an asset" description="Tell your manager what equipment you need and why." id="asset-request">
                <form method="POST" action="{{ route('employee.requests.store') }}">
                    @csrf
                    <div class="ui-form-grid">
                        <x-form.field name="category_id" label="Asset category" type="select" :options="$categories->pluck('name', 'id')->all()" placeholder="Select a category" />
                        <x-form.field name="requested_asset" label="Requested asset" required maxlength="255" placeholder="Asset or equipment name" />
                        <x-form.field name="business_reason" label="Business reason" type="textarea" required minlength="10" maxlength="3500" :wide="true" />
                        <x-form.field name="additional_remarks" label="Additional remarks" type="textarea" rows="2" maxlength="1000" :wide="true" />
                    </div>
                    <div class="ui-form-actions"><button class="ui-btn ui-btn-primary" type="submit">Submit request</button></div>
                </form>
            </x-card>

            <x-card title="Return an asset" description="Choose one of your assets and explain why you are returning it." id="return-request">
                <form method="POST" action="{{ route('employee.returns.store') }}">
                    @csrf
                    <div class="ui-form-grid">
                        <x-form.field name="assignment_id" label="Assigned asset" type="select" required :wide="true" placeholder="Select an assigned asset"
                            :options="$assignedAssets->filter(fn ($asset) => $asset->assignments->first())->mapWithKeys(fn ($asset) => [$asset->assignments->first()->id => $asset->asset_code.' · '.$asset->name])->all()" />
                        <x-form.field name="return_reason" label="Return reason" type="textarea" required minlength="5" maxlength="2000" :wide="true" />
                    </div>
                    <div class="ui-form-actions"><button class="ui-btn ui-btn-primary" type="submit" @disabled($assignedAssets->isEmpty())>Submit return request</button></div>
                </form>
            </x-card>
        </div>

        <x-card title="Recent activities" description="Recent updates for your assigned assets.">
            <x-table caption="Recent activities">
                <thead><tr><th>Date</th><th>Asset</th><th>Activity</th></tr></thead>
                <tbody>
                    @forelse ($recentActivities as $activity)
                        <tr>
                            <td>{{ $activity->occurred_at?->format('M j, Y H:i') }}</td>
                            <td><span class="ui-cell-main">{{ $activity->asset?->name }}</span><span class="ui-cell-sub ui-code">{{ $activity->asset?->asset_code }}</span></td>
                            <td><span class="ui-cell-main">{{ ucfirst(str_replace('_', ' ', $activity->action_type)) }}</span><span class="ui-cell-sub">{{ $activity->description }}</span></td>
                        </tr>
                    @empty
                        <x-table.empty colspan="3" title="No recent asset activity." icon="history" />
                    @endforelse
                </tbody>
            </x-table>
        </x-card>

        <x-card title="My profile" description="Your employee account details." id="my-profile">
            <div class="ui-profile">
                <span class="ui-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div><span class="ui-cell-main">{{ $user->name }}</span><span class="ui-cell-sub">{{ $user->employee?->job_title ?? 'Employee' }}</span></div>
                <x-badge status="active">Active account</x-badge>
            </div>
            <dl class="ui-details">
                <div><dt>Email address</dt><dd>{{ $user->email }}</dd></div>
                <div><dt>Department</dt><dd>{{ $user->employee?->department?->name ?? 'Not assigned' }}</dd></div>
            </dl>
            <p class="ui-note">Need help with an assigned asset? Contact your manager.</p>
        </x-card>
    </div>
</x-layouts.app>
