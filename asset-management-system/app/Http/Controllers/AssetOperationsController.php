<?php

namespace App\Http\Controllers;

use App\Actions\Assets\GenerateAssetCode;
use App\Actions\Assets\GenerateSerialNumber;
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
use App\Models\AssetVerificationItem;
use App\Models\AssetVerificationSession;
use App\Models\Category;
use App\Models\Brand;
use App\Models\CompanySetting;
use App\Models\Supplier;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceRecord;
use App\Models\User;
use App\Notifications\AssetOperationNotification;
use App\Models\ConsumableTransaction;
use App\Models\ConsumableItem;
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
    private const STATUSES = Asset::STATUSES;

    private const CONDITIONS = Asset::CONDITIONS;

    private const REPORT_TYPES = ['assets', 'current_assignments', 'assignments', 'available', 'status_condition', 'disposals', 'department', 'location', 'category', 'movements'];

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
            'status' => ['nullable', Rule::in(Asset::DISPLAY_STATUSES)],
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
            ->when($maintenanceFilters['status'] ?? null, fn (Builder $query, string $status) => $query->filterStatus($status));
        $requestFilters = in_array($section, ['requests', 'assignments'], true) ? $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'requester_role' => ['nullable', Rule::in([User::ROLE_EMPLOYEE, User::ROLE_DEPARTMENT_MANAGER])],
            'request_category_id' => ['nullable', 'integer', 'exists:items,id'],
            'request_status' => ['nullable', Rule::in(['pending', 'approved', 'fulfilled', 'cancelled'])],
        ]) : [];

        $transfersData = fn (): array => [
            'transferAssets' => Asset::query()->with(['currentEmployee', 'location'])
                ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereIn('id', $this->departmentAssetIds($request->user())))
                ->where('status', '!=', 'disposed')->whereIn('condition', Asset::ASSIGNABLE_CONDITIONS)->whereDoesntHave('maintenanceRecords', fn (Builder $query) => $query->open())->orderBy('asset_code')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
            'transfers' => AssetAssignment::query()->where('source_action', 'TRANSFER')->with([
                'asset', 'previousAssignment.employee', 'previousAssignment.location', 'employee', 'location', 'assignedBy',
            ])->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereIn('asset_id', $this->departmentAssetIds($request->user())))
                ->latest('assigned_at')->latest('id')->paginate(15, ['*'], 'transfers_page')->withQueryString()->fragment('transfers'),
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
        $assignmentFilters = $section === 'assignments'
            ? $request->validate([
                'asset_id' => ['nullable', 'integer', 'exists:assets,id'],
                'location_id' => ['nullable', 'integer', 'exists:locations,id'],
                'category_id' => ['nullable', 'integer', 'exists:items,id'],
                'status' => ['nullable', Rule::in(['active', 'returned', 'transferred', 'closed'])],
            ]) : [];
        $showCurrentAssignments = $section === 'assignments' && in_array($request->user()->role?->slug, [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER], true);
        $currentAssignmentFilters = $showCurrentAssignments ? $request->validate([
            'holder_type' => ['nullable', Rule::in(['employee', 'location'])],
        ]) : [];
        $showTransfers = $section === 'assignments' && $this->canOpenSection($request->user(), 'transfers');
        $showRequests = $section === 'assignments' && $this->canOpenSection($request->user(), 'requests');

        $data = match ($section) {
            'assignments' => [
                'assignmentAssets' => $this->departmentAssetQuery($request->user())->orderBy('asset_code')->get(['id', 'asset_code', 'catalog_item_id']),
                'assignmentLocations' => Location::query()
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->where(fn (Builder $locations) => $locations
                        ->where('department_id', $this->departmentId($request->user()))
                        ->orWhereHas('employees', fn (Builder $employees) => $employees->where('department_id', $this->departmentId($request->user())))))
                    ->orderBy('name')->get(),
                'assignmentCategories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
                'assignmentFilters' => $assignmentFilters,
                'showCurrentAssignments' => $showCurrentAssignments,
                'currentAssignmentFilters' => $currentAssignmentFilters,
                'currentAssignments' => $showCurrentAssignments
                    ? AssetAssignment::query()->with(['asset.category', 'employee.user', 'employee.location', 'location', 'assignedBy'])
                        ->whereNull('closed_at')
                        ->whereHas('asset', fn (Builder $query) => $query->where('status', 'assigned'))
                        ->when($currentAssignmentFilters['holder_type'] ?? null, fn (Builder $query, string $type) => $query->where('assignment_type', $type))
                        ->latest('assigned_at')->latest('id')->paginate(15, ['*'], 'current_assignments_page')->withQueryString()->fragment('current-assignments')
                    : null,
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
                'assignments' => AssetAssignment::query()->with(['asset.category', 'employee', 'location.department', 'employee.department', 'assignedBy', 'assetReturn', 'previousAssignment.employee', 'previousAssignment.location', 'nextAssignments.employee', 'nextAssignments.location'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->forDepartment($this->departmentId($request->user())))
                    ->when($assignmentFilters['asset_id'] ?? null, fn (Builder $query, int $assetId) => $query->where('asset_id', $assetId))
                    ->when($assignmentFilters['location_id'] ?? null, fn (Builder $query, int $locationId) => $query->where(fn (Builder $matches) => $matches
                        ->where('location_id', $locationId)
                        ->orWhereHas('employee', fn (Builder $employee) => $employee->where('location_id', $locationId))))
                    ->when($assignmentFilters['category_id'] ?? null, fn (Builder $query, int $categoryId) => $query->whereHas('asset', fn (Builder $asset) => $asset->where('category_id', $categoryId)))
                    ->when($assignmentFilters['status'] ?? null, function (Builder $query, string $status): void {
                        match ($status) {
                            'active' => $query->whereNull('closed_at')->whereDoesntHave('nextAssignments'),
                            'returned' => $query->whereNotNull('closed_at')->whereHas('assetReturn'),
                            'transferred' => $query->whereHas('nextAssignments'),
                            'closed' => $query->whereNotNull('closed_at')->whereDoesntHave('assetReturn')->whereDoesntHave('nextAssignments'),
                        };
                    })
                    ->latest('assigned_at')->latest('id')->paginate(15, ['*'], 'assignments_page')->withQueryString()->fragment('assignment-history'),
                'openAssignments' => AssetAssignment::query()->with(['asset', 'employee', 'location.department', 'employee.department', 'pendingReturnRequest'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->forDepartment($this->departmentId($request->user())))
                    ->whereNull('closed_at')->latest('assigned_at')->get(),
                'returns' => AssetReturn::query()->with(['asset', 'assetAssignment.employee', 'assetAssignment.location', 'returnLocation', 'receivedBy'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereHas('assetAssignment', fn (Builder $assignment) => $assignment->forDepartment($this->departmentId($request->user()))))
                    ->latest('returned_at')->paginate(15, ['*'], 'returns_page')->withQueryString()->fragment('return-history'),
            ],
            'returns' => [
                'openAssignments' => AssetAssignment::query()->with(['asset', 'employee.department', 'location.department', 'pendingReturnRequest'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->forDepartment($this->departmentId($request->user())))
                    ->whereNull('closed_at')->latest('assigned_at')->get(),
                'returns' => AssetReturn::query()->with(['asset', 'assetAssignment.employee', 'assetAssignment.location', 'returnLocation', 'receivedBy'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereHas('assetAssignment', fn (Builder $assignment) => $assignment->forDepartment($this->departmentId($request->user()))))
                    ->latest('returned_at')->paginate(15),
            ],
            'transfers' => ['employees' => $this->activeEmployees($request->user())->get(), ...$transfersData()],
            'status' => [
                'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
                'assets' => Asset::query()->with(['category', 'location', 'currentEmployee.user', 'currentAssignment.location'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereIn('id', $this->departmentAssetIds($request->user())))
                    ->when($statusFilters['q'] ?? null, function (Builder $query, string $search): void {
                        $search = '%'.mb_strtolower($search).'%';
                        $query->where(fn (Builder $matches) => $matches
                            ->whereRaw('LOWER(asset_code) LIKE ?', [$search])
                            ->orWhereHas('catalogItem', fn (Builder $item) => $item->whereRaw('LOWER(name) LIKE ?', [$search]))
                            ->orWhereRaw('LOWER(COALESCE(serial_number, \'\')) LIKE ?', [$search]));
                    })
                    ->when($statusFilters['status'] ?? null, fn (Builder $query, string $status) => $query->filterStatus($status))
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
                'assignmentHistory' => AssetAssignment::query()->with([
                    'asset', 'employee.user', 'location', 'assignedBy', 'previousAssignment.employee.user', 'previousAssignment.location', 'nextAssignments', 'assetReturn',
                ])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->forDepartment($this->departmentId($request->user())))
                    ->when($request->user()->role?->slug === User::ROLE_IT_TECHNICIAN, fn (Builder $query) => $query->whereHas('asset', fn (Builder $asset) => $asset->itAssets()))
                    ->when($request->integer('asset_id'), fn (Builder $query, int $assetId) => $query->where('asset_id', $assetId))
                    ->latest('assigned_at')->latest('id')->paginate(20, ['*'], 'assignment_history_page')->withQueryString(),
                'assets' => $this->departmentAssetQuery($request->user())
                    ->when($request->user()->role?->slug === User::ROLE_IT_TECHNICIAN, fn (Builder $query) => $query->itAssets())
                    ->orderBy('asset_code')->get(['id', 'asset_code', 'catalog_item_id']),
                'activities' => AssetActivity::query()->with(['asset', 'user'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereIn('asset_id', $this->departmentAssetIds($request->user())))
                    ->when($request->user()->role?->slug === User::ROLE_IT_TECHNICIAN, fn (Builder $query) => $query->whereHas('asset', fn (Builder $asset) => $asset->itAssets()))
                    ->when($request->integer('asset_id'), fn (Builder $query, int $assetId) => $query->where('asset_id', $assetId))
                    ->latest('occurred_at')->latest('id')->paginate(20, ['*'], 'activities_page')->withQueryString(),
                'statusHistories' => AssetStatusHistory::query()->with(['asset', 'changedBy'])
                    ->when($this->isDepartmentManager($request->user()), fn (Builder $query) => $query->whereIn('asset_id', $this->departmentAssetIds($request->user())))
                    ->when($request->user()->role?->slug === User::ROLE_IT_TECHNICIAN, fn (Builder $query) => $query->whereHas('asset', fn (Builder $asset) => $asset->itAssets()))
                    ->when($request->integer('asset_id'), fn (Builder $query, int $assetId) => $query->where('asset_id', $assetId))
                    ->latest('changed_at')->latest('id')->paginate(20, ['*'], 'status_history_page')->withQueryString(),
            ],
            'reports' => $this->reportData($reportType, $request->user()),
            'requests' => $requestsData(),
            'my-requests' => [
                'requests' => AssetRequest::query()->with(['category', 'department', 'reviewedBy', 'fulfilledAsset', 'cancelledBy'])
                    ->where('requester_user_id', $request->user()->id)->latest()->paginate(20),
                'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            ],
            'purchases' => (function () use ($request): array {
                $purchaseFilters = [
                    'q' => trim((string) $request->query('q', '')),
                    'supplier_id' => $request->query('supplier_id', ''),
                    'brand_id' => $request->query('brand_id', ''),
                    'inventory_type' => in_array($request->query('inventory_type'), ['asset', 'consumable'], true)
                        ? (string) $request->query('inventory_type')
                        : '',
                ];

                $purchaseVouchers = PurchaseMaster::query()
                    ->where('status', 'submitted')
                    ->whereHas('items')
                    ->with([
                        'recordedBy',
                        'items' => fn (HasMany $query) => $query
                            ->with(['category'])
                            ->withCount('registeredAssets')
                            ->orderBy('id'),
                    ])
                    ->when($purchaseFilters['q'] !== '', function (Builder $query) use ($purchaseFilters): void {
                        $like = '%'.mb_strtolower($purchaseFilters['q']).'%';
                        $query->where(function (Builder $search) use ($like): void {
                            $search->whereRaw("LOWER(COALESCE(supplier, '')) LIKE ?", [$like])
                                ->orWhereRaw("LOWER(COALESCE(purchase_order_reference, '')) LIKE ?", [$like])
                                ->orWhereRaw("LOWER(COALESCE(notes, '')) LIKE ?", [$like])
                                ->orWhereHas('items', fn (Builder $items) => $items
                                    ->whereHas('catalogItem', fn (Builder $item) => $item
                                        ->whereRaw('LOWER(name) LIKE ?', [$like])
                                        ->orWhereRaw("LOWER(COALESCE(model, '')) LIKE ?", [$like]))
                                    ->orWhereHas('category', fn (Builder $category) => $category->whereRaw('LOWER(name) LIKE ?', [$like])));
                        });
                    })
                    ->when($purchaseFilters['brand_id'] !== '', fn (Builder $query) => $query->whereHas('items.catalogItem', fn (Builder $item) => $item->where('brand_id', $purchaseFilters['brand_id'])))
                    ->when((int) $purchaseFilters['supplier_id'] > 0, fn (Builder $query) => $query->where('supplier_id', (int) $purchaseFilters['supplier_id']))
                    ->when($purchaseFilters['inventory_type'] !== '', fn (Builder $query) => $query->whereHas('items', fn (Builder $items) => $items->where('inventory_type', $purchaseFilters['inventory_type'])))
                    ->latest('received_at')
                    ->latest('id')
                    ->paginate(20)
                    ->withQueryString();

                return [
                    'currency' => CompanySetting::query()->value('currency') ?: 'USD',
                    'purchaseFilters' => $purchaseFilters,
                    'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
                    'brands' => Brand::query()->orderBy('name')->get(),
                    'suppliers' => Supplier::query()->orderBy('name')->get(),
                    'drafts' => PurchaseMaster::query()->where('status', 'draft')->where('recorded_by_user_id', $request->user()->id)->latest()->get(),
                    'purchaseVouchers' => $purchaseVouchers,
                ];
            })(),
            'verification' => [
                'assets' => Asset::query()->orderBy('asset_code')->get(),
                'verificationSessions' => AssetVerificationSession::query()
                    ->with(['verifier', 'items.asset'])->latest('verified_at')->paginate(15),
            ],
            'disposals' => [
                'assets' => Asset::query()->where('status', 'available')->where('condition', '!=', 'under_maintenance')->whereNull('current_employee_id')
                    ->whereDoesntHave('assignments', fn (Builder $query) => $query->whereNull('closed_at'))
                    ->whereDoesntHave('maintenanceRecords', fn (Builder $query) => $query->open())
                    ->orderBy('asset_code')->get(),
                'disposals' => AssetDisposal::query()->with(['asset', 'performedBy', 'reviewedBy'])
                    ->latest()->paginate(20),
            ],
            'notifications' => [
                'supportConversations' => $request->user()->role?->slug === User::ROLE_ADMIN
                    ? \App\Models\SupportConversation::query()->with('messages')->latest('updated_at')->limit(5)->get()
                    : collect(),
                'openSupportCount' => $request->user()->role?->slug === User::ROLE_ADMIN
                    ? \App\Models\SupportConversation::query()->where('status', 'open')->count()
                    : 0,
                'notifications' => $request->user()->notifications()->latest()->paginate(30),
                'unreadNotificationCount' => $request->user()->unreadNotifications()->count(),
            ],
            'maintenance' => [
                // Assets that can be sent to IT: not disposed and without an open report or repair.
                'assets' => Asset::query()->where('status', '!=', 'disposed')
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
                    ->when($maintenanceStatus, fn (Builder $query, string $status) => $query->filterStatus($status))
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
            'type' => ['nullable', Rule::in(['assigned', 'returned', 'transferred', 'disposed', 'status_changed', 'updated'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $activities = AssetActivity::query()->with(['asset', 'user'])
            ->whereHas('asset')
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->whereHas('asset', fn (Builder $asset) => $asset
                ->whereRaw('LOWER(asset_code) LIKE ?', ['%'.mb_strtolower($term).'%'])
                ->orWhereHas('catalogItem', fn (Builder $item) => $item->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($term).'%']))))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('action_type', $type))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '<=', $date))
            ->latest('occurred_at')->paginate(12)->withQueryString();

        return view('asset-controller.dashboard', [
            'totalAssets' => Asset::query()->count(),
            'availableAssets' => Asset::query()->available()->count(),
            'assignedAssets' => Asset::query()->where('status', 'assigned')->count(),
            'maintenanceAssets' => Asset::query()->where('condition', 'under_maintenance')->count(),
            'damagedAssets' => Asset::query()->where('condition', 'damaged')->count(),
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
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'condition' => ['nullable', Rule::in(self::CONDITIONS)],
            'status' => ['nullable', Rule::in(Asset::DISPLAY_STATUSES)],
        ]);
        $assets = Asset::query()->with(['category', 'location', 'currentEmployee.department', 'assignments.employee.department', 'assignments.location.department', 'assignments.pendingReturnRequest'])
            ->with(['maintenanceRecords' => fn (HasMany $query) => $query->open()])
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $query->where(function (Builder $search) use ($term): void {
                    $like = '%'.mb_strtolower($term).'%';
                    $search->whereRaw('LOWER(asset_code) LIKE ?', [$like])
                        ->orWhereHas('catalogItem', fn (Builder $item) => $item->whereRaw('LOWER(name) LIKE ?', [$like]))
                        ->orWhereRaw('LOWER(serial_number) LIKE ?', [$like])
                        ->orWhereHas('category', fn (Builder $category) => $category->whereRaw('LOWER(name) LIKE ?', [$like]));
                });
            })
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $id) => $query->where('category_id', $id))
            ->when($filters['brand_id'] ?? null, fn (Builder $query, int $id) => $query->whereHas('catalogItem', fn (Builder $item) => $item->where('brand_id', $id)))
            ->when($filters['location_id'] ?? null, fn (Builder $query, int $id) => $query->where('location_id', $id))
            ->when($filters['condition'] ?? null, fn (Builder $query, string $condition) => $query->where('condition', $condition))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->filterStatus($status))
            ->when($filters['department_id'] ?? null, fn (Builder $query, int $id) => $query->forDepartment($id))
            ->orderBy('asset_code')->paginate(15)->withQueryString();

        // Phase 10: purchased items still to register, and how many of each model there are.
        $purchasesToRegister = AssetPurchaseRecord::query()->where('inventory_type', 'asset')->whereHas('purchaseMaster', fn (Builder $query) => $query->where('status', 'submitted'))->with(['category', 'purchaseMaster'])->withCount('registeredAssets')
            ->orderBy('id')->get()->filter(fn (AssetPurchaseRecord $purchase) => $purchase->remainingToRegister() > 0)->values();
        return view('operations.index', [
            'section' => 'assets', 'pageTitle' => 'Asset register', 'assets' => $assets,
            'purchasesToRegister' => $purchasesToRegister,
            'prefillPurchaseId' => $request->integer('purchase') ?: null,
            // For the one-page actions (Phase 10).
            'employees' => $this->activeEmployees($request->user())->get(),
            'technicians' => User::query()->where('is_active', true)
                ->whereHas('role', fn (Builder $query) => $query->where('slug', User::ROLE_IT_TECHNICIAN))->orderBy('name')->get(),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
            'filters' => $filters,
            'nextAssetCode' => $generateAssetCode->next(),
            'nextSerialNumber' => app(GenerateSerialNumber::class)->next(),
        ]);
    }

    public function createAsset(Request $request, GenerateAssetCode $generateAssetCode, GenerateSerialNumber $generateSerialNumber): View
    {
        $this->authorizeAssetRegistry($request->user());

        $purchasesToRegister = AssetPurchaseRecord::query()
            ->where('inventory_type', 'asset')
            ->whereHas('purchaseMaster', fn (Builder $query) => $query->where('status', 'submitted'))
            ->with(['category', 'purchaseMaster'])
            ->withCount('registeredAssets')
            ->orderBy('id')
            ->get()
            ->filter(fn (AssetPurchaseRecord $purchase) => $purchase->remainingToRegister() > 0)
            ->values();

        return view('operations.asset-create', [
            'purchasesToRegister' => $purchasesToRegister,
            'prefillPurchaseId' => $request->integer('purchase') ?: null,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
            'currency' => CompanySetting::query()->value('currency') ?: 'USD',
            'nextAssetCode' => $generateAssetCode->next(),
            'nextSerialNumber' => $generateSerialNumber->next(),
            'role' => $request->user()->role?->slug,
        ]);
    }

    public function stockByModel(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:items,id'],
            'status' => ['nullable', Rule::in(Asset::DISPLAY_STATUSES)],
            'condition' => ['nullable', Rule::in(self::CONDITIONS)],
        ]);
        // Grouped by category + model name. The name is brand + model without repeating the brand
        // ("Dell" + "Dell Inspiron 15" = "Dell Inspiron 15"); assets with neither use their own name.
        $modelLabel = function (Asset $row): string {
            $brand = trim((string) $row->catalog_brand);
            $model = trim((string) $row->catalog_model);

            return match (true) {
                $brand === '' && $model === '' => trim((string) $row->catalog_name),
                $brand !== '' && str_starts_with(mb_strtolower($model), mb_strtolower($brand)) => $model,
                default => trim($brand.' '.$model),
            };
        };
        $stockSummary = Asset::query()->with('category')
            ->join('catalog_items as catalog', 'catalog.id', '=', 'assets.catalog_item_id')
            ->leftJoin('brands as catalog_brand', 'catalog_brand.id', '=', 'catalog.brand_id')
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $id) => $query->where('assets.category_id', $id))
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $like = '%'.mb_strtolower($term).'%';
                $query->where(fn (Builder $match) => $match->whereRaw('LOWER(catalog.name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(catalog_brand.name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(catalog.model) LIKE ?', [$like])
                    ->orWhereHas('category', fn (Builder $item) => $item->whereRaw('LOWER(name) LIKE ?', [$like])));
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->filterStatus($status))
            ->when($filters['condition'] ?? null, fn (Builder $query, string $condition) => $query->where('condition', $condition))
            ->select(['assets.category_id', 'catalog.name as catalog_name', 'catalog_brand.name as catalog_brand', 'catalog.model as catalog_model', 'assets.status', 'assets.condition'])
            ->selectRaw('count(*) as total')
            ->groupBy('assets.category_id', 'catalog.name', 'catalog_brand.name', 'catalog.model', 'assets.status', 'assets.condition')->get()
            ->groupBy(fn (Asset $row) => $row->category_id.'|'.preg_replace('/\s+/', ' ', mb_strtolower($modelLabel($row))))
            ->map(function ($rows) use ($modelLabel) {
                $first = $rows->first();
                $count = fn (string $status) => (int) $rows->where('status', $status)->sum('total');

                return [
                    'category' => $first->category?->name ?? '—',
                    'label' => $modelLabel($first),
                    'brand' => $first->catalog_brand,
                    'model' => $first->catalog_model,
                    'available' => (int) $rows->where('status', 'available')->whereIn('condition', Asset::ASSIGNABLE_CONDITIONS)->sum('total'),
                    'assigned' => $count('assigned'),
                    'damaged' => (int) $rows->where('condition', 'damaged')->sum('total'),
                    'under_maintenance' => (int) $rows->where('condition', 'under_maintenance')->sum('total'),
                    'disposed' => $count('disposed'),
                    'in_use_total' => (int) $rows->where('status', '!=', 'disposed')->sum('total'),
                ];
            })
            ->sortBy(fn (array $row) => mb_strtolower($row['category'].' '.$row['label']))->values();

        $consumableStock = collect();
        if (! filled($filters['status'] ?? null) && ! filled($filters['condition'] ?? null)) {
            $consumableStock = ConsumableItem::query()->with(['masterItem', 'brand'])
                ->when($filters['category_id'] ?? null, fn (Builder $query, int $id) => $query
                    ->where(fn (Builder $match) => $match->where('item_id', $id)->orWhere('category_id', $id)))
                ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                    $like = '%'.mb_strtolower($term).'%';
                    $query->where(fn (Builder $match) => $match->whereRaw('LOWER(consumable_items.name) LIKE ?', [$like])
                        ->orWhereHas('masterItem', fn (Builder $item) => $item->whereRaw('LOWER(name) LIKE ?', [$like]))
                        ->orWhereHas('brand', fn (Builder $brand) => $brand->whereRaw('LOWER(name) LIKE ?', [$like])));
                })
                ->orderBy('name')->get();
        }

        return view('operations.stock-by-model', [
            'stockSummary' => $stockSummary,
            'consumableStock' => $consumableStock,
            'filters' => $filters,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function categories(): View
    {
        return view('operations.index', [
            'section' => 'categories', 'pageTitle' => 'Items',
            'categories' => Category::query()->withCount('assets')
                ->withSum('consumableItems as consumable_stock', 'current_stock')
                ->orderBy('name')->paginate(20),
        ]);
    }

    public function storeAsset(Request $request, RegisterAsset $registerAsset): RedirectResponse
    {
        $this->authorizeAssetRegistry($request->user());
        $validated = $request->validate([
            'asset_code' => ['nullable', 'string', 'max:255', 'unique:assets,asset_code'],
            'name' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'brand_id' => ['nullable', Rule::exists('brands', 'id')->where('is_active', true)],
            'model' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', Rule::exists('items', 'id')->where('is_active', true)],
            'location_id' => ['nullable', Rule::exists('locations', 'id')->where('is_active', true)],
            'serial_number' => ['nullable', 'string', 'max:255', 'unique:assets,serial_number'],
            'registration_quantity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'registration_serial_numbers' => ['nullable', 'string', 'max:256000'],
            'unit_details' => ['nullable', 'array'],
            'unit_details.*.serial_number' => ['nullable', 'string', 'max:255'],
            'unit_details.*.location_id' => ['nullable', Rule::exists('locations', 'id')->where('is_active', true)],
            'unit_details.*.condition' => ['nullable', Rule::in(self::CONDITIONS)],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'condition' => ['required', Rule::in(self::CONDITIONS)],
            // New assets start Available; maintenance is represented by their condition. Repairs and disposal have their own steps.
            'status' => ['required', Rule::in(['available'])],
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
                    'registration_serial_numbers' => 'Use the per-unit serial number fields when registering multiple items.',
                ]);
            }
            $serialText = trim((string) ($validated['registration_serial_numbers'] ?? ''));
            $unitDetailsInput = $validated['unit_details'] ?? [];
            $hasUnitSerials = collect($unitDetailsInput)->contains(fn ($unit) => filled($unit['serial_number'] ?? null));

            if ($serialText !== '') {
                $serialNumbers = array_map('trim', preg_split('/\R/', $serialText) ?: []);
                if (count($serialNumbers) !== $registrationQuantity || in_array('', $serialNumbers, true)) {
                    throw ValidationException::withMessages([
                        'registration_serial_numbers' => "Enter exactly {$registrationQuantity} non-empty serial numbers, one per line, or leave the field empty to generate unique serial numbers automatically.",
                    ]);
                }
            } elseif ($hasUnitSerials) {
                $serialNumbers = [];
                for ($index = 0; $index < $registrationQuantity; $index++) {
                    $raw = trim((string) ($unitDetailsInput[$index]['serial_number'] ?? ''));
                    $serialNumbers[] = $raw === '' ? null : $raw;
                }
            } else {
                $serialNumbers = array_fill(0, $registrationQuantity, null);
            }

            $providedSerials = array_values(array_filter($serialNumbers, fn ($serial) => $serial !== null && $serial !== ''));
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
                abort_unless($purchase->purchaseMaster?->status === 'submitted', 422, 'Submit the purchase draft before registering assets.');
                abort_unless($purchase->inventory_type === 'asset', 422, 'Receive consumable purchases through Consumable inventory.');
                $registered = Asset::query()->where('purchase_record_id', $purchase->id)->count() + $purchase->receivedConsumableQuantity();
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
                $validated['brand_id'] = $purchase->brand_id;
                $validated['model'] = $purchase->model;
                $validated['purchase_date'] = $purchase->purchaseMaster->received_at?->toDateString();
                $validated['purchase_cost'] = $purchase->purchase_cost;
            }
            $unitDetails = $validated['unit_details'] ?? [];
            unset($validated['registration_quantity'], $validated['registration_serial_numbers'], $validated['unit_details']);
            if (! $purchase) $validated = $this->resolveBrandSelection($validated);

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
            if ($request->input('_from_page') === 'asset-create') {
                return to_route('operations.assets.create', ['purchase' => $purchase->id])
                    ->with('status', "Registered {$purchase->registered_assets_count} of {$purchase->quantity} × {$purchase->itemLabel()}. Continue registering the remaining units.");
            }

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
            'status' => ['sometimes', Rule::in([$asset->status])],
            'asset_code' => ['required', 'string', 'max:255', Rule::unique('assets', 'asset_code')->ignore($asset->id)],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'brand_id' => [
                'nullable',
                Rule::exists('brands', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->orWhere('id', $asset->brand_id ?? 0)),
            ],
            'model' => ['nullable', 'string', 'max:255'],
            'category_id' => [
                'required',
                Rule::exists('items', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->orWhere('id', $asset->category_id)),
            ],
            'location_id' => [
                'nullable',
                Rule::exists('locations', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->orWhere('id', $asset->location_id ?? 0)),
            ],
            'serial_number' => ['nullable', 'string', 'max:255', Rule::unique('assets', 'serial_number')->ignore($asset->id)],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'condition' => ['required', Rule::in(self::CONDITIONS)],
            'description' => ['nullable', 'string', 'max:10000'],
            'remarks' => [Rule::requiredIf($request->input('condition') !== $asset->condition), 'nullable', 'string', 'min:3', 'max:5000'],
        ]);

        $validated = $this->resolveBrandSelection($validated);
        DB::transaction(function () use ($asset, $validated, $request): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            $remarks = $validated['remarks'] ?? null;
            unset($validated['remarks']);
            $oldStatus = $asset->status;
            $oldCondition = $asset->condition;
            if (array_key_exists('location_id', $validated) && (int) $validated['location_id'] !== (int) $asset->location_id) {
                throw ValidationException::withMessages(['location_id' => 'Use the assignment and return processes to change the asset location.']);
            }
            unset($validated['location_id'], $validated['status']);
            if ($asset->status === 'disposed') {
                foreach (['condition', 'location_id'] as $field) {
                    if (array_key_exists($field, $validated) && (string) ($validated[$field] ?? '') !== (string) ($asset->{$field} ?? '')) {
                        throw ValidationException::withMessages([
                            $field => 'A disposed asset is final; correct its disposal transaction instead of changing its current state.',
                        ]);
                    }
                }
            }
            $purchase = $asset->purchaseRecord;
            if ($purchase) {
                $purchaseFields = [
                    'name' => $purchase->itemLabel(),
                    'category_id' => $purchase->category_id,
                    'brand' => $purchase->brand,
                    'brand_id' => $purchase->brand_id,
                    'model' => $purchase->model,
                    'purchase_date' => $purchase->purchaseMaster?->received_at?->toDateString(),
                    'purchase_cost' => $purchase->purchase_cost,
                ];
                foreach ($purchaseFields as $field => $sourceValue) {
                    if (! array_key_exists($field, $validated)) {
                        continue;
                    }
                    $currentValue = $asset->{$field};
                    $requestedValue = $validated[$field] ?? null;
                    $sameValue = match ($field) {
                        'category_id', 'brand_id' => (int) ($requestedValue ?? 0) === (int) ($sourceValue ?? 0),
                        'purchase_cost' => round((float) $requestedValue, 2) === round((float) $sourceValue, 2),
                        'purchase_date' => (string) ($requestedValue ?? '') === (string) ($sourceValue ?? ''),
                        default => (string) ($requestedValue ?? '') === (string) ($sourceValue ?? ''),
                    };
                    if (! $sameValue) {
                        throw ValidationException::withMessages([
                            $field => 'This value is controlled by the linked purchase record and must be retained to preserve the registration reference.',
                        ]);
                    }
                }
            }
            abort_if(\App\Models\MaintenanceRecord::query()->where('asset_id', $asset->id)->whereIn('status', \App\Models\MaintenanceRecord::AT_IT)->exists()
                && $validated['condition'] !== 'under_maintenance', 422, 'Record the final condition through maintenance receipt confirmation.');
            $descriptionChanges = array_keys(array_filter([
                'name' => (string) ($validated['name'] ?? '') !== (string) $asset->name,
                'brand_id' => (int) ($validated['brand_id'] ?? 0) !== (int) ($asset->brand_id ?? 0),
                'model' => (string) ($validated['model'] ?? '') !== (string) ($asset->model ?? ''),
            ]));
            $asset->fill([...$validated, 'updated_by' => $request->user()->id]);
            $changed = array_values(array_unique([...array_diff(array_keys($asset->getDirty()), ['updated_by']), ...$descriptionChanges]));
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

        return $this->redirectAfterAssetEdit($request, $asset, 'operations.assets', 'Asset details updated.');
    }

    private function redirectAfterAssetEdit(Request $request, Asset $asset, string $route, string $message): RedirectResponse
    {
        $list = $request->query('list');
        if (! is_array($list) || ! isset($list['page'])) {
            return to_route($route)->with('status', $message);
        }

        $filters = array_intersect_key($list, array_flip([
            'q', 'category_id', 'brand_id', 'department_id', 'location_id', 'condition', 'status', 'page',
        ]));

        return to_route($route, array_filter($filters, 'is_scalar'))
            ->with('status', $message)
            ->with('edited_asset_id', $asset->id)
            ->withFragment('asset-row-'.$asset->id);
    }

    private function authorizeAssetRegistry(User $user): void
    {
        abort_unless(in_array($user->role?->slug, [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER], true), 403);
    }

    private function resolveBrandSelection(array $attributes): array
    {
        $brand = filled($attributes['brand_id'] ?? null)
            ? Brand::query()->find($attributes['brand_id'])
            : (filled($attributes['brand'] ?? null)
                ? Brand::query()->where('normalized_name', Brand::normalize($attributes['brand']))->first()
                : null);
        if (filled($attributes['brand_id'] ?? $attributes['brand'] ?? null) && ! $brand) {
            throw ValidationException::withMessages(['brand_id' => 'Select an existing brand from the brand list.']);
        }
        $attributes['brand_id'] = $brand?->id;
        $attributes['brand'] = $brand?->name;
        return $attributes;
    }

    public function employeeDashboard(Request $request): View
    {
        $employeeId = Employee::createForUser($request->user())->id;
        $consumableByItem = ConsumableTransaction::query()
            ->with('item.masterItem')
            ->select('consumable_item_id')
            ->selectRaw('COUNT(*) as handout_count, SUM(-quantity_change) as received_quantity')
            ->where('type', 'out')->where('recipient_employee_id', $employeeId)
            ->groupBy('consumable_item_id')->get()
            ->sortBy(fn (ConsumableTransaction $row) => mb_strtolower($row->item?->name ?? ''))
            ->values();
        $receivedConsumables = ConsumableTransaction::query()->with(['item', 'recordedBy'])
            ->where('type', 'out')->where('recipient_employee_id', $employeeId)
            ->latest('occurred_at')->latest('id')->limit(5)->get();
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
            'transferEmployees' => Employee::query()->with('user')->where('employment_status', 'active')
                ->where('id', '!=', $employeeId)
                ->where(fn (Builder $query) => $query->whereDoesntHave('user')->orWhereHas('user', fn (Builder $user) => $user->where('is_active', true)))
                ->orderBy('first_name')->get(),
            'transferLocations' => Location::query()->where('is_active', true)->orderBy('name')->get(),
            'transferHistory' => AssetAssignment::query()->where('source_action', 'TRANSFER')
                ->where(fn (Builder $query) => $query->where('employee_id', $employeeId)
                    ->orWhereHas('previousAssignment', fn (Builder $previous) => $previous->where('employee_id', $employeeId)))
                ->with(['asset', 'employee', 'location', 'previousAssignment.employee', 'previousAssignment.location', 'assignedBy'])
                ->latest('assigned_at')->paginate(10, ['*'], 'transfers_page'),
            'consumableByItem' => $consumableByItem,
            'consumableHandoutCount' => $consumableByItem->sum('handout_count'),
            'receivedConsumables' => $receivedConsumables,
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

    public function employeeAssets(Request $request): View
    {
        $employeeId = Employee::createForUser($request->user())->id;
        $assets = Asset::query()
            ->with(['category', 'location'])
            ->with(['maintenanceRecords' => fn (HasMany $query) => $query->open()->latest('reported_at')])
            ->with(['assignments' => fn (HasMany $query) => $query
                ->where('employee_id', $employeeId ?? 0)
                ->whereNull('closed_at')
                ->latest('assigned_at')])
            ->where('current_employee_id', $employeeId ?? 0)
            ->orderBy('asset_code')
            ->get();

        return view('employee.assets', [
            'assignedAssets' => $assets,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeEmployeeReturn(Request $request): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'returns');
        $validated = $request->validate(['assignment_id' => ['required', 'integer', 'exists:asset_assignments,id']]);
        $assignment = AssetAssignment::query()->findOrFail($validated['assignment_id']);

        return $this->storeReturn($request, $assignment);
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'assignments');
        $request->merge(['assignment_type' => strtolower((string) $request->input('assignment_type', 'employee'))]);
        $validated = $request->validate([
            'asset_id' => ['required_without:asset_ids', 'prohibits:asset_ids', 'exists:assets,id'],
            'asset_ids' => ['required_without:asset_id', 'array', 'min:1', 'max:100'],
            'asset_ids.*' => ['required', 'integer', 'distinct', 'exists:assets,id'],
            'assignment_type' => ['required', Rule::in(['employee', 'location'])],
            'employee_id' => ['required_if:assignment_type,employee', 'prohibited_unless:assignment_type,employee', 'nullable', Rule::exists('employees', 'id')->where('employment_status', 'active')],
            'location_id' => ['required_if:assignment_type,location', 'prohibited_unless:assignment_type,location', 'nullable', Rule::exists('locations', 'id')->where('is_active', true)],
            'assigned_at' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);

        $assetIds = $validated['asset_ids'] ?? [$validated['asset_id']];
        DB::transaction(function () use ($validated, $assetIds, $request): void {
            $employee = ($validated['assignment_type'] === 'employee')
                ? Employee::query()->with('user')->lockForUpdate()->findOrFail($validated['employee_id']) : null;
            $location = $validated['assignment_type'] === 'location'
                ? Location::query()->lockForUpdate()->findOrFail($validated['location_id']) : null;
            if ($this->isDepartmentManager($request->user())) {
                abort_unless(($employee?->department_id ?? $location?->department_id) === $this->departmentId($request->user()), 403);
            }
            abort_if($employee && ($employee->employment_status !== 'active' || ($employee->user && ! $employee->user->is_active)), 422,
                'Only active employees can receive assets.');
            abort_if($location && ! $location->is_active, 422, 'Only active locations can receive assets.');
            foreach ($assetIds as $assetId) {
                $asset = Asset::query()->lockForUpdate()->findOrFail($assetId);
                if ($this->isDepartmentManager($request->user())) {
                    abort_unless($this->departmentCanUseAsset($request->user(), $asset), 403);
                }
                abort_unless($asset->status === 'available' && $asset->current_employee_id === null, 422,
                    'Only available assets can be assigned.');
                abort_if(AssetAssignment::query()->where('asset_id', $asset->id)->whereNull('closed_at')->exists(), 422,
                    'This asset already has an open assignment record.');

                abort_unless($asset->canReceiveAssignment(), 422, 'Only Good or Fair assets without an active maintenance request can be assigned.');
                $oldStatus = $asset->status;
                $assignment = AssetAssignment::query()->create([
                    'asset_id' => $asset->id,
                    'assignment_type' => $validated['assignment_type'],
                    'assigned_at' => $validated['assigned_at'],
                    'remarks' => $validated['remarks'] ?? null,
                    'employee_id' => $employee?->id,
                    'location_id' => $location?->id,
                    'assigned_by_user_id' => $request->user()->id,
                ]);
                $asset->update([
                    'status' => 'assigned',
                    'current_employee_id' => $employee?->id,
                    'location_id' => $location?->id,
                    'updated_by' => $request->user()->id,
                ]);
                $this->recordStatusChange($asset, $request, $oldStatus, 'assigned', $asset->condition, $asset->condition, $validated['remarks'] ?? null);
                $target = $employee ? trim("{$employee->first_name} {$employee->last_name}") : $location->name;
                $this->recordActivity($asset, $request, 'assigned', "Assigned {$asset->asset_code} to {$target}.", [
                    'assignment_id' => $assignment->id,
                    'previous_condition' => $asset->condition,
                    'condition' => $asset->condition,
                    'assignment_type' => $validated['assignment_type'],
                    'employee_id' => $employee?->id,
                    'location_id' => $location?->id,
                    'previous_status' => $oldStatus,
                    'status' => $asset->status,
                ], $assignment->assigned_at);
                $employee?->user?->notify(new AssetOperationNotification(
                    kind: 'asset_assignment',
                    title: 'Asset assigned to you',
                    message: "{$asset->asset_code} — {$asset->name} has been assigned to you.",
                    url: route('employee.dashboard'),
                    details: ['asset_id' => $asset->id],
                ));
            }
        });

        return $this->redirectAfter($request, 'operations.assignments', count($assetIds) === 1 ? 'Asset assigned successfully.' : count($assetIds).' assets assigned successfully.');
    }

    public function storeReturn(Request $request, AssetAssignment $assignment): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'returns');
        $validated = $request->validate([
            'returned_at' => ['required', 'date'],
            'returned_condition' => ['required', Rule::in(['good', 'fair', 'damaged'])],
            'return_location_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            // send_to_it = Under maintenance + a repair request for IT (Phase 10: the asset shows Under maintenance while IT has it).
            'next_status' => ['required', Rule::in(['available', 'send_to_it'])],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);

        $result = DB::transaction(function () use ($validated, $request, $assignment): array {
            $asset = Asset::query()->lockForUpdate()->findOrFail($assignment->asset_id);
            $lockedAssignment = AssetAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
            if ($request->user()->role?->slug === User::ROLE_EMPLOYEE) {
                abort_unless((int) $lockedAssignment->employee_id === (int) Employee::query()->where('user_id', $request->user()->id)->value('id'), 403);
            }
            abort_if($lockedAssignment->closed_at !== null || AssetReturn::query()->where('asset_assignment_id', $lockedAssignment->id)->exists(), 422, 'This assignment has already been returned.');
            $returnLocation = Location::query()->lockForUpdate()->findOrFail($validated['return_location_id']);
            abort_unless($returnLocation->is_active, 422, 'Select an active return location.');
            abort_unless($lockedAssignment->assignment_type === 'location'
                ? $asset->location_id === $lockedAssignment->location_id
                : $asset->current_employee_id === $lockedAssignment->employee_id, 422,
                'The asset holder no longer matches this assignment.');
            abort_if($lockedAssignment->assigned_at && Carbon::parse($validated['returned_at'])->lt($lockedAssignment->assigned_at), 422,
                'The return date cannot be earlier than the assignment date.');
            $atIt = MaintenanceRecord::query()->where('asset_id', $asset->id)
                ->whereIn('status', MaintenanceRecord::AT_IT)->exists();
            $sendForRepair = ! $atIt && $validated['next_status'] === 'send_to_it';
            $validated['next_status'] = 'available';
            if ($atIt) $validated['returned_condition'] = 'under_maintenance';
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
                'location_id' => $returnLocation->id,
                'status' => $validated['next_status'],
                'condition' => $validated['returned_condition'],
                'updated_by' => $request->user()->id,
            ]);
            $this->recordStatusChange($asset, $request, $oldStatus, $asset->status, $oldCondition, $asset->condition, $validated['remarks'] ?? null, $validated['returned_at']);
            $this->recordActivity($asset, $request, 'returned', "{$asset->asset_code} was returned to {$returnLocation->name}.", [
                'return_id' => $return->id,
                'assignment_id' => $lockedAssignment->id,
                'return_location_id' => $returnLocation->id,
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

            return ['sent_for_repair' => $sendForRepair, 'return_id' => $return->id, 'asset_code' => $asset->asset_code];
        });

        if ($request->user()->role?->slug === User::ROLE_EMPLOYEE) {
            $this->notifyRoleUsers(
                'asset_return',
                'Asset returned',
                "{$request->user()->name} returned {$result['asset_code']}.",
                route('operations.assignments').'#return-history',
                ['asset_id' => $assignment->asset_id, 'assignment_id' => $assignment->id, 'return_id' => $result['return_id']],
                [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER],
            );
        }

        return $this->redirectAfter($request, $request->user()->role?->slug === User::ROLE_EMPLOYEE ? 'employee.dashboard' : 'operations.returns', $result['sent_for_repair']
            ? 'Asset return recorded and a maintenance request was sent for review. The asset shows Damaged.'
            : 'Asset return recorded.');
    }

    /**
     * Record a return from the asset register: the form sends the asset, not the assignment.
     */
    public function storeReturnForAsset(Request $request): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'returns');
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
        $employeeTransfer = $request->routeIs('employee.transfers.store');
        $this->authorizeMutation($request->user(), 'transfers');
        $validated = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'to_employee_id' => ['prohibits:to_location_id', 'nullable', Rule::exists('employees', 'id')->where('employment_status', 'active')],
            'to_location_id' => ['nullable', Rule::exists('locations', 'id')->where('is_active', true)],
            'transferred_at' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:5000'],
        ]);
        if (empty($validated['to_employee_id']) && empty($validated['to_location_id'])) {
            return back()->withErrors(['to_employee_id' => 'Select a new holder or a new location.'])->withInput();
        }

        DB::transaction(function () use ($validated, $request, $employeeTransfer): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($validated['asset_id']);
            if ($employeeTransfer) {
                $employeeId = $request->user()->employee()->value('id');
                abort_unless($employeeId && $asset->current_employee_id === $employeeId, 403,
                    'You can only transfer assets currently assigned to you.');
            }
            abort_if($asset->status === 'disposed'
                || MaintenanceRecord::query()->where('asset_id', $asset->id)->open()->exists(), 422,
                'Disposed assets and assets that are with IT cannot be transferred.');
            $newEmployeeId = filled($validated['to_employee_id'] ?? null) ? (int) $validated['to_employee_id'] : null;
            abort_unless($asset->canReceiveAssignment(), 422, 'Damaged assets and assets Under maintenance cannot receive a new assignment or transfer.');
            $newLocationId = $newEmployeeId ? null : (filled($validated['to_location_id'] ?? null) ? (int) $validated['to_location_id'] : null);
            abort_if(
                $asset->current_employee_id === $newEmployeeId && $asset->location_id === $newLocationId,
                422,
                'Choose a destination different from the current holder and location.',
            );

            if ($newLocationId) {
                $destination = Location::query()->lockForUpdate()->findOrFail($newLocationId);
                abort_unless($destination->is_active, 422, 'Only active locations can receive assets.');
            }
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
            abort_if($employeeTransfer && $openAssignments->isEmpty(), 422,
                'This asset needs an open assignment before you can transfer it.');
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
            $asset->update([
                'current_employee_id' => $newEmployeeId,
                'location_id' => $newLocationId,
                'status' => 'assigned',
                'updated_by' => $request->user()->id,
            ]);
            $newAssignment = AssetAssignment::query()->create([
                'asset_id' => $asset->id,
                'previous_assignment_id' => $openAssignments->first()?->id,
                'source_action' => 'TRANSFER',
                'transfer_reason' => $validated['reason'],
                'assignment_type' => $newEmployeeId ? 'employee' : 'location',
                'employee_id' => $newEmployeeId,
                'location_id' => $newLocationId,
                'assigned_by_user_id' => $request->user()->id,
                'assigned_at' => $validated['transferred_at'],
                'remarks' => $validated['reason'],
            ]);
            $this->recordStatusChange($asset, $request, $oldStatus, $asset->status, $oldCondition, $asset->condition, $validated['reason'], $validated['transferred_at']);
            $this->recordActivity($asset, $request, 'transferred', $newAssignment->historyDescription(), [
                'assignment_id' => $newAssignment->id,
                'previous_assignment_id' => $newAssignment->previous_assignment_id,
                'from_holder' => $newAssignment->previousAssignment?->holderLabel() ?? 'Unassigned',
                'to_holder' => $newAssignment->holderLabel(),
                'from_employee_id' => $fromEmployeeId,
                'to_employee_id' => $newEmployeeId,
                'from_location_id' => $fromLocationId,
                'to_location_id' => $newLocationId,
                'previous_condition' => $oldCondition,
                'condition' => $asset->condition,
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

        return $this->redirectAfter($request, $employeeTransfer ? 'employee.dashboard' : 'operations.transfers', 'Asset transfer recorded.');
    }

    public function updateStatus(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'status');
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'condition' => ['required', Rule::in(self::CONDITIONS)],
            'remarks' => [$request->user()->role?->slug === User::ROLE_ASSET_CONTROLLER ? 'required' : 'nullable', 'string', 'min:3', 'max:5000'],
        ]);

        DB::transaction(function () use ($validated, $request, $asset): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            if (isset($validated['status']) && $validated['status'] !== $asset->status) {
                throw ValidationException::withMessages(['status' => 'Asset status changes only through assignment, return, transfer, or disposal transactions.']);
            }
            abort_if($asset->status === 'disposed', 422, 'A disposed asset cannot have its condition changed.');

            abort_if(MaintenanceRecord::query()->where('asset_id', $asset->id)->whereIn('status', MaintenanceRecord::AT_IT)->exists()
                && $validated['condition'] !== 'under_maintenance', 422, 'Confirm maintenance receipt before changing the maintenance condition.');
            $oldStatus = $asset->status;
            $openAssignment = AssetAssignment::query()->where('asset_id', $asset->id)
                ->whereNull('closed_at')->lockForUpdate()->first();
            abort_if($asset->current_employee_id === null && $openAssignment && $openAssignment->assignment_type !== 'location', 422,
                'Resolve the open assignment record before changing this asset.');
            abort_if($openAssignment && ($openAssignment->assignment_type === 'location'
                ? $openAssignment->location_id !== $asset->location_id
                : $openAssignment->employee_id !== $asset->current_employee_id), 422,
                'The open assignment does not match the current asset holder.');
            $oldCondition = $asset->condition;
            $asset->update([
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

        return $this->redirectAfterAssetEdit($request, $asset, 'operations.status', 'Asset condition updated.');
    }

    public function storePurchase(Request $request): RedirectResponse
    {
        $this->authorizeMutation($request->user(), 'purchases');
        if ($request->input('save_action') === 'draft') {
            $draftInput = $request->validate([
                'draft_id' => ['nullable', 'integer', 'exists:purchase_masters,id'],
                'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')->where('is_active', true)],
                'received_at' => ['nullable', 'date', 'before_or_equal:today'],
                'purchase_order_reference' => ['nullable', 'string', 'max:255'],
                'payment_method' => ['nullable', Rule::in(['cash', 'bank_transfer', 'card', 'cheque', 'other'])],
                'discount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
                'notes' => ['nullable', 'string', 'max:5000'],
                'items' => ['nullable', 'array', 'max:100'],
                'invoice' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            ]);
            $draft = DB::transaction(function () use ($request, $draftInput): PurchaseMaster {
                $master = isset($draftInput['draft_id'])
                    ? PurchaseMaster::query()->lockForUpdate()->findOrFail($draftInput['draft_id'])
                    : new PurchaseMaster;
                if ($master->exists && ($master->status !== 'draft' || $master->recorded_by_user_id !== $request->user()->id)) {
                    abort(403);
                }
                $supplier = isset($draftInput['supplier_id']) ? Supplier::query()->findOrFail($draftInput['supplier_id']) : null;
                $master->fill([
                    'recorded_by_user_id' => $request->user()->id,
                    'supplier_id' => $supplier?->id,
                    'supplier' => $supplier?->name,
                    'received_at' => $draftInput['received_at'] ?? null,
                    'purchase_order_reference' => $draftInput['purchase_order_reference'] ?? null,
                    'payment_method' => $draftInput['payment_method'] ?? null,
                    'discount' => $draftInput['discount'] ?? 0,
                    'notes' => $draftInput['notes'] ?? null,
                    'status' => 'draft',
                    'draft_payload' => ['items' => $request->input('items', [])],
                    'invoice_path' => $request->file('invoice')?->store('asset-invoices', 'local') ?? $master->invoice_path,
                ]);
                $master->save();

                return $master;
            });

            return to_route('operations.purchases')->with('status', 'Purchase draft saved. You can continue it from the purchases page.');
        }
        if (! $request->has('items') && $request->filled('item_name')) {
            $request->merge(['items' => [[
                'item_name' => $request->input('item_name'),
                'inventory_type' => $request->input('inventory_type', 'asset'),
                'category_id' => $request->input('category_id'),
                'brand' => $request->input('brand'),
                'brand_id' => $request->input('brand_id'),
                'model' => $request->input('model'),
                'quantity' => $request->input('quantity'),
                'purchase_cost' => $request->input('purchase_cost'),
                'description' => $request->input('description'),
            ]]]);
        }
        $validated = $request->validate([
            'draft_id' => ['nullable', 'integer', 'exists:purchase_masters,id'],
            'save_action' => ['nullable', Rule::in(['draft', 'submit'])],
            'supplier_id' => [$request->boolean('master_only') ? 'required' : 'nullable', 'integer', Rule::exists('suppliers', 'id')->where('is_active', true)],
            'supplier' => [$request->boolean('master_only') ? 'prohibited' : 'nullable', 'required_without:supplier_id', 'string', 'max:255'],
            'purchase_order_reference' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['nullable', Rule::in(['cash', 'bank_transfer', 'card', 'cheque', 'other'])],
            'discount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.category_id' => ['required', Rule::exists('items', 'id')->where('is_active', true)],
            'items.*.inventory_type' => ['sometimes', Rule::in(['asset', 'consumable'])],
            'items.*.item_name' => [$request->boolean('master_only') ? 'prohibited' : 'required_unless:items.*.inventory_type,consumable', 'nullable', 'string', 'max:255'],
            'items.*.brand' => ['nullable', 'string', 'max:255'],
            'items.*.brand_id' => ['nullable', Rule::exists('brands', 'id')->where('is_active', true)],
            'items.*.model' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.purchase_cost' => ['required', 'numeric', 'decimal:0,2', $request->boolean('master_only') ? 'gt:0' : 'min:0', 'max:9999999999.99'],
            'items.*.description' => ['nullable', 'string', 'max:5000'],
            'invoice' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $subtotalCents = collect($validated['items'])->sum(fn (array $item): int =>
            (int) round((float) $item['purchase_cost'] * 100) * (int) $item['quantity']);
        if ((int) round((float) ($validated['discount'] ?? 0) * 100) > $subtotalCents) {
            throw ValidationException::withMessages(['discount' => 'Discount cannot exceed the subtotal.']);
        }

        $purchase = DB::transaction(function () use ($validated, $request): PurchaseMaster {
            $supplier = isset($validated['supplier_id'])
                ? Supplier::query()->findOrFail($validated['supplier_id'])
                : Supplier::resolveOrCreate($validated['supplier']);
            if (! $supplier->is_active) {
                throw ValidationException::withMessages(['supplier_id' => 'Select an active supplier.']);
            }
            $draft = isset($validated['draft_id']) ? PurchaseMaster::query()->lockForUpdate()->findOrFail($validated['draft_id']) : null;
            if ($draft && ($draft->status !== 'draft' || $draft->recorded_by_user_id !== $request->user()->id)) {
                abort(403);
            }
            $master = $draft ?? new PurchaseMaster;
            $master->fill([
                'supplier_id' => $supplier->id,
                'supplier' => $supplier->name,
                'purchase_order_reference' => $validated['purchase_order_reference'] ?? null,
                'payment_method' => $validated['payment_method'] ?? null,
                'discount' => $validated['discount'] ?? 0,
                'notes' => $validated['notes'] ?? null,
                'status' => 'submitted',
                'draft_payload' => null,
                'received_at' => $validated['received_at'],
                'recorded_by_user_id' => $request->user()->id,
                'invoice_path' => $request->file('invoice')?->store('asset-invoices', 'local') ?? $draft?->invoice_path,
            ]);
            $master->save();
            if ($draft) {
                $master->items()->delete();
            }
            foreach ($validated['items'] as $item) {
                if ($request->boolean('master_only') || ($item['inventory_type'] ?? 'asset') === 'consumable') {
                    $item['item_name'] = Category::query()->findOrFail($item['category_id'])->name;
                }
                $master->items()->create($this->resolveBrandSelection($item));
            }

            return $master->load('items');
        });
        if ($purchase->status === 'submitted') {
            $this->notifyRoleUsers(
                'purchase_recorded',
                'Purchased items ready for inventory',
                count($purchase->items).' purchase items from '.$purchase->supplier.' are ready for asset registration or stock receipt.',
                route('operations.purchases'),
                ['purchase_master_id' => $purchase->id, 'item_count' => $purchase->items->count()],
                [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER],
            );
        }

        return to_route('operations.purchases')->with('status', $purchase->status === 'draft'
            ? 'Purchase saved as draft. Open it from the purchases list to finish it.'
            : 'Purchase submitted. Register asset units or receive consumable stock from each item line.');
    }

    public function createPurchase(Request $request): View
    {
        $this->authorizeSection($request->user(), 'purchases');

        $draft = $request->integer('draft') ? PurchaseMaster::query()->with('items')->findOrFail($request->integer('draft')) : null;
        if ($draft && ($draft->status !== 'draft' || $draft->recorded_by_user_id !== $request->user()->id)) {
            abort(403);
        }

        return view('operations.purchase-create', [
            'draft' => $draft,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
            'currency' => CompanySetting::query()->value('currency') ?: 'USD',
            'recordedBy' => $request->user(),
            'role' => $request->user()->role?->slug,
        ]);
    }

    public function showPurchase(Request $request, PurchaseMaster $purchaseMaster): View
    {
        $this->authorizeSection($request->user(), 'purchases');
        abort_unless($purchaseMaster->status === 'submitted', 404);

        $purchaseMaster->load([
            'recordedBy',
            'items' => fn (HasMany $query) => $query
                ->with(['category'])
                ->withCount('registeredAssets')
                ->orderBy('id'),
        ]);

        return view('operations.purchase-show', [
            'master' => $purchaseMaster,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'currency' => CompanySetting::query()->value('currency') ?: 'USD',
            'role' => $request->user()->role?->slug,
        ]);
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
        abort_unless(in_array($request->user()->role?->slug, [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER], true), 403);
        $validated = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'reason' => ['required', 'string', 'max:5000'],
            'method' => ['required', 'string', Rule::in(['sale', 'donation', 'recycling', 'destruction', 'other'])],
            'disposed_at' => ['required', 'date', 'before_or_equal:today'],
            'confirm' => ['accepted'],
        ]);
        DB::transaction(function () use ($validated, $request): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($validated['asset_id']);
            abort_unless($asset->status === 'available' && $asset->condition !== 'under_maintenance', 422,
                'Only available assets can be disposed of.');
            abort_if($asset->current_employee_id !== null || AssetAssignment::query()->where('asset_id', $asset->id)
                ->whereNull('closed_at')->exists(), 422, 'Return the asset and close its active assignment before disposal.');
            abort_if(MaintenanceRecord::query()->where('asset_id', $asset->id)->open()->exists(), 422,
                'Complete maintenance and confirm receipt before disposal.');
            $disposal = AssetDisposal::query()->where('asset_id', $asset->id)->where('status', 'pending')
                ->lockForUpdate()->first();
            $details = [
                'asset_id' => $asset->id,
                'requested_by_user_id' => $request->user()->id,
                'performed_by_user_id' => $request->user()->id,
                'reason' => $validated['reason'],
                'method' => $validated['method'],
                'status' => 'completed',
                'disposed_at' => $validated['disposed_at'],
            ];
            if ($disposal) {
                unset($details['requested_by_user_id']);
                $disposal->update($details);
            } else {
                $disposal = AssetDisposal::query()->create($details);
            }
            $asset->update(['status' => 'disposed', 'location_id' => null, 'updated_by' => $request->user()->id]);
            $this->recordStatusChange($asset, $request, 'available', 'disposed', $asset->condition, $asset->condition,
                $validated['reason'], $validated['disposed_at']);
            $this->recordActivity($asset, $request, 'disposed', "{$asset->asset_code} was disposed of.", [
                'disposal_id' => $disposal->id,
                'previous_status' => 'available',
                'status' => 'disposed',
                'previous_condition' => $asset->condition,
                'condition' => $asset->condition,
                'reason' => $validated['reason'],
                'method' => $validated['method'],
            ], $validated['disposed_at']);
        });

        return to_route('operations.disposals')->with('status', 'Asset disposal recorded.');
    }

    public function updateRecord(Request $request, string $type, int $record): RedirectResponse
    {
        $section = match ($type) {
            'assignment' => 'assignments',
            'return' => 'returns',
            'transfer' => 'transfers',
            'purchase' => 'purchases',
            'verification' => 'verification',
            'disposal' => 'disposals',
            default => abort(404),
        };
        if ($type === 'disposal') {
            abort_unless(in_array($request->user()->role?->slug, [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER], true), 403);
        } else {
            $this->authorizeMutation($request->user(), $section);
        }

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
            case 'verification':
                $this->updateVerificationRecord($request, $record);
                break;
            case 'disposal':
                $this->updateDisposalRecord($request, $record);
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
            'verification' => 'verification',
            'disposal' => 'disposals',
            'maintenance' => 'maintenance',
            'notification' => 'notifications',
            default => abort(404),
        };
        if ($type === 'disposal') {
            $role = $request->user()->role?->slug;
            $disposal = AssetDisposal::query()->findOrFail($record);
            abort_unless(in_array($role, [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER], true)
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
                $this->deleteTransferRecord($request, (int) $record);
                break;
            case 'purchase':
                abort_if($request->user()->role?->slug === User::ROLE_FINANCE_OFFICER, 403,
                    'Purchase records are kept for financial reporting. Ask an administrator to delete one.');
                $this->deletePurchaseRecord($record);
                break;
            case 'verification':
                $this->deleteVerificationRecord($record);
                break;
            case 'disposal':
                $this->deleteDisposalRecord($request, (int) $record);
                break;
            case 'maintenance':
                $this->deleteMaintenanceRecord($request, (int) $record);
                break;
            case 'notification':
                $request->user()->notifications()->findOrFail($record)->delete();
                break;
        }

        return to_route('operations.'.$section)->with('status', 'Record deleted and preserved in history.');
    }

    private function updateAssignmentRecord(Request $request, int $record): void
    {
        $assignment = AssetAssignment::query()->findOrFail($record);
        $validated = $request->validate([
            'assigned_at' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);
        DB::transaction(function () use ($record, $validated, $request): void {
            $assignment = AssetAssignment::query()->lockForUpdate()->findOrFail($record);
            abort_if($assignment->source_action === 'TRANSFER' || $assignment->nextAssignments()->exists(), 422,
                'Assignments in a transfer chain cannot be edited. Edit or delete the later transfer first.');
            abort_if($assignment->closed_at !== null || $assignment->assetReturn()->exists(), 422,
                'Closed assignments are historical records. Edit the associated return or transfer instead.');
            $this->assertDepartmentAssignmentAccess($request, $assignment);
            abort_if($this->hasLaterAssetActivity($assignment->asset_id, $assignment->assigned_at, 'asset_assignments', $assignment->id)
                || $this->hasLaterStatusHistory($assignment->asset_id, $assignment->assigned_at), 422,
                'This assignment has later asset transactions. Edit or delete the later transaction first.');
            abort_if(AssetAssignment::query()->where('asset_id', $assignment->asset_id)
                ->where('id', '!=', $assignment->id)
                ->where(function (Builder $query) use ($assignment): void {
                    $query->where('assigned_at', '>=', $assignment->assigned_at)
                        ->orWhere('closed_at', '>', $assignment->assigned_at);
                })->exists(), 422,
                'This assignment has dependent transactions. Edit or delete the later transaction first.');

            $asset = Asset::query()->lockForUpdate()->findOrFail($assignment->asset_id);
            abort_unless($this->assignmentMatchesCurrentAsset($assignment, $asset), 422,
                'Only the current open assignment can be edited. The asset holder must still match this record.');
            $history = AssetStatusHistory::query()->where('asset_id', $asset->id)
                ->where('changed_at', $assignment->assigned_at)
                ->where('new_status', 'assigned')->latest('id')->lockForUpdate()->first();
            abort_unless($history, 422,
                'This assignment cannot be edited because its status history record is unavailable.');
            $latestHistoryId = AssetStatusHistory::query()->where('asset_id', $asset->id)
                ->latest('changed_at')->latest('id')->value('id');
            abort_unless((int) $latestHistoryId === $history->id, 422,
                'This assignment cannot be edited because a later status transaction exists.');
            abort_if(AssetAssignment::query()->where('asset_id', $asset->id)
                ->where('id', '!=', $assignment->id)
                ->where('assigned_at', '<', $assignment->assigned_at)
                ->where('assigned_at', '>', Carbon::parse($validated['assigned_at']))
                ->exists(), 422,
                'The revised date would conflict with another assignment.');

            $oldAssignedAt = $assignment->assigned_at;
            $assignment->update($validated);
            $asset->update(['updated_by' => $request->user()->id]);
            $history->update([
                'changed_at' => $validated['assigned_at'],
                'remarks' => $validated['remarks'] ?? null,
            ]);
            AssetActivity::query()->where('reference_type', 'asset_assignments')
                ->where('reference_id', $assignment->id)->get()
                ->each(function (AssetActivity $activity) use ($validated, $oldAssignedAt): void {
                    $activity->update([
                        'occurred_at' => $validated['assigned_at'],
                        'details' => array_replace($activity->details ?? [], [
                            'assigned_at' => $validated['assigned_at'],
                            'previous_assigned_at' => $oldAssignedAt?->toDateTimeString(),
                        ]),
                    ]);
                });
        });
    }

    private function updateReturnRecord(Request $request, int $record): void
    {
        $return = AssetReturn::query()->with('assetAssignment')->findOrFail($record);
        $this->assertDepartmentAssignmentAccess($request, $return->assetAssignment);
        $validated = $request->validate([
            'returned_at' => ['required', 'date', 'after_or_equal:'.$return->assetAssignment->assigned_at],
            'returned_condition' => ['required', Rule::in(['good', 'fair', 'damaged', 'under_maintenance'])],
            'return_location_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            'next_status' => ['required', Rule::in(['available'])],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);
        abort_if(AssetAssignment::query()->where('asset_id', $return->asset_id)
            ->where('assigned_at', '>', $return->assetAssignment->assigned_at)->exists(), 422,
            'A return with a later assignment cannot be changed.');
        $atIt = MaintenanceRecord::query()->where('asset_id', $return->asset_id)->open()->exists();
        abort_if($atIt && $validated['returned_condition'] !== 'under_maintenance', 422,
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
                'location_id' => $validated['return_location_id'],
                'updated_by' => $request->user()->id,
            ]);
            $history->update([
                'new_status' => $validated['next_status'],
                'new_condition' => $validated['returned_condition'],
                'changed_at' => $validated['returned_at'],
                'remarks' => $validated['remarks'] ?? null,
            ]);
            $activities = AssetActivity::query()->where('asset_id', $return->asset_id)
                ->where('action_type', 'returned')->where('reference_type', 'asset_returns')->where('reference_id', $return->id)->get();
            foreach ($activities as $activity) {
                $activity->update([
                    'occurred_at' => $validated['returned_at'], 'new_status' => $validated['next_status'],
                    'new_condition' => $validated['returned_condition'],
                    'details' => array_replace($activity->details ?? [], ['status' => $validated['next_status'], 'condition' => $validated['returned_condition']]),
                ]);
            }
        });
    }

    private function updateTransferRecord(Request $request, int $record): void
    {
        $transfer = AssetAssignment::query()->with('previousAssignment')->findOrFail($record);
        abort_unless($transfer->source_action === 'TRANSFER', 404);
        abort_if($transfer->nextAssignments()->exists() || $transfer->assetReturn()->exists(), 422,
            'This transfer has dependent transactions. Edit or delete the later transaction first.');
        $validated = $request->validate([
            'to_employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('employment_status', 'active')],
            'to_location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'transferred_at' => ['required', 'date', 'after_or_equal:'.$transfer->previousAssignment?->assigned_at],
            'reason' => ['required', 'string', 'max:5000'],
        ]);
        abort_if((bool) ($validated['to_employee_id'] ?? null) === (bool) ($validated['to_location_id'] ?? null), 422,
            'Select exactly one new holder: an employee or a location.');
        abort_unless($this->transferMatchesCurrentAsset($transfer, $transfer->asset), 422,
            'This transfer cannot be edited because the asset is no longer held by this transfer destination.');
        abort_if($this->hasLaterAssetActivity($transfer->asset_id, $transfer->assigned_at, 'asset_assignments', $transfer->id)
            || $this->hasLaterStatusHistory($transfer->asset_id, $transfer->assigned_at), 422,
            'This transfer has later asset transactions. Edit or delete the later transaction first.');

        DB::transaction(function () use ($record, $validated, $request): void {
            $transfer = AssetAssignment::query()->with('previousAssignment')->lockForUpdate()->findOrFail($record);
            abort_unless($transfer->source_action === 'TRANSFER', 404);
            $asset = Asset::query()->lockForUpdate()->findOrFail($transfer->asset_id);
            abort_unless($this->transferMatchesCurrentAsset($transfer, $asset), 422,
                'This transfer cannot be edited because the asset is no longer held by this transfer destination.');
            abort_if($transfer->nextAssignments()->exists() || $transfer->assetReturn()->exists(), 422,
                'This transfer has dependent transactions. Edit or delete the later transaction first.');
            abort_if($this->hasLaterAssetActivity($transfer->asset_id, $transfer->assigned_at, 'asset_assignments', $transfer->id)
                || $this->hasLaterStatusHistory($transfer->asset_id, $transfer->assigned_at), 422,
                'This transfer has later asset transactions. Edit or delete the later transaction first.');

            $previous = $transfer->previousAssignment;
            if ($previous) {
                $previous = AssetAssignment::query()->lockForUpdate()->findOrFail($previous->id);
                abort_unless($previous->closed_at?->equalTo($transfer->assigned_at), 422,
                    'The previous assignment date no longer matches this transfer. Resolve the assignment history first.');
                abort_if(Carbon::parse($validated['transferred_at'])->lt($previous->assigned_at), 422,
                    'The transfer date cannot be earlier than its previous assignment.');
            }
            $history = AssetStatusHistory::query()->where('asset_id', $asset->id)
                ->where('changed_at', $transfer->assigned_at)
                ->where('new_status', 'assigned')->latest('id')->lockForUpdate()->first();
            abort_unless($history, 422,
                'This transfer cannot be edited because its status history record is unavailable.');
            $latestHistoryId = AssetStatusHistory::query()->where('asset_id', $asset->id)
                ->latest('changed_at')->latest('id')->value('id');
            abort_unless((int) $latestHistoryId === $history->id, 422,
                'This transfer cannot be edited because a later status transaction exists.');

            $employeeId = $validated['to_employee_id'] ?? null;
            $locationId = $validated['to_location_id'] ?? null;
            $oldAssignedAt = $transfer->assigned_at;
            $transfer->update([
                'employee_id' => $employeeId,
                'location_id' => $locationId,
                'assignment_type' => $employeeId ? 'employee' : 'location',
                'assigned_at' => $validated['transferred_at'],
                'transfer_reason' => $validated['reason'],
            ]);
            $previous?->update(['closed_at' => $validated['transferred_at']]);
            $asset->update([
                'current_employee_id' => $employeeId,
                'location_id' => $locationId,
                'updated_by' => $request->user()->id,
            ]);
            $history->update([
                'changed_at' => $validated['transferred_at'],
                'remarks' => $validated['reason'],
            ]);
            AssetActivity::query()->where('reference_type', 'asset_assignments')
                ->where('reference_id', $transfer->id)->where('action_type', 'transferred')
                ->get()->each(function (AssetActivity $activity) use ($transfer, $validated, $employeeId, $locationId, $oldAssignedAt): void {
                    $activity->update([
                        'occurred_at' => $validated['transferred_at'],
                        'description' => $transfer->historyDescription(),
                        'details' => array_replace($activity->details ?? [], [
                            'previous_assigned_at' => $oldAssignedAt->toDateTimeString(),
                            'transfer_reason' => $validated['reason'],
                            'reason' => $validated['reason'],
                            'to_holder' => $transfer->holderLabel(),
                            'employee_id' => $employeeId,
                            'location_id' => $locationId,
                        ]),
                    ]);
                });
        });
    }

    private function updatePurchaseRecord(Request $request, int $record): void
    {
        DB::transaction(fn () => $this->updateLockedPurchaseRecord($request, $record));
    }

    private function updateLockedPurchaseRecord(Request $request, int $record): void
    {
        $purchase = AssetPurchaseRecord::query()->withCount('registeredAssets')->lockForUpdate()->findOrFail($record);
        $registeredAssets = $purchase->registeredAssets()->lockForUpdate()->get();
        $receivedQuantity = $purchase->receivedConsumableQuantity();
        $allocated = $registeredAssets->count() + $receivedQuantity;
        $validated = $request->validate([
            'supplier_id' => [
                'nullable',
                'required_without:supplier',
                'integer',
                Rule::exists('suppliers', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)->orWhere('id', $purchase->purchaseMaster->supplier_id)),
            ],
            'supplier' => ['nullable', 'required_without:supplier_id', 'string', 'max:255'],
            'purchase_order_reference' => ['nullable', 'string', 'max:255'],
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'category_id' => ['required', Rule::exists('items', 'id')->where('is_active', true)],
            'inventory_type' => ['sometimes', Rule::in(['asset', 'consumable'])],
            'item_name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'brand_id' => ['nullable', Rule::exists('brands', 'id')],
            'model' => ['nullable', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:'.max(1, $allocated), 'max:1000'],
            'purchase_cost' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'description' => ['nullable', 'string', 'max:5000'],
        ], [
            'quantity.min' => "{$allocated} units from this purchase are already registered or received, so the quantity cannot be lower.",
        ]);
        $supplier = isset($validated['supplier_id'])
            ? Supplier::query()->findOrFail($validated['supplier_id'])
            : Supplier::resolveOrCreate($validated['supplier']);
        if (! $supplier->is_active && (int) $supplier->getKey() !== (int) $purchase->purchaseMaster->supplier_id) {
            throw ValidationException::withMessages(['supplier_id' => 'Select an active supplier.']);
        }
        $validated['supplier_id'] = $supplier->id;
        $validated['supplier'] = (int) $supplier->getKey() === (int) $purchase->purchaseMaster->supplier_id
            ? $purchase->purchaseMaster->supplier
            : $supplier->name;
        $masterHasAllocations = $purchase->purchaseMaster->items()
            ->where(function (Builder $query): void {
                $query->whereHas('registeredAssets')->orWhereHas('consumableReceipts');
            })->exists();
        if ($masterHasAllocations) {
            foreach (['supplier_id', 'supplier', 'purchase_order_reference', 'received_at'] as $field) {
                if (! array_key_exists($field, $validated)) continue;
                $original = $purchase->purchaseMaster->{$field};
                if ($field === 'supplier_id' && ! $original
                    && Supplier::normalize($validated['supplier']) === Supplier::normalize($purchase->purchaseMaster->supplier)) {
                    continue;
                }
                if ($field === 'received_at') $original = $original?->toDateString();
                if ((string) ($validated[$field] ?? '') !== (string) ($original ?? '')) {
                    throw ValidationException::withMessages([$field => 'This voucher has registered assets or received stock. Its supplier, reference, and date must be retained.']);
                }
            }
        }
        if ($registeredAssets->isNotEmpty()) {
            foreach (['category_id', 'brand_id', 'inventory_type', 'item_name', 'brand', 'model', 'purchase_cost'] as $field) {
                if (! array_key_exists($field, $validated)) continue;
                $original = $purchase->{$field};
                $same = match ($field) {
                    'category_id', 'brand_id' => (int) ($validated[$field] ?? 0) === (int) ($original ?? 0),
                    'purchase_cost' => round((float) ($validated[$field] ?? 0), 2) === round((float) ($original ?? 0), 2),
                    default => (string) ($validated[$field] ?? '') === (string) ($original ?? ''),
                };
                if (! $same) {
                    throw ValidationException::withMessages([
                        $field => 'This purchase item has registered assets. Its item, model, brand, and cost details must be retained.',
                    ]);
                }
            }
        }
        if ($purchase->consumableReceipts()->exists()) {
            foreach (['category_id', 'brand_id', 'inventory_type', 'purchase_cost', 'supplier_id', 'supplier', 'purchase_order_reference', 'received_at'] as $field) {
                if (! array_key_exists($field, $validated)) continue;
                $original = in_array($field, ['supplier_id', 'supplier', 'purchase_order_reference', 'received_at'], true) ? $purchase->purchaseMaster->{$field} : $purchase->{$field};
                if ($field === 'supplier_id' && ! $original
                    && Supplier::normalize($validated['supplier']) === Supplier::normalize($purchase->purchaseMaster->supplier)) {
                    continue;
                }
                if ($field === 'received_at') $original = $original?->toDateString();
                $same = $field === 'purchase_cost' ? (float) $validated[$field] === (float) $original : (string) ($validated[$field] ?? '') === (string) ($original ?? '');
                if (! $same) throw ValidationException::withMessages([$field => 'This purchase has received stock. Its item, cost, and voucher details are retained for the receipt history.']);
            }
        }
        if (($validated['inventory_type'] ?? $purchase->inventory_type) === 'consumable') {
            abort_if($purchase->registered_assets_count > 0, 422, 'A purchase with registered assets cannot become a consumable purchase.');
            $validated['item_name'] = Category::query()->findOrFail($validated['category_id'])->name;
        }
        $validated = $this->resolveBrandSelection($validated);
        $purchase->update(collect($validated)->except(['supplier', 'purchase_order_reference', 'received_at'])->all());
        $purchase->purchaseMaster->update(collect($validated)->only(['supplier_id', 'supplier', 'purchase_order_reference', 'received_at'])->all());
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
        abort_if($assignment->source_action === 'TRANSFER', 422,
            'Delete a transfer through its transfer history record.');
        abort_if($assignment->closed_at !== null, 422,
            'Closed assignments are historical records. Delete the associated return or transfer first.');
        abort_if($assignment->nextAssignments()->exists(), 422,
            'This assignment has dependent transfers. Delete the later transfer first.');
        $this->assertDepartmentAssignmentAccess($request, $assignment);
        abort_if($assignment->assetReturn()->exists(), 422,
            'Delete the associated return first, then delete this assignment.');
        abort_if($this->hasLaterAssetActivity($assignment->asset_id, $assignment->assigned_at, 'asset_assignments', $assignment->id), 422,
            'This assignment has later asset transactions. Delete the later transaction first.');
        abort_if($this->hasLaterStatusHistory($assignment->asset_id, $assignment->assigned_at), 422,
            'This assignment has later status transactions. Delete the later transaction first.');

        DB::transaction(function () use ($record, $request): void {
            $assignment = AssetAssignment::query()->lockForUpdate()->findOrFail($record);
            abort_if($assignment->source_action === 'TRANSFER' || $assignment->closed_at !== null
                || $assignment->nextAssignments()->exists() || $assignment->assetReturn()->exists(), 422,
                'Only a current open assignment without returns or transfers can be deleted.');
            $this->assertDepartmentAssignmentAccess($request, $assignment);
            abort_if($this->hasLaterAssetActivity($assignment->asset_id, $assignment->assigned_at, 'asset_assignments', $assignment->id)
                || $this->hasLaterStatusHistory($assignment->asset_id, $assignment->assigned_at), 422,
                'This assignment has later asset transactions. Delete the later transaction first.');
            $asset = Asset::query()->lockForUpdate()->findOrFail($assignment->asset_id);
            abort_unless($this->assignmentMatchesCurrentAsset($assignment, $asset), 422,
                "This assignment cannot be deleted because it is not the asset's current holder.");
            $latestHistory = AssetStatusHistory::query()->where('asset_id', $asset->id)
                ->where('changed_at', $assignment->assigned_at)
                ->where('new_status', 'assigned')->latest('id')->first();
            $latestHistoryId = AssetStatusHistory::query()->where('asset_id', $asset->id)
                ->latest('changed_at')->latest('id')->value('id');
            abort_unless($latestHistory && (int) $latestHistoryId === $latestHistory->id, 422,
                'This assignment cannot be deleted because its current status history is unavailable or has later changes.');
            $assignment->update(['closed_at' => now()]);
            $asset->update([
                'status' => 'available',
                'location_id' => null,
                'current_employee_id' => null,
                'updated_by' => $request->user()->id,
            ]);
            $this->recordStatusChange($asset, $request, 'assigned', 'available', $asset->condition, $asset->condition,
                'Assignment transaction deleted.');
            $this->recordActivity($asset, $request, 'assignment_reversed',
                "Assignment for {$asset->asset_code} was deleted.", ['assignment_id' => $assignment->id]);
            $assignment->delete();
        });
    }

    private function deleteTransferRecord(Request $request, int $record): void
    {
        $transfer = AssetAssignment::query()->with('previousAssignment')->findOrFail($record);
        abort_unless($transfer->source_action === 'TRANSFER', 404);
        abort_if($transfer->nextAssignments()->exists() || $transfer->assetReturn()->exists(), 422,
            'This transfer has dependent transactions. Delete the later transaction first.');
        abort_if($this->hasLaterAssetActivity($transfer->asset_id, $transfer->assigned_at, 'asset_assignments', $transfer->id)
            || $this->hasLaterStatusHistory($transfer->asset_id, $transfer->assigned_at), 422,
            'This transfer has later asset transactions. Delete the later transaction first.');

        DB::transaction(function () use ($transfer, $request): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($transfer->asset_id);
            $isCurrent = $this->transferMatchesCurrentAsset($transfer, $asset);
            abort_if($transfer->closed_at === null && ! $isCurrent, 422,
                "This open transfer is no longer the asset's current assignment and cannot be deleted.");
            if ($isCurrent) {
                $transfer->update(['closed_at' => now()]);
                $previous = $transfer->previousAssignment;
                if ($previous) {
                    $previous->update(['closed_at' => null]);
                    $asset->update([
                        'status' => 'assigned',
                        'current_employee_id' => $previous->employee_id,
                        'location_id' => $previous->location_id,
                        'updated_by' => $request->user()->id,
                    ]);
                } else {
                    $asset->update([
                        'status' => 'available',
                        'current_employee_id' => null,
                        'location_id' => null,
                        'updated_by' => $request->user()->id,
                    ]);
                }
            }
            $transfer->delete();
            $this->recordActivity($asset, $request, 'transfer_reversed',
                "Transfer transaction for {$asset->asset_code} was deleted.",
                ['assignment_id' => $transfer->id, 'previous_assignment_id' => $transfer->previous_assignment_id]);
        });
    }

    private function transferMatchesCurrentAsset(AssetAssignment $transfer, Asset $asset): bool
    {
        return $this->assignmentMatchesCurrentAsset($transfer, $asset);
    }

    private function assignmentMatchesCurrentAsset(AssetAssignment $assignment, Asset $asset): bool
    {
        return $asset->status === 'assigned'
            && $asset->currentAssignment?->id === $assignment->id
            && $asset->current_employee_id === $assignment->employee_id
            && $asset->location_id === $assignment->location_id;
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
                'location_id' => $return->assetAssignment->location_id,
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
            $this->recordStatusChange($return->asset, $request, $history->new_status, $history->old_status ?? 'assigned',
                $history->new_condition ?? $return->returned_condition, $history->old_condition ?? $return->returned_condition,
                'Return transaction deleted.');
            $this->recordActivity($return->asset, $request, 'return_reversed',
                "Return transaction for {$return->asset->asset_code} was deleted.",
                ['return_id' => $return->id, 'assignment_id' => $return->asset_assignment_id]);
        });
    }

    private function deletePurchaseRecord(int $record): void
    {
        DB::transaction(function () use ($record): void {
            $purchase = AssetPurchaseRecord::query()->lockForUpdate()->findOrFail($record);
            abort_if($purchase->registeredAssets()->exists(), 422,
                'This purchase has registered assets and must be retained as their source transaction.');
            abort_if($purchase->consumableReceipts()->exists(), 422, 'Purchases linked to stock receipts cannot be deleted.');
            $master = PurchaseMaster::query()->lockForUpdate()->findOrFail($purchase->purchase_master_id);
            $purchase->delete();
            if (! $master->items()->exists()) {
                $master->delete();
            }
        });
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

    private function deleteMaintenanceRecord(Request $request, int $record): void
    {
        abort_unless(in_array($request->user()->role?->slug, [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER], true), 403);
        DB::transaction(function () use ($record): void {
            $maintenance = MaintenanceRecord::query()->lockForUpdate()->findOrFail($record);
            $asset = Asset::query()->lockForUpdate()->findOrFail($maintenance->asset_id);
            abort_unless($maintenance->status === 'reported' && ! $maintenance->history()->exists(), 422,
                'This maintenance record has dependent workflow history and cannot be deleted.');
            $maintenance->delete();
        });
    }

    private function updateDisposalRecord(Request $request, int $record): void
    {
        abort_unless(in_array($request->user()->role?->slug, [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER], true), 403);
        $disposal = AssetDisposal::query()->findOrFail($record);
        abort_if($this->hasLaterAssetActivity($disposal->asset_id, $disposal->disposed_at, 'asset_disposals', $disposal->id)
            || $this->hasLaterStatusHistory($disposal->asset_id, $disposal->disposed_at), 422,
            'This disposal has later transactions. Edit the later transaction first.');

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:5000'],
            'method' => ['required', 'string', Rule::in(['sale', 'donation', 'recycling', 'destruction', 'other'])],
            'disposed_at' => ['required', 'date', 'before_or_equal:today'],
        ]);

        DB::transaction(function () use ($disposal, $validated, $request): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($disposal->asset_id);
            abort_unless($asset->status === 'disposed', 422,
                'This disposal cannot be edited because the asset state changed.');
            $disposal->update([
                'reason' => $validated['reason'],
                'method' => $validated['method'],
                'disposed_at' => $validated['disposed_at'],
            ]);
            AssetStatusHistory::query()->where('asset_id', $asset->id)
                ->where('new_status', 'disposed')
                ->latest('changed_at')->latest('id')
                ->first()?->update([
                    'changed_at' => $validated['disposed_at'],
                    'remarks' => $validated['reason'],
                ]);
            AssetActivity::query()->where('reference_type', 'asset_disposals')
                ->where('reference_id', $disposal->id)
                ->get()->each(function (AssetActivity $activity) use ($validated, $asset): void {
                    $activity->update([
                        'occurred_at' => $validated['disposed_at'],
                        'description' => "{$asset->asset_code} was disposed of.",
                        'details' => array_replace($activity->details ?? [], [
                            'reason' => $validated['reason'],
                            'method' => $validated['method'],
                        ]),
                    ]);
                });
        });
    }

    private function deleteDisposalRecord(Request $request, int $record): void
    {
        $disposal = AssetDisposal::query()->findOrFail($record);
        abort_if($this->hasLaterAssetActivity($disposal->asset_id, $disposal->disposed_at, 'asset_disposals', $disposal->id)
            || $this->hasLaterStatusHistory($disposal->asset_id, $disposal->disposed_at), 422,
            'This disposal has later transactions and cannot be deleted.');

        DB::transaction(function () use ($disposal, $request): void {
            if ($disposal->status === 'completed') {
                $asset = Asset::query()->lockForUpdate()->findOrFail($disposal->asset_id);
                abort_unless($asset->status === 'disposed', 422,
                    'This disposal cannot be deleted because the asset state changed.');
                $previousCondition = $asset->condition;
                $asset->update(['status' => 'available', 'location_id' => null, 'updated_by' => $request->user()->id]);
                $this->recordStatusChange($asset, $request, 'disposed', 'available', $previousCondition, $previousCondition,
                    'Disposal transaction deleted.');
                $this->recordActivity($asset, $request, 'disposal_reversed',
                    "Disposal transaction for {$asset->asset_code} was deleted.", ['disposal_id' => $disposal->id]);
            }
            AssetStatusHistory::query()->where('asset_id', $disposal->asset_id)
                ->where('new_status', 'disposed')
                ->where('changed_at', $disposal->disposed_at)
                ->get()->each(fn (AssetStatusHistory $history) => $history->delete());
            $disposal->delete();
        });
    }

    private function assertDepartmentAssignmentAccess(Request $request, AssetAssignment $assignment): void
    {
        if ($this->isDepartmentManager($request->user())) {
            abort_unless($assignment->department_id === $this->departmentId($request->user()), 403);
        }
    }

    private function hasLaterAssetActivity(int $assetId, Carbon $occurredAt, string $referenceType, int $referenceId): bool
    {
        return AssetActivity::query()->where('asset_id', $assetId)
            ->where('occurred_at', '>', $occurredAt)
            ->where(fn (Builder $query) => $query
                ->whereNull('reference_type')->orWhere('reference_type', '!=', $referenceType)
                ->orWhereNull('reference_id')->orWhere('reference_id', '!=', $referenceId))
            ->exists();
    }

    private function hasLaterStatusHistory(int $assetId, Carbon $occurredAt): bool
    {
        return AssetStatusHistory::query()->where('asset_id', $assetId)
            ->where('changed_at', '>', $occurredAt)->exists();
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
            ->assignable()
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
        abort_unless($asset->canReceiveAssignment(), 422, 'Only Good or Fair assets without an active maintenance request can be assigned.');
        $oldStatus = $asset->status;
        $assignment = AssetAssignment::query()->create([
            'asset_id' => $asset->id,
            'employee_id' => $employee->id,
            'assigned_by_user_id' => $request->user()->id,
            'assigned_at' => now(),
            'remarks' => $remarks,
        ]);
        $asset->update([
            'status' => 'assigned',
            'current_employee_id' => $employee->id,
            'location_id' => null,
            'updated_by' => $request->user()->id,
        ]);
        $this->recordStatusChange($asset, $request, $oldStatus, 'assigned', $asset->condition, $asset->condition, $remarks);
        $this->recordActivity($asset, $request, 'assigned', "Assigned {$asset->asset_code} to fulfill an asset request.", [
                'assignment_id' => $assignment->id,
                'previous_condition' => $asset->condition,
                'condition' => $asset->condition,
            'employee_id' => $employee->id,
            'previous_status' => $oldStatus,
            'status' => $asset->status,
        ], $assignment->assigned_at);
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
            ->when($filters['request_category_id'] ?? null, fn (Builder $query, int $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['request_status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status));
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
        return $this->unassignedAssets($user)->assignable();
    }

    private function unassignedAssets(?User $user = null): Builder
    {
        return Asset::query()->with(['category', 'brandMaster', 'location', 'currentEmployee', 'currentAssignment.employee.user', 'currentAssignment.location'])
            ->available()
            ->whereDoesntHave('assignments', fn (Builder $query) => $query->whereNull('closed_at'))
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
     * Transfers: Admin and Asset Controller. IT may view disposal records,
     * while Admin and Asset Controller record them. Verification and maintenance
     * have their own role rules.
     *
     * @var array<string, list<string>>
     */
    private const RESTRICTED_SECTIONS = [
        'transfers' => [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER],
        'disposals' => [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER],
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

        $filters = $request->query();
        if ($section === 'requests') {
            foreach (['status', 'category_id'] as $field) {
                if (array_key_exists($field, $filters)) {
                    $filters['request_'.$field] ??= $filters[$field];
                    unset($filters[$field]);
                }
            }
        }

        return redirect()->to(route('operations.assignments', $filters).'#'.$section);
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
            User::ROLE_IT_TECHNICIAN => ['maintenance', 'notifications'],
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
        // Assignments are restricted to Admin and Asset Controller; transfers and returns to Admin only; verification to Asset Controller.
        // Disposals are authorized in storeDisposal.
        $restricted = [
            'assignments' => [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER],
            'returns' => [User::ROLE_ADMIN],
            'transfers' => [User::ROLE_ADMIN],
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
            User::ROLE_ASSET_CONTROLLER => ['status', 'notifications', 'maintenance'],
            User::ROLE_DEPARTMENT_MANAGER => ['requests'],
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
            'current_assignments', 'status_condition', 'disposals' => $this->requiredReportQuery($type)->paginate(20)->withQueryString(),
            'assignments' => AssetAssignment::query()->with(['asset.category', 'employee', 'location.department', 'employee.department', 'assignedBy', 'previousAssignment.employee.user', 'previousAssignment.location', 'assetReturn.returnLocation'])
                ->when($this->isDepartmentManager($user), fn (Builder $query) => $query->forDepartment($this->departmentId($user)))
                ->latest('assigned_at')->paginate(20)->withQueryString(),
            'employee_allocation' => AssetAssignment::query()->with(['asset', 'employee.department', 'location.department', 'assignedBy'])
                ->whereNull('closed_at')
                ->when($this->isDepartmentManager($user), fn (Builder $query) => $query->forDepartment($this->departmentId($user)))
                ->latest('assigned_at')->paginate(20)->withQueryString(),
            'movements' => AssetActivity::query()->with(['asset', 'user'])->latest('occurred_at')
                ->when($this->isDepartmentManager($user), fn (Builder $query) => $query->whereIn('asset_id', $this->departmentAssetIds($user)))
                ->paginate(20)->withQueryString(),
            'department' => Department::query()->withAssignmentCount('assigned_assets_count', true)
                ->orderBy('name')->paginate(20)->withQueryString(),
            'location' => Location::query()->withCount('assets')->orderBy('name')->paginate(20)->withQueryString(),
            'category' => Category::query()->withCount('assets')->orderBy('name')->paginate(20)->withQueryString(),
            'available' => $this->unassignedAssets($user)
                ->paginate(20)->withQueryString(),
            default => $this->departmentAssetQuery($user)->with(['category', 'brandMaster', 'location', 'currentEmployee', 'currentAssignment.employee.user', 'currentAssignment.location'])->orderBy('asset_code')->paginate(20)->withQueryString(),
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
        $assets = $this->departmentAssetQuery($user)->get(['status', 'condition']);

        return [
            'department' => Department::query()->whereKey($departmentId)->value('name') ?? 'Department',
            'employees' => Employee::query()->where('department_id', $departmentId)->where('employment_status', 'active')->count(),
            'total_assets' => $assets->count(),
            'available' => $assets->where('status', 'available')->whereIn('condition', Asset::ASSIGNABLE_CONDITIONS)->count(),
            'assigned' => $assets->where('status', 'assigned')->count(),
            'under_maintenance' => $assets->where('condition', 'under_maintenance')->count(),
            'damaged' => $assets->where('condition', 'damaged')->count(),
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
            'current_assignments', 'status_condition', 'disposals' => $this->requiredReportQuery($type),
            'assignments' => AssetAssignment::query()->with(['asset.category', 'employee', 'location.department', 'employee.department', 'assignedBy', 'previousAssignment.employee.user', 'previousAssignment.location', 'assetReturn.returnLocation'])
                ->when($this->isDepartmentManager($user), fn (Builder $query) => $query->forDepartment($this->departmentId($user)))
                ->latest('assigned_at'),
            'employee_allocation' => AssetAssignment::query()->with(['asset', 'employee.department', 'location.department', 'assignedBy'])
                ->whereNull('closed_at')
                ->when($this->isDepartmentManager($user), fn (Builder $query) => $query->forDepartment($this->departmentId($user)))
                ->latest('assigned_at'),
            'movements' => AssetActivity::query()->with(['asset', 'user'])
                ->when($this->isDepartmentManager($user), fn (Builder $query) => $query->whereIn('asset_id', $this->departmentAssetIds($user)))
                ->latest('occurred_at'),
            'department' => Department::query()->withAssignmentCount('assigned_assets_count', true)->orderBy('name'),
            'location' => Location::query()->withCount('assets')->orderBy('name'),
            'category' => Category::query()->withCount('assets')->orderBy('name'),
            'available' => $this->unassignedAssets($user),
            default => $this->departmentAssetQuery($user)->with(['category', 'location', 'currentEmployee', 'currentAssignment.employee.user', 'currentAssignment.location'])->orderBy('asset_code'),
        };
        $headers = match ($type) {
            'current_assignments' => ['Asset code', 'Asset', 'Holder type', 'Current holder', 'Assigned by', 'Assigned at'],
            'status_condition' => ['Status', 'Condition', 'Asset count'],
            'disposals' => ['Asset code', 'Asset', 'Reason', 'Method', 'Disposal date', 'Performed by'],
            'assignments' => ['Asset code', 'Asset', 'Assignment type', 'Assigned to', 'Department', 'Assigned by', 'Assigned at', 'Closed at', 'Source action', 'Previous holder', 'Returned at', 'Return location'],
            'employee_allocation' => ['Asset code', 'Asset', 'Employee', 'Department', 'Assigned at'],
            'movements' => ['Asset code', 'Asset', 'Action', 'Description', 'Responsible user', 'Date', 'Reference', 'Previous status', 'New status', 'Previous condition', 'New condition'],
            'department' => ['Department', 'Current assignments'],
            'location' => ['Location', 'Assets'],
            'category' => ['Item', 'Assets'],
            default => ['Asset code', 'Asset', 'Item', 'Location', 'Holder', 'Status', 'Condition'],
        };
        $rows = $query->get()->map(fn ($row) => match ($type) {
            'current_assignments' => [$row->asset?->asset_code, $row->asset?->name, $row->assignment_type, $row->holderLabel(), $row->assignedBy?->name, $row->assigned_at?->toDateTimeString()],
            'status_condition' => [Str::headline($row->display_status), Str::headline($row->condition), $row->asset_count],
            'disposals' => [$row->asset?->asset_code, $row->asset?->name, $row->reason, $row->method, $row->disposed_at?->toDateTimeString(), $row->performedBy?->name ?? $row->reviewedBy?->name],
            'assignments' => [
                $row->asset?->asset_code, $row->asset?->name, ucfirst($row->assignment_type ?? 'employee'),
                $row->assignment_type === 'location' ? $row->location?->name : trim(($row->employee?->first_name ?? '').' '.($row->employee?->last_name ?? '')),
                $row->department?->name, $row->assignedBy?->name, $row->assigned_at?->toDateTimeString(), $row->closed_at?->toDateTimeString(),
                $row->source_action, $row->previousAssignment?->holderLabel(), $row->assetReturn?->returned_at?->toDateTimeString(), $row->assetReturn?->returnLocation?->name,
            ],
            'employee_allocation' => [
                $row->asset?->asset_code, $row->asset?->name, trim(($row->employee?->first_name ?? '').' '.($row->employee?->last_name ?? '')),
                $row->department?->name, $row->assigned_at?->toDateTimeString(),
            ],
            'movements' => [
                $row->asset?->asset_code, $row->asset?->name, $row->action_type, \App\Support\ActivityText::description($row->description, $row->details), $row->user?->name, $row->occurred_at?->toDateTimeString(),
                $row->referenceLabel(), $row->previous_status, $row->new_status, $row->previous_condition, $row->new_condition,
            ],
            'department' => [$row->name, $row->assigned_assets_count],
            'location' => [$row->name, $row->assets_count],
            'category' => [$row->name, $row->assets_count],
            default => [
                $row->asset_code, $row->name, $row->category?->name, $row->location?->name,
                $row->currentAssignment?->holderLabel() ?? trim(($row->currentEmployee?->first_name ?? '').' '.($row->currentEmployee?->last_name ?? '')),
                $row->display_status, $row->condition,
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

    private function requiredReportQuery(string $type): Builder
    {
        return match ($type) {
            'current_assignments' => AssetAssignment::query()->with(['asset', 'employee.user', 'location', 'assignedBy'])
                ->whereNull('closed_at')->whereHas('asset', fn (Builder $query) => $query->where('status', 'assigned'))
                ->latest('assigned_at'),
            'status_condition' => Asset::query()->select('status', 'condition')->selectRaw('COUNT(*) AS asset_count')
                ->groupBy('status', 'condition')->orderBy('status')->orderBy('condition'),
            'disposals' => AssetDisposal::query()->with(['asset', 'performedBy', 'reviewedBy'])
                ->whereNotNull('disposed_at')->latest('disposed_at'),
        };
    }
}
