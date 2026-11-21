<x-layouts.app title="Reports">
    <x-slot:head>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js" defer></script>
    </x-slot:head>

    <style>
        .analytics-page {
            --analytics-ink: #17243b;
            --analytics-muted: #748197;
            --analytics-border: #e5eaf2;
            display: grid;
            max-width: 1500px;
            gap: 22px;
            margin: 0 auto;
            padding: 28px clamp(18px, 3vw, 40px) 40px;
            color: var(--analytics-ink);
        }
        .analytics-page .ui-page-header { margin-bottom: 0; }
        .analytics-toolbar,
        .analytics-chart-card,
        .analytics-period-summary {
            min-width: 0;
            border: 1px solid var(--analytics-border);
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 8px 28px rgb(25 43 74 / 5%);
        }
        .analytics-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            padding: 20px 22px;
        }
        .analytics-toolbar > div { display: grid; gap: 5px; }
        .analytics-toolbar > div strong { color: var(--analytics-ink); font-size: 17px; font-weight: 650; }
        .analytics-eyebrow { color: #7c899e; font-size: 11px; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; }
        .analytics-filters { display: flex; align-items: center; gap: 10px; }
        .analytics-filters label { min-width: 145px; }
        .analytics-filters .ui-control { min-height: 42px; border-color: #dfe5ee; border-radius: 10px; background-color: #fff; }
        .analytics-filters button { min-height: 42px; border-radius: 10px; }
        .analytics-stat-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 14px; }
        .analytics-stat {
            display: grid;
            min-width: 0;
            gap: 7px;
            padding: 18px;
            border: 1px solid var(--analytics-border);
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 5px 18px rgb(25 43 74 / 3%);
        }
        .analytics-stat > span { color: #68768c; font-size: 12px; font-weight: 600; }
        .analytics-stat > strong { color: #1c3154; font-size: clamp(25px, 2.4vw, 32px); font-weight: 700; letter-spacing: -.045em; line-height: 1.15; }
        .analytics-stat > small { color: #8a96a8; font-size: 11px; }
        .analytics-stat:nth-child(1) { border-top: 3px solid #5878e6; }
        .analytics-stat:nth-child(2) { border-top: 3px solid #26a77c; }
        .analytics-stat:nth-child(3) { border-top: 3px solid #39a6bd; }
        .analytics-stat:nth-child(4) { border-top: 3px solid #e5a43a; }
        .analytics-stat:nth-child(5) { border-top: 3px solid #8b70d5; }
        .analytics-period-summary { padding: 20px 22px 22px; }
        .analytics-section-heading { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 17px; }
        .analytics-section-heading > div { display: grid; gap: 5px; }
        .analytics-section-heading h2 { margin: 0; color: #1b2c49; font-size: 16px; font-weight: 650; letter-spacing: -.02em; }
        .analytics-activity-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 11px; }
        .analytics-activity-grid > div { display: grid; gap: 4px; padding: 13px 15px; border: 1px solid #edf0f5; border-radius: 12px; background: #f8f9fc; }
        .analytics-activity-grid strong { color: #293e62; font-size: 22px; font-weight: 700; line-height: 1.2; }
        .analytics-activity-grid span { color: #74829a; font-size: 11px; }
        .analytics-chart-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .analytics-chart-card { min-width: 0; padding: 20px; }
        .analytics-chart-wide { grid-column: 1 / -1; }
        .analytics-period-chip { flex: 0 0 auto; padding: 6px 10px; border-radius: 999px; color: #526db8; background: #eef2ff; font-size: 11px; font-weight: 650; }
        .analytics-chart-canvas { position: relative; width: 100%; }
        .analytics-trend-canvas { height: 300px; }
        .analytics-donut-canvas { height: 260px; }
        .analytics-bar-canvas { height: 270px; }
        html[data-theme="dark"] .analytics-page { --analytics-ink: #e1e9f7; --analytics-muted: #9aa8be; --analytics-border: #29364a; }
        html[data-theme="dark"] .analytics-toolbar,
        html[data-theme="dark"] .analytics-chart-card,
        html[data-theme="dark"] .analytics-period-summary,
        html[data-theme="dark"] .analytics-stat { background: #121b2a; }
        html[data-theme="dark"] .analytics-toolbar > div strong,
        html[data-theme="dark"] .analytics-section-heading h2,
        html[data-theme="dark"] .analytics-stat > strong { color: #e1e9f7; }
        html[data-theme="dark"] .analytics-stat > span,
        html[data-theme="dark"] .analytics-activity-grid span { color: #a4b0c2; }
        html[data-theme="dark"] .analytics-activity-grid > div { border-color: #263448; background: #172335; }
        html[data-theme="dark"] .analytics-activity-grid strong { color: #dce6f7; }
        html[data-theme="dark"] .analytics-filters .ui-control { border-color: #344258; color: #e1e9f7; background: #172335; }
        @media (max-width: 1050px) {
            .analytics-stat-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .analytics-activity-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 720px) {
            .analytics-page { gap: 16px; padding: 20px 14px 30px; }
            .analytics-toolbar { align-items: stretch; flex-direction: column; gap: 16px; padding: 17px; }
            .analytics-filters { display: grid; grid-template-columns: 1fr 1fr; }
            .analytics-filters label { min-width: 0; }
            .analytics-filters button { grid-column: 1 / -1; }
            .analytics-stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
            .analytics-stat { padding: 14px; }
            .analytics-chart-grid { grid-template-columns: 1fr; gap: 12px; }
            .analytics-chart-wide { grid-column: auto; }
            .analytics-activity-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .analytics-chart-card, .analytics-period-summary { padding: 16px; }
            .analytics-trend-canvas { height: 270px; }
        }
    </style>

    <div class="analytics-page">
        <x-page-header title="Reports" description="Explore asset inventory and activity across your organization." />

        <section class="analytics-toolbar" aria-label="Report filters">
            <div>
                <span class="analytics-eyebrow">Reporting period</span>
                <strong>{{ $periodLabel }}</strong>
            </div>
            <form method="GET" action="{{ route('operations.analytics') }}" class="analytics-filters" data-report-filters>
                <label>
                    <span class="sr-only">Report period</span>
                    <select name="period" class="ui-control" data-report-period>
                        <option value="week" @selected($period === 'week')>Weekly</option>
                        <option value="month" @selected($period === 'month')>Monthly</option>
                        <option value="year" @selected($period === 'year')>Yearly</option>
                    </select>
                </label>
                @if ($period === 'year')
                    <label>
                        <span class="sr-only">Report year</span>
                        <input class="ui-control" type="number" name="year" min="2000" max="2100" value="{{ $dateInput }}" aria-label="Report year" data-report-date>
                    </label>
                @else
                    <label>
                        <span class="sr-only">Report {{ $period === 'week' ? 'week' : 'month' }}</span>
                        <input class="ui-control" type="{{ $period === 'week' ? 'date' : 'month' }}" name="date" value="{{ $dateInput }}" aria-label="Report {{ $period === 'week' ? 'week' : 'month' }}" data-report-date>
                    </label>
                @endif
                <button class="ui-btn ui-btn-primary" type="submit">Update report</button>
            </form>
        </section>

        <section class="analytics-stat-grid" aria-label="Current inventory summary">
            <article class="analytics-stat"><span>Total assets</span><strong>{{ number_format($totalAssets) }}</strong><small>Across all departments</small></article>
            <article class="analytics-stat"><span>Available</span><strong>{{ number_format($availableAssets) }}</strong><small>{{ $totalAssets ? number_format($availableAssets / $totalAssets * 100, 1) : '0.0' }}% of inventory</small></article>
            <article class="analytics-stat"><span>Assigned</span><strong>{{ number_format($assignedAssets) }}</strong><small>Currently in use</small></article>
            <article class="analytics-stat"><span>Under maintenance</span><strong>{{ number_format($maintenanceAssets) }}</strong><small>{{ number_format($damagedAssets) }} damaged</small></article>
            <article class="analytics-stat"><span>Retired / disposed</span><strong>{{ number_format($retiredAssets) }}</strong><small>Current inventory status</small></article>
        </section>

        <section class="analytics-period-summary" aria-label="Activity during {{ $periodLabel }}">
            <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Selected period</span><h2>{{ $periodLabel }}</h2></div></div>
            <div class="analytics-activity-grid">
                <div><strong>{{ number_format($periodRequests) }}</strong><span>Asset requests</span></div>
                <div><strong>{{ number_format($periodMaintenance) }}</strong><span>Maintenance reports</span></div>
                <div><strong>{{ number_format($periodAssignments) }}</strong><span>Assignments</span></div>
                <div><strong>{{ number_format($periodReturns) }}</strong><span>Returns</span></div>
                <div><strong>{{ number_format($periodDisposals) }}</strong><span>Disposals</span></div>
            </div>
        </section>

        <section class="analytics-chart-grid" aria-label="Asset report charts">
            <article class="analytics-chart-card analytics-chart-wide">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Activity over time</span><h2>Asset movement and service trends</h2></div><span class="analytics-period-chip">{{ $periodLabel }}</span></div>
                <div class="analytics-chart-canvas analytics-trend-canvas"><canvas id="report-trends" aria-label="Line chart showing asset activities and requests over time" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Inventory</span><h2>Assets by status</h2></div></div>
                <div class="analytics-chart-canvas analytics-donut-canvas"><canvas id="report-status" aria-label="Doughnut chart showing assets by status" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Inventory</span><h2>Assets by condition</h2></div></div>
                <div class="analytics-chart-canvas analytics-donut-canvas"><canvas id="report-condition" aria-label="Doughnut chart showing assets by condition" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Distribution</span><h2>Assets by category</h2></div></div>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-category" aria-label="Bar chart showing assets by category" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Distribution</span><h2>Assigned assets by department</h2></div></div>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-department" aria-label="Bar chart showing currently assigned assets by department" role="img"></canvas></div>
            </article>
        </section>
    </div>

    <script>
        const reportFilters = document.querySelector('[data-report-filters]');
        const reportPeriod = document.querySelector('[data-report-period]');
        reportPeriod?.addEventListener('change', () => {
            const period = reportPeriod.value;
            const params = new URLSearchParams({ period });
            window.location.assign(`${reportFilters.action}?${params.toString()}`);
        });
        document.querySelector('[data-report-date]')?.addEventListener('change', () => reportFilters.requestSubmit());

        window.addEventListener('load', () => {
        const reportCharts = {
            status: {{ Illuminate\Support\Js::from($statusChart) }},
            condition: {{ Illuminate\Support\Js::from($conditionChart) }},
            category: {{ Illuminate\Support\Js::from($categoryChart) }},
            department: {{ Illuminate\Support\Js::from($departmentChart) }},
            trend: {{ Illuminate\Support\Js::from($trendChart) }},
        };
        const chartColors = ['#4f77e8', '#22a882', '#f0a544', '#e26f83', '#8a70d6', '#3ca8bd', '#e28b45', '#718096'];
        const showChart = (id, config) => {
            const canvas = document.getElementById(id);
            if (canvas && window.Chart) new Chart(canvas, config);
        };
        const doughnutOptions = {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '66%',
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, padding: 18 } },
                tooltip: { callbacks: { label: (context) => {
                    const values = context.dataset.data;
                    const total = values.reduce((sum, value) => sum + Number(value), 0);
                    const percent = total ? (Number(context.raw) / total * 100).toFixed(1) : '0.0';
                    return `${context.label}: ${context.raw} (${percent}%)`;
                } } },
            },
        };
        showChart('report-status', { type: 'doughnut', data: { labels: reportCharts.status.labels, datasets: [{ data: reportCharts.status.values, backgroundColor: chartColors, borderWidth: 0 }] }, options: doughnutOptions });
        showChart('report-condition', { type: 'doughnut', data: { labels: reportCharts.condition.labels, datasets: [{ data: reportCharts.condition.values, backgroundColor: chartColors, borderWidth: 0 }] }, options: doughnutOptions });
        showChart('report-category', { type: 'bar', data: { labels: reportCharts.category.labels, datasets: [{ label: 'Assets', data: reportCharts.category.values, backgroundColor: '#5d7dea', borderRadius: 7, maxBarThickness: 32 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } } });
        showChart('report-department', { type: 'bar', data: { labels: reportCharts.department.labels, datasets: [{ label: 'Assigned assets', data: reportCharts.department.values, backgroundColor: '#22a882', borderRadius: 7, maxBarThickness: 32 }] }, options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } } } });
        showChart('report-trends', { type: 'line', data: { labels: reportCharts.trend.labels, datasets: [
            { label: 'Requests', data: reportCharts.trend.requests, borderColor: '#e2a13b', backgroundColor: '#e2a13b', tension: .35 },
            { label: 'Maintenance', data: reportCharts.trend.maintenance, borderColor: '#df6f82', backgroundColor: '#df6f82', tension: .35 },
            { label: 'Assignments', data: reportCharts.trend.assignments, borderColor: '#22a882', backgroundColor: '#22a882', tension: .35 },
            { label: 'Returns', data: reportCharts.trend.returns, borderColor: '#8a70d6', backgroundColor: '#8a70d6', tension: .35 },
            { label: 'Disposals', data: reportCharts.trend.disposals, borderColor: '#3ca8bd', backgroundColor: '#3ca8bd', tension: .35 },
        ] }, options: { responsive: true, maintainAspectRatio: false, interaction: { intersect: false, mode: 'index' }, plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 18 } } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false }, ticks: { maxTicksLimit: 14 } } } } });
        });
    </script>
</x-layouts.app>
