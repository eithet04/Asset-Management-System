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
        .analytics-hero { display: flex; align-items: end; justify-content: space-between; gap: 24px; padding: 27px 30px; border: 1px solid var(--color-border); border-radius: 18px; background: linear-gradient(115deg, var(--color-primary-soft), var(--color-surface) 65%); }
        .analytics-hero h2 { margin: 5px 0 7px; color: var(--color-ink); font-size: clamp(23px, 2.5vw, 32px); line-height: 1.15; letter-spacing: -.035em; }
        .analytics-hero p { max-width: 560px; margin: 0; color: var(--color-muted); font-size: 14px; }
        .analytics-hero .ui-btn { flex: none; }
        .analytics-toolbar,
        .analytics-chart-card,
        .analytics-period-summary {
            min-width: 0;
            border: 1px solid var(--analytics-border);
            border-radius: 14px;
            background: var(--color-surface);
            box-shadow: var(--shadow-sm);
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
            border-radius: 12px;
            background: var(--color-surface);
            box-shadow: none;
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
        .analytics-chart-card { min-width: 0; padding: 22px; transition: border-color .15s ease, box-shadow .15s ease; }
        .analytics-chart-card:hover { border-color: var(--color-border-strong); box-shadow: var(--shadow-md); }
        .analytics-chart-grid .analytics-chart-wide { border-top: 3px solid var(--color-primary); }
        .analytics-chart-wide { grid-column: 1 / -1; }
        .analytics-period-chip { flex: 0 0 auto; padding: 6px 10px; border-radius: 999px; color: #526db8; background: #eef2ff; font-size: 11px; font-weight: 650; }
        .analytics-chart-canvas { position: relative; width: 100%; }
        .analytics-trend-canvas { height: 300px; }
        .analytics-donut-canvas { height: 260px; }
        .analytics-bar-canvas { height: 270px; }
        .analytics-life-stat { margin: -5px 0 14px; color: #526db8; font-size: 13px; font-weight: 700; }
        .analytics-insight-note { margin: 0 0 14px; color: #748197; font-size: 12px; line-height: 1.5; }
        .analytics-insight-table { display: block; width: 100%; overflow-x: auto; border-collapse: collapse; font-size: 12px; }
        .analytics-insight-table th, .analytics-insight-table td { padding: 10px 9px; border-bottom: 1px solid #edf0f5; text-align: left; vertical-align: top; }
        .analytics-insight-table th { color: #748197; font-size: 10px; letter-spacing: .06em; text-transform: uppercase; }
        .analytics-insight-table td { color: #34445f; }
        .analytics-priority { display: inline-block; padding: 4px 8px; border-radius: 999px; color: #8e4b2d; background: #fff1e8; font-size: 10px; font-weight: 700; }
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
        html[data-theme="dark"] .analytics-insight-table th, html[data-theme="dark"] .analytics-insight-note { color: #a4b0c2; }
        html[data-theme="dark"] .analytics-insight-table td { color: #dce6f7; border-color: #263448; }
        html[data-theme="dark"] .analytics-priority { color: #ffd1b9; background: #402b25; }
        html[data-theme="dark"] .analytics-filters .ui-control { border-color: #344258; color: #e1e9f7; background: #172335; }
        @media (max-width: 1050px) {
            .analytics-stat-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .analytics-activity-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 720px) {
            .analytics-hero { align-items: stretch; flex-direction: column; padding: 20px; }
            .analytics-hero .ui-btn { align-self: flex-start; }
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

        <section class="analytics-hero" aria-label="Reports overview">
            <div><span class="analytics-eyebrow">ASSET INTELLIGENCE</span><h2>Understand your asset portfolio</h2><p>Track inventory, activity, costs, and asset condition in one place. Choose a period below to explore the trends.</p></div>
            <a class="ui-btn ui-btn-secondary" href="{{ route('operations.reports') }}">View report records</a>
        </section>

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
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Distribution</span><h2>Assets by item</h2></div></div>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-category" aria-label="Bar chart showing assets by item" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Distribution</span><h2>Assets by brand</h2></div></div>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-brand" aria-label="Bar chart showing assets by brand" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Distribution</span><h2>Assigned assets by department</h2></div></div>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-department" aria-label="Bar chart showing currently assigned assets by department" role="img"></canvas></div>
            </article>
        </section>

        <section class="analytics-chart-grid" aria-label="Asset cost, lifecycle and maintenance reports">
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Acquisition</span><h2>Purchase value by brand</h2></div><span class="analytics-period-chip">{{ $currency }}</span></div>
                <p class="analytics-insight-note">Purchased quantity × unit price, including units not yet registered as assets.</p>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-brand-value" aria-label="Bar chart of purchase value by brand" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Acquisition</span><h2>Asset purchase cost by year</h2></div><span class="analytics-period-chip">{{ $currency }}</span></div>
                <p class="analytics-insight-note">Last five calendar years, based on purchase dates and costs recorded on asset records.</p>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-purchase-cost" aria-label="Bar chart of recorded asset purchase cost by year" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Current allocation</span><h2>Recorded asset value by department</h2></div><span class="analytics-period-chip">{{ $currency }}</span></div>
                <p class="analytics-insight-note">Acquisition cost for assets currently held by employees in each department. Assets without a current department appear as Unassigned.</p>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-department-value" aria-label="Bar chart of recorded asset acquisition value by current department" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Service cost · last 12 months</span><h2>Maintenance expenses by month</h2></div><span class="analytics-period-chip">{{ $currency }}</span></div>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-maintenance-expense" aria-label="Line chart of maintenance expenses by month over the last 12 months" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Service cost · last 12 months</span><h2>Repair cost by asset item</h2></div><span class="analytics-period-chip">{{ $currency }}</span></div>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-repair-category" aria-label="Bar chart of repair costs by asset item over the last 12 months" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Current inventory</span><h2>Asset utilization rate</h2></div></div>
                <p class="analytics-life-stat">{{ number_format($utilizationChart['rate'], 1) }}% of serviceable assets are assigned</p>
                <p class="analytics-insight-note">Calculated as assigned ÷ (assigned + available). Damaged, under-repair, retired and disposed assets are excluded.</p>
                <div class="analytics-chart-canvas analytics-donut-canvas"><canvas id="report-utilization" aria-label="Doughnut chart comparing assigned and available serviceable assets" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Planning estimate</span><h2>Assets by useful-life age</h2></div></div>
                <p class="analytics-insight-note">Uses a 5-year planning life because asset-specific useful-life data is not recorded.</p>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-life-cycle" aria-label="Bar chart of asset age bands based on a five-year planning life" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Coverage · next 12 months</span><h2>Warranty expiration timeline</h2></div><span class="analytics-period-chip">{{ number_format($warrantyChart['expired']) }} expired</span></div>
                <p class="analytics-insight-note">Based on warranty expiry dates stored on asset records.</p>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-warranty-timeline" aria-label="Bar chart of asset warranty expirations by month over the next 12 months" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Repair frequency · last 12 months</span><h2>Most frequently repaired assets</h2></div></div>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-repair-frequency" aria-label="Bar chart of the ten assets with the most completed repairs in the last 12 months" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Exceptions</span><h2>Lost and damaged asset statistics</h2></div></div>
                <p class="analytics-insight-note">Missing means a missing finding recorded during a verification session in the last 12 months; confirm it before treating an asset as lost.</p>
                <div class="analytics-chart-canvas analytics-bar-canvas"><canvas id="report-loss-damage" aria-label="Bar chart comparing currently damaged assets and assets with recent missing verification findings" role="img"></canvas></div>
            </article>
            <article class="analytics-chart-card">
                <div class="analytics-section-heading"><div><span class="analytics-eyebrow">Planning estimate</span><h2>Assets nearing end of useful life</h2></div><span class="analytics-period-chip">{{ number_format($endOfLifeCount) }} assets</span></div>
                <p class="analytics-insight-note">Assets at least 4 years old are shown so teams can plan before the 5-year estimate. This is a planning signal, not an automatic retirement date. Showing {{ min(15, $endOfLifeCount) }} oldest assets.</p>
                <table class="analytics-insight-table">
                    <thead><tr><th>Asset</th><th>Item</th><th>Purchase date</th><th>Estimate</th></tr></thead>
                    <tbody>
                        @forelse ($endOfLifeAssets as $asset)
                            <tr><td><strong>{{ $asset->asset_code }}</strong><br>{{ $asset->name }}</td><td>{{ $asset->category?->name ?? '—' }}</td><td>{{ $asset->purchase_date?->format('M j, Y') }}</td><td>{{ $asset->purchase_date?->addYears(5)->format('M Y') }}</td></tr>
                        @empty
                            <tr><td colspan="4">No active assets have reached the 4-year planning window.</td></tr>
                        @endforelse
                    </tbody>
                </table>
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
            brand: {{ Illuminate\Support\Js::from($brandChart) }},
            department: {{ Illuminate\Support\Js::from($departmentChart) }},
            trend: {{ Illuminate\Support\Js::from($trendChart) }},
            purchaseCost: {{ Illuminate\Support\Js::from($purchaseCostChart) }},
            departmentValue: {{ Illuminate\Support\Js::from($departmentValueChart) }},
            maintenanceExpense: {{ Illuminate\Support\Js::from($maintenanceExpenseChart) }},
            repairCategory: {{ Illuminate\Support\Js::from($repairCategoryChart) }},
            utilization: {{ Illuminate\Support\Js::from($utilizationChart) }},
            lifeCycle: {{ Illuminate\Support\Js::from($lifeCycleChart) }},
            warranty: {{ Illuminate\Support\Js::from($warrantyChart) }},
            repairFrequency: {{ Illuminate\Support\Js::from($repairFrequencyChart) }},
            lossDamage: {{ Illuminate\Support\Js::from($lossDamageChart) }},
        };
        const chartColors = ['#4f77e8', '#22a882', '#f0a544', '#e26f83', '#8a70d6', '#3ca8bd', '#e28b45', '#718096'];
        const currency = {{ Illuminate\Support\Js::from($currency) }};
        const moneyLabel = (value) => `${currency} ${Number(value).toLocaleString()}`;
        const moneyTooltip = (context) => `${context.dataset.label}: ${moneyLabel(context.raw)}`;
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
        showChart('report-brand', { type: 'bar', data: { labels: reportCharts.brand.labels, datasets: [{ label: 'Assets', data: reportCharts.brand.values, backgroundColor: '#8a70d6', borderRadius: 7, maxBarThickness: 32 }] }, options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { afterLabel: (context) => `Purchase value: ${moneyLabel(reportCharts.brand.costs[context.dataIndex] || 0)}` } } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } } } });
        showChart('report-department', { type: 'bar', data: { labels: reportCharts.department.labels, datasets: [{ label: 'Assigned assets', data: reportCharts.department.values, backgroundColor: '#22a882', borderRadius: 7, maxBarThickness: 32 }] }, options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } } } });
        showChart('report-trends', { type: 'line', data: { labels: reportCharts.trend.labels, datasets: [
            { label: 'Requests', data: reportCharts.trend.requests, borderColor: '#e2a13b', backgroundColor: '#e2a13b', tension: .35 },
            { label: 'Maintenance', data: reportCharts.trend.maintenance, borderColor: '#df6f82', backgroundColor: '#df6f82', tension: .35 },
            { label: 'Assignments', data: reportCharts.trend.assignments, borderColor: '#22a882', backgroundColor: '#22a882', tension: .35 },
            { label: 'Returns', data: reportCharts.trend.returns, borderColor: '#8a70d6', backgroundColor: '#8a70d6', tension: .35 },
            { label: 'Disposals', data: reportCharts.trend.disposals, borderColor: '#3ca8bd', backgroundColor: '#3ca8bd', tension: .35 },
        ] }, options: { responsive: true, maintainAspectRatio: false, interaction: { intersect: false, mode: 'index' }, plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 18 } } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false }, ticks: { maxTicksLimit: 14 } } } } });
        const moneyAxis = () => ({ beginAtZero: true, ticks: { callback: (value) => `${currency} ${Number(value).toLocaleString()}` } });
        const moneyChartOptions = { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: moneyTooltip } } } };
        showChart('report-brand-value', { type: 'bar', data: { labels: reportCharts.brand.labels, datasets: [{ label: 'Purchase value', data: reportCharts.brand.costs, backgroundColor: '#8a70d6', borderRadius: 7, maxBarThickness: 30 }] }, options: { ...moneyChartOptions, indexAxis: 'y', scales: { x: moneyAxis(), y: { grid: { display: false } } } } });
        showChart('report-purchase-cost', { type: 'bar', data: { labels: reportCharts.purchaseCost.labels, datasets: [{ label: 'Purchase cost', data: reportCharts.purchaseCost.values, backgroundColor: '#5d7dea', borderRadius: 7, maxBarThickness: 36 }] }, options: { ...moneyChartOptions, scales: { y: moneyAxis(), x: { grid: { display: false } } } } });
        showChart('report-department-value', { type: 'bar', data: { labels: reportCharts.departmentValue.labels, datasets: [{ label: 'Recorded acquisition value', data: reportCharts.departmentValue.values, backgroundColor: '#22a882', borderRadius: 7, maxBarThickness: 30 }] }, options: { ...moneyChartOptions, indexAxis: 'y', scales: { x: moneyAxis(), y: { grid: { display: false } } } } });
        showChart('report-maintenance-expense', { type: 'line', data: { labels: reportCharts.maintenanceExpense.labels, datasets: [{ label: 'Maintenance expenses', data: reportCharts.maintenanceExpense.values, borderColor: '#df6f82', backgroundColor: 'rgb(223 111 130 / 16%)', fill: true, tension: .3 }] }, options: { ...moneyChartOptions, scales: { y: moneyAxis(), x: { grid: { display: false } } } } });
        showChart('report-repair-category', { type: 'bar', data: { labels: reportCharts.repairCategory.labels, datasets: [{ label: 'Repair cost', data: reportCharts.repairCategory.values, backgroundColor: '#e2a13b', borderRadius: 7, maxBarThickness: 32 }] }, options: { ...moneyChartOptions, scales: { y: moneyAxis(), x: { grid: { display: false } } } } });
        showChart('report-utilization', { type: 'doughnut', data: { labels: reportCharts.utilization.labels, datasets: [{ data: reportCharts.utilization.values, backgroundColor: ['#4f77e8', '#dfe6f2'], borderWidth: 0 }] }, options: doughnutOptions });
        showChart('report-life-cycle', { type: 'bar', data: { labels: reportCharts.lifeCycle.labels, datasets: [{ label: 'Assets', data: reportCharts.lifeCycle.values, backgroundColor: '#8a70d6', borderRadius: 7, maxBarThickness: 38 }] }, options: { ...moneyChartOptions, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } } });
        showChart('report-warranty-timeline', { type: 'bar', data: { labels: reportCharts.warranty.labels, datasets: [{ label: 'Warranty expirations', data: reportCharts.warranty.values, backgroundColor: '#3ca8bd', borderRadius: 7, maxBarThickness: 28 }] }, options: { ...moneyChartOptions, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } } });
        showChart('report-repair-frequency', { type: 'bar', data: { labels: reportCharts.repairFrequency.labels, datasets: [{ label: 'Completed repairs', data: reportCharts.repairFrequency.values, backgroundColor: '#e26f83', borderRadius: 7, maxBarThickness: 24 }] }, options: { ...moneyChartOptions, indexAxis: 'y', scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } } } });
        showChart('report-loss-damage', { type: 'bar', data: { labels: reportCharts.lossDamage.labels, datasets: [{ label: 'Assets / findings', data: reportCharts.lossDamage.values, backgroundColor: ['#e26f83', '#f0a544'], borderRadius: 7, maxBarThickness: 42 }] }, options: { ...moneyChartOptions, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } } });
        });
    </script>
</x-layouts.app>
