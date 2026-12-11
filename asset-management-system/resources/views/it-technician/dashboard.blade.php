@extends('it-technician.layout')

@section('content')
    @php
        $greeting = now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening');

        $pendingWork = (int) $maintenanceCounts->get('requested', 0);
        $workInProgress = (int) $maintenanceCounts->get('in_progress', 0);
        $awaitingReceipt = (int) $maintenanceCounts->get('awaiting_receipt', 0);
        $completedWork = (int) $maintenanceCounts->get('completed', 0);
        $activeMaint = $pendingWork + $workInProgress + $awaitingReceipt;
        $totalAssigned = $activeMaint + $completedWork;

        $statusRows = [
            ['label' => 'Waiting to start', 'count' => $pendingWork, 'color' => '#f59e0b'],
            ['label' => 'In progress', 'count' => $workInProgress, 'color' => '#3b82f6'],
            ['label' => 'Awaiting receipt', 'count' => $awaitingReceipt, 'color' => '#8b5cf6'],
            ['label' => 'Completed', 'count' => $completedWork, 'color' => '#10b981'],
        ];
    @endphp

    <div class="it-dash">
        <x-page-header :title="'Good '.$greeting.', '.$user->name">
            <x-slot:actions>
                <a class="ui-btn ui-btn-primary" href="{{ route('operations.maintenance') }}">
                    <x-icon name="maintenance" /> Maintenance tasks
                </a>
            </x-slot:actions>
        </x-page-header>

        <x-flash-messages />

        <section class="it-kpi-grid" aria-label="My maintenance summary">
            <a href="{{ route('operations.maintenance') }}" class="ui-card it-kpi ui-tone-primary">
                <div class="it-kpi-top">
                    <span>Assigned tasks</span>
                    <span class="it-kpi-icon" aria-hidden="true"><x-icon name="maintenance" /></span>
                </div>
                <div class="it-kpi-bottom">
                    <strong>{{ number_format($activeMaint) }}</strong>
                    @if ($totalAssigned > 0)
                        <span class="it-kpi-pill">{{ number_format($totalAssigned) }} total</span>
                    @endif
                </div>
            </a>

            <a href="{{ route('operations.maintenance', ['status' => 'requested']) }}" class="ui-card it-kpi ui-tone-warning">
                <div class="it-kpi-top">
                    <span>Waiting to start</span>
                    <span class="it-kpi-icon" aria-hidden="true"><x-icon name="clock" /></span>
                </div>
                <div class="it-kpi-bottom">
                    <strong>{{ number_format($pendingWork) }}</strong>
                </div>
            </a>

            <a href="{{ route('operations.maintenance', ['status' => 'in_progress']) }}" class="ui-card it-kpi ui-tone-info">
                <div class="it-kpi-top">
                    <span>In progress</span>
                    <span class="it-kpi-icon" aria-hidden="true"><x-icon name="status" /></span>
                </div>
                <div class="it-kpi-bottom">
                    <strong>{{ number_format($workInProgress) }}</strong>
                    @if ($awaitingReceipt > 0)
                        <span class="it-kpi-pill">{{ $awaitingReceipt }} returned</span>
                    @endif
                </div>
            </a>

            <a href="{{ route('operations.maintenance') }}" class="ui-card it-kpi ui-tone-success">
                <div class="it-kpi-top">
                    <span>Completed</span>
                    <span class="it-kpi-icon" aria-hidden="true"><x-icon name="check-circle" /></span>
                </div>
                <div class="it-kpi-bottom">
                    <strong>{{ number_format($completedWork) }}</strong>
                </div>
            </a>
        </section>

        <section class="it-overview-grid" aria-label="Maintenance overview">
            <article class="ui-card it-panel">
                <div class="it-panel-head">
                    <h2>My maintenance status</h2>
                    <a class="ui-link it-panel-link" href="{{ route('operations.maintenance') }}">Open tasks <x-icon name="arrow-right" /></a>
                </div>
                <div class="it-status-bars">
                    @foreach ($statusRows as $row)
                        @php($pct = $totalAssigned > 0 ? round(($row['count'] / $totalAssigned) * 100, 1) : 0)
                        <div class="it-status-row">
                            <span class="it-status-label">
                                <i class="it-status-dot" style="background: {{ $row['color'] }};"></i>
                                {{ $row['label'] }}
                            </span>
                            <div class="it-status-track" role="img" aria-label="{{ $row['label'] }}: {{ $row['count'] }}">
                                <span style="width: {{ $pct }}%; background: {{ $row['color'] }};"></span>
                            </div>
                            <span class="it-status-metric">
                                <strong>{{ number_format($row['count']) }}</strong>
                                <small>{{ $pct }}%</small>
                            </span>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="ui-card it-panel">
                <div class="it-panel-head">
                    <h2>Quick links</h2>
                </div>
                <div class="it-quick-list">
                    <a href="{{ route('operations.maintenance') }}" class="it-quick-item">
                        <span class="it-quick-icon ui-tone-warning"><x-icon name="maintenance" /></span>
                        <span class="it-quick-label">Maintenance tasks</span>
                        <span class="it-quick-count">{{ number_format($activeMaint) }}</span>
                        <x-icon name="arrow-right" class="it-quick-arrow" />
                    </a>
                    <a href="{{ route('employee.assets') }}" class="it-quick-item">
                        <span class="it-quick-icon ui-tone-primary"><x-icon name="assets" /></span>
                        <span class="it-quick-label">My assigned assets</span>
                        <x-icon name="arrow-right" class="it-quick-arrow" />
                    </a>
                    <a href="{{ route('operations.notifications') }}" class="it-quick-item">
                        <span class="it-quick-icon ui-tone-info"><x-icon name="notifications" /></span>
                        <span class="it-quick-label">Notifications</span>
                        <x-icon name="arrow-right" class="it-quick-arrow" />
                    </a>
                    <a href="{{ route('audit-logs') }}" class="it-quick-item">
                        <span class="it-quick-icon ui-tone-neutral"><x-icon name="history" /></span>
                        <span class="it-quick-label">Audit Logs</span>
                        <x-icon name="arrow-right" class="it-quick-arrow" />
                    </a>
                </div>
            </article>
        </section>
    </div>

    <style>
        .it-dash .ui-page-header { margin-bottom: 16px; }

        .it-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 16px;
        }
        .it-kpi {
            display: grid;
            gap: 14px;
            padding: 18px 20px;
            border-radius: 14px;
            text-decoration: none;
            transition: transform 140ms ease, border-color 140ms ease;
        }
        .it-kpi:hover {
            transform: translateY(-1px);
            border-color: var(--color-primary);
        }
        .it-kpi-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .it-kpi-top > span:first-child {
            color: var(--color-muted);
            font-size: 0.82rem;
            font-weight: 600;
        }
        .it-kpi-icon {
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            color: var(--tone, var(--color-primary));
            background: var(--tone-soft, var(--color-primary-soft));
            flex: none;
        }
        .it-kpi-icon .icon { width: 17px; height: 17px; }
        .it-kpi-bottom {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
        }
        .it-kpi-bottom strong {
            color: var(--color-ink);
            font-size: 1.75rem;
            font-weight: 750;
            letter-spacing: -0.03em;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }
        .it-kpi-pill {
            padding: 2px 9px;
            border-radius: 999px;
            background: var(--tone-soft, var(--color-surface-muted));
            color: var(--tone, var(--color-muted));
            font-size: 0.72rem;
            font-weight: 650;
            white-space: nowrap;
        }

        .it-overview-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.2fr) minmax(0, 0.8fr);
            gap: 16px;
        }
        .it-panel {
            padding: 18px 20px;
            border-radius: 14px;
        }
        .it-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }
        .it-panel-head h2 {
            margin: 0;
            color: var(--color-ink);
            font-size: 0.96rem;
            font-weight: 650;
            letter-spacing: -0.01em;
        }
        .it-panel-link {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.82rem;
            font-weight: 600;
        }
        .it-panel-link .icon { width: 14px; height: 14px; }

        .it-status-bars {
            display: grid;
            gap: 13px;
        }
        .it-status-row {
            display: grid;
            grid-template-columns: 140px minmax(0, 1fr) 86px;
            align-items: center;
            gap: 12px;
        }
        .it-status-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--color-ink);
            font-size: 0.84rem;
            font-weight: 550;
        }
        .it-status-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            flex: none;
        }
        .it-status-track {
            height: 8px;
            border-radius: 999px;
            background: var(--color-surface-muted);
            overflow: hidden;
        }
        .it-status-track > span {
            display: block;
            height: 100%;
            border-radius: 999px;
        }
        .it-status-metric {
            display: flex;
            align-items: baseline;
            justify-content: flex-end;
            gap: 5px;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .it-status-metric strong {
            color: var(--color-ink);
            font-size: 0.85rem;
            font-weight: 700;
        }
        .it-status-metric small {
            color: var(--color-muted);
            font-size: 0.74rem;
        }

        .it-quick-list {
            display: grid;
            gap: 8px;
        }
        .it-quick-item {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 9px 12px;
            border: 1px solid var(--color-border);
            border-radius: 10px;
            background: var(--color-surface-muted);
            color: var(--color-ink);
            text-decoration: none;
            transition: border-color 140ms ease, background-color 140ms ease;
        }
        .it-quick-item:hover {
            border-color: var(--color-primary);
            background: var(--color-surface);
        }
        .it-quick-icon {
            display: grid;
            place-items: center;
            width: 28px;
            height: 28px;
            border-radius: 8px;
            color: var(--tone, var(--color-primary));
            background: var(--tone-soft, var(--color-primary-soft));
            flex: none;
        }
        .it-quick-icon .icon { width: 14px; height: 14px; }
        .it-quick-label {
            flex: 1;
            font-size: 0.84rem;
            font-weight: 600;
        }
        .it-quick-count {
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--color-surface);
            color: var(--color-muted);
            font-size: 0.72rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }
        .it-quick-arrow {
            width: 14px;
            height: 14px;
            color: var(--color-subtle);
            flex: none;
        }

        @media (max-width: 1040px) {
            .it-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .it-overview-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 560px) {
            .it-kpi-grid { grid-template-columns: 1fr; }
            .it-status-row { grid-template-columns: 110px minmax(0, 1fr) 74px; }
        }
    </style>
@endsection
