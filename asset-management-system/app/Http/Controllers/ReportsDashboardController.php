<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetDisposal;
use App\Models\AssetRequest;
use App\Models\AssetReturn;
use App\Models\AssetVerificationItem;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\MaintenanceRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportsDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $period = $request->query('period', 'week');
        abort_unless(is_string($period) && in_array($period, ['week', 'month', 'year'], true), 404);

        $today = CarbonImmutable::today();
        $dateValue = $request->query('date');
        $yearValue = $request->query('year');

        if ($period === 'week') {
            $anchor = $this->parseDate($dateValue, 'Y-m-d') ?? $today;
            $start = $anchor->startOfWeek();
            $end = $start->addDays(6)->endOfDay();
            $labels = collect(range(0, 6))->map(fn (int $offset): string => $start->addDays($offset)->format('Y-m-d'));
            $dateInput = $anchor->format('Y-m-d');
            $periodLabel = $start->format('M j').' to '.$end->format('M j, Y');
        } elseif ($period === 'month') {
            $anchor = $this->parseDate($dateValue, '!Y-m') ?? $today;
            $start = $anchor->startOfMonth();
            $end = $anchor->endOfMonth()->endOfDay();
            $labels = collect(range(1, $anchor->daysInMonth))->map(fn (int $day): string => $anchor->format('Y-m-').str_pad((string) $day, 2, '0', STR_PAD_LEFT));
            $dateInput = $anchor->format('Y-m');
            $periodLabel = $anchor->format('F Y');
        } else {
            $selectedYear = is_string($yearValue) && preg_match('/^\d{4}$/', $yearValue) ? (int) $yearValue : (int) $today->format('Y');
            abort_unless($selectedYear >= 2000 && $selectedYear <= 2100, 404);
            $anchor = CarbonImmutable::create($selectedYear, 1, 1);
            $start = $anchor->startOfYear();
            $end = $anchor->endOfYear()->endOfDay();
            $labels = collect(range(1, 12))->map(fn (int $month): string => $anchor->month($month)->format('Y-m'));
            $dateInput = (string) $selectedYear;
            $periodLabel = (string) $selectedYear;
        }

        $assetsByStatus = Asset::query()->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');
        $assetsByCondition = Asset::query()->select('condition', DB::raw('COUNT(*) as total'))->groupBy('condition')->pluck('total', 'condition');
        $assetsByCategory = Category::query()->withCount('assets')->orderByDesc('assets_count')->get();
        $assetsByDepartment = Department::query()
            ->leftJoin('asset_assignments', function ($join): void {
                $join->on('departments.id', '=', 'asset_assignments.department_id')->whereNull('asset_assignments.closed_at');
            })
            ->select('departments.name', DB::raw('COUNT(asset_assignments.id) as total'))
            ->groupBy('departments.id', 'departments.name')
            ->orderByDesc('total')->get();

        $requests = $this->dailyCounts(AssetRequest::query(), 'created_at', $start, $end);
        $maintenance = $this->dailyCounts(MaintenanceRecord::query(), 'reported_at', $start, $end);
        $assignments = $this->dailyCounts(AssetAssignment::query(), 'assigned_at', $start, $end);
        $returns = $this->dailyCounts(AssetReturn::query(), 'returned_at', $start, $end);
        $disposals = $this->dailyCounts(AssetDisposal::query()->whereNotNull('disposed_at'), 'disposed_at', $start, $end);

        $fiveYearStart = $today->startOfYear()->subYears(4);
        $purchaseYearExpression = $this->dateBucketExpression('purchase_date', 'year');
        $purchaseCosts = Asset::query()->whereNotNull('purchase_date')->whereNotNull('purchase_cost')
            ->whereBetween('purchase_date', [$fiveYearStart->toDateString(), $today->endOfYear()->toDateString()])
            ->selectRaw("{$purchaseYearExpression} as report_period, SUM(purchase_cost) as total")
            ->groupByRaw($purchaseYearExpression)->pluck('total', 'report_period');
        $purchaseYears = collect(range((int) $fiveYearStart->format('Y'), (int) $today->format('Y')));

        $monthStart = $today->startOfMonth()->subMonths(11);
        $monthEnd = $today->endOfMonth();
        $reportMonths = collect(range(0, 11))->map(fn (int $offset) => $monthStart->addMonths($offset));
        $monthExpression = $this->dateBucketExpression('completed_at', 'month');
        $maintenanceCosts = MaintenanceRecord::query()->whereIn('status', ['completed', 'awaiting_receipt'])
            ->whereNotNull('completed_at')->whereBetween('completed_at', [$monthStart, $monthEnd])
            ->selectRaw("{$monthExpression} as report_period, COALESCE(SUM(cost), 0) as total")
            ->groupByRaw($monthExpression)->pluck('total', 'report_period');
        $repairCostsByCategory = DB::table('maintenance_records')
            ->join('assets', 'assets.id', '=', 'maintenance_records.asset_id')
            ->join('categories', 'categories.id', '=', 'assets.category_id')
            ->whereNull('maintenance_records.deleted_at')
            ->whereIn('maintenance_records.status', ['completed', 'awaiting_receipt'])
            ->whereNotNull('maintenance_records.completed_at')
            ->whereBetween('maintenance_records.completed_at', [$monthStart, $monthEnd])
            ->selectRaw('categories.name as category_name, COALESCE(SUM(maintenance_records.cost), 0) as total')
            ->groupBy('categories.id', 'categories.name')->orderByDesc('total')->get();
        $departmentValues = DB::table('assets')
            ->leftJoin('employees', 'employees.id', '=', 'assets.current_employee_id')
            ->leftJoin('departments', 'departments.id', '=', 'employees.department_id')
            ->whereNotIn('assets.status', ['disposed', 'retired'])
            ->selectRaw("COALESCE(departments.name, 'Unassigned') as department_name, COALESCE(SUM(assets.purchase_cost), 0) as total")
            ->groupBy('departments.id', 'departments.name')->orderByDesc('total')->get();

        $serviceableAssets = Asset::query()->whereIn('status', ['available', 'assigned'])->count();
        $assignedServiceableAssets = Asset::query()->where('status', 'assigned')->count();
        $utilizationRate = $serviceableAssets > 0 ? round($assignedServiceableAssets / $serviceableAssets * 100, 1) : 0.0;

        $warrantyMonths = collect(range(0, 11))->map(fn (int $offset) => $today->startOfMonth()->addMonths($offset));
        $warrantyEnd = $today->startOfMonth()->addMonths(11)->endOfMonth();
        $warrantyMonthExpression = $this->dateBucketExpression('warranty_expiry_date', 'month');
        $warrantyCounts = Asset::query()->whereNotNull('warranty_expiry_date')
            ->whereBetween('warranty_expiry_date', [$today->toDateString(), $warrantyEnd->toDateString()])
            ->selectRaw("{$warrantyMonthExpression} as report_period, COUNT(*) as total")
            ->groupByRaw($warrantyMonthExpression)->pluck('total', 'report_period');
        $expiredWarrantyCount = Asset::query()->whereDate('warranty_expiry_date', '<', $today->toDateString())->count();

        $repairedStatuses = ['completed', 'awaiting_receipt'];
        $repairFrequency = DB::table('maintenance_records')
            ->join('assets', 'assets.id', '=', 'maintenance_records.asset_id')
            ->whereNull('maintenance_records.deleted_at')
            ->whereIn('maintenance_records.status', $repairedStatuses)
            ->whereNotNull('maintenance_records.completed_at')
            ->whereBetween('maintenance_records.completed_at', [$monthStart, $monthEnd])
            ->selectRaw('assets.asset_code, assets.name, COUNT(maintenance_records.id) as total')
            ->groupBy('assets.id', 'assets.asset_code', 'assets.name')->orderByDesc('total')->limit(10)->get();

        $lostAssets = AssetVerificationItem::query()->where('finding', 'missing')->whereNotNull('asset_id')
            ->whereHas('session', fn (Builder $query) => $query->whereBetween('verified_at', [$monthStart, $monthEnd]))
            ->distinct('asset_id')->count('asset_id');
        $damagedAssetsNow = Asset::query()->where('status', 'damaged')->count();

        $usefulLifeStart = $today->subYears(4)->toDateString();
        $fiveYearCutoff = $today->subYears(5)->toDateString();
        $endOfLifeQuery = Asset::query()->with('category')->whereNotIn('status', ['disposed', 'retired'])
            ->whereNotNull('purchase_date')->whereDate('purchase_date', '<=', $usefulLifeStart);
        $endOfLifeCount = (clone $endOfLifeQuery)->count();
        $endOfLifeAssets = (clone $endOfLifeQuery)->orderBy('purchase_date')->limit(15)->get();
        $activeAssetsForLife = Asset::query()->whereNotIn('status', ['disposed', 'retired']);
        $lifeCycleValues = [
            (clone $activeAssetsForLife)->whereDate('purchase_date', '>', $usefulLifeStart)->count(),
            (clone $activeAssetsForLife)->whereDate('purchase_date', '<=', $usefulLifeStart)->whereDate('purchase_date', '>', $fiveYearCutoff)->count(),
            (clone $activeAssetsForLife)->whereDate('purchase_date', '<=', $fiveYearCutoff)->count(),
            (clone $activeAssetsForLife)->whereNull('purchase_date')->count(),
        ];

        $repeatRepairIds = MaintenanceRecord::query()->whereIn('status', $repairedStatuses)
            ->whereNotNull('completed_at')->groupBy('asset_id')->havingRaw('COUNT(*) >= 3')->pluck('asset_id')->all();
        $highRepairCostIds = DB::table('maintenance_records')->join('assets', 'assets.id', '=', 'maintenance_records.asset_id')
            ->whereNull('maintenance_records.deleted_at')
            ->whereIn('maintenance_records.status', $repairedStatuses)->whereNotNull('maintenance_records.completed_at')
            ->whereNotNull('assets.purchase_cost')->where('assets.purchase_cost', '>', 0)
            ->groupBy('maintenance_records.asset_id', 'assets.purchase_cost')
            ->havingRaw('SUM(COALESCE(maintenance_records.cost, 0)) >= assets.purchase_cost * 0.5')
            ->pluck('maintenance_records.asset_id')->all();
        $replacementQuery = Asset::query()->with('category')->whereNotIn('status', ['disposed', 'retired'])
            ->where(function (Builder $query) use ($today, $repeatRepairIds, $highRepairCostIds): void {
                $query->where('status', 'damaged')->orWhere('condition', 'poor')
                    ->orWhereDate('purchase_date', '<=', $today->subYears(5)->toDateString())
                    ->orWhereIn('id', $repeatRepairIds)->orWhereIn('id', $highRepairCostIds);
            });
        $replacementCount = (clone $replacementQuery)->count();
        $replacementAssets = (clone $replacementQuery)->orderByRaw("CASE WHEN status = 'damaged' THEN 0 WHEN condition = 'poor' THEN 1 ELSE 2 END")
            ->orderBy('purchase_date')->limit(30)->get();
        $replacementRepairStats = $replacementAssets->isEmpty() ? collect() : MaintenanceRecord::query()
            ->whereIn('status', $repairedStatuses)->whereNotNull('completed_at')
            ->whereIn('asset_id', $replacementAssets->modelKeys())
            ->selectRaw('asset_id, COUNT(*) as repair_count, COALESCE(SUM(cost), 0) as repair_cost')
            ->groupBy('asset_id')->get()->keyBy('asset_id');
        $replacementRecommendations = $replacementAssets->map(function (Asset $asset) use ($today, $replacementRepairStats): array {
            $repairStats = $replacementRepairStats->get($asset->id);
            $repairCount = (int) ($repairStats?->repair_count ?? 0);
            $repairCost = (float) ($repairStats?->repair_cost ?? 0);
            $purchaseCost = (float) ($asset->purchase_cost ?? 0);
            $ageYears = $asset->purchase_date ? (int) $asset->purchase_date->diffInYears($today) : null;
            $reasons = [];
            if ($asset->status === 'damaged') {
                $reasons[] = 'Currently damaged';
            }
            if ($asset->condition === 'poor') {
                $reasons[] = 'Poor condition';
            }
            if ($ageYears !== null && $ageYears >= 5) {
                $reasons[] = 'At least 5 years old';
            }
            if ($repairCount >= 3) {
                $reasons[] = $repairCount.' completed repairs';
            }
            if ($purchaseCost > 0 && $repairCost >= $purchaseCost * 0.5) {
                $reasons[] = 'Repairs reached 50% of purchase cost';
            }

            return [
                'asset_code' => $asset->asset_code,
                'name' => $asset->name,
                'category' => $asset->category?->name ?? 'Uncategorized',
                'age_years' => $ageYears,
                'repair_count' => $repairCount,
                'reasons' => $reasons,
                'priority' => $asset->status === 'damaged' || ($purchaseCost > 0 && $repairCost >= $purchaseCost * 0.5) ? 'High' : 'Review',
            ];
        });

        $bucket = function (array $counts) use ($labels, $period): array {
            return $labels->map(function (string $label) use ($counts, $period): int {
                if ($period === 'year') {
                    return collect($counts)->filter(fn (int $count, string $day): bool => str_starts_with($day, $label))->sum();
                }

                return $counts[$label] ?? 0;
            })->values()->all();
        };

        return view('operations.analytics', [
            'period' => $period,
            'dateInput' => $dateInput,
            'periodLabel' => $periodLabel,
            'periodStart' => $start,
            'periodEnd' => $end,
            'totalAssets' => Asset::query()->count(),
            'availableAssets' => (int) ($assetsByStatus['available'] ?? 0),
            'assignedAssets' => (int) ($assetsByStatus['assigned'] ?? 0),
            'maintenanceAssets' => (int) ($assetsByStatus['under_maintenance'] ?? 0),
            'damagedAssets' => (int) ($assetsByStatus['damaged'] ?? 0),
            'retiredAssets' => (int) ($assetsByStatus['retired'] ?? 0) + (int) ($assetsByStatus['disposed'] ?? 0),
            'periodRequests' => AssetRequest::query()->whereBetween('created_at', [$start, $end])->count(),
            'periodMaintenance' => MaintenanceRecord::query()->whereBetween('reported_at', [$start, $end])->count(),
            'periodAssignments' => AssetAssignment::query()->whereBetween('assigned_at', [$start, $end])->count(),
            'periodReturns' => AssetReturn::query()->whereBetween('returned_at', [$start, $end])->count(),
            'periodDisposals' => AssetDisposal::query()->whereNotNull('disposed_at')->whereBetween('disposed_at', [$start, $end])->count(),
            'statusChart' => ['labels' => $assetsByStatus->keys()->map(fn (string $key): string => str($key)->replace('_', ' ')->title())->values(), 'values' => $assetsByStatus->values()],
            'conditionChart' => ['labels' => $assetsByCondition->keys()->map(fn (string $key): string => str($key)->replace('_', ' ')->title())->values(), 'values' => $assetsByCondition->values()],
            'categoryChart' => ['labels' => $assetsByCategory->pluck('name'), 'values' => $assetsByCategory->pluck('assets_count')],
            'departmentChart' => ['labels' => $assetsByDepartment->pluck('name'), 'values' => $assetsByDepartment->pluck('total')],
            'trendChart' => [
                'labels' => $labels->map(fn (string $label): string => $period === 'year' ? CarbonImmutable::createFromFormat('Y-m', $label)->format('M') : CarbonImmutable::parse($label)->format('M j'))->values(),
                'requests' => $bucket($requests),
                'maintenance' => $bucket($maintenance),
                'assignments' => $bucket($assignments),
                'returns' => $bucket($returns),
                'disposals' => $bucket($disposals),
            ],
            'currency' => CompanySetting::query()->value('currency') ?: 'USD',
            'purchaseCostChart' => [
                'labels' => $purchaseYears->map(fn (int $year): string => (string) $year)->values(),
                'values' => $purchaseYears->map(fn (int $year): float => (float) ($purchaseCosts[(string) $year] ?? 0))->values(),
            ],
            'departmentValueChart' => [
                'labels' => $departmentValues->pluck('department_name')->values(),
                'values' => $departmentValues->map(fn ($row): float => (float) $row->total)->values(),
            ],
            'maintenanceExpenseChart' => [
                'labels' => $reportMonths->map(fn (CarbonImmutable $month): string => $month->format('M Y'))->values(),
                'values' => $reportMonths->map(fn (CarbonImmutable $month): float => (float) ($maintenanceCosts[$month->format('Y-m')] ?? 0))->values(),
            ],
            'repairCategoryChart' => [
                'labels' => $repairCostsByCategory->pluck('category_name')->values(),
                'values' => $repairCostsByCategory->map(fn ($row): float => (float) $row->total)->values(),
            ],
            'utilizationChart' => [
                'labels' => ['Assigned', 'Available'],
                'values' => [$assignedServiceableAssets, max(0, $serviceableAssets - $assignedServiceableAssets)],
                'rate' => $utilizationRate,
            ],
            'lifeCycleChart' => [
                'labels' => ['Under 4 years', '4 to under 5 years', '5+ years', 'Purchase date unknown'],
                'values' => $lifeCycleValues,
            ],
            'endOfLifeCount' => $endOfLifeCount,
            'endOfLifeAssets' => $endOfLifeAssets,
            'warrantyChart' => [
                'labels' => $warrantyMonths->map(fn (CarbonImmutable $month): string => $month->format('M Y'))->values(),
                'values' => $warrantyMonths->map(fn (CarbonImmutable $month): int => (int) ($warrantyCounts[$month->format('Y-m')] ?? 0))->values(),
                'expired' => $expiredWarrantyCount,
            ],
            'repairFrequencyChart' => [
                'labels' => $repairFrequency->map(fn ($row): string => $row->asset_code.' · '.$row->name)->values(),
                'values' => $repairFrequency->map(fn ($row): int => (int) $row->total)->values(),
            ],
            'lossDamageChart' => [
                'labels' => ['Damaged now', 'Missing findings (last 12 months)'],
                'values' => [$damagedAssetsNow, $lostAssets],
            ],
            'replacementCount' => $replacementCount,
            'replacementRecommendations' => $replacementRecommendations,
        ]);
    }

    private function dateBucketExpression(string $column, string $granularity): string
    {
        $format = $granularity === 'year' ? 'YYYY' : 'YYYY-MM';
        $sqliteFormat = $granularity === 'year' ? '%Y' : '%Y-%m';
        $mysqlFormat = $granularity === 'year' ? '%Y' : '%Y-%m';

        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('{$sqliteFormat}', {$column})",
            'pgsql' => "TO_CHAR({$column}, '{$format}')",
            default => "DATE_FORMAT({$column}, '{$mysqlFormat}')",
        };
    }

    /** @return array<string, int> */
    private function dailyCounts(Builder $query, string $column, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $driver = DB::connection()->getDriverName();
        $dateExpression = $driver === 'sqlite' ? "strftime('%Y-%m-%d', {$column})" : "DATE({$column})";

        return $query->whereBetween($column, [$start, $end])
            ->selectRaw("{$dateExpression} as report_date, COUNT(*) as total")
            ->groupBy('report_date')->pluck('total', 'report_date')->map(fn ($total): int => (int) $total)->all();
    }

    private function parseDate(mixed $value, string $format): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match($format === 'Y-m-d' ? '/^\d{4}-\d{2}-\d{2}$/' : '/^\d{4}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat($format === 'Y-m-d' ? '!Y-m-d' : $format, $value);

            return $date && $date->format($format === 'Y-m-d' ? 'Y-m-d' : 'Y-m') === $value ? $date : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
