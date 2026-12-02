<x-layouts.app title="Audit Logs" section="Administration">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/audit-logs.css') }}?v=4">
    </x-slot:head>
    <div class="ui-page audit-page">
    <x-page-header title="Audit Logs" description="Record create, update, delete, access, and significant data-change auditing. Business transaction history is shown in Asset Activities." />

    <section class="ui-stat-grid audit-summary" aria-label="Audit log summary">
        <x-stat-card label="Total activities" :value="number_format($totalActivities)" />
        <x-stat-card label="Successful" :value="number_format($successfulActivities)" tone="success" />
        <x-stat-card label="Failed" :value="number_format($failedActivities)" tone="danger" />
        <x-stat-card label="Login activities" :value="number_format($loginActivities)" tone="info" />
        <x-stat-card label="Changes today" :value="number_format($changesToday)" tone="warning" />
    </section>

    <form method="GET" action="{{ route('audit-logs') }}" class="ui-card audit-filter-card">
        <div class="ui-card-body">
            <div class="audit-filter-heading">
                <div><h2>Activity</h2><p>Search and filter audit events</p></div>
                <a class="audit-clear-link" href="{{ route('audit-logs') }}">Reset filters</a>
            </div>
            <div class="audit-filter-grid">
                <label class="ui-field audit-search-field"><span class="ui-label">Search activity</span><input class="ui-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, asset code, record ID, or description"></label>
                <label class="ui-field"><span class="ui-label">User</span>
                    <select class="ui-control" name="user_id"><option value="">All users</option>@foreach ($users as $userOption)<option value="{{ $userOption->actor_user_id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $userOption->actor_user_id)>{{ $userOption->actor_name }}</option>@endforeach</select>
                </label>
                <label class="ui-field"><span class="ui-label">Role</span>
                    <select class="ui-control" name="role"><option value="">All roles</option>@foreach ($roles as $roleOption)<option value="{{ $roleOption }}" @selected(($filters['role'] ?? '') === $roleOption)>{{ $roleOption }}</option>@endforeach</select>
                </label>
                <label class="ui-field"><span class="ui-label">Module</span>
                    <select class="ui-control" name="module"><option value="">All modules</option>@foreach ($modules as $moduleOption)<option value="{{ $moduleOption }}" @selected(($filters['module'] ?? '') === $moduleOption)>{{ str($moduleOption)->headline() }}</option>@endforeach</select>
                </label>
                <label class="ui-field"><span class="ui-label">Action</span>
                    <select class="ui-control" name="action"><option value="">All actions</option>@foreach ($actions as $actionOption)<option value="{{ $actionOption }}" @selected(($filters['action'] ?? '') === $actionOption)>{{ str($actionOption)->headline() }}</option>@endforeach</select>
                </label>
                <label class="ui-field"><span class="ui-label">Result</span>
                    <select class="ui-control" name="result"><option value="">All results</option><option value="success" @selected(($filters['result'] ?? '') === 'success')>Success</option><option value="failed" @selected(($filters['result'] ?? '') === 'failed')>Failed</option></select>
                </label>
                <label class="ui-field"><span class="ui-label">Date range</span>
                    <select class="ui-control" name="period"><option value="">Any time</option>@foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'year' => 'This year', 'custom' => 'Custom dates'] as $value => $label)<option value="{{ $value }}" @selected(($filters['period'] ?? '') === $value)>{{ $label }}</option>@endforeach</select>
                </label>
                <label class="ui-field audit-custom-date"><span class="ui-label">From</span><input class="ui-control" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
                <label class="ui-field audit-custom-date"><span class="ui-label">To</span><input class="ui-control" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
            </div>
            <div class="audit-filter-actions">
                <span>Showing the latest activity you’re authorized to view</span>
                <button class="ui-btn ui-btn-primary" type="submit">Apply filters</button>
            </div>
        </div>
    </form>

    <x-table caption="Audit activity" class="audit-table-card">
        <thead><tr><th>Date &amp; time</th><th>User</th><th>Role</th><th>Module</th><th>Action</th><th>Description</th><th>Result</th><th>Details</th></tr></thead>
        <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td><span class="ui-cell-main">{{ $log->created_at?->setTimezone(config('app.timezone'))->format('M j, Y') }}</span><span class="ui-cell-sub">{{ $log->created_at?->setTimezone(config('app.timezone'))->format('g:i:s A') }}</span></td>
                    <td><span class="ui-cell-main">{{ $log->actor_name }}</span><span class="ui-cell-sub">{{ $log->actor_email ?? 'Account unavailable' }}</span></td>
                    <td>{{ $log->actor_role ?? 'Unknown' }}</td>
                    <td>{{ str($log->module)->headline() }}</td>
                    <td>{{ str($log->action)->headline() }}</td>
                    <td class="audit-description">{{ $log->description }}@if ($log->subject_label)<span class="ui-cell-sub">{{ $log->subject_label }}</span>@endif</td>
                    <td><x-badge :tone="$log->result === 'success' ? 'success' : 'danger'">{{ ucfirst($log->result) }}</x-badge></td>
                    <td>
                        <button class="audit-details-trigger" type="button" onclick="document.getElementById('audit-log-details-{{ $log->id }}').showModal()">View</button>
                        <dialog class="audit-details-dialog" id="audit-log-details-{{ $log->id }}" aria-labelledby="audit-log-details-title-{{ $log->id }}">
                            <div class="audit-details-content">
                                <header class="audit-details-header">
                                    <h2 id="audit-log-details-title-{{ $log->id }}">Activity details</h2>
                                    <form method="dialog"><button class="audit-details-close" type="submit" aria-label="Close details">&times;</button></form>
                                </header>
                                <dl class="audit-details-meta">
                                    <div><dt>Record</dt><dd>{{ $log->subject_label ?? 'Not linked to a record' }}</dd></div>
                                    <div><dt>Record ID</dt><dd>{{ $log->subject_id ?? 'Not available' }}</dd></div>
                                    <div><dt>IP address</dt><dd>{{ $log->ip_address ?? 'Not available' }}</dd></div>
                                    <div><dt>Route</dt><dd>{{ $log->route_name ?? 'Not available' }}</dd></div>
                                </dl>
                                @if ($log->changes)
                                    <section class="audit-details-section">
                                        <h3>Changes</h3>
                                        <div class="audit-change-list">
                                            @foreach ($log->changes as $field => $change)
                                                <div><strong>{{ $field }}</strong><span>{{ $change['old'] ?? 'Not set' }}</span><span aria-hidden="true">&rarr;</span><span>{{ $change['new'] ?? 'Not set' }}</span></div>
                                            @endforeach
                                        </div>
                                    </section>
                                @endif
                                @if ($log->details)
                                    <section class="audit-details-section">
                                        <h3>Request summary</h3>
                                        <dl class="audit-details-meta">
                                            @foreach ($log->readableDetails() as $detailLabel => $detailValue)
                                                <div><dt>{{ $detailLabel }}</dt><dd>{{ $detailValue }}</dd></div>
                                            @endforeach
                                        </dl>
                                    </section>
                                @endif
                                @if ($log->user_agent)
                                    <section class="audit-details-section">
                                        <h3>Device</h3>
                                        <p class="audit-browser">{{ $log->deviceDescription() }}</p>
                                    </section>
                                @endif
                            </div>
                        </dialog>
                    </td>
                </tr>
            @empty
                <x-table.empty colspan="8" title="No audit activity found." message="Try changing the filters, or return later as activity is recorded." />
            @endforelse
        </tbody>
        <x-slot:footer>{{ $logs->links() }}</x-slot:footer>
    </x-table>
    </div>
</x-layouts.app>
