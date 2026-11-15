<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Category;
use App\Models\Department;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ViewerDashboardController extends Controller
{
    private const STATUSES = ['available', 'assigned', 'under_maintenance', 'damaged', 'disposed'];

    private const CONDITIONS = ['good', 'fair', 'poor'];

    /**
     * The viewer's pages share one set of data: the dashboard (counts), the asset list and the breakdown.
     */
    public function index(Request $request, string $page = 'dashboard'): View
    {
        $user = $request->user();
        Gate::authorize('viewAny', Asset::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'department' => ['nullable', 'integer', 'exists:departments,id'],
            'location' => ['nullable', 'integer', 'exists:locations,id'],
            'status' => ['nullable', 'in:'.implode(',', self::STATUSES)],
            'condition' => ['nullable', 'in:'.implode(',', self::CONDITIONS)],
        ]);

        $assets = Asset::query()
            ->with([
                'category:id,name,code',
                'location:id,name',
                'currentEmployee:id,department_id,user_id',
                'currentEmployee.department:id,name',
                'currentAssignment.department:id,name',
            ])
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $search = mb_strtolower($search);
                $query->where(function (Builder $matches) use ($search): void {
                    $matches->whereRaw('LOWER(asset_code) LIKE ?', ["%{$search}%"])
                        ->orWhereRaw('LOWER(name) LIKE ?', ["%{$search}%"]);
                });
            })
            ->when($filters['category'] ?? null, fn (Builder $query, int $category) => $query->where('category_id', $category))
            ->when($filters['department'] ?? null, function (Builder $query, int $department): void {
                $query->where(function (Builder $matches) use ($department): void {
                    $matches->whereHas('currentEmployee', fn (Builder $employee) => $employee->where('department_id', $department))
                        ->orWhereHas('currentAssignment', fn (Builder $assignment) => $assignment->where('department_id', $department));
                });
            })
            ->when($filters['location'] ?? null, fn (Builder $query, int $location) => $query->where('location_id', $location))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['condition'] ?? null, fn (Builder $query, string $condition) => $query->where('condition', $condition))
            ->orderBy('asset_code')
            ->paginate(12)
            ->withQueryString();

        $statusCounts = Asset::query()
            ->select('status')
            ->selectRaw('COUNT(*) AS aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $categories = Category::query()->where('is_active', true)->withCount('assets')->orderBy('name')->get();
        $departments = $this->departmentsWithAssetCounts();
        $locations = Location::query()
            ->where('is_active', true)
            ->with('branch:id,name')
            ->withCount([
                'assets',
                'assets as assigned_assets_count' => fn (Builder $query) => $query->where('status', 'assigned'),
            ])
            ->orderBy('name')
            ->get();

        $locationDepartments = $this->locationDepartmentNames();
        foreach ($locations as $location) {
            $location->setAttribute(
                'department_names',
                $locationDepartments->get($location->id, collect())->pluck('department_name')->unique()->values(),
            );
        }

        return view('viewer.'.$page, [
            'user' => $user->load('role'),
            'avatarUrl' => $user->profile_photo_path ? Storage::disk('public')->url($user->profile_photo_path) : null,
            'assets' => $assets,
            'categories' => $categories,
            'departments' => $departments,
            'locations' => $locations,
            'filters' => $filters,
            'statusCounts' => $statusCounts,
            'canViewStatistics' => $user->can('viewStatistics', Asset::class),
        ]);
    }

    public function show(Request $request, Asset $asset): View
    {
        Gate::authorize('view', $asset);

        $asset->load([
            'category:id,name',
            'location:id,name',
            'currentEmployee.user:id,name',
            'currentEmployee.department:id,name',
            'currentAssignment.department:id,name',
        ]);

        $user = $request->user();
        $canViewHistory = $user->can('viewHistory', $asset);
        if ($canViewHistory) {
            $asset->load([
                'statusHistories' => fn ($query) => $query->latest('changed_at'),
                'activities' => fn ($query) => $query->latest('occurred_at'),
            ]);
        }

        return view('viewer.asset-details', [
            'asset' => $asset,
            'user' => $user->load('role'),
            'avatarUrl' => $user->profile_photo_path
                ? Storage::disk('public')->url($user->profile_photo_path)
                : null,
            'departmentName' => $asset->currentEmployee?->department?->name
                ?? $asset->currentAssignment?->department?->name,
            'canViewSensitiveDetails' => $user->can('viewSensitiveDetails', $asset),
            'canViewCurrentHolder' => $user->can('viewCurrentHolder', $asset),
            'canViewHistory' => $canViewHistory,
        ]);
    }

    private function departmentsWithAssetCounts(): EloquentCollection
    {
        $departmentExpression = 'COALESCE(current_employee.department_id, latest_assignment.department_id)';

        $counts = DB::table('assets')
            ->leftJoin('employees as current_employee', 'assets.current_employee_id', '=', 'current_employee.id')
            ->leftJoinSub(
                AssetAssignment::query()->selectRaw('asset_id, MAX(id) AS latest_id')->groupBy('asset_id'),
                'latest_assignment_ids',
                'latest_assignment_ids.asset_id',
                '=',
                'assets.id',
            )
            ->leftJoin('asset_assignments as latest_assignment', 'latest_assignment.id', '=', 'latest_assignment_ids.latest_id')
            ->selectRaw("{$departmentExpression} AS department_id")
            ->selectRaw('COUNT(DISTINCT assets.id) AS assets_count')
            ->selectRaw("COUNT(DISTINCT CASE WHEN assets.status = 'assigned' THEN assets.id END) AS assigned_assets_count")
            ->selectRaw("COUNT(DISTINCT CASE WHEN assets.status = 'available' THEN assets.id END) AS available_assets_count")
            ->whereRaw("{$departmentExpression} IS NOT NULL")
            ->groupByRaw($departmentExpression)
            ->get()
            ->keyBy('department_id');

        return Department::query()->where('is_active', true)->orderBy('name')->get()
            ->each(function (Department $department) use ($counts): void {
                $count = $counts->get($department->id);
                $department->setAttribute('assets_count', (int) ($count->assets_count ?? 0));
                $department->setAttribute('assigned_assets_count', (int) ($count->assigned_assets_count ?? 0));
                $department->setAttribute('available_assets_count', (int) ($count->available_assets_count ?? 0));
            });
    }

    private function locationDepartmentNames(): Collection
    {
        return DB::table('assets as location_assets')
            ->leftJoin('employees as current_employee', 'location_assets.current_employee_id', '=', 'current_employee.id')
            ->leftJoinSub(
                AssetAssignment::query()->selectRaw('asset_id, MAX(id) AS latest_id')->groupBy('asset_id'),
                'latest_assignment_ids',
                'latest_assignment_ids.asset_id',
                '=',
                'location_assets.id',
            )
            ->leftJoin('asset_assignments as latest_assignment', 'latest_assignment.id', '=', 'latest_assignment_ids.latest_id')
            ->leftJoin('departments', function (JoinClause $join): void {
                $join->on('departments.id', '=', 'current_employee.department_id')
                    ->orOn('departments.id', '=', 'latest_assignment.department_id');
            })
            ->whereNotNull('location_assets.location_id')
            ->whereNotNull('departments.name')
            ->select('location_assets.location_id', 'departments.name as department_name')
            ->distinct()
            ->orderBy('departments.name')
            ->get()
            ->groupBy('location_id');
    }
}
