@extends('viewer.layout')

@section('content')
    <style>
        .viewer-overview-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .viewer-overview-card { min-width: 0; padding: 20px; border: 1px solid var(--color-border); border-radius: var(--radius-lg); background: var(--color-surface); box-shadow: var(--shadow-sm); }
        .viewer-overview-card h2 { margin: 0 0 5px; font-size: var(--text-base); }
        .viewer-overview-card p { margin: 0 0 15px; color: var(--color-muted); font-size: var(--text-sm); line-height: 1.5; }
        .viewer-overview-canvas { position: relative; height: 270px; }
        .viewer-overview-wide { grid-column: 1 / -1; }
        @media (max-width: 760px) { .viewer-overview-grid { grid-template-columns: 1fr; gap: 12px; } .viewer-overview-wide { grid-column: auto; } }
    </style>

    @php
        $greeting = now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening');
    @endphp

    <x-page-header :title="'Good '.$greeting.', '.$user->name" description="A live, read-only view of company asset information.">
        <x-slot:actions><x-badge tone="info">Read-only access</x-badge></x-slot:actions>
    </x-page-header>

    <x-flash-messages />

    @if ($canViewStatistics)
        <section class="ui-stat-grid" aria-label="Asset statistics">
            <x-stat-card label="Total assets" :value="number_format($statusCounts->sum())" icon="assets" hint="Across the company inventory" />
            <x-stat-card label="Available" :value="number_format((int) $statusCounts->get('available', 0))" icon="check-circle" tone="success" hint="Ready for assignment" />
            <x-stat-card label="Assigned" :value="number_format((int) $statusCounts->get('assigned', 0))" icon="assignments" tone="info" hint="Currently in use" />
            @php
                $attention = (int) $statusCounts->get('under_maintenance', 0) + (int) $statusCounts->get('damaged', 0);
            @endphp
            <x-stat-card label="Needs attention" :value="number_format($attention)" icon="alert" :tone="$attention > 0 ? 'danger' : 'neutral'" :hint="number_format((int) $statusCounts->get('under_maintenance', 0)).' in repair · '.number_format((int) $statusCounts->get('damaged', 0)).' damaged'" />
            <x-stat-card label="Recorded asset value" :value="$dashboardInsights['currency'].' '.number_format($dashboardInsights['assetValue'], 2)" icon="reports" hint="Current assets at recorded acquisition cost" />
            <x-stat-card label="Utilization" :value="number_format($dashboardInsights['utilizationRate'], 1).'%'" icon="assignments" hint="Assigned ÷ available and assigned" />
        </section>

        <x-card title="Asset status breakdown" :description="number_format($statusCounts->sum()).' total assets, by operational status.'">
            <x-slot:actions><a class="ui-link" href="{{ route('viewer.assets') }}">All assets</a></x-slot:actions>
            <x-status-meters :counts="$statusCounts" label="Asset count by status" />
        </x-card>

        <section class="viewer-overview-grid" aria-label="Organization-wide asset analytics">
            <article class="viewer-overview-card">
                <h2>Asset value by department</h2>
                <p>Current recorded acquisition cost. Assets without a current employee department are grouped as Unassigned. Currency: {{ $dashboardInsights['currency'] }}.</p>
                <div class="viewer-overview-canvas"><canvas id="viewer-department-value" aria-label="Recorded asset value by department" role="img"></canvas></div>
            </article>
            <article class="viewer-overview-card">
                <h2>Asset distribution by item</h2>
                <p>Organization-wide active asset counts by item.</p>
                <div class="viewer-overview-canvas"><canvas id="viewer-category-distribution" aria-label="Asset counts by item" role="img"></canvas></div>
            </article>
            <article class="viewer-overview-card">
                <h2>Asset distribution by location</h2>
                <p>Top locations by asset count.</p>
                <div class="viewer-overview-canvas"><canvas id="viewer-location-distribution" aria-label="Asset counts by location" role="img"></canvas></div>
            </article>
            <article class="viewer-overview-card">
                <h2>Department comparison</h2>
                <p>Assigned, available and other assets associated with each active department.</p>
                <div class="viewer-overview-canvas"><canvas id="viewer-department-comparison" aria-label="Department comparison of assigned, available and other asset counts" role="img"></canvas></div>
            </article>
            <article class="viewer-overview-card">
                <h2>Asset lifecycle statistics</h2>
                <p>Age bands use a 5-year planning life because asset-specific lifespans are not recorded.</p>
                <div class="viewer-overview-canvas"><canvas id="viewer-lifecycle" aria-label="Asset counts grouped by age against a five-year planning life" role="img"></canvas></div>
            </article>
            <article class="viewer-overview-card">
                <h2>Monthly expenditure</h2>
                <p>Recorded purchases, calculated as unit cost × quantity, over the last 12 months. Currency: {{ $dashboardInsights['currency'] }}.</p>
                <div class="viewer-overview-canvas"><canvas id="viewer-expenditure" aria-label="Monthly purchase expenditure over the last 12 months" role="img"></canvas></div>
            </article>
            <article class="viewer-overview-card viewer-overview-wide">
                <h2>Maintenance cost trends</h2>
                <p>Costs recorded for completed repairs and repairs awaiting receipt, over the last 12 months. Currency: {{ $dashboardInsights['currency'] }}.</p>
                <div class="viewer-overview-canvas"><canvas id="viewer-maintenance-cost" aria-label="Monthly maintenance costs over the last 12 months" role="img"></canvas></div>
            </article>
        </section>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js" defer></script>
        <script>
            window.addEventListener('load', () => {
                if (!window.Chart) return;
                const dashboardCharts = {
                    departmentValue: {{ Illuminate\Support\Js::from($dashboardInsights['departmentValueChart']) }},
                    category: {{ Illuminate\Support\Js::from($dashboardInsights['categoryChart']) }},
                    location: {{ Illuminate\Support\Js::from($dashboardInsights['locationChart']) }},
                    department: {{ Illuminate\Support\Js::from($dashboardInsights['departmentChart']) }},
                    lifecycle: {{ Illuminate\Support\Js::from($dashboardInsights['lifecycleChart']) }},
                    expenditure: {{ Illuminate\Support\Js::from($dashboardInsights['expenditureChart']) }},
                    maintenance: {{ Illuminate\Support\Js::from($dashboardInsights['maintenanceChart']) }},
                };
                const currency = {{ Illuminate\Support\Js::from($dashboardInsights['currency']) }};
                const colors = ['#4f77e8', '#22a882', '#f0a544', '#e26f83', '#8a70d6', '#3ca8bd', '#e28b45', '#718096'];
                const moneyAxis = () => ({ beginAtZero: true, ticks: { callback: (value) => `${currency} ${Number(value).toLocaleString()}` } });
                const moneyTooltip = (context) => `${context.dataset.label}: ${currency} ${Number(context.raw).toLocaleString()}`;
                const createChart = (id, type, labels, datasets, options = {}) => {
                    const canvas = document.getElementById(id);
                    if (canvas) new Chart(canvas, { type, data: { labels, datasets }, options: { responsive: true, maintainAspectRatio: false, ...options } });
                };

                createChart('viewer-department-value', 'bar', dashboardCharts.departmentValue.labels, [{ label: 'Recorded acquisition value', data: dashboardCharts.departmentValue.values, backgroundColor: '#4f77e8', borderRadius: 7 }], {
                    indexAxis: 'y', plugins: { legend: { display: false }, tooltip: { callbacks: { label: moneyTooltip } } }, scales: { x: moneyAxis(), y: { grid: { display: false } } },
                });
                createChart('viewer-category-distribution', 'doughnut', dashboardCharts.category.labels, [{ data: dashboardCharts.category.values, backgroundColor: colors, borderWidth: 0 }], {
                    cutout: '62%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14 } } },
                });
                createChart('viewer-location-distribution', 'bar', dashboardCharts.location.labels, [{ label: 'Assets', data: dashboardCharts.location.values, backgroundColor: '#22a882', borderRadius: 7 }], {
                    indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } },
                });
                createChart('viewer-department-comparison', 'bar', dashboardCharts.department.labels, [
                    { label: 'Assigned', data: dashboardCharts.department.assigned, backgroundColor: '#4f77e8' },
                    { label: 'Available', data: dashboardCharts.department.available, backgroundColor: '#22a882' },
                    { label: 'Other statuses', data: dashboardCharts.department.other, backgroundColor: '#f0a544' },
                ], { indexAxis: 'y', plugins: { legend: { position: 'bottom' } }, scales: { x: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }, y: { stacked: true, grid: { display: false } } } });
                createChart('viewer-lifecycle', 'bar', dashboardCharts.lifecycle.labels, [{ label: 'Assets', data: dashboardCharts.lifecycle.values, backgroundColor: '#8a70d6', borderRadius: 7 }], {
                    plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } },
                });
                createChart('viewer-expenditure', 'bar', dashboardCharts.expenditure.labels, [{ label: 'Purchase expenditure', data: dashboardCharts.expenditure.values, backgroundColor: '#e2a13b', borderRadius: 7 }], {
                    plugins: { legend: { display: false }, tooltip: { callbacks: { label: moneyTooltip } } }, scales: { y: moneyAxis(), x: { grid: { display: false } } },
                });
                createChart('viewer-maintenance-cost', 'line', dashboardCharts.maintenance.labels, [{ label: 'Maintenance cost', data: dashboardCharts.maintenance.values, borderColor: '#df6f82', backgroundColor: 'rgb(223 111 130 / 16%)', fill: true, tension: .3 }], {
                    plugins: { legend: { display: false }, tooltip: { callbacks: { label: moneyTooltip } } }, scales: { y: moneyAxis(), x: { grid: { display: false } } },
                });
            });
        </script>
    @else
        <x-card>
            <x-empty-state title="Company asset information" message="Browse the asset list, or see assets by item, department and location." icon="assets">
                <a class="ui-btn ui-btn-primary ui-btn-sm" href="{{ route('viewer.assets') }}">Open the asset list</a>
            </x-empty-state>
        </x-card>
    @endif
@endsection
