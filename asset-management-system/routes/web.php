<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AssetController;
use App\Http\Controllers\Admin\ManagementController;
use App\Http\Controllers\AssetOperationsController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticationController;
use App\Http\Controllers\Auth\FirstPasswordController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\ItTechnicianDashboardController;
use App\Http\Controllers\MaintenanceWorkflowController;
use App\Http\Controllers\ManagerDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseCsvImportController;
use App\Http\Controllers\ReportsDashboardController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\AssetLifecycleController;
use App\Http\Controllers\ConsumableInventoryController;
use App\Http\Controllers\ConsumableCsvImportController;
use App\Http\Controllers\MyConsumablesController;
use App\Http\Controllers\ViewerDashboardController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthenticationController::class, 'dashboard'])->name('home');
Route::get('/about', [AuthenticationController::class, 'about'])->name('about');
Route::get('/support', [\App\Http\Controllers\SupportController::class, 'index'])->name('support.index');
Route::post('/support', [\App\Http\Controllers\SupportController::class, 'store'])->middleware('throttle:5,1')->name('support.store');
Route::get('/support/{conversation}', [\App\Http\Controllers\SupportController::class, 'show'])->name('support.show');
Route::post('/support/{conversation}/reply', [\App\Http\Controllers\SupportController::class, 'reply'])->middleware('throttle:15,1')->name('support.reply');
Route::patch('/support/{conversation}/status', [\App\Http\Controllers\SupportController::class, 'status'])->middleware(['auth', 'role:admin'])->name('support.status');

Route::middleware('auth')->get('/operations/my-consumables', MyConsumablesController::class)->name('operations.my-consumables');

Route::middleware(['auth', 'role:admin,asset_controller,finance_officer'])->prefix('operations/consumables')->name('operations.consumables.')->group(function (): void {
    Route::get('/', [ConsumableInventoryController::class, 'index'])->name('index');
    Route::get('/reports', [ConsumableInventoryController::class, 'reports'])->name('reports');
    Route::middleware('role:admin,asset_controller')->prefix('import')->name('import.')->group(function (): void {
        Route::get('/', [ConsumableCsvImportController::class, 'index'])->name('index');
        Route::get('/template', [ConsumableCsvImportController::class, 'template'])->name('template');
        Route::post('/preview', [ConsumableCsvImportController::class, 'preview'])->name('preview');
        Route::post('/confirm', [ConsumableCsvImportController::class, 'confirm'])->name('confirm');
    });
    Route::get('/{consumable}', [ConsumableInventoryController::class, 'show'])->name('show');
    Route::post('/', [ConsumableInventoryController::class, 'store'])->name('store');
    Route::put('/{consumable}', [ConsumableInventoryController::class, 'update'])->name('update');
    Route::put('/{consumable}/status', [ConsumableInventoryController::class, 'status'])->name('status');
    Route::post('/{consumable}/transactions', [ConsumableInventoryController::class, 'transact'])->name('transact');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticationController::class, 'createLogin'])->name('login');
    Route::post('/login', [AuthenticationController::class, 'storeLogin'])
        ->middleware('throttle:login')
        ->name('login.store');
    // Two-factor sign-in: the code sent by email or SMS after the password (see TwoFactorController).
    Route::get('/login/verify', [TwoFactorController::class, 'show'])->name('login.verify');
    Route::post('/login/verify', [TwoFactorController::class, 'verify'])
        ->middleware('throttle:two-factor')
        ->name('login.verify.store');
    Route::post('/login/verify/resend', [TwoFactorController::class, 'resend'])
        ->middleware('throttle:two-factor-resend')
        ->name('login.verify.resend');
    Route::post('/login/verify/cancel', [TwoFactorController::class, 'cancel'])->name('login.verify.cancel');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:password-reset')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

Route::post('/logout', [AuthenticationController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/assets/{asset}/lifecycle', [AssetLifecycleController::class, 'show'])->name('assets.lifecycle');
    Route::get('/operations/brands/options', [BrandController::class, 'options'])->name('operations.brands.options');
    Route::get('/change-password', [FirstPasswordController::class, 'show'])->name('password.change');
    Route::post('/change-password', [FirstPasswordController::class, 'update'])->name('password.change.update');
});

