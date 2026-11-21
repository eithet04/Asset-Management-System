<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetDisposal;
use App\Models\AssetRequest;
use App\Models\AssetReturn;
use App\Models\Category;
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
        ]);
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
