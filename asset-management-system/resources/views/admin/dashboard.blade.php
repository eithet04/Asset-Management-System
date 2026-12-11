@php
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening');
    $safeTotal = max(1, (int) $totalAssets);
    $pct = fn (int $count): int => $totalAssets > 0 ? (int) round(($count / $safeTotal) * 100) : 0;

    $statCards = [
        ['Total assets', $totalAssets, null, 'assets', 'primary', route('operations.assets')],
        ['Available', $availableAssets, $pct($availableAssets).'%', 'check-circle', 'success', route('operations.assets', ['status' => 'available'])],
        ['Assigned', $assignedAssets, $pct($assignedAssets).'%', 'assignments', 'info', route('operations.assets', ['status' => 'assigned'])],
        ['Under maintenance', $maintenanceAssets, $pct($maintenanceAssets).'%', 'maintenance', 'warning', route('operations.assets', ['condition' => 'under_maintenance'])],
        ['Damaged condition', $damagedAssets, $pct($damagedAssets).'%', 'alert', $damagedAssets > 0 ? 'danger' : 'neutral', route('operations.assets', ['condition' => 'damaged'])],
        ['Disposed', $disposedAssets, $pct($disposedAssets).'%', 'disposals', 'neutral', route('operations.assets', ['status' => 'disposed'])],
    ];

    $distribution = [
        ['Available', $availableAssets, 'is-success'],
        ['Assigned', $assignedAssets, 'is-info'],
        ['Under maintenance', $maintenanceAssets, 'is-warning'],
        ['Damaged', $damagedAssets, 'is-danger'],
        ['Disposed', $disposedAssets, 'is-neutral'],
    ];
@endphp