Route::middleware(['auth', 'role:admin,asset_controller'])->group(function (): void {
    Route::get('/operations/brands', [BrandController::class, 'index'])->name('operations.brands');
    Route::post('/operations/brands', [BrandController::class, 'store'])->name('operations.brands.store');
    Route::put('/operations/brands/{brand}', [BrandController::class, 'update'])->name('operations.brands.update');
    Route::patch('/operations/brands/{brand}/status', [BrandController::class, 'toggle'])->name('operations.brands.toggle');
    Route::get('/operations/suppliers', [SupplierController::class, 'index'])->name('operations.suppliers');
    Route::post('/operations/suppliers', [SupplierController::class, 'store'])->name('operations.suppliers.store');
    Route::put('/operations/suppliers/{supplier}', [SupplierController::class, 'update'])->name('operations.suppliers.update');
    Route::patch('/operations/suppliers/{supplier}/status', [SupplierController::class, 'toggle'])->name('operations.suppliers.toggle');
});

Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/admin', [AssetController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/assets/export', [AssetController::class, 'export'])->name('admin.assets.export');
    Route::get('/admin/assets/export/pdf', [AssetController::class, 'exportPdf'])->name('admin.assets.export.pdf');
    Route::post('/admin/assets/import', [AssetController::class, 'import'])->name('admin.assets.import');
    Route::post('/admin/assets', [AssetController::class, 'store'])->name('admin.assets.store');
    Route::put('/admin/assets/{asset}', [AssetController::class, 'update'])->name('admin.assets.update');
    Route::get('/admin/management', fn () => to_route('admin.categories'))->name('admin.management');
    /*
     * Phase 3 page merge: Categories and Maintenance each have one page now,
     * /operations/categories and /operations/maintenance. The old admin URLs
     * redirect there and keep any flash message. To undo, revert the
     * "Phase 3 merge duplicate pages" commit (see docs/CHANGELOG.md).
     */
    Route::get('/admin/categories', function (): RedirectResponse {
        session()->reflash();

        return to_route('operations.categories');
    })->name('admin.categories');
    Route::get('/admin/locations', [ManagementController::class, 'index'])
        ->defaults('section', 'locations')
        ->name('admin.locations');
    Route::get('/admin/departments', [ManagementController::class, 'index'])
        ->defaults('section', 'departments')
        ->name('admin.departments');
    Route::get('/admin/users', [ManagementController::class, 'index'])
        ->defaults('section', 'users')
        ->name('admin.users');
    Route::get('/admin/users/import-template', [ManagementController::class, 'employeeImportTemplate'])->name('admin.users.import-template');
    Route::get('/admin/maintenance', function (): RedirectResponse {
        session()->reflash();

        return to_route('operations.maintenance');
    })->name('admin.maintenance');
    Route::get('/admin/settings', [ManagementController::class, 'index'])
        ->defaults('section', 'settings')
        ->name('admin.settings');
    Route::post('/admin/categories', [ManagementController::class, 'storeCategory'])->name('admin.categories.store');
    Route::put('/admin/categories/{category}', [ManagementController::class, 'updateCategory'])->name('admin.categories.update');
    Route::delete('/admin/categories/{category}', [ManagementController::class, 'destroyCategory'])->name('admin.categories.destroy');
    Route::post('/admin/locations', [ManagementController::class, 'storeLocation'])->name('admin.locations.store');
    Route::put('/admin/locations/{location}', [ManagementController::class, 'updateLocation'])->name('admin.locations.update');
    Route::delete('/admin/locations/{location}', [ManagementController::class, 'destroyLocation'])->name('admin.locations.destroy');
    Route::post('/admin/departments', [ManagementController::class, 'storeDepartment'])->name('admin.departments.store');
    Route::put('/admin/departments/{department}', [ManagementController::class, 'updateDepartment'])->name('admin.departments.update');
    Route::delete('/admin/departments/{department}', [ManagementController::class, 'destroyDepartment'])->name('admin.departments.destroy');
    Route::put('/admin/users/{user}', [ManagementController::class, 'updateUser'])->name('admin.users.update');
    Route::delete('/admin/users/{user}', [ManagementController::class, 'destroyUser'])->name('admin.users.destroy');
    Route::post('/admin/maintenance', [ManagementController::class, 'storeMaintenance'])->name('admin.maintenance.store');
    Route::post('/admin/users', [ManagementController::class, 'storeUser'])->name('admin.users.store');
    Route::post('/admin/users/import', [ManagementController::class, 'importEmployees'])->name('admin.users.import');
    Route::put('/admin/settings', [ManagementController::class, 'updateSettings'])->name('admin.settings.update');
});

