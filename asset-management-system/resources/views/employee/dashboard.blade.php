@php
    $user = auth()->user();
    $isEmployee = $user->role?->slug === \App\Models\User::ROLE_EMPLOYEE;
    $assetCount = $assignedAssets->count();
    $conditionCounts = [
        ['label' => 'Good', 'count' => $assignedAssets->where('condition', 'good')->count(), 'color' => '#10b981'],
        ['label' => 'Fair', 'count' => $assignedAssets->where('condition', 'fair')->count(), 'color' => '#f59e0b'],
        ['label' => 'Damaged', 'count' => $assignedAssets->where('condition', 'damaged')->count(), 'color' => '#ef4444'],
        ['label' => 'Under maintenance', 'count' => $assignedAssets->where('condition', 'under_maintenance')->count(), 'color' => '#8b5cf6'],
    ];
    $openMaintenanceCount = $assignedAssets->filter(fn ($asset) => $asset->maintenanceRecords->isNotEmpty())->count();
@endphp

<x-layouts.app title="Dashboard" section="Dashboard">
    <div class="ui-page emp-dash-page">
        <x-page-header :title="'Welcome back, '.$user->name">
            @if ($isEmployee)
                <x-slot:actions>
                    <a class="ui-btn ui-btn-primary" href="{{ route('employee.requests') }}#new-request">
                        <x-icon name="plus" /> Request an asset
                    </a>
                </x-slot:actions>
            @endif
        </x-page-header>

        <x-flash-messages />

        <section class="emp-kpi-grid" aria-label="My workspace summary">
            <a href="{{ route('employee.assets') }}" class="ui-card emp-kpi ui-tone-primary">
                <div class="emp-kpi-top">
                    <span>My assigned assets</span>
                    <span class="emp-kpi-icon" aria-hidden="true"><x-icon name="assets" /></span>
                </div>
                <div class="emp-kpi-bottom">
                    <strong>{{ number_format($assetCount) }}</strong>
                    @if ($openMaintenanceCount > 0)
                        <span class="emp-kpi-pill">{{ $openMaintenanceCount }} in repair</span>
                    @endif
                </div>
            </a>

            <a href="{{ route('operations.my-consumables') }}" class="ui-card emp-kpi ui-tone-info">
                <div class="emp-kpi-top">
                    <span>Consumables received</span>
                    <span class="emp-kpi-icon" aria-hidden="true"><x-icon name="categories" /></span>
                </div>
                <div class="emp-kpi-bottom">
                    <strong>{{ number_format($consumableHandoutCount) }}</strong>
                    <span class="emp-kpi-pill">{{ $consumableByItem->count() }} {{ \Illuminate\Support\Str::plural('item', $consumableByItem->count()) }}</span>
                </div>
            </a>

            @if ($isEmployee)
                <a href="{{ route('employee.requests') }}" class="ui-card emp-kpi ui-tone-warning">
                    <div class="emp-kpi-top">
                        <span>Pending requests</span>
                        <span class="emp-kpi-icon" aria-hidden="true"><x-icon name="clock" /></span>
                    </div>
                    <div class="emp-kpi-bottom">
                        <strong>{{ number_format($pendingRequestCount) }}</strong>
                    </div>
                </a>

                <a href="{{ route('employee.requests') }}" class="ui-card emp-kpi ui-tone-success">
                    <div class="emp-kpi-top">
                        <span>Approved requests</span>
                        <span class="emp-kpi-icon" aria-hidden="true"><x-icon name="check-circle" /></span>
                    </div>
                    <div class="emp-kpi-bottom">
                        <strong>{{ number_format($approvedRequestCount) }}</strong>
                    </div>
                </a>
            @endif
        </section>

        <section class="emp-overview-grid" aria-label="Workspace overview">
            <article class="ui-card emp-panel">
                <div class="emp-panel-head">
                    <h2>My assets by condition</h2>
                    <a class="ui-link emp-panel-link" href="{{ route('employee.assets') }}">View assets <x-icon name="arrow-right" /></a>
                </div>

                @if ($assetCount > 0)
                    <div class="emp-cond-bars">
                        @foreach ($conditionCounts as $row)
                            @php($pct = round(($row['count'] / $assetCount) * 100, 1))
                            <div class="emp-cond-row">
                                <span class="emp-cond-label">
                                    <i class="emp-cond-dot" style="background: {{ $row['color'] }};"></i>
                                    {{ $row['label'] }}
                                </span>
                                <div class="emp-cond-track" role="img" aria-label="{{ $row['label'] }}: {{ $row['count'] }}">
                                    <span style="width: {{ $pct }}%; background: {{ $row['color'] }};"></span>
                                </div>
                                <span class="emp-cond-metric">
                                    <strong>{{ $row['count'] }}</strong>
                                    <small>{{ $pct }}%</small>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="emp-panel-empty">
                        <p>No assets are currently assigned to your account.</p>
                        @if ($isEmployee)
                            <a class="ui-btn ui-btn-secondary ui-btn-sm" href="{{ route('employee.requests') }}#new-request">
                                <x-icon name="plus" /> Request an asset
                            </a>
                        @endif
                    </div>
                @endif
            </article>

            <article class="ui-card emp-panel">
                <div class="emp-panel-head">
                    <h2>Quick links</h2>
                </div>
                <div class="emp-quick-list">
                    <a href="{{ route('employee.assets') }}" class="emp-quick-item">
                        <span class="emp-quick-icon ui-tone-primary"><x-icon name="assets" /></span>
                        <span class="emp-quick-label">My assigned assets</span>
                        <span class="emp-quick-count">{{ number_format($assetCount) }}</span>
                        <x-icon name="arrow-right" class="emp-quick-arrow" />
                    </a>
                    <a href="{{ route('operations.my-consumables') }}" class="emp-quick-item">
                        <span class="emp-quick-icon ui-tone-info"><x-icon name="categories" /></span>
                        <span class="emp-quick-label">Consumables received</span>
                        <span class="emp-quick-count">{{ number_format($consumableHandoutCount) }}</span>
                        <x-icon name="arrow-right" class="emp-quick-arrow" />
                    </a>
                    @if ($isEmployee)
                        <a href="{{ route('employee.requests') }}" class="emp-quick-item">
                            <span class="emp-quick-icon ui-tone-warning"><x-icon name="requests" /></span>
                            <span class="emp-quick-label">My requests</span>
                            <span class="emp-quick-count">{{ number_format($pendingRequestCount + $approvedRequestCount) }}</span>
                            <x-icon name="arrow-right" class="emp-quick-arrow" />
                        </a>
                        <a href="{{ route('operations.my-maintenance') }}" class="emp-quick-item">
                            <span class="emp-quick-icon ui-tone-danger"><x-icon name="maintenance" /></span>
                            <span class="emp-quick-label">My maintenance</span>
                            <span class="emp-quick-count">{{ number_format($openMaintenanceCount) }}</span>
                            <x-icon name="arrow-right" class="emp-quick-arrow" />
                        </a>
                        <a href="{{ route('employee.notifications') }}" class="emp-quick-item">
                            <span class="emp-quick-icon ui-tone-neutral"><x-icon name="notifications" /></span>
                            <span class="emp-quick-label">Notifications</span>
                            @if ($unreadNotificationCount > 0)
                                <span class="emp-quick-count is-alert">{{ number_format($unreadNotificationCount) }}</span>
                            @endif
                            <x-icon name="arrow-right" class="emp-quick-arrow" />
                        </a>
                    @endif
                </div>
            </article>
        </section>
    </div>

    <style>
        .emp-dash-page .ui-page-header { margin-bottom: 18px; }

        .emp-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }
        .emp-kpi {
            display: grid;
            gap: 14px;
            padding: 18px 20px;
            border-radius: 14px;
            text-decoration: none;
            transition: transform 140ms ease, border-color 140ms ease, box-shadow 140ms ease;
        }
        .emp-kpi:hover {
            transform: translateY(-1px);
            border-color: var(--color-primary);
        }
        .emp-kpi-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .emp-kpi-top > span:first-child {
            color: var(--color-muted);
            font-size: 0.82rem;
            font-weight: 600;
        }
        .emp-kpi-icon {
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            color: var(--tone, var(--color-primary));
            background: var(--tone-soft, var(--color-primary-soft));
            flex: none;
        }
        .emp-kpi-icon .icon { width: 17px; height: 17px; }
        .emp-kpi-bottom {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
        }
        .emp-kpi-bottom strong {
            color: var(--color-ink);
            font-size: 1.75rem;
            font-weight: 750;
            letter-spacing: -0.03em;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }
        .emp-kpi-pill {
            padding: 2px 9px;
            border-radius: 999px;
            background: var(--tone-soft, var(--color-surface-muted));
            color: var(--tone, var(--color-muted));
            font-size: 0.72rem;
            font-weight: 650;
            white-space: nowrap;
        }

        .emp-overview-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
            gap: 16px;
        }
        .emp-panel {
            padding: 20px;
            border-radius: 14px;
        }
        .emp-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
        }
        .emp-panel-head h2 {
            margin: 0;
            color: var(--color-ink);
            font-size: 0.98rem;
            font-weight: 650;
            letter-spacing: -0.01em;
        }
        .emp-panel-link {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.82rem;
            font-weight: 600;
        }
        .emp-panel-link .icon { width: 14px; height: 14px; }

        .emp-cond-bars {
            display: grid;
            gap: 14px;
        }
        .emp-cond-row {
            display: grid;
            grid-template-columns: 140px minmax(0, 1fr) 82px;
            align-items: center;
            gap: 12px;
        }
        .emp-cond-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--color-ink);
            font-size: 0.84rem;
            font-weight: 550;
        }
        .emp-cond-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            flex: none;
        }
        .emp-cond-track {
            height: 9px;
            border-radius: 999px;
            background: var(--color-surface-muted);
            overflow: hidden;
        }
        .emp-cond-track > span {
            display: block;
            height: 100%;
            border-radius: 999px;
        }
        .emp-cond-metric {
            display: flex;
            align-items: baseline;
            justify-content: flex-end;
            gap: 5px;
            font-variant-numeric: tabular-nums;
        }
        .emp-cond-metric strong {
            color: var(--color-ink);
            font-size: 0.86rem;
            font-weight: 700;
        }
        .emp-cond-metric small {
            color: var(--color-muted);
            font-size: 0.74rem;
        }
        .emp-panel-empty {
            display: grid;
            justify-items: start;
            gap: 10px;
            padding: 16px 0 4px;
            color: var(--color-muted);
            font-size: 0.88rem;
        }
        .emp-panel-empty p { margin: 0; }

        .emp-quick-list {
            display: grid;
            gap: 8px;
        }
        .emp-quick-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            border: 1px solid var(--color-border);
            border-radius: 11px;
            background: var(--color-surface-muted);
            color: var(--color-ink);
            text-decoration: none;
            transition: border-color 140ms ease, background-color 140ms ease;
        }
        .emp-quick-item:hover {
            border-color: var(--color-primary);
            background: var(--color-surface);
        }
        .emp-quick-icon {
            display: grid;
            place-items: center;
            width: 30px;
            height: 30px;
            border-radius: 8px;
            color: var(--tone, var(--color-primary));
            background: var(--tone-soft, var(--color-primary-soft));
            flex: none;
        }
        .emp-quick-icon .icon { width: 15px; height: 15px; }
        .emp-quick-label {
            flex: 1;
            font-size: 0.86rem;
            font-weight: 600;
        }
        .emp-quick-count {
            padding: 2px 9px;
            border-radius: 999px;
            background: var(--color-surface);
            color: var(--color-muted);
            font-size: 0.74rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }
        .emp-quick-count.is-alert {
            background: var(--color-primary);
            color: #fff;
        }
        .emp-quick-arrow {
            width: 14px;
            height: 14px;
            color: var(--color-subtle);
            flex: none;
        }

        @media (max-width: 1040px) {
            .emp-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .emp-overview-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 560px) {
            .emp-kpi-grid { grid-template-columns: 1fr; }
            .emp-cond-row { grid-template-columns: 110px minmax(0, 1fr) 70px; }
        }
    </style>
</x-layouts.app>