<x-layouts.app title="Dashboard" section="Workspace">
    <div class="ui-page admin-dash-page">
        <x-page-header :title="'Good '.$greeting.', '.auth()->user()->name">
            <x-slot:actions>
                <a class="ui-btn ui-btn-secondary" href="{{ route('operations.assets') }}"><x-icon name="assets" /> Open asset register</a>
                <a class="ui-btn ui-btn-primary" href="{{ route('operations.assets.create') }}"><x-icon name="plus" /> Register asset</a>
            </x-slot:actions>
        </x-page-header>

        <x-flash-messages />

        <section class="admin-kpi-grid" aria-label="Asset summary">
            @foreach ($statCards as [$label, $value, $share, $icon, $tone, $href])
                <a class="ui-card admin-kpi-card ui-tone-{{ $tone }}" href="{{ $href }}">
                    <div class="admin-kpi-top">
                        <span class="admin-kpi-label">{{ $label }}</span>
                        <span class="admin-kpi-icon" aria-hidden="true"><x-icon :name="$icon" /></span>
                    </div>
                    <div class="admin-kpi-bottom">
                        <strong class="admin-kpi-value">{{ number_format($value) }}</strong>
                        @if ($share !== null)
                            <span class="admin-kpi-share">{{ $share }}</span>
                        @endif
                    </div>
                </a>
            @endforeach
        </section>

        <div class="admin-dash-grid">
            <x-card title="Recent activities" class="admin-dash-activities">
                <x-slot:actions>
                    <a class="ui-link admin-dash-more" href="{{ route('operations.history') }}">View all history <x-icon name="arrow-right" /></a>
                </x-slot:actions>
                <x-activity-feed :activities="$recentActivities" />
            </x-card>

            <div class="admin-dash-side">
                <section class="ui-card admin-dist-card" aria-label="Asset distribution">
                    <div class="admin-dist-head">
                        <h2>Asset distribution</h2>
                        <span class="admin-dist-total">{{ number_format($totalAssets) }} total</span>
                    </div>

                    <div class="admin-dist-bar" role="img" aria-label="Asset breakdown bar">
                        @foreach ($distribution as [$dLabel, $dCount, $dClass])
                            @if ($dCount > 0)
                                <span class="admin-dist-seg {{ $dClass }}" style="width: {{ max(2, round(($dCount / $safeTotal) * 100, 2)) }}%" title="{{ $dLabel }}: {{ number_format($dCount) }}"></span>
                            @endif
                        @endforeach
                    </div>

                    <ul class="admin-dist-list">
                        @foreach ($distribution as [$dLabel, $dCount, $dClass])
                            <li>
                                <span class="admin-dist-dot {{ $dClass }}" aria-hidden="true"></span>
                                <span class="admin-dist-name">{{ $dLabel }}</span>
                                <strong class="admin-dist-val">{{ number_format($dCount) }}</strong>
                                <span class="admin-dist-pct">{{ $pct($dCount) }}%</span>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <section class="ui-card admin-quick-card" aria-label="Quick actions">
                    <h2>Quick links</h2>
                    <div class="admin-quick-links">
                        <a class="admin-quick-link" href="{{ route('operations.purchases.create') }}">
                            <span class="admin-quick-icon" aria-hidden="true"><x-icon name="purchases" /></span>
                            <span>Record purchase</span>
                            <x-icon name="chevron-right" class="admin-quick-arrow" />
                        </a>
                        <a class="admin-quick-link" href="{{ route('operations.consumables.index') }}">
                            <span class="admin-quick-icon" aria-hidden="true"><x-icon name="categories" /></span>
                            <span>Consumable inventory</span>
                            <x-icon name="chevron-right" class="admin-quick-arrow" />
                        </a>
                        <a class="admin-quick-link" href="{{ route('operations.reports') }}">
                            <span class="admin-quick-icon" aria-hidden="true"><x-icon name="reports" /></span>
                            <span>Asset reports</span>
                            <x-icon name="chevron-right" class="admin-quick-arrow" />
                        </a>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <style>
        .admin-dash-page .ui-page-header {
            margin-bottom: 20px;
        }

        /* KPI grid */
        .admin-kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }

        .admin-kpi-card {
            display: grid;
            gap: 14px;
            padding: 18px 20px;
            border-radius: 14px;
            text-decoration: none;
            color: inherit;
            transition: transform 0.14s ease, border-color 0.14s ease, box-shadow 0.14s ease;
        }

        .admin-kpi-card:hover {
            transform: translateY(-2px);
            border-color: color-mix(in srgb, var(--tone, var(--color-primary)) 40%, var(--color-border));
            box-shadow: var(--shadow-md);
        }

        .admin-kpi-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .admin-kpi-label {
            color: var(--color-muted);
            font-size: 0.84rem;
            font-weight: 600;
        }

        .admin-kpi-icon {
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            color: var(--tone, var(--color-primary));
            background: var(--tone-soft, var(--color-primary-soft));
            flex: none;
        }

        .admin-kpi-icon .icon {
            width: 17px;
            height: 17px;
        }

        .admin-kpi-bottom {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 10px;
        }

        .admin-kpi-value {
            color: var(--color-ink);
            font-size: 1.75rem;
            font-weight: 750;
            letter-spacing: -0.03em;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }

        .admin-kpi-share {
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--tone-soft, var(--color-surface-muted));
            color: var(--tone, var(--color-muted));
            font-size: 0.74rem;
            font-weight: 650;
            font-variant-numeric: tabular-nums;
        }

        /* Lower 2-column layout */
        .admin-dash-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.45fr) minmax(290px, 1fr);
            gap: 18px;
            align-items: start;
        }

        .admin-dash-more {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.84rem;
            font-weight: 600;
        }

        .admin-dash-more .icon {
            width: 14px;
            height: 14px;
        }

        .admin-dash-side {
            display: grid;
            gap: 16px;
        }

        .admin-dist-card,
        .admin-quick-card {
            padding: 20px;
            border-radius: 14px;
        }

        .admin-dist-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }

        .admin-dist-head h2,
        .admin-quick-card h2 {
            margin: 0;
            font-size: 0.98rem;
            font-weight: 650;
            color: var(--color-ink);
        }

        .admin-dist-total {
            color: var(--color-muted);
            font-size: 0.78rem;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
        }

        .admin-dist-bar {
            display: flex;
            gap: 3px;
            height: 10px;
            border-radius: 999px;
            overflow: hidden;
            background: var(--color-surface-muted);
            margin-bottom: 16px;
        }

        .admin-dist-seg {
            display: block;
            height: 100%;
            border-radius: 999px;
        }

        .admin-dist-seg.is-success, .admin-dist-dot.is-success { background: #16a34a; }
        .admin-dist-seg.is-info, .admin-dist-dot.is-info { background: #2563eb; }
        .admin-dist-seg.is-warning, .admin-dist-dot.is-warning { background: #d97706; }
        .admin-dist-seg.is-danger, .admin-dist-dot.is-danger { background: #dc2626; }
        .admin-dist-seg.is-neutral, .admin-dist-dot.is-neutral { background: #94a3b8; }

        .admin-dist-list {
            display: grid;
            gap: 10px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .admin-dist-list li {
            display: grid;
            grid-template-columns: 10px 1fr auto 36px;
            align-items: center;
            gap: 10px;
            font-size: 0.84rem;
        }

        .admin-dist-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
        }

        .admin-dist-name { color: var(--color-muted); }
        .admin-dist-val { color: var(--color-ink); font-weight: 650; font-variant-numeric: tabular-nums; text-align: right; }
        .admin-dist-pct { color: var(--color-subtle); font-size: 0.76rem; font-variant-numeric: tabular-nums; text-align: right; }

        .admin-quick-card h2 {
            margin-bottom: 12px;
        }

        .admin-quick-links {
            display: grid;
            gap: 8px;
        }

        .admin-quick-link {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px 12px;
            border: 1px solid var(--color-border);
            border-radius: 10px;
            background: var(--color-surface);
            color: var(--color-ink);
            font-size: 0.86rem;
            font-weight: 600;
            text-decoration: none;
            transition: border-color 0.14s ease, background-color 0.14s ease;
        }

        .admin-quick-link:hover {
            border-color: var(--color-primary);
            background: var(--color-primary-soft);
            color: var(--color-primary-ink);
        }

        .admin-quick-icon {
            display: grid;
            place-items: center;
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: var(--color-surface-muted);
            color: var(--color-primary);
            flex: none;
        }

        .admin-quick-icon .icon { width: 15px; height: 15px; }
        .admin-quick-arrow { width: 15px; height: 15px; margin-left: auto; color: var(--color-subtle); }

        @media (max-width: 1040px) {
            .admin-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .admin-dash-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 560px) {
            .admin-kpi-grid { grid-template-columns: 1fr; }
        }
    </style>
</x-layouts.app>