Route::middleware(['auth', 'role:admin,asset_controller'])->get('/operations/analytics', ReportsDashboardController::class)
    ->name('operations.analytics');

Route::middleware(['auth', 'role:admin,asset_controller,manager,department_manager,it_technician,hr_admin_staff,finance_officer,employee'])
    ->get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs');

Route::middleware(['auth', 'role:manager,department_manager'])->group(function (): void {
    Route::get('/manager', ManagerDashboardController::class)->name('manager.dashboard');
});

Route::middleware('auth')->get('/account', AccountController::class)->name('account');

Route::middleware(['auth', 'role:asset_controller'])->group(function (): void {
    Route::get('/asset-controller', [AssetOperationsController::class, 'assetControllerDashboard'])
        ->name('asset-controller.dashboard');
    Route::put('/asset-controller/profile', [ProfileController::class, 'updateProfile'])->name('asset-controller.profile.update');
    Route::put('/asset-controller/password', [ProfileController::class, 'updatePassword'])->name('asset-controller.password.update');
});

Route::middleware(['auth', 'role:management_viewer'])->prefix('viewer')->name('viewer.')->group(function (): void {
    Route::get('/', [ViewerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/assets', [ViewerDashboardController::class, 'index'])->defaults('page', 'assets')->name('assets');
    Route::get('/breakdown', [ViewerDashboardController::class, 'index'])->defaults('page', 'breakdown')->name('breakdown');
    Route::get('/assets/{asset}', [ViewerDashboardController::class, 'show'])->name('assets.show');
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update');
});

Route::middleware(['auth', 'role:admin,asset_controller'])->prefix('operations/purchases/import')->name('operations.purchases.')->group(function (): void {
    Route::get('/', [PurchaseCsvImportController::class, 'index'])->name('import');
    Route::get('/template', [PurchaseCsvImportController::class, 'template'])->name('import.template');
    Route::post('/preview', [PurchaseCsvImportController::class, 'preview'])->name('import.preview');
    Route::post('/confirm', [PurchaseCsvImportController::class, 'confirm'])->name('import.confirm');
    Route::get('/{token}/failed', [PurchaseCsvImportController::class, 'failedRows'])->whereUuid('token')->name('import.failed');
});

Route::middleware(['auth', 'role:it_technician'])->prefix('it-technician')->name('it.')->group(function (): void {
    Route::get('/', [ItTechnicianDashboardController::class, 'index'])->name('dashboard');
    Route::get('/assets', [ItTechnicianDashboardController::class, 'index'])->defaults('page', 'assets')->name('assets');
    Route::get('/inspections', [ItTechnicianDashboardController::class, 'index'])->defaults('page', 'inspections')->name('inspections');
    Route::get('/assets/{asset}', [ItTechnicianDashboardController::class, 'showAsset'])->name('assets.show');
    Route::post('/assets/{asset}/inspections', [ItTechnicianDashboardController::class, 'storeInspection'])
        ->name('inspections.store');
    Route::get('/reports', [ItTechnicianDashboardController::class, 'reports'])->name('reports');
    Route::get('/reports/export', [ItTechnicianDashboardController::class, 'exportReport'])->name('reports.export');
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update');
});

Route::middleware(['auth', 'role:admin,asset_controller'])->prefix('operations')->name('operations.')->group(function (): void {
    Route::get('/assets', [AssetOperationsController::class, 'assetRegistry'])->name('assets');
    Route::get('/assets/create', [AssetOperationsController::class, 'createAsset'])->name('assets.create');
    Route::get('/stock-by-model', [AssetOperationsController::class, 'stockByModel'])->name('stock-by-model');
    Route::post('/assets', [AssetOperationsController::class, 'storeAsset'])->name('assets.store');
    Route::put('/assets/{asset}', [AssetOperationsController::class, 'updateAsset'])->name('assets.update');
    Route::get('/categories', [AssetOperationsController::class, 'categories'])->name('categories');
});

// Personal asset workspace for staff roles outside Admin and Asset Controller.
Route::middleware(['auth', 'role:manager,employee,department_manager,it_technician,hr_admin_staff,management_viewer,finance_officer'])->group(function (): void {
    Route::get('/employee', [AssetOperationsController::class, 'employeeDashboard'])->name('employee.dashboard');
    Route::get('/employee/assets', [AssetOperationsController::class, 'employeeAssets'])->name('employee.assets');
    Route::post('/employee/transfers', [AssetOperationsController::class, 'storeTransfer'])->name('employee.transfers.store');
});

Route::middleware(['auth', 'role:employee'])->group(function (): void {
    Route::get('/employee/asset-requests', [AssetOperationsController::class, 'index'])
        ->defaults('section', 'my-requests')->name('employee.requests');
    Route::get('/employee/asset-requests/{assetRequest}', [AssetOperationsController::class, 'showRequest'])
        ->name('employee.requests.show');
    Route::get('/employee/maintenance-requests/{maintenanceRecord}', [AssetOperationsController::class, 'showMaintenance'])
        ->name('employee.maintenance.show');
    Route::post('/employee/asset-requests', [AssetOperationsController::class, 'storeRequest'])
        ->name('employee.requests.store');
    Route::post('/employee/returns', [AssetOperationsController::class, 'storeEmployeeReturn'])
        ->name('employee.returns.store');
    // Phase 10: an employee reports a problem with an asset they hold; it goes to Admin / the Asset Controller.
    Route::post('/employee/maintenance-reports', [MaintenanceWorkflowController::class, 'report'])
        ->name('employee.maintenance.report');
    Route::put('/employee/asset-requests/{assetRequest}', [AssetOperationsController::class, 'updateOwnRequest'])
        ->name('employee.requests.update');
    Route::get('/employee/notifications', [AssetOperationsController::class, 'index'])
        ->defaults('section', 'notifications')->name('employee.notifications');
    Route::post('/employee/notifications/{notification}/read', [AssetOperationsController::class, 'markNotificationRead'])
        ->name('employee.notifications.read');
    Route::delete('/employee/notifications/{notification}', [AssetOperationsController::class, 'destroyOwnNotification'])
        ->name('employee.notifications.destroy');
    Route::post('/employee/notifications/read-all', [AssetOperationsController::class, 'markAllNotificationsRead'])
        ->name('employee.notifications.read-all');
});

Route::middleware(['auth', 'role:admin,manager,asset_controller,department_manager,it_technician,hr_admin_staff,management_viewer,finance_officer'])->prefix('operations')->name('operations.')->group(function (): void {
    // Phase 11: transfers and requests are tabs on the Asset operations page (assignments).
    foreach (['transfers', 'requests'] as $section) {
        Route::get("/{$section}", [AssetOperationsController::class, 'openOperationsTab'])
            ->defaults('section', $section)->name($section);
    }
    Route::get('/purchases/create', [AssetOperationsController::class, 'createPurchase'])->name('purchases.create');
    Route::get('/purchases/{purchaseMaster}', [AssetOperationsController::class, 'showPurchase'])->whereNumber('purchaseMaster')->name('purchases.show');
    foreach (['assignments', 'status', 'history', 'reports', 'purchases', 'verification', 'disposals', 'notifications', 'maintenance', 'people'] as $section) {
        Route::get("/{$section}", [AssetOperationsController::class, 'index'])
            ->defaults('section', $section)->name($section);
    }
    Route::get('/requests/{assetRequest}', [AssetOperationsController::class, 'showRequest'])->name('requests.show');
    Route::get('/my-requests', [AssetOperationsController::class, 'index'])
        ->defaults('section', 'my-requests')->name('my-requests');
    Route::post('/my-maintenance', [MaintenanceWorkflowController::class, 'report'])->name('my-maintenance.store');
    Route::post('/my-requests', [AssetOperationsController::class, 'storeRequest'])->name('my-requests.store');
    Route::put('/my-requests/{assetRequest}', [AssetOperationsController::class, 'updateOwnRequest'])->name('my-requests.update');
    /*
     * Phase 3 page merge: Returns live on the Assignments page (#returns).
     * The old URL redirects there and keeps any flash message.
     */
    Route::get('/returns', function (): RedirectResponse {
        session()->reflash();

        return redirect()->to(route('operations.assignments').(auth()->user()->role?->slug === \App\Models\User::ROLE_ADMIN ? '#return-history' : '#returns'));
    })->name('returns');
    Route::post('/assignments', [AssetOperationsController::class, 'storeAssignment'])->name('assignments.store');
    Route::post('/returns/{assignment}', [AssetOperationsController::class, 'storeReturn'])->name('returns.store');
    // Phase 10: return from the asset register (the form sends the asset).
    Route::post('/returns', [AssetOperationsController::class, 'storeReturnForAsset'])->name('returns.store-for-asset');
    Route::post('/transfers', [AssetOperationsController::class, 'storeTransfer'])->name('transfers.store');
    Route::put('/assets/{asset}/status', [AssetOperationsController::class, 'updateStatus'])->name('status.update');
    Route::put('/requests/{assetRequest}', [AssetOperationsController::class, 'reviewRequest'])->name('requests.review');
    Route::post('/requests/{assetRequest}/fulfill', [AssetOperationsController::class, 'fulfillRequest'])->name('requests.fulfill');
    Route::post('/purchases', [AssetOperationsController::class, 'storePurchase'])->name('purchases.store');
    Route::post('/verification', [AssetOperationsController::class, 'storeVerification'])->name('verification.store');
    Route::post('/disposals', [AssetOperationsController::class, 'storeDisposal'])->name('disposals.store');
    Route::post('/notifications/{notification}/read', [AssetOperationsController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [AssetOperationsController::class, 'markAllNotificationsRead'])->name('notifications.read-all');
    Route::put('/records/{type}/{record}', [AssetOperationsController::class, 'updateRecord'])
        ->whereIn('type', ['assignment', 'return', 'transfer', 'purchase', 'verification', 'disposal'])
        ->whereNumber('record')->name('records.update');
    Route::delete('/records/{type}/{record}', [AssetOperationsController::class, 'destroyRecord'])
        ->whereIn('type', ['assignment', 'return', 'transfer', 'purchase', 'verification', 'disposal', 'maintenance', 'notification'])
        ->where('record', '[A-Za-z0-9-]+')->name('records.destroy');
    Route::post('/maintenance', [ManagementController::class, 'storeMaintenance'])->name('maintenance.store');
    Route::put('/maintenance/{maintenanceRecord}', [ManagementController::class, 'updateMaintenance'])->name('maintenance.update');
    Route::put('/maintenance/{maintenanceRecord}/approve', [MaintenanceWorkflowController::class, 'approve'])->name('maintenance.approve');
    Route::put('/maintenance/{maintenanceRecord}/send-to-it', [MaintenanceWorkflowController::class, 'sendToIt'])->name('maintenance.send');
    Route::put('/maintenance/{maintenanceRecord}/reject', [MaintenanceWorkflowController::class, 'reject'])->name('maintenance.reject');
    Route::put('/maintenance/{maintenanceRecord}/confirm-receipt', [MaintenanceWorkflowController::class, 'confirmReceipt'])->name('maintenance.confirm-receipt');
});

// The maintenance list is always scoped to the signed-in reporter. Employees use
// this read-only page to follow requests they submitted from their dashboard.
Route::middleware(['auth', 'role:admin,manager,asset_controller,department_manager,it_technician,hr_admin_staff,management_viewer,finance_officer,employee'])
    ->get('/operations/my-maintenance', [AssetOperationsController::class, 'index'])
    ->defaults('section', 'my-maintenance')->name('operations.my-maintenance');
Route::middleware(['auth', 'role:admin,manager,asset_controller,department_manager,it_technician,hr_admin_staff,management_viewer,finance_officer,employee'])
    ->get('/operations/maintenance/{maintenanceRecord}', [AssetOperationsController::class, 'showMaintenance'])
    ->name('operations.maintenance.show');
Route::middleware(['auth', 'role:admin,manager,asset_controller,department_manager,it_technician,hr_admin_staff,management_viewer,finance_officer,employee'])
    ->get('/operations/attachments/{type}/{id}', [AssetOperationsController::class, 'downloadAttachment'])
    ->whereIn('type', ['invoice', 'maintenance', 'return-request'])->name('operations.attachments.download');
