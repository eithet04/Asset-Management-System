<?php

namespace App\Http\Controllers;

use App\Actions\Assets\GenerateAssetCode;
use App\Actions\Assets\RegisterAsset;
use App\Models\Asset;
use App\Models\AssetActivity;
use App\Models\AssetAssignment;
use App\Models\AssetDisposal;
use App\Models\AssetPurchaseRecord;
use App\Models\PurchaseMaster;
use App\Models\AssetRequest;
use App\Models\AssetRequestHistory;
use App\Models\AssetReturn;
use App\Models\AssetReturnRequest;
use App\Models\AssetStatusHistory;
use App\Models\AssetTransfer;
use App\Models\AssetVerificationItem;
use App\Models\AssetVerificationSession;
use App\Models\AssetWarranty;
use App\Models\Category;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceRecord;
use App\Models\User;
use App\Models\WarrantyClaim;
use App\Notifications\AssetOperationNotification;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AssetOperationsController extends Controller
{
    private const STATUSES = ['available', 'assigned', 'under_maintenance', 'damaged', 'disposed'];

    private const CONDITIONS = ['good', 'fair', 'poor'];

    private const REPORT_TYPES = ['assets', 'assignments', 'available', 'department', 'location', 'category', 'movements'];

    private const DEPARTMENT_REPORT_TYPES = ['employee_allocation', 'department_summary'];

    public function index(Request $request, string $section): View
    {
        $this->authorizeSection($request->user(), $section);

        $titles = [
            'assignments' => 'Asset operations',
            'returns' => 'Returns',
            'transfers' => 'Transfers',
            'status' => $this->isDepartmentManager($request->user()) ? 'Department assets' : 'Status & condition',
            'history' => 'Asset history',
            'reports' => 'Reports',
            'requests' => 'Asset requests',
            'my-requests' => 'My requests',
            'purchases' => 'Purchases',
            'warranties' => 'Warranties',
            'verification' => 'Verification',
            'disposals' => 'Disposals',
            'notifications' => 'Notifications',
            'maintenance' => 'Maintenance',
            'my-maintenance' => 'My maintenance requests',
            'people' => 'Employee assets',
        ];
        abort_unless(isset($titles[$section]), 404);

        if ($section === 'reports' && in_array($request->query('download'), ['1', 'pdf'], true)) {
            return $this->downloadReport($request);
        }
        $reportType = $section === 'reports' ? $this->resolveReportType($request) : 'assets';
        $statusFilters = $section === 'status' ? $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'condition' => ['nullable', Rule::in(self::CONDITIONS)],
            'category_id' => ['nullable', 'integer'],
        ]) : [];
        $maintenanceStatus = $section === 'maintenance'
            ? $request->validate(['status' => ['nullable', Rule::in(array_keys(MaintenanceRecord::STATUSES))]])['status'] ?? null
            : null;
        $maintenanceFilters = $section === 'maintenance' ? $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(MaintenanceRecord::STATUSES))],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'category_id' => ['nullable', 'integer', 'exists:items,id'],
        ]) : [];
        $maintenanceQuery = fn (): Builder => MaintenanceRecord::query()
            ->when($maintenanceFilters['q'] ?? null, function (Builder $query, string $term): void {
                $term = trim($term);
                $query->where(fn (Builder $match) => $match
                    ->when(ctype_digit($term), fn (Builder $id) => $id->where('id', (int) $term))
                    ->orWhereHas('asset', fn (Builder $asset) => $asset->where('asset_code', 'like', '%'.$term.'%'))
                    ->orWhereHas('createdBy', fn (Builder $requester) => $requester->where('name', 'like', '%'.$term.'%')));
            })
            ->when($maintenanceFilters['department_id'] ?? null, fn (Builder $query, int $id) => $query->whereHas('createdBy.employee', fn (Builder $employee) => $employee->where('department_id', $id)))
            ->when($maintenanceFilters['category_id'] ?? null, fn (Builder $query, int $id) => $query->whereHas('asset', fn (Builder $asset) => $asset->where('category_id', $id)))
            ->when($maintenanceFilters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status));
        $requestFilters = in_array($section, ['requests', 'assignments'], true) ? $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'requester_role' => ['nullable', Rule::in([User::ROLE_EMPLOYEE, User::ROLE_DEPARTMENT_MANAGER])],
            'category_id' => ['nullable', 'integer', 'exists:items,id'],
            'status' => ['nullable', Rule::in(['pending', 'approved', 'fulfilled', 'cancelled'])],
        ]) : [];

        $transfersData = fn (): array => [
            'transferAssets' => Asset::query()->with(['currentEmployee', 'location'])
                ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereIn('id', $this->departmentAssetIds($request->user())))
                ->whereNotIn('status', ['disposed', 'under_maintenance'])->orderBy('asset_code')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
            'transfers' => AssetTransfer::query()->with([
                'asset', 'fromEmployee', 'toEmployee', 'fromLocation', 'toLocation', 'authorizedBy',
            ])->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereIn('asset_id', $this->departmentAssetIds($request->user())))
                ->latest('transferred_at')->paginate(15, ['*'], 'transfers_page')->withQueryString()->fragment('transfers'),
        ];
        $requestsData = fn (): array => [
            'requests' => $this->assetRequestQuery($requestFilters)
                ->with([
                    'requester.role', 'requester.employee.department', 'requester.employee.assets.category',
                    'requester.employee.assets.currentAssignment', 'category', 'department', 'reviewedBy',
                    'fulfilledAsset', 'cancelledBy',
                ])->latest()->paginate(20, ['*'], 'requests_page')->withQueryString()->fragment('requests'),
            'requestFilters' => $requestFilters,
            'requestDepartments' => Department::query()->orderBy('name')->pluck('name', 'id')->all(),
            'requestCategories' => Category::query()->orderBy('name')->pluck('name', 'id')->all(),
        ];
        $showTransfers = $section === 'assignments' && $this->canOpenSection($request->user(), 'transfers');
        $showRequests = $section === 'assignments' && $this->canOpenSection($request->user(), 'requests');

        $data = match ($section) {
            'assignments' => [
                'showTransfers' => $showTransfers,
                'showRequests' => $showRequests,
                ...($showTransfers ? $transfersData() : []),
                ...($showRequests ? $requestsData() : []),
                'availableAssets' => $this->availableAssets($request->user())->get(),
                'employees' => $this->activeEmployees($request->user())->get(),
                'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
                'departments' => Department::query()->where('is_active', true)
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereKey($this->departmentId($request->user())))
                    ->orderBy('name')->get(),
                'assignments' => AssetAssignment::query()->with(['asset.category', 'employee', 'location', 'department', 'assignedBy', 'assetReturn'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->where('department_id', $this->departmentId($request->user())))
                    ->latest('assigned_at')->paginate(15, ['*'], 'assignments_page')->withQueryString()->fragment('assignment-history'),
                'openAssignments' => AssetAssignment::query()->with(['asset', 'employee', 'location', 'department', 'pendingReturnRequest'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->where('department_id', $this->departmentId($request->user())))
                    ->whereNull('closed_at')->latest('assigned_at')->get(),
                'returns' => AssetReturn::query()->with(['asset', 'assetAssignment.employee', 'receivedBy'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereHas('assetAssignment', fn (Builder $assignment) => $assignment->where('department_id', $this->departmentId($request->user()))))
                    ->latest('returned_at')->paginate(15, ['*'], 'returns_page')->withQueryString()->fragment('return-history'),
            ],
            'returns' => [
                'openAssignments' => AssetAssignment::query()->with(['asset', 'employee', 'department', 'pendingReturnRequest'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->where('department_id', $this->departmentId($request->user())))
                    ->whereNull('closed_at')->latest('assigned_at')->get(),
                'returns' => AssetReturn::query()->with(['asset', 'assetAssignment.employee', 'receivedBy'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereHas('assetAssignment', fn (Builder $assignment) => $assignment->where('department_id', $this->departmentId($request->user()))))
                    ->latest('returned_at')->paginate(15),
            ],
            'transfers' => ['employees' => $this->activeEmployees($request->user())->get(), ...$transfersData()],
            'status' => [
                'assets' => Asset::query()->with(['category', 'location', 'currentEmployee.user'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereIn('id', $this->departmentAssetIds($request->user())))
                    ->when($statusFilters['q'] ?? null, function (Builder $query, string $search): void {
                        $search = '%'.mb_strtolower($search).'%';
                        $query->where(fn (Builder $matches) => $matches
                            ->whereRaw('LOWER(asset_code) LIKE ?', [$search])
                            ->orWhereRaw('LOWER(name) LIKE ?', [$search])
                            ->orWhereRaw('LOWER(COALESCE(serial_number, \'\')) LIKE ?', [$search]));
                    })
                    ->when($statusFilters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
                    ->when($statusFilters['condition'] ?? null, fn (Builder $query, string $condition) => $query->where('condition', $condition))
                    ->when($statusFilters['category_id'] ?? null, fn (Builder $query, int $categoryId) => $query->where('category_id', $categoryId))
                    ->orderBy('asset_code')->paginate(20)->withQueryString(),
                'statusFilters' => $statusFilters,
                'statusCategories' => Category::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
                'employees' => $this->activeEmployees($request->user())->get(),
                'departments' => Department::query()->where('is_active', true)
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereKey($this->departmentId($request->user())))
                    ->orderBy('name')->get(),
            ],
            'history' => [
                'assets' => $this->departmentAssetQuery($request->user())
                    ->when($request->user()->role?->slug === User::ROLE_IT_TECHNICIAN, fn (Builder $query) => $query->itAssets())
                    ->orderBy('asset_code')->get(['id', 'asset_code', 'name']),
                'activities' => AssetActivity::query()->with(['asset', 'user'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereIn('asset_id', $this->departmentAssetIds($request->user())))
                    ->when($request->user()->role?->slug === User::ROLE_IT_TECHNICIAN, fn (Builder $query) => $query->whereHas('asset', fn (Builder $asset) => $asset->itAssets()))
                    ->when($request->integer('asset_id'), fn (Builder $query, int $assetId) => $query->where('asset_id', $assetId))
                    ->latest('occurred_at')->paginate(30)->withQueryString(),
                'statusHistories' => AssetStatusHistory::query()->with(['asset', 'changedBy'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereIn('asset_id', $this->departmentAssetIds($request->user())))
                    ->when($request->user()->role?->slug === User::ROLE_IT_TECHNICIAN, fn (Builder $query) => $query->whereHas('asset', fn (Builder $asset) => $asset->itAssets()))
                    ->when($request->integer('asset_id'), fn (Builder $query, int $assetId) => $query->where('asset_id', $assetId))
                    ->latest('changed_at')->paginate(30)->withQueryString(),
            ],
            'reports' => $this->reportData($reportType, $request->user()),
            'requests' => $requestsData(),
            'my-requests' => [
                'requests' => AssetRequest::query()->with(['category', 'department', 'reviewedBy', 'fulfilledAsset', 'cancelledBy'])
                    ->where('requester_user_id', $request->user()->id)->latest()->paginate(20),
                'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            ],
            'purchases' => [
                'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
                'purchaseRecords' => AssetPurchaseRecord::query()->with(['purchaseMaster.recordedBy', 'category'])->withCount('registeredAssets')
                    ->latest('id')->paginate(20),
            ],
            'warranties' => [
                'assets' => Asset::query()->orderBy('asset_code')->get(),
                'warranties' => AssetWarranty::query()->with(['asset', 'recordedBy', 'claims.createdBy'])
                    ->latest('expires_at')->paginate(20),
            ],
            'verification' => [
                'assets' => Asset::query()->orderBy('asset_code')->get(),
                'verificationSessions' => AssetVerificationSession::query()
                    ->with(['verifier', 'items.asset'])->latest('verified_at')->paginate(15),
            ],
            'disposals' => [
                // What IT may put forward: damaged, not held by anyone, no request already waiting.
                'assets' => Asset::query()->where('status', 'damaged')->whereNull('current_employee_id')
                    ->when($request->user()->role?->slug === User::ROLE_IT_TECHNICIAN, fn (Builder $query) => $query->itAssets())
                    ->whereDoesntHave('disposals', fn (Builder $query) => $query->where('status', 'pending'))
                    ->orderBy('asset_code')->get(),
                'disposals' => AssetDisposal::query()->with(['asset', 'requestedBy', 'reviewedBy'])
                    ->latest()->paginate(20),
            ],
            'notifications' => [
                'notifications' => $request->user()->notifications()->latest()->paginate(30),
                'unreadNotificationCount' => $request->user()->unreadNotifications()->count(),
            ],
            'maintenance' => [
                // Assets that can be sent to IT: not disposed and without an open report or repair.
                'assets' => Asset::query()->whereNotIn('status', ['disposed', 'under_maintenance'])
                    ->whereDoesntHave('maintenanceRecords', fn (Builder $query) => $query->open())
                    ->orderBy('asset_code')->get(),
                // Problems people reported, waiting for Admin / the Asset Controller (not shown to IT).
                'reportedRecords' => ! in_array($request->user()->role?->slug, [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER], true)
                    ? collect()
                    : $maintenanceQuery()->with(['asset.currentEmployee', 'createdBy.employee.department'])->where('status', 'reported')->oldest('reported_at')->paginate(10, ['*'], 'pending_page')->withQueryString(),
                'maintenanceRecords' => $maintenanceQuery()->with(['asset.category', 'assignedTo', 'createdBy.role', 'createdBy.employee.department', 'sentBy'])
                    ->where('status', '!=', 'reported')
                    ->when($request->user()->role?->slug === User::ROLE_IT_TECHNICIAN, fn (Builder $query) => $query
                        ->whereIn('status', ['requested', 'in_progress', 'awaiting_receipt'])
                        ->where('assigned_to_user_id', $request->user()->id))
                    ->when($maintenanceStatus, fn (Builder $query, string $status) => $query->where('status', $status))
                    ->latest('reported_at')->paginate(20, ['*'], 'maintenance_page')->withQueryString(),
                'maintenanceDepartments' => Department::query()->orderBy('name')->pluck('name', 'id')->all(),
                'maintenanceCategories' => Category::query()->orderBy('name')->pluck('name', 'id')->all(),
                'maintenanceFilters' => $maintenanceFilters,
                'technicians' => User::query()->where('is_active', true)
                    ->whereHas('role', fn (Builder $query) => $query->where('slug', User::ROLE_IT_TECHNICIAN))
                    ->orderBy('name')->get(),
            ],
            'my-maintenance' => [
                'reportableAssets' => $this->maintenanceReportableAssets($request->user())->get(),
                'maintenanceRecords' => MaintenanceRecord::query()->with(['asset.category', 'assignedTo', 'sentBy', 'receivedBy', 'history.performedBy'])
                    ->where('created_by_user_id', $request->user()->id)->latest('reported_at')->paginate(20),
            ],
            'people' => [
                'employees' => Employee::query()->with(['user', 'department', 'assets.category', 'assets.location'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->where('department_id', $this->departmentId($request->user())))
                    ->where('employment_status', 'active')
                    ->where(fn (Builder $query) => $query->whereNull('user_id')
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('is_active', true)))
                    ->orderBy('first_name')->orderBy('last_name')->paginate(30),
            ],
        };

        return view('operations.index', [
            ...$data,
            'section' => $section,
            'pageTitle' => $titles[$section],
            'reportType' => $reportType,
            'maintenanceStatus' => $maintenanceStatus,
        ]);
    }

    public function assetControllerDashboard(Request $request): View
    {
        abort_unless($request->user()->role?->slug === User::ROLE_ASSET_CONTROLLER, 403);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(['registered', 'assigned', 'returned', 'transferred', 'status_changed', 'updated'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $activities = AssetActivity::query()->with(['asset', 'user'])
            ->whereHas('asset')
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->whereHas('asset', fn (Builder $asset) => $asset
                ->whereRaw('LOWER(asset_code) LIKE ?', ['%'.mb_strtolower($term).'%'])
                ->orWhereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($term).'%'])))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('action_type', $type))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '<=', $date))
            ->latest('occurred_at')->paginate(12)->withQueryString();

        return view('asset-controller.dashboard', [
            'totalAssets' => Asset::query()->count(),
            'availableAssets' => Asset::query()->where('status', 'available')->count(),
            'assignedAssets' => Asset::query()->where('status', 'assigned')->count(),
            'maintenanceAssets' => Asset::query()->where('status', 'under_maintenance')->count(),
            'damagedAssets' => Asset::query()->where('status', 'damaged')->count(),
            'disposedAssets' => Asset::query()->where('status', 'disposed')->count(),
            'activities' => $activities,
            'filters' => $filters,
            'user' => $request->user(),
        ]);
    }

    public function assetRegistry(Request $request, GenerateAssetCode $generateAssetCode): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:items,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'condition' => ['nullable', Rule::in(self::CONDITIONS)],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);
        $assets = Asset::query()->with(['category', 'location', 'currentEmployee.department', 'assignments.department', 'assignments.pendingReturnRequest'])
            ->with(['maintenanceRecords' => fn (HasMany $query) => $query->open()])
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $query->where(function (Builder $search) use ($term): void {
                    $like = '%'.mb_strtolower($term).'%';
                    $search->whereRaw('LOWER(asset_code) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(serial_number) LIKE ?', [$like])
                        ->orWhereHas('category', fn (Builder $category) => $category->whereRaw('LOWER(name) LIKE ?', [$like]));
                });
            })
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $id) => $query->where('category_id', $id))
            ->when($filters['location_id'] ?? null, fn (Builder $query, int $id) => $query->where('location_id', $id))
            ->when($filters['condition'] ?? null, fn (Builder $query, string $condition) => $query->where('condition', $condition))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['department_id'] ?? null, fn (Builder $query, int $id) => $query->forDepartment($id))
            ->orderBy('asset_code')->paginate(15)->withQueryString();

        // Phase 10: purchased items still to register, and how many of each model there are.
        $purchasesToRegister = AssetPurchaseRecord::query()->with(['category', 'purchaseMaster'])->withCount('registeredAssets')
            ->orderBy('id')->get()->filter(fn (AssetPurchaseRecord $purchase) => $purchase->remainingToRegister() > 0)->values();
        // Grouped by category + model name. The name is brand + model without repeating the brand
        // ("Dell" + "Dell Inspiron 15" = "Dell Inspiron 15"); assets with neither use their own name.
        $modelLabel = function (Asset $row): string {
            $brand = trim((string) $row->brand);
            $model = trim((string) $row->model);

            return match (true) {
                $brand === '' && $model === '' => trim((string) $row->plain_name),
                $brand !== '' && str_starts_with(mb_strtolower($model), mb_strtolower($brand)) => $model,
                default => trim($brand.' '.$model),
            };
        };
        $stockSummary = Asset::query()->with('category')
            ->selectRaw("category_id, brand, model, CASE WHEN COALESCE(brand, '') = '' AND COALESCE(model, '') = '' THEN name ELSE '' END as plain_name, status, count(*) as total")
            ->groupBy('category_id', 'brand', 'model', 'plain_name', 'status')->get()
            ->groupBy(fn (Asset $row) => $row->category_id.'|'.preg_replace('/\s+/', ' ', mb_strtolower($modelLabel($row))))
            ->map(function ($rows) use ($modelLabel) {
                $first = $rows->first();
                $count = fn (string $status) => (int) $rows->where('status', $status)->sum('total');

                return [
                    'category' => $first->category?->name ?? '—',
                    'label' => $modelLabel($first),
                    'brand' => $first->brand,
                    'model' => $first->model,
                    'available' => $count('available'),
                    'assigned' => $count('assigned'),
                    'damaged' => $count('damaged') + $count('under_maintenance'),
                    'disposed' => $count('disposed'),
                    'in_use_total' => (int) $rows->where('status', '!=', 'disposed')->sum('total'),
                ];
            })
            ->sortBy(fn (array $row) => mb_strtolower($row['category'].' '.$row['label']))->values();

        return view('operations.index', [
            'section' => 'assets', 'pageTitle' => 'Asset register', 'assets' => $assets,
            'purchasesToRegister' => $purchasesToRegister,
            'stockSummary' => $stockSummary,
            'prefillPurchaseId' => $request->integer('purchase') ?: null,
            // For the one-page actions (Phase 10).
            'employees' => $this->activeEmployees($request->user())->get(),
            'technicians' => User::query()->where('is_active', true)
                ->whereHas('role', fn (Builder $query) => $query->where('slug', User::ROLE_IT_TECHNICIAN))->orderBy('name')->get(),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
            'filters' => $filters,
            'nextAssetCode' => $generateAssetCode->next(),
        ]);
    }

    public function categories(): View
    {
        return view('operations.index', [
            'section' => 'categories', 'pageTitle' => 'Items',
            'categories' => Category::query()->withCount('assets')->orderBy('name')->paginate(20),
        ]);
    }

    public function storeAsset(Request $request, RegisterAsset $registerAsset): RedirectResponse
    {
        $this->authorizeAssetRegistry($request->user());
        $validated = $request->validate([
            'asset_code' => ['nullable', 'string', 'max:255', 'unique:assets,asset_code'],
            'name' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', Rule::exists('items', 'id')->where('is_active', true)],
            'location_id' => ['nullable', Rule::exists('locations', 'id')->where('is_active', true)],
            'serial_number' => ['nullable', 'string', 'max:255', 'unique:assets,serial_number'],
            'registration_quantity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'registration_serial_numbers' => ['nullable', 'string', 'max:256000'],
            'unit_details' => ['nullable', 'array'],
            'unit_details.*.location_id' => ['nullable', Rule::exists('locations', 'id')->where('is_active', true)],
            'unit_details.*.condition' => ['nullable', Rule::in(self::CONDITIONS)],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'warranty_expiry_date' => ['nullable', 'date', 'after_or_equal:purchase_date'],
            'condition' => ['required', Rule::in(self::CONDITIONS)],
            // A new asset starts Available, or Damaged if it arrived broken. Repairs and disposal have their own steps.
            'status' => ['required', Rule::in(['available', 'damaged'])],
            'purchase_record_id' => ['nullable', 'integer', 'exists:asset_purchase_records,id'],
            'description' => ['nullable', 'string', 'max:10000'],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);

        $registrationQuantity = (int) ($validated['registration_quantity'] ?? 1);
        $purchaseRecordId = $validated['purchase_record_id'] ?? null;
        if (! $purchaseRecordId && (blank($validated['name'] ?? null) || blank($validated['category_id'] ?? null))) {
            throw ValidationException::withMessages(['name' => 'Asset name and item are required for standalone registration.']);
        }
        if (! $purchaseRecordId && $registrationQuantity !== 1) {
            throw ValidationException::withMessages([
                'registration_quantity' => 'Quantity can be greater than one only when registering items from a purchase record.',
            ]);
        }
        if ($registrationQuantity > 1 && filled($validated['asset_code'] ?? null)) {
            throw ValidationException::withMessages([
                'registration_quantity' => 'Leave Asset Code blank when registering multiple items. A unique code will be generated for each asset.',
            ]);
        }

        if ($registrationQuantity > 1) {
            if (filled($validated['serial_number'] ?? null)) {
                throw ValidationException::withMessages([
                    'registration_serial_numbers' => 'Use the one-serial-number-per-line field when registering multiple items.',
                ]);
            }
            $serialText = trim((string) ($validated['registration_serial_numbers'] ?? ''));
            $serialNumbers = $serialText === ''
                ? array_fill(0, $registrationQuantity, null)
                : array_map('trim', preg_split('/\R/', $serialText) ?: []);
            if (count($serialNumbers) !== $registrationQuantity || in_array('', $serialNumbers, true)) {
                throw ValidationException::withMessages([
                    'registration_serial_numbers' => "Enter exactly {$registrationQuantity} non-empty serial numbers, one per line, or leave the field empty if serial numbers do not apply.",
                ]);
            }
            $providedSerials = array_values(array_filter($serialNumbers));
            if (count(array_unique(array_map('mb_strtolower', $providedSerials))) !== count($providedSerials)) {
                throw ValidationException::withMessages([
                    'registration_serial_numbers' => 'Each serial number must be unique.',
                ]);
            }
            if (collect($providedSerials)->contains(fn (string $serialNumber): bool => mb_strlen($serialNumber) > 255)) {
                throw ValidationException::withMessages([
                    'registration_serial_numbers' => 'Each serial number must be 255 characters or fewer.',
                ]);
            }
            if ($providedSerials !== [] && Asset::query()->whereIn(DB::raw('LOWER(serial_number)'), array_map('mb_strtolower', $providedSerials))->exists()) {
                throw ValidationException::withMessages([
                    'registration_serial_numbers' => 'One or more serial numbers are already used by another asset.',
                ]);
            }
        } else {
            if (filled($validated['registration_serial_numbers'] ?? null)) {
                throw ValidationException::withMessages([
                    'registration_serial_numbers' => 'Use the Serial Number field when registering one item.',
                ]);
            }
            $serialNumbers = [$validated['serial_number'] ?? null];
        }

        $registration = DB::transaction(function () use ($validated, $request, $registerAsset, $registrationQuantity, $purchaseRecordId, $serialNumbers): array {
            $remarks = $validated['remarks'] ?? null;
            unset($validated['remarks']);
            $purchase = null;
            if ($purchaseRecordId) {
                $purchase = AssetPurchaseRecord::query()->lockForUpdate()->findOrFail($purchaseRecordId);
                $registered = Asset::query()->where('purchase_record_id', $purchase->id)->count();
                $remaining = max(0, (int) $purchase->quantity - $registered);
                if ($remaining < $registrationQuantity) {
                    throw ValidationException::withMessages([
                        'registration_quantity' => $remaining === 0
                            ? 'All items from this purchase are already registered.'
                            : "Only {$remaining} unregistered items remain in this purchase.",
                    ]);
                }
                $validated['name'] = $purchase->itemLabel();
                $validated['category_id'] = $purchase->category_id;
                $validated['brand'] = $purchase->brand;
                $validated['model'] = $purchase->model;
                $validated['purchase_date'] = $purchase->purchaseMaster->received_at?->toDateString();
                $validated['purchase_cost'] = $purchase->purchase_cost;
                $validated['warranty_expiry_date'] ??= $purchase->warranty_expiry_date?->toDateString();
            }
            $unitDetails = $validated['unit_details'] ?? [];
            unset($validated['registration_quantity'], $validated['registration_serial_numbers'], $validated['unit_details']);

            for ($index = 0; $index < $registrationQuantity; $index++) {
                $assetAttributes = $validated;
                $assetAttributes['serial_number'] = $serialNumbers[$index] ?? null;
                if ($registrationQuantity > 1) {
                    $assetAttributes['location_id'] = $unitDetails[$index]['location_id'] ?? $validated['location_id'] ?? null;
                    $assetAttributes['condition'] = $unitDetails[$index]['condition'] ?? $validated['condition'];
                }
                if ($registrationQuantity > 1) {
                    $assetAttributes['asset_code'] = null;
                }
                $asset = $registerAsset->handle($assetAttributes, $request->user()->id);
                if ($remarks) {
                    $activity = $asset->activities()->latest('occurred_at')->first();
                    $activity?->update(['details' => [...($activity->details ?? []), 'remarks' => $remarks]]);
                    $asset->statusHistories()->latest('changed_at')->first()?->update(['remarks' => $remarks]);
                }
            }

            return ['purchase' => $purchase?->loadCount('registeredAssets'), 'registered' => $registrationQuantity];
        });
        $purchase = $registration['purchase'];

        if ($purchase) {
            $actor = $request->user();
            app(AuditLogger::class)->record(
                actor: $actor,
                module: 'assets',
                action: 'registered',
                description: "{$actor->name} registered {$registration['registered']} assets from purchase PUR-".str_pad((string) $purchase->id, 3, '0', STR_PAD_LEFT).'.',
                subject: $purchase,
                details: ['registered_quantity' => $registration['registered'], 'total_quantity' => $purchase->quantity],
                request: $request,
            );
        }

        if ($purchase && $purchase->remainingToRegister() > 0) {
            // Open the form again for the next unit of the same purchase.
            return redirect()->to(route('operations.assets', ['purchase' => $purchase->id]).'#register-asset')
                ->with('status', "Registered {$purchase->registered_assets_count} of {$purchase->quantity} × {$purchase->itemLabel()}. Fill in the next serial number.");
        }

        return to_route('operations.assets')->with('status', $purchase
            ? "All {$purchase->quantity} × {$purchase->itemLabel()} are registered."
            : 'Asset registered successfully.');
    }

    public function updateAsset(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorizeAssetRegistry($request->user());
        $validated = $request->validate([
            'asset_code' => ['required', 'string', 'max:255', Rule::unique('assets', 'asset_code')->ignore($asset->id)],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'category_id' => ['required', Rule::exists('items', 'id')],
            'location_id' => ['nullable', Rule::exists('locations', 'id')],
            'serial_number' => ['nullable', 'string', 'max:255', Rule::unique('assets', 'serial_number')->ignore($asset->id)],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'warranty_expiry_date' => ['nullable', 'date', 'after_or_equal:purchase_date'],
            'condition' => ['required', Rule::in(self::CONDITIONS)],
            'description' => ['nullable', 'string', 'max:10000'],
            'remarks' => [Rule::requiredIf($request->input('condition') !== $asset->condition), 'nullable', 'string', 'min:3', 'max:5000'],
        ]);

        DB::transaction(function () use ($asset, $validated, $request): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            $remarks = $validated['remarks'] ?? null;
            unset($validated['remarks']);
            $oldStatus = $asset->status;
            $oldCondition = $asset->condition;
            $asset->fill([...$validated, 'updated_by' => $request->user()->id]);
            $changed = array_values(array_diff(array_keys($asset->getDirty()), ['updated_by']));
            if ($changed === []) {
                return;
            }
            $asset->save();
            if ($oldStatus !== $asset->status || $oldCondition !== $asset->condition) {
                $this->recordStatusChange($asset, $request, $oldStatus, $asset->status, $oldCondition, $asset->condition, $remarks);
            }
            AssetActivity::query()->create([
                'asset_id' => $asset->id, 'user_id' => $request->user()->id,
                'action_type' => 'updated', 'description' => "Updated {$asset->asset_code}.",
                'details' => [
                    'changed_fields' => $changed,
                    'previous_status' => $oldStatus,
                    'status' => $asset->status,
                    'previous_condition' => $oldCondition,
                    'condition' => $asset->condition,
                    'remarks' => $remarks,
                ],
                'occurred_at' => now(),
            ]);
        });

        return to_route('operations.assets')->with('status', 'Asset details updated.');
    }

    private function authorizeAssetRegistry(User $user): void
    {
        abort_unless(in_array($user->role?->slug, [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER], true), 403);
    }

    public function employeeDashboard(Request $request): View
    {
        $employeeId = Employee::createForUser($request->user())->id;
        $assets = Asset::query()
            ->with(['category', 'location'])
            ->with(['maintenanceRecords' => fn (HasMany $query) => $query->open()->latest('reported_at')])
            ->with(['assignments' => fn (HasMany $query) => $query
                ->with('pendingReturnRequest')
                ->where('employee_id', $employeeId ?? 0)
                ->whereNull('closed_at')
                ->latest('assigned_at')])
            ->where('current_employee_id', $employeeId ?? 0)
            ->orderBy('asset_code')
            ->get();

        return view('employee.dashboard', [
            'assignedAssets' => $assets,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'pendingRequestCount' => AssetRequest::query()
                ->where('requester_user_id', $request->user()->id)
                ->where('status', 'pending')->count(),
            'approvedRequestCount' => AssetRequest::query()
                ->where('requester_user_id', $request->user()->id)
                ->whereIn('status', ['approved', 'fulfilled'])->count(),
            'recentActivities' => AssetActivity::query()->with('asset')
                ->whereIn('asset_id', $assets->modelKeys())->latest('occurred_at')->limit(8)->get(),
            'unreadNotificationCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function storeEmployeeReturnRequest(Request $request): RedirectResponse
    {
        $employee = Employee::query()->where('user_id', $request->user()->id)->firstOrFail();
        $validated = $request->validate([
            'assignment_id' => ['required', 'integer', 'exists:asset_assignments,id'],
            'reason_type' => ['required', Rule::in(array_keys(AssetReturnRequest::REASON_TYPES))],
            'return_reason' => ['required', 'string', 'min:5', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
        $assignment = AssetAssignment::query()->with('asset')
            ->whereKey($validated['assignment_id'])
            ->where('employee_id', $employee->id)
            ->whereNull('closed_at')
            ->whereHas('asset', fn (Builder $asset) => $asset->where('current_employee_id', $employee->id))
            ->firstOrFail();

        $returnRequest = DB::transaction(function () use ($assignment, $employee, $request, $validated): AssetReturnRequest {
            AssetAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
            abort_if(AssetReturnRequest::query()->pending()->where('asset_assignment_id', $assignment->id)->exists(), 422,
                'You have already asked to return this asset. Wait for the Asset Controller, or cancel that request first.');

            return AssetReturnRequest::query()->create([
                'asset_assignment_id' => $assignment->id,
                'asset_id' => $assignment->asset_id,
                'employee_id' => $employee?->id,
                'requested_by_user_id' => $request->user()->id,
                'reason_type' => $validated['reason_type'],
                'reason' => $validated['return_reason'],
                'photo_path' => $request->file('photo')?->store('return-request-photos', 'local'),
                'status' => 'pending',
            ]);
        });
        $this->recordActivity($assignment->asset, $request, 'return_requested',
            "Return requested for {$assignment->asset->asset_code} ({$returnRequest->reasonLabel()}): {$returnRequest->reason}",
            ['return_request_id' => $returnRequest->id, 'reason_type' => $returnRequest->reason_type]);

        $this->notifyRoleUsers(
            'asset_return_request',
            $returnRequest->reportsAProblem() ? 'Return requested: asset has a problem' : 'Asset return requested',
            "{$request->user()->name} wants to return {$assignment->asset->asset_code} ({$returnRequest->reasonLabel()}): {$returnRequest->reason}",
            route('operations.assignments').'#returns',
            [
                'return_request_id' => $returnRequest->id,
                'assignment_id' => $assignment->id,
                'asset_id' => $assignment->asset_id,
                'asset_code' => $assignment->asset->asset_code,
                'asset_name' => $assignment->asset->name,
                'employee_id' => $employee?->id,
                'reason_type' => $returnRequest->reason_type,
                'return_reason' => $returnRequest->reason,
            ],
            [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_ASSET_CONTROLLER, User::ROLE_DEPARTMENT_MANAGER],
            $employee->department_id,
        );

        $request->user()->notify(new AssetOperationNotification(
            'asset_return_request',
            'Return request submitted',
            "Your return request for {$assignment->asset->asset_code} is waiting for the Asset Controller. Bring the asset to them.",
            route('employee.dashboard').'#my-assets',
            ['return_request_id' => $returnRequest->id, 'assignment_id' => $assignment->id, 'return_reason' => $returnRequest->reason],
        ));

        return to_route('employee.dashboard')->with('status', 'Your return request has been sent. Bring the asset to the Asset Controller.');
    }

    public function cancelEmployeeReturnRequest(Request $request, AssetReturnRequest $returnRequest): RedirectResponse
    {
        abort_unless($returnRequest->requested_by_user_id === $request->user()->id, 403);
        abort_unless($returnRequest->status === 'pending', 422, 'Only a pending return request can be cancelled.');
        $returnRequest->update([
            'status' => 'cancelled',
            'handled_by_user_id' => $request->user()->id,
            'handled_at' => now(),
        ]);
        $this->recordActivity($returnRequest->asset, $request, 'return_request_cancelled',
            "Return request for {$returnRequest->asset->asset_code} was cancelled by the employee.",
            ['return_request_id' => $returnRequest->id]);

        return to_route('employee.dashboard')->with('status', 'Your return request was cancelled.');
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'assignments');
        $request->merge(['assignment_type' => $request->input('assignment_type', 'employee')]);
        $validated = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'assignment_type' => ['required', Rule::in(['employee', 'location'])],
            'employee_id' => ['required_if:assignment_type,employee', 'nullable', Rule::exists('employees', 'id')->where('employment_status', 'active')],
            'location_id' => ['required_if:assignment_type,location', 'nullable', Rule::exists('locations', 'id')->where('is_active', true)],
            'assigned_at' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($validated['asset_id']);
            $employee = ($validated['assignment_type'] === 'employee')
                ? Employee::query()->with('user')->lockForUpdate()->findOrFail($validated['employee_id']) : null;
            $location = $validated['assignment_type'] === 'location'
                ? Location::query()->lockForUpdate()->findOrFail($validated['location_id']) : null;
            if ($this->isDepartmentManager($request->user())) {
                abort_unless($employee && $employee->department_id === $this->departmentId($request->user()), 403);
                abort_unless($this->departmentCanUseAsset($request->user(), $asset), 403);
            }
            abort_if($employee && ($employee->employment_status !== 'active' || ($employee->user && ! $employee->user->is_active)), 422,
                'Only active employees can receive assets.');
            abort_unless($asset->status === 'available' && $asset->current_employee_id === null, 422,
                'Only available assets can be assigned.');
            abort_if(AssetAssignment::query()->where('asset_id', $asset->id)->whereNull('closed_at')->exists(), 422,
                'This asset already has an open assignment record.');

            $oldStatus = $asset->status;
            AssetAssignment::query()->create([
                ...collect($validated)->except(['department_id'])->all(),
                'employee_id' => $employee?->id,
                'location_id' => $location?->id,
                'department_id' => $employee?->department_id,
                'assigned_by_user_id' => $request->user()->id,
            ]);
            $asset->update([
                'status' => 'assigned',
                'current_employee_id' => $employee?->id,
                'location_id' => $location?->id ?? $asset->location_id,
                'updated_by' => $request->user()->id,
            ]);
            $this->recordStatusChange($asset, $request, $oldStatus, 'assigned', $asset->condition, $asset->condition, $validated['remarks'] ?? null);
            $target = $employee ? trim("{$employee->first_name} {$employee->last_name}") : $location->name;
            $this->recordActivity($asset, $request, 'assigned', "Assigned {$asset->asset_code} to {$target}.", [
                'assignment_type' => $validated['assignment_type'],
                'employee_id' => $employee?->id,
                'location_id' => $location?->id,
                'previous_status' => $oldStatus,
                'status' => $asset->status,
            ]);
            $employee?->user?->notify(new AssetOperationNotification(
                kind: 'asset_assignment',
                title: 'Asset assigned to you',
                message: "{$asset->asset_code} — {$asset->name} has been assigned to you.",
                url: route('employee.dashboard'),
                details: ['asset_id' => $asset->id],
            ));
        });

        return $this->redirectAfter($request, 'operations.assignments', 'Asset assigned successfully.');
    }

    public function storeReturn(Request $request, AssetAssignment $assignment): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'returns');
        if ($this->isDepartmentManager($request->user())) {
            abort_unless($assignment->department_id === $this->departmentId($request->user()), 403);
        }
        $validated = $request->validate([
            'returned_at' => ['required', 'date'],
            'returned_condition' => ['required', Rule::in(self::CONDITIONS)],
            // send_to_it = Damaged + a repair request for IT (Phase 10: the asset shows Damaged while IT has it).
            'next_status' => ['required', Rule::in(['available', 'damaged', 'send_to_it'])],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);

        $sentForRepair = DB::transaction(function () use ($validated, $request, $assignment): bool {
            $asset = Asset::query()->lockForUpdate()->findOrFail($assignment->asset_id);
            $lockedAssignment = AssetAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
            abort_if($lockedAssignment->closed_at !== null, 422, 'This assignment has already been returned.');
            abort_unless($lockedAssignment->assignment_type === 'location'
                ? $asset->location_id === $lockedAssignment->location_id
                : $asset->current_employee_id === $lockedAssignment->employee_id, 422,
                'The asset holder no longer matches this assignment.');
            abort_if($lockedAssignment->assigned_at && Carbon::parse($validated['returned_at'])->lt($lockedAssignment->assigned_at), 422,
                'The return date cannot be earlier than the assignment date.');
            $atIt = MaintenanceRecord::query()->where('asset_id', $asset->id)->open()->exists();
            abort_if($atIt && $validated['next_status'] === 'available', 422,
                'This asset is with IT for repair, so it is returned as Damaged.');
            $sendForRepair = ! $atIt && $validated['next_status'] === 'send_to_it';
            $nextStatus = $validated['next_status'] === 'available' ? 'available' : 'damaged';
            $validated['next_status'] = $nextStatus;
            $reportedProblem = MaintenanceRecord::query()->where('asset_id', $asset->id)->open()->first();
            $returnRequest = AssetReturnRequest::query()->pending()->where('asset_assignment_id', $lockedAssignment->id)->first();

            $oldStatus = $asset->status;
            $oldCondition = $asset->condition;
            $return = AssetReturn::query()->create([
                ...$validated,
                'asset_assignment_id' => $lockedAssignment->id,
                'asset_id' => $asset->id,
                'received_by_user_id' => $request->user()->id,
            ]);
            AssetReturnRequest::query()->pending()->where('asset_assignment_id', $lockedAssignment->id)->update([
                'status' => 'received',
                'asset_return_id' => $return->id,
                'handled_by_user_id' => $request->user()->id,
                'handled_at' => now(),
            ]);
            $lockedAssignment->update(['closed_at' => $validated['returned_at']]);
            $asset->update([
                'current_employee_id' => null,
                'location_id' => null,
                'status' => $validated['next_status'],
                'condition' => $validated['returned_condition'],
                'updated_by' => $request->user()->id,
            ]);
            $this->recordStatusChange($asset, $request, $oldStatus, $asset->status, $oldCondition, $asset->condition, $validated['remarks'] ?? null, $validated['returned_at']);
            $this->recordActivity($asset, $request, 'returned', "Returned {$asset->asset_code}; next status: {$asset->status}.", [
                'assignment_id' => $lockedAssignment->id,
                'previous_status' => $oldStatus,
                'status' => $asset->status,
                'previous_condition' => $oldCondition,
                'condition' => $asset->condition,
            ], $validated['returned_at']);
            if ($sendForRepair) {
                $problemDescription = $validated['remarks'] ?? $returnRequest?->reason ?? "Returned in {$asset->condition} condition and needs checking.";
                $record = $reportedProblem ?? MaintenanceRecord::query()->create([
                    'asset_id' => $asset->id,
                    'created_by_user_id' => $lockedAssignment->employee?->user_id,
                    'description' => $problemDescription,
                    'status' => 'reported',
                    'reported_at' => now(),
                    'attachment_path' => $returnRequest?->photo_path,
                ]);
                if ($reportedProblem) {
                    $record->update(['description' => trim($record->description."\n\nReturn handover: ".$problemDescription)]);
                }
                MaintenanceHistory::query()->create([
                    'maintenance_record_id' => $record->id,
                    'asset_id' => $asset->id,
                    'action' => $reportedProblem ? 'returned_with_existing_request' : 'request_submitted_on_return',
                    'previous_status' => $reportedProblem?->status,
                    'new_status' => $record->status,
                    'performed_by_user_id' => $request->user()->id,
                    'occurred_at' => now(),
                    'remarks' => $problemDescription,
                ]);
                $reviewers = User::query()->where('is_active', true)
                    ->whereHas('role', fn (Builder $role) => $role->whereIn('slug', [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER]))->get();
                Notification::send($reviewers, new AssetOperationNotification(
                    kind: 'maintenance_report',
                    title: 'Returned asset needs maintenance review',
                    message: "Returned asset {$asset->asset_code} was reported for maintenance: {$problemDescription}",
                    url: route('operations.maintenance').'#reported',
                    details: ['maintenance_record_id' => $record->id, 'request_id' => $record->id, 'asset_id' => $asset->id],
                ));
            }
            $lockedAssignment->employee?->user?->notify(new AssetOperationNotification(
                kind: 'asset_return',
                title: 'Asset return recorded',
                message: "{$asset->asset_code} was recorded as returned.",
                url: route('employee.dashboard'),
                details: ['asset_id' => $asset->id, 'assignment_id' => $lockedAssignment->id],
            ));

            return $sendForRepair;
        });

        return $this->redirectAfter($request, 'operations.returns', $sentForRepair
            ? 'Asset return recorded and a maintenance request was sent for review. The asset shows Damaged.'
            : 'Asset return recorded.');
    }

    /**
     * Record a return from the asset register: the form sends the asset, not the assignment.
     */
    public function storeReturnForAsset(Request $request): RedirectResponse
    {
        $validated = $request->validate(['asset_id' => ['required', 'integer', 'exists:assets,id']]);
        $assignment = AssetAssignment::query()->where('asset_id', $validated['asset_id'])->whereNull('closed_at')->first();
        abort_unless($assignment, 422, 'This asset is not assigned to anyone, so there is nothing to return.');

        return $this->storeReturn($request, $assignment);
    }

    /**
     * After an action, go back to the asset register when the form came from there (Phase 10 one-page actions).
     */
    private function redirectAfter(Request $request, string $defaultRoute, string $message): RedirectResponse
    {
        $route = match ($request->input('redirect_to')) {
            'assets' => 'operations.assets',
            'status' => 'operations.status',
            default => $defaultRoute,
        };

        return to_route($route)->with('status', $message);
    }

    public function storeTransfer(Request $request): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'transfers');
        $validated = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'to_employee_id' => ['nullable', Rule::exists('employees', 'id')->where('employment_status', 'active')],
            'to_location_id' => ['nullable', Rule::exists('locations', 'id')->where('is_active', true)],
            'transferred_at' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:5000'],
        ]);
        if (empty($validated['to_employee_id']) && empty($validated['to_location_id'])) {
            return back()->withErrors(['to_employee_id' => 'Select a new holder or a new location.'])->withInput();
        }

        DB::transaction(function () use ($validated, $request): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($validated['asset_id']);
            abort_if(in_array($asset->status, ['disposed', 'under_maintenance'], true)
                || MaintenanceRecord::query()->where('asset_id', $asset->id)->open()->exists(), 422,
                'Disposed assets and assets that are with IT cannot be transferred.');
            $newEmployeeId = $validated['to_employee_id'] ?? null;
            abort_if($newEmployeeId && $asset->status === 'damaged', 422,
                'Damaged assets cannot be transferred to an employee.');
            $newLocationId = $validated['to_location_id'] ?? $asset->location_id;
            abort_if(
                $asset->current_employee_id === $newEmployeeId && $asset->location_id === $newLocationId,
                422,
                'Choose a destination different from the current holder and location.',
            );

            $fromEmployeeId = $asset->current_employee_id;
            $fromLocationId = $asset->location_id;
            $newEmployee = $newEmployeeId
                ? Employee::query()->with('user')->lockForUpdate()->findOrFail($newEmployeeId)
                : null;
            if ($this->isDepartmentManager($request->user())) {
                $departmentId = $this->departmentId($request->user());
                abort_unless($asset->currentEmployee()->value('department_id') === $departmentId, 403);
                abort_if($newEmployee && $newEmployee->department_id !== $departmentId, 403);
            }
            abort_if($newEmployee && ($newEmployee->employment_status !== 'active' || ($newEmployee->user && ! $newEmployee->user->is_active)), 422,
                'Only active employees can receive assets.');
            $openAssignments = AssetAssignment::query()->where('asset_id', $asset->id)->whereNull('closed_at')
                ->lockForUpdate()->get();
            abort_if($openAssignments->count() > 1, 422, 'This asset has multiple open assignment records; resolve them before transferring.');
            abort_if($openAssignments->isNotEmpty()
                && $openAssignments->first()->employee_id !== $fromEmployeeId, 422,
                'The open assignment does not match the current asset holder.');
            abort_if($openAssignments->isNotEmpty()
                && Carbon::parse($validated['transferred_at'])->lt($openAssignments->first()->assigned_at), 422,
                'The transfer date cannot be earlier than the current assignment date.');
            foreach ($openAssignments as $assignment) {
                $assignment->update(['closed_at' => $validated['transferred_at']]);
            }
            AssetReturnRequest::query()->pending()->whereIn('asset_assignment_id', $openAssignments->modelKeys())->update([
                'status' => 'cancelled',
                'handled_by_user_id' => $request->user()->id,
                'handled_at' => now(),
            ]);

            $oldStatus = $asset->status;
            $oldCondition = $asset->condition;
            AssetTransfer::query()->create([
                'asset_id' => $asset->id,
                'from_employee_id' => $fromEmployeeId,
                'to_employee_id' => $newEmployeeId,
                'from_location_id' => $fromLocationId,
                'to_location_id' => $newLocationId,
                'authorized_by_user_id' => $request->user()->id,
                'transferred_at' => $validated['transferred_at'],
                'reason' => $validated['reason'],
            ]);
            $asset->update([
                'current_employee_id' => $newEmployeeId,
                'location_id' => $newLocationId,
                'status' => $newEmployeeId ? 'assigned' : ($fromEmployeeId ? 'available' : $oldStatus),
                'updated_by' => $request->user()->id,
            ]);
            if ($newEmployeeId) {
                AssetAssignment::query()->create([
                    'asset_id' => $asset->id,
                    'employee_id' => $newEmployee->id,
                    'department_id' => $newEmployee->department_id,
                    'assigned_by_user_id' => $request->user()->id,
                    'assigned_at' => $validated['transferred_at'],
                    'remarks' => 'Created by asset transfer: '.$validated['reason'],
                ]);
            }
            $this->recordStatusChange($asset, $request, $oldStatus, $asset->status, $oldCondition, $asset->condition, $validated['reason'], $validated['transferred_at']);
            $this->recordActivity($asset, $request, 'transferred', "Transferred {$asset->asset_code}.", [
                'from_employee_id' => $fromEmployeeId,
                'to_employee_id' => $newEmployeeId,
                'from_location_id' => $fromLocationId,
                'to_location_id' => $newLocationId,
                'previous_status' => $oldStatus,
                'status' => $asset->status,
                'reason' => $validated['reason'],
            ], $validated['transferred_at']);
            $newEmployee?->user?->notify(new AssetOperationNotification(
                kind: 'asset_assignment',
                title: 'Asset transferred to you',
                message: "{$asset->asset_code} — {$asset->name} has been transferred to you.",
                url: route('employee.dashboard'),
                details: ['asset_id' => $asset->id],
            ));
        });

        return $this->redirectAfter($request, 'operations.transfers', 'Asset transfer recorded.');
    }

    public function updateStatus(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'status');
        $validated = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
            'condition' => ['required', Rule::in(self::CONDITIONS)],
            'remarks' => [$request->user()->role?->slug === User::ROLE_ASSET_CONTROLLER ? 'required' : 'nullable', 'string', 'min:3', 'max:5000'],
        ]);

        DB::transaction(function () use ($validated, $request, $asset): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            abort_if($validated['status'] === 'disposed' && $asset->status !== 'disposed', 422,
                'Submit a disposal request and receive approval before disposing an asset.');
            abort_if($asset->status === 'disposed' && $validated['status'] !== 'disposed', 422,
                'This asset has been disposed. Disposal is final, so its status cannot change.');
            abort_if($validated['status'] === 'assigned' && ! $asset->current_employee_id, 422,
                'Assign this asset to an employee before setting its status to assigned.');
            abort_if($validated['status'] === 'available' && $asset->current_employee_id, 422,
                'Return or transfer this asset before setting its status to available.');
            abort_if($validated['status'] === 'disposed' && $asset->current_employee_id, 422,
                'Return or transfer this asset before setting it to Disposed.');
            abort_if($validated['status'] === 'under_maintenance' && $asset->status !== 'under_maintenance', 422,
                'To repair an asset, use Send to IT on the asset register. It shows Damaged while IT has it.');
            $atIt = MaintenanceRecord::query()->where('asset_id', $asset->id)->open()->exists();
            abort_if($atIt && $validated['status'] !== $asset->status, 422,
                'This asset is with IT. Its status changes when IT sends it back.');
            $oldStatus = $asset->status;
            $openAssignment = AssetAssignment::query()->where('asset_id', $asset->id)
                ->whereNull('closed_at')->lockForUpdate()->first();
            abort_if($asset->current_employee_id === null && $openAssignment, 422,
                'Resolve the open assignment record before changing this asset.');
            abort_if($openAssignment && $openAssignment->employee_id !== $asset->current_employee_id, 422,
                'The open assignment does not match the current asset holder.');
            $oldCondition = $asset->condition;
            $asset->update([
                'status' => $validated['status'],
                'condition' => $validated['condition'],
                'updated_by' => $request->user()->id,
            ]);
            $this->recordStatusChange($asset, $request, $oldStatus, $asset->status, $oldCondition, $asset->condition, $validated['remarks'] ?? null);
            $this->recordActivity($asset, $request, 'status_changed', "Updated {$asset->asset_code} to {$asset->status} ({$asset->condition}).", [
                'previous_status' => $oldStatus,
                'status' => $asset->status,
                'previous_condition' => $oldCondition,
                'condition' => $asset->condition,
                'reason' => $validated['remarks'] ?? null,
            ]);
        });

        return to_route('operations.status')->with('status', 'Asset status and condition updated.');
    }

    public function storePurchase(Request $request): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'purchases');
        if (! $request->has('items') && $request->filled('item_name')) {
            $request->merge(['items' => [[
                'item_name' => $request->input('item_name'),
                'category_id' => $request->input('category_id'),
                'brand' => $request->input('brand'),
                'model' => $request->input('model'),
                'quantity' => $request->input('quantity'),
                'purchase_cost' => $request->input('purchase_cost'),
                'warranty_expiry_date' => $request->input('warranty_expiry_date'),
                'description' => $request->input('description'),
            ]]]);
        }
        $validated = $request->validate([
            'supplier' => ['required', 'string', 'max:255'],
            'purchase_order_reference' => ['nullable', 'string', 'max:255'],
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.category_id' => ['required', Rule::exists('items', 'id')->where('is_active', true)],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.brand' => ['nullable', 'string', 'max:255'],
            'items.*.model' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.purchase_cost' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'items.*.warranty_expiry_date' => ['nullable', 'date', 'after_or_equal:received_at'],
            'items.*.description' => ['nullable', 'string', 'max:5000'],
            'invoice' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $purchase = DB::transaction(function () use ($validated, $request): PurchaseMaster {
            $master = PurchaseMaster::query()->create([
                'supplier' => $validated['supplier'],
                'purchase_order_reference' => $validated['purchase_order_reference'] ?? null,
                'received_at' => $validated['received_at'],
                'recorded_by_user_id' => $request->user()->id,
                'invoice_path' => $request->file('invoice')?->store('asset-invoices', 'local'),
            ]);
            foreach ($validated['items'] as $item) {
                $master->items()->create($item);
            }

            return $master->load('items');
        });
        $this->notifyRoleUsers(
            'purchase_recorded',
            'Purchased items to register',
            count($purchase->items).' purchase items from '.$purchase->supplier.' are waiting to be registered.',
            route('operations.assets').'#purchased',
            ['purchase_master_id' => $purchase->id, 'item_count' => $purchase->items->count()],
            [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER],
        );

        return to_route('operations.purchases')->with('status', 'Purchase saved. The Asset Controller can now register each item.');
    }

    public function storeWarranty(Request $request): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'warranties');
        $validated = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'provider' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'expires_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($validated['asset_id']);
            $documentPath = $request->file('document')?->store('warranty-documents', 'local');
            $warranty = AssetWarranty::query()->create([
                'asset_id' => $asset->id,
                'recorded_by_user_id' => $request->user()->id,
                'provider' => $validated['provider'],
                'starts_at' => $validated['starts_at'],
                'expires_at' => $validated['expires_at'],
                'document_path' => $documentPath,
            ]);
            $asset->update(['warranty_expiry_date' => $validated['expires_at']]);
            $this->recordActivity($asset, $request, 'warranty_recorded',
                "Warranty recorded for {$asset->asset_code}.", [
                    'warranty_id' => $warranty->id,
                    'provider' => $warranty->provider,
                    'expires_at' => $warranty->expires_at->toDateString(),
                ]);
        });

        return to_route('operations.warranties')->with('status', 'Warranty details saved.');
    }

    public function storeWarrantyClaim(Request $request, AssetWarranty $warranty): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'warranties');
        $validated = $request->validate([
            'claim_reference' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'submitted_at' => ['required', 'date'],
        ]);
        $claim = $warranty->claims()->create([
            ...$validated,
            'created_by_user_id' => $request->user()->id,
            'status' => 'submitted',
        ]);
        $this->recordActivity($warranty->asset, $request, 'warranty_claim_submitted',
            "Warranty claim #{$claim->id} submitted for {$warranty->asset->asset_code}.",
            ['warranty_id' => $warranty->id, 'claim_id' => $claim->id]);
        $this->notifyRoleUsers(
            'warranty_claim',
            'Warranty claim submitted',
            "A warranty claim was submitted for {$warranty->asset->asset_code}.",
            route('operations.warranties'),
            ['claim_id' => $claim->id, 'asset_id' => $warranty->asset_id],
            [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_ASSET_CONTROLLER],
        );

        return to_route('operations.warranties')->with('status', 'Warranty claim recorded.');
    }

    public function reviewWarrantyClaim(Request $request, WarrantyClaim $claim): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'warranties');
        $validated = $request->validate([
            'status' => ['required', Rule::in(['submitted', 'in_review', 'approved', 'rejected', 'completed'])],
            'resolution' => ['nullable', 'string', 'max:5000'],
        ]);
        $claim->update($validated);
        $claim->createdBy?->notify(new AssetOperationNotification(
            kind: 'warranty_claim',
            title: 'Warranty claim updated',
            message: "Your warranty claim #{$claim->id} is now {$claim->status}.",
            url: route('operations.warranties'),
            details: ['claim_id' => $claim->id],
        ));

        return to_route('operations.warranties')->with('status', 'Warranty claim updated.');
    }

    public function storeVerification(Request $request): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'verification');
        $validated = $request->validate([
            'asset_id' => ['nullable', 'exists:assets,id', 'required_unless:finding,unregistered'],
            'observed_asset_code' => ['nullable', 'string', 'max:255'],
            'finding' => ['required', Rule::in(['verified', 'missing', 'mismatch', 'unregistered'])],
            'notes' => ['nullable', 'string', 'max:5000'],
            'verified_at' => ['required', 'date'],
        ]);
        $session = DB::transaction(function () use ($validated, $request): AssetVerificationSession {
            $session = AssetVerificationSession::query()->create([
                'verified_by_user_id' => $request->user()->id,
                'verified_at' => $validated['verified_at'],
                'notes' => $validated['notes'] ?? null,
            ]);
            $item = $session->items()->create([
                'asset_id' => $validated['asset_id'] ?? null,
                'observed_asset_code' => $validated['observed_asset_code'] ?? null,
                'finding' => $validated['finding'],
                'notes' => $validated['notes'] ?? null,
            ]);
            if ($item->asset_id) {
                $this->recordActivity($item->asset, $request, 'asset_verified',
                    "Asset verification finding: {$item->finding}.", [
                        'verification_session_id' => $session->id,
                        'finding' => $item->finding,
                        'observed_asset_code' => $item->observed_asset_code,
                    ], $session->verified_at);
            }

            return $session;
        });

        if ($validated['finding'] !== 'verified') {
            $this->notifyRoleUsers(
                'asset_verification',
                'Asset verification finding',
                "A {$validated['finding']} finding was recorded during asset verification.",
                route('operations.verification'),
                ['verification_session_id' => $session->id],
                [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_ASSET_CONTROLLER],
            );
        }

        return to_route('operations.verification')->with('status', 'Verification finding recorded.');
    }

    public function storeDisposal(Request $request): RedirectResponse
    {
        // Phase 10: the IT technician asks for disposal of an asset that cannot be repaired.
        abort_unless($request->user()->role?->slug === User::ROLE_IT_TECHNICIAN, 403,
            'Only an IT technician can request a disposal.');
        $validated = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'reason' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        $disposal = DB::transaction(function () use ($validated, $request): AssetDisposal {
            $asset = Asset::query()->lockForUpdate()->findOrFail($validated['asset_id']);
            abort_if($asset->status === 'disposed', 422, 'This asset has already been disposed.');
            abort_unless($asset->status === 'damaged', 422,
                'Only a damaged asset (one that cannot be repaired) can be put forward for disposal.');
            abort_if($asset->current_employee_id !== null, 422,
                'This asset is still assigned. The Asset Controller must record its return first.');
            abort_if(AssetDisposal::query()->where('asset_id', $asset->id)->where('status', 'pending')->exists(), 422,
                'A disposal request is already awaiting approval for this asset.');

            return AssetDisposal::query()->create([
                'asset_id' => $asset->id,
                'requested_by_user_id' => $request->user()->id,
                'reason' => $validated['reason'],
                'status' => 'pending',
            ]);
        });
        $this->recordActivity($disposal->asset, $request, 'disposal_requested',
            "Disposal requested for {$disposal->asset->asset_code}: {$disposal->reason}",
            ['disposal_id' => $disposal->id]);
        $this->notifyRoleUsers(
            'disposal_approval',
            'Asset disposal approval needed',
            "Disposal request for {$disposal->asset->asset_code} needs review.",
            route('operations.disposals'),
            ['disposal_id' => $disposal->id, 'asset_id' => $disposal->asset_id],
            [User::ROLE_ASSET_CONTROLLER],
        );

        return to_route('operations.disposals')->with('status', 'Disposal request sent to the Asset Controller.');
    }

    public function reviewDisposal(Request $request, AssetDisposal $disposal): RedirectResponse
    {
        abort_unless($request->user()->role?->slug === User::ROLE_ASSET_CONTROLLER, 403,
            'Only the Asset Controller records disposals.');
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'disposed_at' => ['required_if:decision,approve', 'nullable', 'date'],
            'reviewer_remarks' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($validated, $request, $disposal): void {
            $disposal = AssetDisposal::query()->lockForUpdate()->findOrFail($disposal->id);
            abort_unless($disposal->status === 'pending', 422, 'Only pending disposal requests can be reviewed.');
            $asset = Asset::query()->lockForUpdate()->findOrFail($disposal->asset_id);
            $status = $validated['decision'] === 'approve' ? 'approved' : 'rejected';
            $disposedAt = $validated['decision'] === 'approve' ? ($validated['disposed_at'] ?? now()) : null;

            if ($status === 'approved') {
                abort_if($asset->current_employee_id !== null, 422, 'Return or transfer the asset before disposal.');
                abort_if(AssetAssignment::query()->where('asset_id', $asset->id)->whereNull('closed_at')->exists(), 422,
                    'Close the active asset assignment before disposal.');
                abort_if(MaintenanceRecord::query()->where('asset_id', $asset->id)
                    ->whereIn('status', ['requested', 'in_progress'])->exists(), 422,
                    'Complete maintenance work before disposal.');
                $oldStatus = $asset->status;
                $asset->update(['status' => 'disposed', 'updated_by' => $request->user()->id]);
                $this->recordStatusChange($asset, $request, $oldStatus, 'disposed', $asset->condition, $asset->condition,
                    $disposal->reason, $disposedAt);
                $this->recordActivity($asset, $request, 'disposed',
                    "Disposed {$asset->asset_code}: {$disposal->reason}", ['disposal_id' => $disposal->id], $disposedAt);
            }

            $disposal->update([
                'status' => $status,
                'reviewed_by_user_id' => $request->user()->id,
                'reviewed_at' => now(),
                'disposed_at' => $disposedAt,
                'reviewer_remarks' => $validated['reviewer_remarks'] ?? null,
            ]);
        });
        $disposal->requestedBy->notify(new AssetOperationNotification(
            kind: 'disposal_review',
            title: 'Disposal request reviewed',
            message: "Your disposal request for {$disposal->asset->asset_code} was ".($validated['decision'] === 'approve' ? 'approved' : 'rejected').'.',
            url: route('operations.disposals'),
            details: ['disposal_id' => $disposal->id],
        ));

        return to_route('operations.disposals')->with('status', 'Disposal request reviewed.');
    }

    public function updateRecord(Request $request, string $type, int $record): RedirectResponse
    {
        $section = match ($type) {
            'assignment' => 'assignments',
            'return' => 'returns',
            'transfer' => 'transfers',
            'purchase' => 'purchases',
            'warranty' => 'warranties',
            'verification' => 'verification',
            default => abort(404),
        };
        $this->authorizeMutation($request->user(), $section);

        switch ($type) {
            case 'assignment':
                $this->updateAssignmentRecord($request, $record);
                break;
            case 'return':
                $this->updateReturnRecord($request, $record);
                break;
            case 'transfer':
                $this->updateTransferRecord($request, $record);
                break;
            case 'purchase':
                $this->updatePurchaseRecord($request, $record);
                break;
            case 'warranty':
                $this->updateWarrantyRecord($request, $record);
                break;
            case 'verification':
                $this->updateVerificationRecord($request, $record);
                break;
        }

        return to_route('operations.'.$section)->with('status', 'Record updated.');
    }

    public function destroyRecord(Request $request, string $type, string $record): RedirectResponse
    {
        $section = match ($type) {
            'assignment' => 'assignments',
            'return' => 'returns',
            'transfer' => 'transfers',
            'purchase' => 'purchases',
            'warranty', 'claim' => 'warranties',
            'verification' => 'verification',
            'disposal' => 'disposals',
            'maintenance' => 'maintenance',
            'notification' => 'notifications',
            default => abort(404),
        };
        if ($type === 'disposal') {
            $role = $request->user()->role?->slug;
            $disposal = AssetDisposal::query()->findOrFail($record);
            abort_unless($role === User::ROLE_ASSET_CONTROLLER
                || ($role === User::ROLE_IT_TECHNICIAN && $disposal->requested_by_user_id === $request->user()->id && $disposal->status === 'pending'), 403);
        } elseif (! ($type === 'notification' && $request->user()->role?->slug === 'employee')) {
            $this->authorizeMutation($request->user(), $section);
        }

        switch ($type) {
            case 'assignment':
                $this->deleteAssignmentRecord($request, $record);
                break;
            case 'return':
                $this->deleteReturnRecord($request, $record);
                break;
            case 'transfer':
                $transfer = AssetTransfer::query()->with(['fromEmployee', 'toEmployee'])->findOrFail($record);
                if ($this->isDepartmentManager($request->user())) {
                    abort_unless($this->departmentAssetQuery($request->user())->whereKey($transfer->asset_id)->exists(), 403);
                }
                $transfer->delete();
                break;
            case 'purchase':
                abort_if($request->user()->role?->slug === User::ROLE_FINANCE_OFFICER, 403,
                    'Purchase records are kept for financial reporting. Ask an administrator to delete one.');
                $this->deletePurchaseRecord($record);
                break;
            case 'warranty':
                $this->deleteWarrantyRecord($record);
                break;
            case 'claim':
                WarrantyClaim::query()->findOrFail($record)->delete();
                break;
            case 'verification':
                $this->deleteVerificationRecord($record);
                break;
            case 'disposal':
                $this->deleteDisposalRecord($record);
                break;
            case 'notification':
                $request->user()->notifications()->findOrFail($record)->delete();
                break;
        }

        return to_route('operations.'.$section)->with('status', 'Record permanently deleted.');
    }

    private function updateAssignmentRecord(Request $request, int $record): void
    {
        $assignment = AssetAssignment::query()->findOrFail($record);
        $this->assertDepartmentAssignmentAccess($request, $assignment);
        $validated = $request->validate([
            'assigned_at' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);
        abort_if($assignment->closed_at && Carbon::parse($validated['assigned_at'])->gt($assignment->closed_at), 422,
            'The assignment date cannot be later than its return date.');
        $assignment->update($validated);
    }

    private function updateReturnRecord(Request $request, int $record): void
    {
        $return = AssetReturn::query()->with('assetAssignment')->findOrFail($record);
        $this->assertDepartmentAssignmentAccess($request, $return->assetAssignment);
        $validated = $request->validate([
            'returned_at' => ['required', 'date', 'after_or_equal:'.$return->assetAssignment->assigned_at],
            'returned_condition' => ['required', Rule::in(self::CONDITIONS)],
            'next_status' => ['required', Rule::in(['available', 'damaged'])],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);
        abort_if(AssetAssignment::query()->where('asset_id', $return->asset_id)
            ->where('assigned_at', '>', $return->assetAssignment->assigned_at)->exists(), 422,
            'A return with a later assignment cannot be changed.');
        $atIt = MaintenanceRecord::query()->where('asset_id', $return->asset_id)->open()->exists();
        abort_if($atIt && $validated['next_status'] !== 'damaged', 422,
            'This asset is with IT for repair. Finish the repair before changing the return.');
        $history = AssetStatusHistory::query()->where('asset_id', $return->asset_id)
            ->where('changed_at', $return->returned_at)->latest('id')->first();
        abort_unless($history, 422, 'The return cannot be changed because its asset history record is unavailable.');
        $latestHistoryId = AssetStatusHistory::query()->where('asset_id', $return->asset_id)
            ->latest('changed_at')->latest('id')->value('id');
        abort_unless((int) $latestHistoryId === $history->id
            && $return->asset->status === $history->new_status
            && $return->asset->condition === $history->new_condition
            && $return->asset->current_employee_id === null, 422,
            'This return cannot be changed because the asset has a newer status or assignment.');

        DB::transaction(function () use ($return, $validated, $request, $history): void {
            $return->update($validated);
            $return->assetAssignment->update(['closed_at' => $validated['returned_at']]);
            $return->asset->update([
                'status' => $validated['next_status'],
                'condition' => $validated['returned_condition'],
                'updated_by' => $request->user()->id,
            ]);
            $history->update([
                'new_status' => $validated['next_status'],
                'new_condition' => $validated['returned_condition'],
                'changed_at' => $validated['returned_at'],
                'remarks' => $validated['remarks'] ?? null,
            ]);
            AssetActivity::query()->where('asset_id', $return->asset_id)
                ->where('action_type', 'returned')
                ->whereJsonContains('details->assignment_id', $return->asset_assignment_id)
                ->update(['occurred_at' => $validated['returned_at']]);
        });
    }

    private function updateTransferRecord(Request $request, int $record): void
    {
        $transfer = AssetTransfer::query()->findOrFail($record);
        if ($this->isDepartmentManager($request->user())) {
            abort_unless($this->departmentAssetQuery($request->user())->whereKey($transfer->asset_id)->exists(), 403);
        }
        $transfer->update($request->validate([
            'transferred_at' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:5000'],
        ]));
    }

    private function updatePurchaseRecord(Request $request, int $record): void
    {
        $purchase = AssetPurchaseRecord::query()->withCount('registeredAssets')->findOrFail($record);
        $validated = $request->validate([
            'supplier' => ['required', 'string', 'max:255'],
            'purchase_order_reference' => ['nullable', 'string', 'max:255'],
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'category_id' => ['required', Rule::exists('items', 'id')->where('is_active', true)],
            'item_name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:'.max(1, (int) $purchase->registered_assets_count), 'max:1000'],
            'purchase_cost' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'warranty_expiry_date' => ['nullable', 'date', 'after_or_equal:received_at'],
            'description' => ['nullable', 'string', 'max:5000'],
        ], [
            'quantity.min' => "{$purchase->registered_assets_count} items from this purchase are already registered, so the quantity cannot be lower.",
        ]);
        $purchase->update(collect($validated)->except(['supplier', 'purchase_order_reference', 'received_at'])->all());
        $purchase->purchaseMaster->update(collect($validated)->only(['supplier', 'purchase_order_reference', 'received_at'])->all());
        $purchase->registeredAssets()->update([
            'purchase_cost' => $validated['purchase_cost'],
            'purchase_date' => $validated['received_at'],
            'warranty_expiry_date' => $validated['warranty_expiry_date'] ?? null,
        ]);
    }

    private function updateWarrantyRecord(Request $request, int $record): void
    {
        $warranty = AssetWarranty::query()->findOrFail($record);
        $validated = $request->validate([
            'provider' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'expires_at' => ['required', 'date', 'after_or_equal:starts_at'],
        ]);
        $warranty->update([...$validated, 'reminder_days_sent' => null]);
        $latestExpiry = AssetWarranty::query()->where('asset_id', $warranty->asset_id)->max('expires_at');
        $warranty->asset->update(['warranty_expiry_date' => $latestExpiry]);
    }

    private function updateVerificationRecord(Request $request, int $record): void
    {
        $item = AssetVerificationItem::query()->with('session')->findOrFail($record);
        $validated = $request->validate([
            'finding' => ['required', Rule::in(['verified', 'missing', 'mismatch', 'unregistered'])],
            'observed_asset_code' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'verified_at' => ['required', 'date'],
        ]);
        $item->update(collect($validated)->except('verified_at')->all());
        $item->session->update(['verified_at' => $validated['verified_at'], 'notes' => $validated['notes']]);
    }

    private function deleteAssignmentRecord(Request $request, int $record): void
    {
        $assignment = AssetAssignment::query()->findOrFail($record);
        $this->assertDepartmentAssignmentAccess($request, $assignment);
        abort_if($assignment->assetReturn()->exists(), 422,
            'Delete the associated return first, then delete this assignment.');
        if ($assignment->closed_at === null) {
            $latestHistory = AssetStatusHistory::query()->where('asset_id', $assignment->asset_id)
                ->latest('changed_at')->latest('id')->first();
            abort_unless($latestHistory?->new_status === 'assigned'
                && $latestHistory->changed_at->gte($assignment->assigned_at), 422,
                'This assignment cannot be deleted because the asset has newer status history.');
        }

        DB::transaction(function () use ($assignment, $request): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($assignment->asset_id);
            if ($assignment->closed_at === null) {
                abort_unless($asset->status === 'assigned', 422,
                    'This assignment cannot be deleted because the asset is no longer assigned.');
                abort_unless($asset->current_employee_id === $assignment->employee_id, 422,
                    'This assignment cannot be deleted because another employee currently holds the asset.');
                $asset->update([
                    'status' => 'available',
                    'current_employee_id' => null,
                    'updated_by' => $request->user()->id,
                ]);
            }
            $assignment->delete();
        });
    }

    private function deleteReturnRecord(Request $request, int $record): void
    {
        $return = AssetReturn::query()->with('assetAssignment')->findOrFail($record);
        $this->assertDepartmentAssignmentAccess($request, $return->assetAssignment);
        abort_if(AssetAssignment::query()->where('asset_id', $return->asset_id)
            ->where('assigned_at', '>', $return->assetAssignment->assigned_at)->exists(), 422,
            'This return cannot be deleted because the asset has a later assignment.');
        abort_if(MaintenanceRecord::query()->where('asset_id', $return->asset_id)->open()->exists(), 422,
            'This asset has an active maintenance request. Complete that workflow before deleting the return.');
        $history = AssetStatusHistory::query()->where('asset_id', $return->asset_id)
            ->where('changed_at', $return->returned_at)->latest('id')->first();
        abort_unless($history, 422, 'The return cannot be deleted because its prior asset state is unavailable.');
        $latestHistoryId = AssetStatusHistory::query()->where('asset_id', $return->asset_id)
            ->latest('changed_at')->latest('id')->value('id');
        abort_unless((int) $latestHistoryId === $history->id
            && $return->asset->status === $history->new_status
            && $return->asset->condition === $history->new_condition
            && $return->asset->current_employee_id === null, 422,
            'This return cannot be deleted because the asset has a newer status or assignment.');

        DB::transaction(function () use ($return, $history, $request): void {
            $return->asset->update([
                'status' => $history->old_status ?? 'assigned',
                'condition' => $history->old_condition ?? $return->returned_condition,
                'current_employee_id' => $return->assetAssignment->employee_id,
                'updated_by' => $request->user()->id,
            ]);
            $return->assetAssignment->update(['closed_at' => null]);
            AssetReturnRequest::query()->where('asset_return_id', $return->id)->update([
                'status' => 'pending',
                'asset_return_id' => null,
                'handled_by_user_id' => null,
                'handled_at' => null,
            ]);
            $return->delete();
            $history->delete();
            AssetActivity::query()->where('asset_id', $return->asset_id)
                ->where('action_type', 'returned')
                ->whereJsonContains('details->assignment_id', $return->asset_assignment_id)
                ->delete();
        });
    }

    private function deletePurchaseRecord(int $record): void
    {
        $purchase = AssetPurchaseRecord::query()->findOrFail($record);
        $master = $purchase->purchaseMaster;
        $purchase->delete();
        if (! $master->items()->exists()) {
            if ($master->invoice_path) {
                Storage::disk('local')->delete($master->invoice_path);
            }
            $master->delete();
        }
    }

    private function deleteWarrantyRecord(int $record): void
    {
        $warranty = AssetWarranty::query()->findOrFail($record);
        $asset = $warranty->asset;
        if ($warranty->document_path) {
            Storage::disk('local')->delete($warranty->document_path);
        }
        $warranty->delete();
        $asset->update([
            'warranty_expiry_date' => AssetWarranty::query()->where('asset_id', $asset->id)->max('expires_at'),
        ]);
    }

    private function deleteVerificationRecord(int $record): void
    {
        $item = AssetVerificationItem::query()->findOrFail($record);
        $session = $item->session;
        $item->delete();
        if (! $session->items()->exists()) {
            $session->delete();
        }
    }

    private function deleteDisposalRecord(int $record): void
    {
        $disposal = AssetDisposal::query()->findOrFail($record);
        abort_unless(in_array($disposal->status, ['pending', 'rejected'], true), 422,
            'Approved or completed disposals cannot be deleted.');
        $disposal->delete();
    }

    private function assertDepartmentAssignmentAccess(Request $request, AssetAssignment $assignment): void
    {
        if ($this->isDepartmentManager($request->user())) {
            abort_unless($assignment->department_id === $this->departmentId($request->user()), 403);
        }
    }

    public function markNotificationRead(Request $request, string $notification): RedirectResponse
    {
        $record = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $record->markAsRead();

        return back()->with('status', 'Notification marked as read.');
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'All notifications marked as read.');
    }

    public function downloadAttachment(Request $request, string $type, int $id)
    {
        $role = $request->user()->role?->slug;
        if ($type === 'invoice') {
            abort_unless(in_array($role, [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_ASSET_CONTROLLER, User::ROLE_FINANCE_OFFICER], true), 403);
        } elseif ($type === 'return-request') {
            abort_unless(in_array($role, [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_ASSET_CONTROLLER, User::ROLE_DEPARTMENT_MANAGER], true), 403);
        } elseif ($type !== 'maintenance') {
            abort_unless(in_array($role, [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_ASSET_CONTROLLER], true), 403);
        }
        $path = match ($type) {
            'invoice' => PurchaseMaster::query()->findOrFail($id)->invoice_path,
            'warranty' => AssetWarranty::query()->findOrFail($id)->document_path,
            'maintenance' => $this->maintenanceAttachmentPath($request, $id),
            'return-request' => $this->returnRequestPhotoPath($request, $id),
            default => abort(404),
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->download(Storage::disk('local')->path($path), basename($path));
    }

    public function storeRequest(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role?->slug, [User::ROLE_EMPLOYEE, User::ROLE_DEPARTMENT_MANAGER], true), 403);
        $validated = $request->validate([
            'category_id' => ['required', Rule::exists('items', 'id')->where('is_active', true)],
            'business_reason' => ['required', 'string', 'min:10', 'max:3500'],
            'requested_asset' => ['nullable', 'string', 'max:255'],
            'additional_remarks' => ['nullable', 'string', 'max:1000'],
        ]);
        $employee = $user->employee;
        $departmentId = $employee?->department_id;
        if ($user->role?->slug === User::ROLE_DEPARTMENT_MANAGER) {
            abort_unless($departmentId, 422, 'Your account must be linked to a department before you can submit a request.');
        }

        $businessReason = $validated['business_reason'];
        if (! empty($validated['requested_asset'])) {
            $businessReason = "Requested asset: {$validated['requested_asset']}\n\n{$businessReason}";
        }
        if (! empty($validated['additional_remarks'])) {
            $businessReason .= "\n\nAdditional remarks: {$validated['additional_remarks']}";
        }

        $assetRequest = DB::transaction(function () use ($validated, $businessReason, $departmentId, $user): AssetRequest {
            $assetRequest = AssetRequest::query()->create([
                'category_id' => $validated['category_id'],
                'business_reason' => $businessReason,
                'requester_user_id' => $user->id,
                'department_id' => $departmentId,
                'status' => 'pending',
            ]);
            $this->recordRequestHistory($assetRequest, 'submitted', null, 'pending', $user);

            return $assetRequest;
        });

        $this->notifyRoleUsers(
            'asset_request',
            'New asset request',
            "{$user->name} submitted an asset request for review.",
            route('operations.requests'),
            ['request_id' => $assetRequest->id, 'requester_user_id' => $user->id],
            [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER],
            $departmentId,
        );

        return to_route($user->role?->slug === User::ROLE_EMPLOYEE ? 'employee.requests' : 'operations.my-requests')
            ->with('status', 'Your asset request has been submitted for approval.');
    }

    public function showRequest(Request $request, AssetRequest $assetRequest): View
    {
        $user = $request->user();
        $role = $user->role?->slug;
        $canManage = in_array($role, [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER], true);
        $canReadAll = $role === User::ROLE_MANAGER;
        $isRequester = $assetRequest->requester_user_id === $user->id
            && in_array($role, [User::ROLE_EMPLOYEE, User::ROLE_DEPARTMENT_MANAGER], true);
        abort_unless($canManage || $canReadAll || $isRequester, 403);

        $assetRequest->load([
            'requester.role', 'requester.employee.department', 'category', 'department', 'reviewedBy',
            'fulfilledAsset.category', 'cancelledBy', 'history.performedBy', 'history.asset',
        ]);
        $requesterEmployee = $assetRequest->requester?->employee;
        $assignedAssets = $requesterEmployee
            ? $requesterEmployee->assets()
                ->with(['category', 'currentAssignment'])
                ->where('status', 'assigned')
                ->orderBy('asset_code')
                ->get()
            : collect();
        $availableAssets = Asset::query()->with(['category', 'location'])
            ->where('status', 'available')
            ->whereNull('current_employee_id')
            ->when($assetRequest->category_id, fn (Builder $query, int $categoryId) => $query->where('category_id', $categoryId))
            ->orderBy('asset_code')->get();

        return view('operations.request-details', [
            'assetRequest' => $assetRequest,
            'assignedAssets' => $assignedAssets,
            'availableAssets' => $availableAssets,
            'canManage' => $canManage,
            'requesterRole' => $assetRequest->requester?->role?->slug,
        ]);
    }

    public function showMaintenance(Request $request, MaintenanceRecord $maintenanceRecord): View
    {
        $role = $request->user()->role?->slug;
        $canManage = in_array($role, [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER], true);
        $canView = $canManage
            || $maintenanceRecord->created_by_user_id === $request->user()->id
            || ($role === User::ROLE_IT_TECHNICIAN && $maintenanceRecord->assigned_to_user_id === $request->user()->id);
        abort_unless($canView, 403);

        return view('operations.maintenance-details', [
            'maintenanceRecord' => $maintenanceRecord->load([
                'asset.category', 'createdBy.role', 'createdBy.employee.department',
                'assignedTo', 'sentBy', 'approvedBy', 'receivedBy', 'history.performedBy',
            ]),
            'canManage' => $canManage,
        ]);
    }

    public function updateOwnRequest(Request $request, AssetRequest $assetRequest): RedirectResponse
    {
        abort_unless($assetRequest->requester_user_id === $request->user()->id
            && $assetRequest->status === 'pending'
            && in_array($request->user()->role?->slug, [User::ROLE_EMPLOYEE, User::ROLE_DEPARTMENT_MANAGER], true), 403);
        $validated = $request->validate([
            'category_id' => ['required', Rule::exists('items', 'id')->where('is_active', true)],
            'business_reason' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        $assetRequest->update([
            'category_id' => $validated['category_id'],
            'department_id' => $request->user()->employee?->department_id,
            'business_reason' => $validated['business_reason'],
        ]);
        $this->recordRequestHistory($assetRequest, 'updated', 'pending', 'pending', $request->user());

        return to_route($request->user()->role?->slug === User::ROLE_EMPLOYEE ? 'employee.requests' : 'operations.my-requests')
            ->with('status', 'Asset request updated.');
    }

    public function destroyOwnNotification(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->delete();

        return back()->with('status', 'Notification permanently deleted.');
    }

    public function reviewRequest(Request $request, AssetRequest $assetRequest): RedirectResponse
    {
        $this->authorizeRequestManagement($request->user());
        $decision = $request->input('decision');
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'cancel'])],
            'asset_id' => [Rule::requiredIf($decision === 'approve'), Rule::prohibitedIf($decision !== 'approve'), 'nullable', 'integer', 'exists:assets,id'],
            'reviewer_remarks' => ['nullable', 'string', 'max:5000'],
            'cancellation_reason' => [Rule::requiredIf($decision === 'cancel'), Rule::prohibitedIf($decision !== 'cancel'), 'nullable', 'string', 'min:5', 'max:5000'],
        ]);

        DB::transaction(function () use ($validated, $request, $assetRequest): void {
            $assetRequest = AssetRequest::query()->lockForUpdate()->findOrFail($assetRequest->id);
            abort_unless($assetRequest->status === 'pending', 422, 'Only pending requests can be approved or cancelled.');

            $requester = User::query()->with(['employee.department', 'role'])->find($assetRequest->requester_user_id);
            abort_unless($requester, 422, 'The requester account is no longer available.');
            $previousStatus = $assetRequest->status;

            if ($validated['decision'] === 'cancel') {
                $assetRequest->update([
                    'status' => 'cancelled',
                    'reviewed_by_user_id' => $request->user()->id,
                    'reviewed_at' => now(),
                    'cancelled_by_user_id' => $request->user()->id,
                    'cancelled_at' => now(),
                    'cancellation_reason' => $validated['cancellation_reason'],
                ]);
                $this->recordRequestHistory($assetRequest, 'cancelled', $previousStatus, 'cancelled', $request->user(), null, $validated['cancellation_reason']);
                $requester->notify(new AssetOperationNotification(
                    kind: 'asset_request_cancelled',
                    title: 'Asset request cancelled',
                    message: "Your request for {$assetRequest->category?->name} was cancelled. Reason: {$validated['cancellation_reason']}",
                    url: $this->requesterRequestsUrl($requester),
                    details: ['request_id' => $assetRequest->id, 'status' => 'cancelled', 'action_at' => now()->toIso8601String()],
                ));

                return;
            }

            $asset = Asset::query()->with('category')->lockForUpdate()->findOrFail($validated['asset_id']);
            abort_unless($asset->status === 'available' && $asset->current_employee_id === null, 422,
                'The selected asset is no longer available.');
            abort_if($asset->category_id !== $assetRequest->category_id, 422,
                'The selected asset does not match the requested category.');
            abort_if(AssetAssignment::query()->where('asset_id', $asset->id)->whereNull('closed_at')->exists(), 422,
                'The selected asset already has an active assignment.');

            $employee = Employee::query()->where('user_id', $requester->id)->where('employment_status', 'active')->first();
            abort_unless($employee && $requester->is_active, 422,
                'An active employee profile is required before assigning an asset.');

            $assetRequest->update([
                'status' => 'fulfilled',
                'reviewed_by_user_id' => $request->user()->id,
                'reviewed_at' => now(),
                'reviewer_remarks' => $validated['reviewer_remarks'] ?? null,
                'fulfilled_asset_id' => $asset->id,
            ]);
            $this->recordRequestHistory($assetRequest, 'approved', $previousStatus, 'fulfilled', $request->user(), $asset, $validated['reviewer_remarks'] ?? null);
            $this->recordRequestHistory($assetRequest, 'asset_selected', 'pending', 'fulfilled', $request->user(), $asset);
            $remarks = 'Assigned to fulfill request #'.$assetRequest->id;
            if (! empty($validated['reviewer_remarks'])) {
                $remarks .= ': '.$validated['reviewer_remarks'];
            }
            $this->assignLockedAsset($asset, $employee, $request, $remarks, false);
            $this->recordRequestHistory($assetRequest, 'asset_assigned', 'pending', 'fulfilled', $request->user(), $asset, $validated['reviewer_remarks'] ?? null);
            $requester->notify(new AssetOperationNotification(
                kind: 'asset_request_approved',
                title: 'Asset request approved',
                message: "Your request for {$asset->category?->name} was approved. {$asset->name} ({$asset->asset_code}) has been assigned to you.",
                url: $this->requesterRequestsUrl($requester),
                details: ['request_id' => $assetRequest->id, 'asset_id' => $asset->id, 'status' => 'fulfilled', 'action_at' => now()->toIso8601String()],
            ));
        });

        return to_route('operations.requests')->with('status', $validated['decision'] === 'approve'
            ? 'Request approved and asset assigned.'
            : 'Request cancelled with a recorded reason.');
    }

    public function fulfillRequest(Request $request, AssetRequest $assetRequest): RedirectResponse
    {
        $this->authorizeRequestManagement($request->user());
        $validated = $request->validate(['asset_id' => ['required', 'exists:assets,id']]);

        DB::transaction(function () use ($validated, $request, $assetRequest): void {
            $assetRequest = AssetRequest::query()->lockForUpdate()->findOrFail($assetRequest->id);
            abort_unless($assetRequest->status === 'approved' && $assetRequest->fulfilled_asset_id === null, 422,
                'Only approved, unfulfilled requests can be assigned an asset.');
            $asset = Asset::query()->lockForUpdate()->findOrFail($validated['asset_id']);
            abort_unless($asset->status === 'available' && $asset->current_employee_id === null, 422,
                'The selected asset is no longer available.');
            abort_if(AssetAssignment::query()->where('asset_id', $asset->id)->whereNull('closed_at')->exists(), 422,
                'The selected asset already has an active assignment.');
            abort_if($assetRequest->category_id && $asset->category_id !== $assetRequest->category_id, 422,
                'The selected asset does not match the requested category.');
            $employee = Employee::query()->where('user_id', $assetRequest->requester_user_id)
                ->where('employment_status', 'active')
                ->whereHas('user', fn (Builder $query) => $query->where('is_active', true))
                ->first();
            abort_unless($employee, 422, 'An active employee profile is required to fulfill this request.');
            $previousStatus = $assetRequest->status;
            $assetRequest->update(['status' => 'fulfilled', 'fulfilled_asset_id' => $asset->id]);
            $this->recordRequestHistory($assetRequest, 'asset_selected', $previousStatus, 'fulfilled', $request->user(), $asset);
            $this->assignLockedAsset($asset, $employee, $request, 'Assigned to fulfill asset request #'.$assetRequest->id, false);
            $this->recordRequestHistory($assetRequest, 'asset_assigned', $previousStatus, 'fulfilled', $request->user(), $asset);
            $this->recordActivity($asset, $request, 'request_fulfilled',
                "Asset request #{$assetRequest->id} was fulfilled.", ['request_id' => $assetRequest->id]);
            $assetRequest->requester->notify(new AssetOperationNotification(
                kind: 'asset_request_approved',
                title: 'Asset request approved',
                message: "{$asset->asset_code} — {$asset->name} has been assigned to you.",
                url: $this->requesterRequestsUrl($assetRequest->requester),
                details: ['request_id' => $assetRequest->id, 'asset_id' => $asset->id, 'status' => 'fulfilled', 'action_at' => now()->toIso8601String()],
            ));
        });

        return to_route('operations.requests')->with('status', 'Approved request fulfilled with the selected asset.');
    }

    private function assignLockedAsset(Asset $asset, Employee $employee, Request $request, string $remarks, bool $notifyEmployee = true): void
    {
        $oldStatus = $asset->status;
        AssetAssignment::query()->create([
            'asset_id' => $asset->id,
            'employee_id' => $employee->id,
            'department_id' => $employee->department_id,
            'assigned_by_user_id' => $request->user()->id,
            'assigned_at' => now(),
            'remarks' => $remarks,
        ]);
        $asset->update([
            'status' => 'assigned',
            'current_employee_id' => $employee->id,
            'updated_by' => $request->user()->id,
        ]);
        $this->recordStatusChange($asset, $request, $oldStatus, 'assigned', $asset->condition, $asset->condition, $remarks);
        $this->recordActivity($asset, $request, 'assigned', "Assigned {$asset->asset_code} to fulfill an asset request.", [
            'employee_id' => $employee->id,
            'previous_status' => $oldStatus,
            'status' => $asset->status,
        ]);
        if ($notifyEmployee) {
            $employee->user?->notify(new AssetOperationNotification(
                kind: 'asset_assignment',
                title: 'Asset assigned to you',
                message: "{$asset->asset_code} — {$asset->name} has been assigned to you.",
                url: route('employee.dashboard'),
                details: ['asset_id' => $asset->id],
            ));
        }
    }

    private function recordStatusChange(
        Asset $asset,
        Request $request,
        string $oldStatus,
        string $newStatus,
        string $oldCondition,
        string $newCondition,
        ?string $remarks = null,
        mixed $occurredAt = null,
    ): void {
        if ($oldStatus === $newStatus && $oldCondition === $newCondition) {
            return;
        }
        AssetStatusHistory::query()->create([
            'asset_id' => $asset->id,
            'changed_by_user_id' => $request->user()->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'old_condition' => $oldCondition,
            'new_condition' => $newCondition,
            'changed_at' => $occurredAt ?? now(),
            'remarks' => $remarks,
        ]);
    }

    private function recordActivity(
        Asset $asset,
        Request $request,
        string $action,
        string $description,
        array $details = [],
        mixed $occurredAt = null,
    ): void {
        AssetActivity::query()->create([
            'asset_id' => $asset->id,
            'user_id' => $request->user()->id,
            'action_type' => $action,
            'description' => $description,
            'details' => $details ?: null,
            'occurred_at' => $occurredAt ?? now(),
        ]);
    }

    private function recordRequestHistory(
        AssetRequest $assetRequest,
        string $action,
        ?string $previousStatus,
        string $newStatus,
        User $performedBy,
        ?Asset $asset = null,
        ?string $remarks = null,
    ): void {
        AssetRequestHistory::query()->create([
            'asset_request_id' => $assetRequest->id,
            'action' => $action,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'performed_by_user_id' => $performedBy->id,
            'asset_id' => $asset?->id,
            'remarks' => $remarks,
            'created_at' => now(),
        ]);
    }

    private function requesterRequestsUrl(User $requester): string
    {
        return $requester->role?->slug === User::ROLE_EMPLOYEE
            ? route('employee.requests')
            : route('operations.my-requests');
    }

    private function assetRequestQuery(array $filters): Builder
    {
        return AssetRequest::query()
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $like = '%'.mb_strtolower($term).'%';
                $query->whereHas('requester', fn (Builder $requester) => $requester
                    ->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereHas('employee', fn (Builder $employee) => $employee
                        ->whereRaw('LOWER(employee_code) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(first_name || ' ' || last_name) LIKE ?", [$like])));
            })
            ->when($filters['department_id'] ?? null, fn (Builder $query, int $departmentId) => $query->where('department_id', $departmentId))
            ->when($filters['requester_role'] ?? null, fn (Builder $query, string $role) => $query->whereHas('requester.role', fn (Builder $roleQuery) => $roleQuery->where('slug', $role)))
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status));
    }

    private function authorizeRequestManagement(User $user): void
    {
        abort_unless(in_array($user->role?->slug, [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER], true), 403);
    }

    private function notifyRoleUsers(
        string $kind,
        string $title,
        string $message,
        string $url,
        array $details = [],
        array $roles = [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_ASSET_CONTROLLER],
        ?int $departmentId = null,
    ): void {
        $recipients = User::query()
            ->where('is_active', true)
            ->whereHas('role', fn (Builder $query) => $query->whereIn('slug', $roles))
            ->when($departmentId !== null && in_array(User::ROLE_DEPARTMENT_MANAGER, $roles, true), fn (Builder $query) => $query
                ->where(fn (Builder $scope) => $scope
                    ->whereHas('role', fn (Builder $role) => $role->where('slug', '!=', User::ROLE_DEPARTMENT_MANAGER))
                    ->orWhereHas('employee', fn (Builder $employee) => $employee->where('department_id', $departmentId))))
            ->get();

        Notification::send($recipients, new AssetOperationNotification($kind, $title, $message, $url, $details));
    }

    private function availableAssets(?User $user = null): Builder
    {
        return Asset::query()->with('category')
            ->where('status', 'available')
            ->whereNull('current_employee_id')
            ->when($user && $this->isDepartmentManager($user), function (Builder $query) use ($user): void {
                $query->where(function (Builder $scope) use ($user): void {
                    $scope->forDepartment($this->departmentId($user))->orWhereDoesntHave('assignments');
                });
            })
            ->orderBy('asset_code');
    }

    private function maintenanceReportableAssets(User $user): Builder
    {
        $employee = Employee::query()->where('user_id', $user->id)->first();
        if (! $employee) {
            return Asset::query()->whereRaw('1 = 0');
        }

        return Asset::query()->with('category')
            ->where(function (Builder $query) use ($employee, $user): void {
                $query->where('current_employee_id', $employee->id);
                if ($user->role?->slug === User::ROLE_DEPARTMENT_MANAGER && $employee->department_id) {
                    $query->orWhere(fn (Builder $departmentAssets) => $departmentAssets->forDepartment($employee->department_id));
                }
            })
            ->whereNotIn('status', ['disposed'])
            ->whereDoesntHave('maintenanceRecords', fn (Builder $query) => $query->open())
            ->orderBy('asset_code');
    }

    private function activeEmployees(?User $user = null): Builder
    {
        return Employee::query()->with('department')
            ->when($user && $this->isDepartmentManager($user), fn (Builder $query) => $query->where('department_id', $this->departmentId($user)))
            ->where('employment_status', 'active')
            ->where(function (Builder $query): void {
                $query->whereNull('user_id')->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('is_active', true));
            })
            ->orderBy('first_name')->orderBy('last_name');
    }

    /**
     * Pages that only some roles may open, whatever their other rights (Phase 10).
     * Transfers: Admin and Asset Controller only. Disposals: IT asks, the Asset Controller records,
     * Admin can look. Verification and Maintenance: the Asset Controller now runs them too.
     *
     * @var array<string, list<string>>
     */
    private const RESTRICTED_SECTIONS = [
        'transfers' => [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER],
        'disposals' => [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER, User::ROLE_IT_TECHNICIAN],
        // Phase 11: verification is the Asset Controller's job only (not Admin, not Manager).
        'verification' => [User::ROLE_ASSET_CONTROLLER],
        'maintenance' => [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER, User::ROLE_IT_TECHNICIAN],
    ];

    /**
     * Phase 11: Transfers and Asset requests live as tabs on the Asset operations page.
     * Their old addresses (and every "back to the list" after an action) land on the right tab,
     * keeping filters and the flash message. Roles that can't open the section still get 403.
     */
    public function openOperationsTab(Request $request, string $section): RedirectResponse
    {
        $this->authorizeSection($request->user(), $section);
        session()->reflash();

        return redirect()->to(route('operations.assignments', $request->query()).'#'.$section);
    }

    private function canOpenSection(User $user, string $section): bool
    {
        try {
            $this->authorizeSection($user, $section);

            return true;
        } catch (HttpException) {
            return false;
        }
    }

    private function authorizeSection(User $user, string $section): void
    {
        $role = $user->role?->slug;
        if ($section === 'my-requests') {
            abort_unless(in_array($role, [User::ROLE_EMPLOYEE, User::ROLE_DEPARTMENT_MANAGER], true), 403);
        }
        if (isset(self::RESTRICTED_SECTIONS[$section])) {
            abort_unless(in_array($role, self::RESTRICTED_SECTIONS[$section], true), 403);

            return;
        }
        $fullAccessRoles = [User::ROLE_ADMIN, User::ROLE_MANAGER];
        if (in_array($role, $fullAccessRoles, true)) {
            return;
        }

        $allowedSections = match ($role) {
            User::ROLE_ASSET_CONTROLLER => ['assignments', 'returns', 'transfers', 'status', 'history', 'reports', 'notifications', 'assets', 'categories', 'requests'],
            User::ROLE_EMPLOYEE => ['my-requests', 'my-maintenance', 'notifications'],
            User::ROLE_DEPARTMENT_MANAGER => ['assignments', 'returns', 'status', 'history', 'reports', 'my-requests', 'my-maintenance', 'people', 'notifications'],
            User::ROLE_IT_TECHNICIAN => ['maintenance', 'history', 'notifications'],
            User::ROLE_HR_ADMIN_STAFF => ['people', 'my-maintenance', 'notifications'],
            User::ROLE_MANAGEMENT_VIEWER => ['reports', 'notifications'],
            User::ROLE_FINANCE_OFFICER => ['purchases', 'reports', 'my-maintenance', 'notifications'],
            default => [],
        };
        abort_unless(in_array($section, $allowedSections, true), 403);
        if ($role === User::ROLE_DEPARTMENT_MANAGER) {
            $this->departmentId($user);
        }
    }

    private function authorizeMutation(User $user, string $section): void
    {
        $role = $user->role?->slug;
        // Changes on these pages: transfers by Admin/AC; verification by Admin/Manager/AC.
        // Disposals have their own rule (IT requests, AC records) in storeDisposal / reviewDisposal.
        $restricted = [
            'transfers' => [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER],
            'verification' => [User::ROLE_ASSET_CONTROLLER],
        ];
        if (isset($restricted[$section])) {
            abort_unless(in_array($role, $restricted[$section], true), 403);

            return;
        }
        $fullAccessRoles = [User::ROLE_ADMIN, User::ROLE_MANAGER];
        if (in_array($role, $fullAccessRoles, true)) {
            return;
        }

        $allowedSections = match ($role) {
            User::ROLE_ASSET_CONTROLLER => ['assignments', 'returns', 'transfers', 'status', 'notifications', 'maintenance'],
            User::ROLE_DEPARTMENT_MANAGER => ['assignments', 'returns', 'requests'],
            User::ROLE_FINANCE_OFFICER => ['purchases'],
            User::ROLE_IT_TECHNICIAN => [],
            default => [],
        };
        abort_unless(in_array($section, $allowedSections, true), 403);
    }

    private function isDepartmentManager(User $user): bool
    {
        return $user->role?->slug === User::ROLE_DEPARTMENT_MANAGER;
    }

    private function departmentId(User $user): int
    {
        $departmentId = $user->employee()->value('department_id');
        abort_unless($departmentId, 403, 'Assign this department manager to a department before granting access.');

        return (int) $departmentId;
    }

    private function departmentAssetQuery(User $user): Builder
    {
        return $this->isDepartmentManager($user)
            ? Asset::query()->forDepartment($this->departmentId($user))
            : Asset::query();
    }

    private function departmentAssetIds(User $user): array
    {
        return $this->departmentAssetQuery($user)->pluck('id')->all();
    }

    private function departmentCanUseAsset(User $user, Asset $asset): bool
    {
        return $this->departmentAssetQuery($user)->whereKey($asset->id)->exists()
            || ! AssetAssignment::query()->where('asset_id', $asset->id)->exists();
    }

    private function returnRequestPhotoPath(Request $request, int $id): ?string
    {
        $returnRequest = AssetReturnRequest::query()->with('assetAssignment')->findOrFail($id);
        $this->assertDepartmentAssignmentAccess($request, $returnRequest->assetAssignment);

        return $returnRequest->photo_path;
    }

    private function maintenanceAttachmentPath(Request $request, int $id): ?string
    {
        $record = MaintenanceRecord::query()->findOrFail($id);
        if ($request->user()->role?->slug === User::ROLE_IT_TECHNICIAN) {
            abort_unless($record->assigned_to_user_id === $request->user()->id, 403);
        } elseif (in_array($request->user()->role?->slug, [User::ROLE_EMPLOYEE, User::ROLE_DEPARTMENT_MANAGER, User::ROLE_HR_ADMIN_STAFF, User::ROLE_FINANCE_OFFICER], true)) {
            abort_unless($record->created_by_user_id === $request->user()->id, 403);
        } else {
            abort_unless(in_array($request->user()->role?->slug, [
                User::ROLE_ADMIN,
                User::ROLE_ASSET_CONTROLLER,
            ], true), 403);
        }

        return $record->attachment_path;
    }

    private function reportData(string $type, User $user): array
    {
        abort_unless(in_array($type, [...self::REPORT_TYPES, ...self::DEPARTMENT_REPORT_TYPES], true), 404);
        if ($this->isDepartmentManager($user)) {
            abort_unless(in_array($type, ['assets', 'assignments', 'available', 'movements', ...self::DEPARTMENT_REPORT_TYPES], true), 403);
        } else {
            abort_unless(in_array($type, self::REPORT_TYPES, true), 403);
        }
        if ($type === 'department_summary') {
            abort_unless($this->isDepartmentManager($user), 403);

            return [
                'reportRows' => null,
                'reportTypes' => [...self::REPORT_TYPES, ...self::DEPARTMENT_REPORT_TYPES],
                'departmentSummary' => $this->departmentSummary($user),
            ];
        }

        $rows = match ($type) {
            'assignments' => AssetAssignment::query()->with(['asset.category', 'employee', 'location', 'department', 'assignedBy'])
                ->when($this->isDepartmentManager($user), fn (Builder $query) => $query->where('department_id', $this->departmentId($user)))
                ->latest('assigned_at')->paginate(30)->withQueryString(),
            'employee_allocation' => AssetAssignment::query()->with(['asset', 'employee', 'department', 'assignedBy'])
                ->whereNull('closed_at')
                ->when($this->isDepartmentManager($user), fn (Builder $query) => $query->where('department_id', $this->departmentId($user)))
                ->latest('assigned_at')->paginate(30)->withQueryString(),
            'movements' => AssetActivity::query()->with(['asset', 'user'])->latest('occurred_at')
                ->when($this->isDepartmentManager($user), fn (Builder $query) => $query->whereIn('asset_id', $this->departmentAssetIds($user)))
                ->paginate(30)->withQueryString(),
            'department' => Department::query()->withCount(['assetAssignments as assigned_assets_count' => fn (Builder $query) => $query->whereNull('closed_at')])
                ->orderBy('name')->paginate(30)->withQueryString(),
            'location' => Location::query()->withCount('assets')->orderBy('name')->paginate(30)->withQueryString(),
            'category' => Category::query()->withCount('assets')->orderBy('name')->paginate(30)->withQueryString(),
            'available' => $this->availableAssets($user)
                ->paginate(30)->withQueryString(),
            default => $this->departmentAssetQuery($user)->with(['category', 'location', 'currentEmployee'])->orderBy('asset_code')->paginate(30)->withQueryString(),
        };

        return [
            'reportRows' => $rows,
            'reportTypes' => $this->isDepartmentManager($user)
                ? [...self::REPORT_TYPES, ...self::DEPARTMENT_REPORT_TYPES]
                : self::REPORT_TYPES,
            'departmentSummary' => null,
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function departmentSummary(User $user): array
    {
        $departmentId = $this->departmentId($user);
        $assets = $this->departmentAssetQuery($user)->get(['status']);

        return [
            'department' => Department::query()->whereKey($departmentId)->value('name') ?? 'Department',
            'employees' => Employee::query()->where('department_id', $departmentId)->where('employment_status', 'active')->count(),
            'total_assets' => $assets->count(),
            'available' => $assets->where('status', 'available')->count(),
            'assigned' => $assets->where('status', 'assigned')->count(),
            'under_maintenance' => $assets->where('status', 'under_maintenance')->count(),
            'damaged' => $assets->where('status', 'damaged')->count(),
            'pending_requests' => AssetRequest::query()
                ->where('status', 'pending')
                ->whereHas('requester.employee', fn (Builder $query) => $query->where('department_id', $departmentId))
                ->count(),
        ];
    }

    private function downloadReport(Request $request): View
    {
        $type = $this->resolveReportType($request);
        $user = $request->user();
        if ($this->isDepartmentManager($user)) {
            abort_unless(in_array($type, ['assets', 'assignments', 'available', 'movements', ...self::DEPARTMENT_REPORT_TYPES], true), 403);
        } else {
            abort_unless(in_array($type, self::REPORT_TYPES, true), 403);
        }
        if ($type === 'department_summary') {
            abort_unless($this->isDepartmentManager($user), 403);
            $summary = $this->departmentSummary($user);

            return view('operations.reports-pdf', [
                'title' => 'Department asset summary',
                'headers' => ['Metric', 'Count'],
                'rows' => collect($summary)->except('department')->map(fn ($value, $metric) => [$metric, $value])->values(),
                'generatedAt' => now(),
            ]);
        }
        $query = match ($type) {
            'assignments' => AssetAssignment::query()->with(['asset.category', 'employee', 'location', 'department', 'assignedBy'])
                ->when($this->isDepartmentManager($user), fn (Builder $query) => $query->where('department_id', $this->departmentId($user)))
                ->latest('assigned_at'),
            'employee_allocation' => AssetAssignment::query()->with(['asset', 'employee', 'department', 'assignedBy'])
                ->whereNull('closed_at')
                ->when($this->isDepartmentManager($user), fn (Builder $query) => $query->where('department_id', $this->departmentId($user)))
                ->latest('assigned_at'),
            'movements' => AssetActivity::query()->with(['asset', 'user'])
                ->when($this->isDepartmentManager($user), fn (Builder $query) => $query->whereIn('asset_id', $this->departmentAssetIds($user)))
                ->latest('occurred_at'),
            'department' => Department::query()->withCount(['assetAssignments as assigned_assets_count' => fn (Builder $builder) => $builder->whereNull('closed_at')])->orderBy('name'),
            'location' => Location::query()->withCount('assets')->orderBy('name'),
            'category' => Category::query()->withCount('assets')->orderBy('name'),
            'available' => $this->availableAssets($user),
            default => $this->departmentAssetQuery($user)->with(['category', 'location', 'currentEmployee'])->orderBy('asset_code'),
        };
        $headers = match ($type) {
            'assignments' => ['Asset code', 'Asset', 'Assignment type', 'Assigned to', 'Department', 'Assigned by', 'Assigned at', 'Returned at'],
            'employee_allocation' => ['Asset code', 'Asset', 'Employee', 'Department', 'Assigned at'],
            'movements' => ['Asset code', 'Asset', 'Action', 'Description', 'Responsible user', 'Date'],
            'department' => ['Department', 'Current assignments'],
            'location' => ['Location', 'Assets'],
            'category' => ['Item', 'Assets'],
            default => ['Asset code', 'Asset', 'Item', 'Location', 'Holder', 'Status', 'Condition'],
        };
        $rows = $query->get()->map(fn ($row) => match ($type) {
            'assignments' => [
                $row->asset?->asset_code, $row->asset?->name, ucfirst($row->assignment_type ?? 'employee'),
                $row->assignment_type === 'location' ? $row->location?->name : trim(($row->employee?->first_name ?? '').' '.($row->employee?->last_name ?? '')),
                $row->department?->name, $row->assignedBy?->name, $row->assigned_at?->toDateTimeString(), $row->closed_at?->toDateTimeString(),
            ],
            'employee_allocation' => [
                $row->asset?->asset_code, $row->asset?->name, trim(($row->employee?->first_name ?? '').' '.($row->employee?->last_name ?? '')),
                $row->department?->name, $row->assigned_at?->toDateTimeString(),
            ],
            'movements' => [
                $row->asset?->asset_code, $row->asset?->name, $row->action_type, $row->description, $row->user?->name, $row->occurred_at?->toDateTimeString(),
            ],
            'department' => [$row->name, $row->assigned_assets_count],
            'location' => [$row->name, $row->assets_count],
            'category' => [$row->name, $row->assets_count],
            default => [
                $row->asset_code, $row->name, $row->category?->name, $row->location?->name,
                trim(($row->currentEmployee?->first_name ?? '').' '.($row->currentEmployee?->last_name ?? '')),
                $row->status, $row->condition,
            ],
        });

        return view('operations.reports-pdf', [
            'title' => Str::headline($type).' report',
            'headers' => $headers,
            'rows' => $rows,
            'generatedAt' => now(),
        ]);
    }

    private function resolveReportType(Request $request): string
    {
        $type = $request->query('type', 'assets');
        abort_unless(is_string($type) && in_array($type, [...self::REPORT_TYPES, ...self::DEPARTMENT_REPORT_TYPES], true), 404);

        return $type;
    }
}
