<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Maintenance\NotifyMaintenanceParticipants;
use App\Actions\Maintenance\OpenMaintenanceRequest;
use App\Http\Controllers\Controller;
use App\Mail\EmployeeAccountCredentials;
use App\Models\Asset;
use App\Models\AssetActivity;
use App\Models\AssetAssignment;
use App\Models\AssetStatusHistory;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceHistory;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AssetOperationNotification;
use App\Support\MyanmarPhoneNumber;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Support\InitialEmployeePassword;
use RuntimeException;

class ManagementController extends Controller
{
    public function index(Request $request, string $section = 'categories'): View
    {
        $pageTitles = [
            'categories' => 'Items',
            'locations' => 'Locations',
            'departments' => 'Departments',
            'users' => 'Users',
            'maintenance' => 'Maintenance',
            'settings' => 'Settings',
        ];

        abort_unless(isset($pageTitles[$section]), 404);

        $userFilters = $section === 'users' ? $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'access' => ['nullable', Rule::in(['active', 'inactive'])],
        ]) : [];

        $data = match ($section) {
            'categories' => [
                'categories' => Category::query()->withCount('assets')->orderBy('name')->get(),
            ],
            'locations' => [
                'locations' => Location::query()->withCount('assets')->orderBy('name')->get(),
            ],
            'departments' => [
                'departments' => Department::query()->withCount('employees')->withAssignmentCount()->orderBy('name')->get(),
            ],
            'users' => [
                'users' => User::query()->with(['role', 'employee.department'])
                    ->when($userFilters['q'] ?? null, function ($query, string $term): void {
                        $like = '%'.mb_strtolower($term).'%';
                        $query->where(fn ($matches) => $matches
                            ->whereRaw('LOWER(users.name) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(users.email) LIKE ?', [$like])
                            ->orWhereHas('employee', fn ($employee) => $employee->whereRaw('LOWER(employee_code) LIKE ?', [$like])));
                    })
                    ->when($userFilters['role_id'] ?? null, fn ($query, int $id) => $query->where('role_id', $id))
                    ->when($userFilters['department_id'] ?? null, fn ($query, int $id) => $query->whereHas('employee', fn ($employee) => $employee->where('department_id', $id)))
                    ->when($userFilters['access'] ?? null, fn ($query, string $access) => $query->where('is_active', $access === 'active'))
                    ->orderBy('name')->get(),
                'userFilters' => $userFilters,
                'roles' => Role::query()->orderBy('name')->get(),
                'departments' => Department::query()->orderBy('name')->get(),
            ],
            'maintenance' => [
                'assets' => Asset::query()->orderBy('asset_code')->get(),
                'maintenanceRecords' => MaintenanceRecord::query()
                    ->with(['asset', 'assignedTo'])
                    ->latest('reported_at')
                    ->get(),
                'technicians' => User::query()->where('is_active', true)->orderBy('name')->get(),
            ],
            'settings' => [
                'settings' => CompanySetting::query()->firstOrCreate(['id' => 1]),
            ],
        };

        return view('admin.management', [
            ...$data,
            'section' => $section,
            'pageTitle' => $pageTitles[$section],
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:items,name', $this->categoryNameIsNew()],
        ]);

        Category::query()->create([
            'name' => $validated['name'],
            'code' => $this->categoryCodeFor($validated['name']),
        ]);

        return $this->backTo('categories', 'Item created.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('items', 'name')->ignore($category->id), $this->categoryNameIsNew($category)],
            'is_active' => ['required', 'boolean'],
        ]);

        $category->update($validated);

        return $this->backTo('categories', 'Item updated.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        $category->update(['is_active' => false]);

        return $this->backTo('categories', 'Item deleted from active use. Existing asset records were retained.');
    }

    private function categoryCodeFor(string $name): string
    {
        $base = Str::upper(Str::slug($name, '-')) ?: 'CATEGORY';
        $code = $base;
        $suffix = 2;

        while (Category::query()->where('code', $code)->exists()) {
            $code = $base.'-'.$suffix++;
        }

        return $code;
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', Rule::exists('departments', 'id')],
        ]);

        Location::query()->create($validated);

        return $this->backTo('locations', 'Location created.');
    }

    public function updateLocation(Request $request, Location $location): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->orWhere('id', $location->department_id ?? 0)),
            ],
            'is_active' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($location, $validated): void {
            $location = Location::query()->lockForUpdate()->findOrFail($location->id);
            $departmentChanged = array_key_exists('department_id', $validated)
                && (int) ($validated['department_id'] ?? 0) !== (int) $location->department_id;
            $deactivating = $location->is_active && ! (bool) $validated['is_active'];
            if (($departmentChanged || $deactivating) && ($reason = $this->locationCurrentUseIssue($location))) {
                $field = $deactivating ? 'is_active' : 'department_id';
                throw ValidationException::withMessages([$field => $reason]);
            }

            if ($deactivating) {
                $location->employees()->update(['location_id' => null]);
            }
            $location->update($validated);
        });

        return $this->backTo('locations', 'Location updated.');
    }

    public function destroyLocation(Location $location): RedirectResponse
    {
        DB::transaction(function () use ($location): void {
            $location = Location::query()->lockForUpdate()->findOrFail($location->id);
            if ($location->is_active && ($reason = $this->locationCurrentUseIssue($location))) {
                throw ValidationException::withMessages(['is_active' => $reason]);
            }
            $location->employees()->update(['location_id' => null]);
            $location->update(['is_active' => false]);
        });

        return $this->backTo('locations', 'Location deleted from active use. Existing asset records were retained.');
    }

    private function locationCurrentUseIssue(Location $location): ?string
    {
        if ($location->assets()->where('status', 'assigned')->exists()) {
            return 'Move or return the assigned assets before deactivating this location or changing its department.';
        }
        if ($location->assetAssignments()->whereNull('closed_at')->exists()) {
            return 'Close or transfer the active location assignments first.';
        }
        if ($location->employees()->where('employment_status', 'active')->whereNull('department_id')->exists()) {
            return 'Assign a department to employees linked to this location first.';
        }
        if ($location->storedConsumables()->exists()) {
            return 'Move the consumable stock to another location first.';
        }
        if ($location->children()->where('is_active', true)->exists()) {
            return 'Move or deactivate the child locations first.';
        }

        return null;
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:departments,name'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        Department::query()->create([
            ...$validated,
            'code' => $this->uniqueCodeFor(Department::class, $validated['name']),
        ]);

        return $this->backTo('departments', 'Department created.');
    }

    public function updateDepartment(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('departments', 'name')->ignore($department->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($department, $validated): void {
            $department = Department::query()->lockForUpdate()->findOrFail($department->id);
            if ($department->is_active && ! (bool) $validated['is_active'] && $this->departmentHasActiveReferences($department)) {
                throw ValidationException::withMessages([
                    'is_active' => 'Reassign active employees and locations before deactivating this department.',
                ]);
            }

            $department->update($validated);
        });

        return $this->backTo('departments', 'Department updated.');
    }

    public function destroyDepartment(Department $department): RedirectResponse
    {
        DB::transaction(function () use ($department): void {
            $department = Department::query()->lockForUpdate()->findOrFail($department->id);
            if ($department->is_active && $this->departmentHasActiveReferences($department)) {
                throw ValidationException::withMessages([
                    'is_active' => 'Reassign active employees and locations before deactivating this department.',
                ]);
            }
            $department->update(['is_active' => false]);
        });

        return $this->backTo('departments', 'Department deactivated. Existing employee and assignment records were retained.');
    }

    private function departmentHasActiveReferences(Department $department): bool
    {
        return $department->employees()->where('employment_status', 'active')->exists()
            || $department->locations()->where('is_active', true)->exists();
    }

    private function uniqueCodeFor(string $model, string $name): string
    {
        $base = Str::upper(Str::slug($name, '-')) ?: 'RECORD';
        $code = $base;
        $suffix = 2;

        while ($model::query()->where('code', $code)->exists()) {
            $code = $base.'-'.$suffix++;
        }

        return $code;
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        if ($request->exists('employee_code')) {
            $request->merge(['employee_code' => mb_strtoupper(trim((string) $request->input('employee_code')))]);
        }
        $phoneProvided = $request->exists('phone');
        $phone = trim((string) $request->input('phone', ''));
        $request->merge([
            'phone' => $phone === '' ? null : (MyanmarPhoneNumber::normalize($phone) ?? $phone),
        ]);
        if ($request->exists('email')) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        }
        $validated = $request->validate([
            // Optional in the request; when sent, the same rules as "Add user" (a unique Gmail address).
            'email' => ['sometimes', 'required', 'email', 'max:255', 'ends_with:@gmail.com', Rule::unique('users', 'email')->ignore($user->id)],
            'employee_code' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('employees', 'employee_code')->ignore($user->employee?->id)],
            'employment_status' => ['sometimes', 'required', Rule::in(['active', 'inactive'])],
            'role_id' => ['required', 'exists:roles,id'],
            'is_active' => ['required', 'boolean'],
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->orWhere('id', $user->employee?->department_id ?? 0)),
            ],
            'location_id' => [
                'nullable',
                Rule::exists('locations', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->orWhere('id', $user->employee?->location_id ?? 0)),
            ],
            'phone' => [
                'nullable',
                'regex:/^\+959[2-9]\d{6,8}$/',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
        ]);

        $isActive = (bool) $validated['is_active'];
        $newRoleSlug = Role::query()->whereKey($validated['role_id'])->value('slug');

        if ($user->is($request->user()) && (! $isActive || $user->role_id != $validated['role_id'])) {
            return $this->backTo('users', 'You cannot deactivate your own account or change your own role.');
        }

        DB::transaction(function () use ($validated, $user, $phoneProvided, $isActive, $newRoleSlug): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $previousIsActive = $user->is_active;
            $previousRoleId = $user->role_id;
            $previousEmail = $user->email;
            $emailChanged = isset($validated['email']) && $validated['email'] !== $previousEmail;
            $wasActiveAdmin = $user->is_active && $user->role?->slug === User::ROLE_ADMIN;
            $willBeActiveAdmin = $isActive && $newRoleSlug === User::ROLE_ADMIN;
            $willHaveEmployeeProfile = $newRoleSlug !== User::ROLE_ADMIN;

            if ($wasActiveAdmin && ! $willBeActiveAdmin) {
                $activeAdmins = User::query()
                    ->where('is_active', true)
                    ->whereHas('role', fn ($query) => $query->where('slug', User::ROLE_ADMIN))
                    ->count();

                abort_if($activeAdmins <= 1, 422, 'At least one active administrator account must remain.');
            }
            if ($previousIsActive && ! $isActive) {
                $this->ensureHoldsNoAssets($user);
            }
            $this->ensureNoActiveMaintenanceAssignments(
                $user,
                $isActive,
                $newRoleSlug,
                $isActive ? 'role_id' : 'is_active',
            );

            if (array_key_exists('department_id', $validated)) {
                $employee = Employee::query()->where('user_id', $user->id)->first();
                $departmentChanged = $employee
                    && (int) ($validated['department_id'] ?? 0) !== (int) $employee->department_id;
                if ($departmentChanged && (
                    Asset::query()->where('current_employee_id', $employee->id)->exists()
                    || AssetAssignment::query()->where('employee_id', $employee->id)->whereNull('closed_at')->exists()
                )) {
                    throw ValidationException::withMessages([
                        'department_id' => "Return or transfer the employee's currently assigned assets before changing departments.",
                    ]);
                }
            }

            $userFields = [
                'role_id' => $validated['role_id'],
                'is_active' => $isActive,
            ];
            if ($phoneProvided) {
                $userFields['phone'] = $validated['phone'] ?? null;
            }
            if ($emailChanged) {
                $userFields['email'] = $validated['email'];
            }
            $user->update($userFields);
            if ($emailChanged) {
                // A reset link sent to the old address must stop working.
                DB::table(config('auth.passwords.users.table'))->where('email', $previousEmail)->delete();
                Employee::query()->where('user_id', $user->id)->update(['email' => $validated['email']]);
            }
            if ($willHaveEmployeeProfile) {
                $profile = Employee::createForUser($user);
                $profileFields = array_intersect_key($validated, array_flip(['employee_code', 'employment_status']));
                if (array_key_exists('department_id', $validated)) {
                    $profileFields['department_id'] = $validated['department_id'];
                }
                if (array_key_exists('location_id', $validated)) {
                    $profileFields['location_id'] = $validated['location_id'];
                }
                if ($phoneProvided) {
                    $profileFields['phone'] = $validated['phone'] ?? null;
                }
                if ($profileFields !== []) {
                    $profile->update($profileFields);
                }
            }
            if ($emailChanged) {
                $user->notify(new AssetOperationNotification(
                    'account_access',
                    'Sign-in Gmail changed',
                    "An administrator changed your sign-in Gmail from {$previousEmail} to {$user->email}. Use the new address to sign in.",
                    route('account'),
                    ['previous_email' => $previousEmail, 'email' => $user->email],
                ));
            }
            if ($previousIsActive !== $isActive || (int) $previousRoleId !== (int) $validated['role_id']) {
                $message = $isActive
                    ? "Your account is active. Your assigned role is {$newRoleSlug}."
                    : 'Your account has been disabled by an administrator.';
                $user->unsetRelation('role');
                $user->notify(new AssetOperationNotification(
                    'account_access',
                    'Account access updated',
                    $message,
                    $isActive && $user->dashboardRoute() ? route($user->dashboardRoute()) : route('login'),
                    ['is_active' => $isActive, 'role' => $newRoleSlug],
                ));
            }
        });

        return $this->backTo('users', 'User access updated.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);
        $phone = trim((string) $request->input('phone', ''));
        $request->merge([
            'phone' => $phone === '' ? null : (MyanmarPhoneNumber::normalize($phone) ?? $phone),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'ends_with:@gmail.com', 'unique:users,email'],
            'phone' => ['nullable', 'regex:/^\\+959[2-9]\\d{6,8}$/', 'unique:users,phone'],
            'role_id' => ['required', 'exists:roles,id'],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('is_active', true)],
            'location_id' => ['nullable', Rule::exists('locations', 'id')->where('is_active', true)],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        DB::transaction(function () use ($validated): void {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'role_id' => $validated['role_id'],
                'is_active' => true,
            ]);

            if (Role::query()->whereKey($validated['role_id'])->value('slug') !== User::ROLE_ADMIN) {
                $profile = Employee::createForUser($user);
                $profile->update([
                    'department_id' => $validated['department_id'] ?? null,
                    'location_id' => $validated['location_id'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                ]);
            }
        });

        return $this->backTo('users', 'User account created.');
    }

    public function importEmployees(Request $request, \App\Support\EmployeeSpreadsheetReader $reader): RedirectResponse
    {
        $validated = $request->validate([
            'employee_file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
        ]);

        try {
            $rows = $reader->rows($validated['employee_file']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['employee_file' => $exception->getMessage()]);
        }

        $employeeRole = Role::query()->where('slug', User::ROLE_EMPLOYEE)->first();
        if (! $employeeRole) {
            return back()->withErrors(['employee_file' => 'The Employee role is missing. Run the role seeder before importing.']);
        }

        $departments = Department::query()->where('is_active', true)->get()
            ->keyBy(fn (Department $department) => mb_strtolower(trim($department->name)));
        $errors = [];
        $seenCodes = [];
        $seenEmails = [];
        $seenPhones = [];
        $prepared = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $errorsBeforeRow = count($errors);
            $code = mb_strtoupper(trim($row['employee_code'] ?? ''));
            $firstName = trim($row['first_name'] ?? '');
            $lastName = trim($row['last_name'] ?? '');
            $email = mb_strtolower(trim($row['email'] ?? ''));
            $phoneInput = trim($row['phone'] ?? '');
            $phone = $phoneInput === '' ? null : (MyanmarPhoneNumber::normalize($phoneInput) ?? $phoneInput);
            $departmentName = mb_strtolower(trim($row['department'] ?? ''));
            $department = $departmentName === '' ? null : $departments->get($departmentName);

            if ($code === '' || strlen($code) > 255) $errors[] = "Row {$line}: employee_code is required and must be under 256 characters.";
            if ($firstName === '' || strlen($firstName) > 255) $errors[] = "Row {$line}: first_name is required and must be under 256 characters.";
            if ($lastName === '' || strlen($lastName) > 255) $errors[] = "Row {$line}: last_name is required and must be under 256 characters.";
            if (strlen(trim($firstName.' '.$lastName)) > 255) $errors[] = "Row {$line}: first_name and last_name together must be under 256 characters.";
            if (strlen(trim($row['job_title'] ?? '')) > 255) $errors[] = "Row {$line}: job_title must be under 256 characters.";
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! str_ends_with($email, '@gmail.com')) $errors[] = "Row {$line}: email must be a valid Gmail address.";
            if ($phone !== null && ! preg_match('/^\\+959[2-9]\\d{6,8}$/', $phone)) $errors[] = "Row {$line}: phone must be a valid Myanmar mobile number.";
            if ($departmentName !== '' && ! $department) $errors[] = "Row {$line}: department '{$row['department']}' was not found or is inactive.";

            if ($code !== '') {
                if (isset($seenCodes[$code]) || Employee::query()->where('employee_code', $code)->exists()) $errors[] = "Row {$line}: employee_code '{$code}' already exists.";
                $seenCodes[$code] = true;
            }
            if ($email !== '') {
                if (isset($seenEmails[$email]) || User::query()->where('email', $email)->exists()
                    || Employee::query()->where('email', $email)->exists()) $errors[] = "Row {$line}: email '{$email}' already exists.";
                $seenEmails[$email] = true;
            }
            if ($phone !== null) {
                if (isset($seenPhones[$phone]) || User::query()->where('phone', $phone)->exists()) $errors[] = "Row {$line}: phone '{$phone}' already exists.";
                $seenPhones[$phone] = true;
            }

            if (count($errors) === $errorsBeforeRow) {
                $prepared[] = compact('line', 'code', 'firstName', 'lastName', 'email', 'phone', 'department') + [
                    'jobTitle' => trim($row['job_title'] ?? '') ?: null,
                ];
            }
        }

        $mailer = (string) config('mail.default');
        if (! $this->canEmailInitialCredentials($mailer)) {
            foreach ($prepared as $employee) {
                $errors[] = "Row {$employee['line']}: no safe email delivery transport is configured; no account was created.";
            }
            $prepared = [];
        }

        $created = 0;
        foreach ($prepared as $employee) {
            $password = InitialEmployeePassword::generate();

            try {
                DB::transaction(function () use ($employee, $employeeRole, $password, $mailer): void {
                $name = trim($employee['firstName'].' '.$employee['lastName']);
                $user = User::query()->create([
                    'name' => $name,
                    'email' => $employee['email'],
                    'phone' => $employee['phone'],
                    'password' => $password,
                    'role_id' => $employeeRole->id,
                    'is_active' => true,
                    'must_change_password' => true,
                ]);
                Employee::query()->create([
                    'user_id' => $user->id,
                    'department_id' => $employee['department']?->id,
                    'employee_code' => $employee['code'],
                    'first_name' => $employee['firstName'],
                    'last_name' => $employee['lastName'],
                    'email' => $employee['email'],
                    'phone' => $employee['phone'],
                    'job_title' => $employee['jobTitle'],
                    'employment_status' => 'active',
                ]);
                Mail::mailer($mailer)->to($employee['email'], $name)->send(new EmployeeAccountCredentials(
                    employeeName: $name,
                    email: $employee['email'],
                    defaultPassword: $password,
                    loginUrl: route('login'),
                ));
                });
                $created++;
            } catch (\Throwable) {
                // Do not log mail exceptions: they may contain the credential message body.
                $errors[] = "Row {$employee['line']}: account creation or credential email failed; no account was created.";
            }
            unset($password);
        }

        $summary = [
            'total' => count($rows),
            'created' => $created,
            'failed' => count($errors),
        ];

        return $this->backTo('users', "Import finished: {$summary['total']} employees processed, {$summary['created']} accounts created, {$summary['failed']} failed.")
            ->with('import_failures', $errors);
    }

    private function canEmailInitialCredentials(string $mailer, array $visited = []): bool
    {
        if (isset($visited[$mailer])) return false;
        $visited[$mailer] = true;
        $config = config("mail.mailers.{$mailer}");
        $transport = $config['transport'] ?? null;
        if (in_array($transport, ['log', 'array'], true)) return false;
        if ($transport === 'smtp'
            && ! in_array(strtolower((string) ($config['scheme'] ?? '')), ['tls', 'smtps', 'ssl'], true)
            && ! in_array((int) ($config['port'] ?? 0), [465, 587], true)) return false;
        if ($transport === 'failover') {
            $mailers = $config['mailers'] ?? [];
            return $mailers !== [] && collect($mailers)->every(fn (string $child) => $this->canEmailInitialCredentials($child, $visited));
        }

        return is_string($transport) && $transport !== '';
    }

    public function employeeImportTemplate(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, ['employee_code', 'first_name', 'last_name', 'email', 'phone', 'department', 'job_title']);
            fputcsv($output, ['EMP-0001', 'Aye', 'Min', 'aye.min@gmail.com', '', 'Finance', 'Finance Officer']);
            fclose($output);
        }, 'employee-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isNot($request->user()), 422, 'You cannot deactivate your own account.');

        DB::transaction(function () use ($user): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($user->is_active && $user->role?->slug === User::ROLE_ADMIN) {
                $activeAdmins = User::query()
                    ->where('is_active', true)
                    ->whereHas('role', fn ($query) => $query->where('slug', User::ROLE_ADMIN))
                    ->count();

                abort_if($activeAdmins <= 1, 422, 'At least one active administrator account must remain.');
            }
            if ($user->is_active) {
                $this->ensureHoldsNoAssets($user);
                $this->ensureNoActiveMaintenanceAssignments($user, false, $user->role?->slug, 'is_active');
            }

            $user->update(['is_active' => false]);
        });

        return $this->backTo('users', 'User account deactivated.');
    }

    /**
     * A person who still holds company assets cannot be deactivated: the
     * assets would stay assigned to someone who can no longer sign in.
     */
    private function ensureHoldsNoAssets(User $user): void
    {
        $heldAssetCodes = Asset::query()
            ->whereHas('currentEmployee', fn ($query) => $query->where('user_id', $user->id))
            ->orderBy('asset_code')->pluck('asset_code');

        if ($heldAssetCodes->isNotEmpty()) {
            throw ValidationException::withMessages([
                'is_active' => "{$user->name} still holds {$heldAssetCodes->count()} ".Str::plural('asset', $heldAssetCodes->count())
                    .' ('.$heldAssetCodes->take(5)->implode(', ').($heldAssetCodes->count() > 5 ? ', ...' : '')
                    .'). Record their return or transfer the assets first, then deactivate the account.',
            ]);
        }
    }

    private function ensureNoActiveMaintenanceAssignments(
        User $user,
        bool $willBeActive,
        ?string $newRoleSlug,
        string $field,
    ): void
    {
        $hasActiveMaintenance = MaintenanceRecord::query()
            ->where('assigned_to_user_id', $user->id)
            ->whereIn('status', MaintenanceRecord::AT_IT)
            ->exists();
        if ($hasActiveMaintenance && (! $willBeActive || $newRoleSlug !== User::ROLE_IT_TECHNICIAN)) {
            throw ValidationException::withMessages([
                $field => 'Reassign or complete the active maintenance tasks before deactivating this account or changing its role.',
            ]);
        }
    }

    public function storeMaintenance(Request $request, OpenMaintenanceRequest $openMaintenanceRequest): RedirectResponse
    {
        abort_unless(in_array($request->user()->role?->slug, [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER], true), 403);
        $validated = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'description' => ['required', 'string', 'max:5000'],
            'problem_type' => ['nullable', Rule::in(array_keys(MaintenanceRecord::PROBLEM_TYPES))],
            'assigned_to_user_id' => ['required', Rule::exists('users', 'id')->where('is_active', true)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        DB::transaction(function () use ($validated, $request, $openMaintenanceRequest): void {
            $asset = Asset::query()->lockForUpdate()->findOrFail($validated['asset_id']);
            abort_if($asset->status === 'disposed', 422, 'This asset has been disposed.');
            abort_if(MaintenanceRecord::query()->where('asset_id', $asset->id)->open()->exists(), 422,
                'This asset already has an open repair request or reported problem.');
            $technician = User::query()->whereKey($validated['assigned_to_user_id'])
                ->where('is_active', true)
                ->whereHas('role', fn ($query) => $query->where('slug', User::ROLE_IT_TECHNICIAN))
                ->first();
            abort_unless($technician, 422, 'Select an active IT staff member.');
            $record = $openMaintenanceRequest->handle(
                $asset,
                $request->user(),
                $validated['description'],
                technicianId: (int) $technician->id,
            );
            $record->update(['problem_type' => $validated['problem_type'] ?? null]);
            if ($request->hasFile('photo')) {
                $record->update(['attachment_path' => $request->file('photo')->store('maintenance-photos', 'local')]);
            }
        });

        return $this->afterMaintenance($request, 'Maintenance request sent to IT. The assigned technician has been notified.');
    }

    /**
     * Where to go after a maintenance action: back to the asset register when it started there.
     */
    private function afterMaintenance(Request $request, string $message): RedirectResponse
    {
        if ($request->input('redirect_to') === 'assets') {
            return to_route('operations.assets')->with('status', $message);
        }

        return to_route($request->user()->role?->slug === User::ROLE_ADMIN ? 'admin.maintenance' : 'operations.maintenance')
            ->with('status', $message);
    }

    public function updateMaintenance(Request $request, MaintenanceRecord $maintenanceRecord): RedirectResponse
    {
        $role = $request->user()->role?->slug;
        abort_unless($role === User::ROLE_IT_TECHNICIAN, 403, 'Only IT staff can update repair progress.');
        abort_unless($maintenanceRecord->assigned_to_user_id === $request->user()->id, 403);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['in_progress', 'awaiting_receipt'])],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'outcome' => ['required_if:status,awaiting_receipt', Rule::in(array_keys(MaintenanceRecord::OUTCOMES))],
            'condition' => ['required_if:status,awaiting_receipt', Rule::in(['good', 'fair', 'damaged'])],
            'repair_description' => ['required_if:status,awaiting_receipt', 'nullable', 'string', 'min:3', 'max:5000'],
            'technical_notes' => ['required', 'string', 'min:3', 'max:5000'],
            'replaced_parts' => ['nullable', 'string', 'max:2000'],
        ], ['outcome.required_if' => 'Choose whether the asset was repaired or cannot be repaired.']);

        DB::transaction(function () use ($validated, $maintenanceRecord, $request): void {
            $record = MaintenanceRecord::query()->lockForUpdate()->findOrFail($maintenanceRecord->id);
            abort_unless($record->assigned_to_user_id === $request->user()->id, 403);
            abort_unless(in_array($record->status, ['requested', 'in_progress'], true), 422,
                'Only your assigned task can be updated.');
            $asset = Asset::query()->lockForUpdate()->findOrFail($record->asset_id);
            abort_unless($asset->condition === 'under_maintenance', 422, 'The asset condition must stay Under maintenance while IT has it.');
            $oldStatus = $asset->status;
            $oldCondition = $asset->condition;
            $previousStatus = $record->status;
            $outcome = $validated['status'] === 'awaiting_receipt' ? $validated['outcome'] : null;
            abort_if($outcome === 'repaired' && ($validated['condition'] ?? null) === 'damaged', 422,
                'A repaired asset must have Good or Fair condition.');
            $record->update([
                'cost' => $validated['cost'] ?? $record->cost,
                'status' => $validated['status'],
                'outcome' => $outcome ?? $record->outcome,
                'repair_description' => $validated['repair_description'] ?? $record->repair_description,
                'technical_notes' => $validated['technical_notes'],
                'replaced_parts' => $validated['replaced_parts'] ?? $record->replaced_parts,
                'final_condition' => $outcome && $outcome !== 'repaired' ? 'damaged' : ($validated['condition'] ?? $record->final_condition),
                'completed_at' => $validated['status'] === 'awaiting_receipt' ? now() : $record->completed_at,
                'returned_at' => $validated['status'] === 'awaiting_receipt' ? now() : $record->returned_at,
            ]);
            \App\Models\MaintenanceHistory::query()->create([
                'maintenance_record_id' => $record->id,
                'asset_id' => $asset->id,
                'action' => $validated['status'] === 'awaiting_receipt'
                    ? 'repair_completed'
                    : ($previousStatus === 'requested' ? 'repair_started' : 'repair_progress_updated'),
                'previous_status' => $previousStatus,
                'new_status' => $record->status,
                'performed_by_user_id' => $request->user()->id,
                'occurred_at' => now(),
                'remarks' => $validated['technical_notes'],
            ]);
            if ($validated['status'] === 'awaiting_receipt') {
                MaintenanceHistory::query()->create([
                    'maintenance_record_id' => $record->id,
                    'asset_id' => $asset->id,
                    'action' => 'asset_returned_by_it',
                    'previous_status' => 'in_progress',
                    'new_status' => 'awaiting_receipt',
                    'performed_by_user_id' => $request->user()->id,
                    'occurred_at' => now(),
                    'remarks' => 'Technician handed the repaired asset back for Admin / Asset Controller receipt.',
                ]);
            }

            AssetActivity::query()->create([
                'asset_id' => $asset->id,
                'user_id' => $request->user()->id,
                'action_type' => 'maintenance_'.$validated['status'],
                'previous_status' => $oldStatus, 'new_status' => $asset->status,
                'previous_condition' => $oldCondition, 'new_condition' => $asset->condition,
                'description' => "Maintenance record #{$record->id} marked {$validated['status']}".($outcome ? ': '.strtolower((string) $record->outcomeLabel()) : '').'.',
                'details' => [
                    'maintenance_record_id' => $record->id,
                    'outcome' => $outcome,
                    'technical_notes' => $validated['technical_notes'],
                ],
                'occurred_at' => now(),
            ]);
            app(NotifyMaintenanceParticipants::class)->handle(
                $record,
                $validated['status'] === 'awaiting_receipt' ? 'Repaired asset returned by IT' : 'Maintenance progress updated',
                $validated['status'] === 'awaiting_receipt'
                    ? "IT completed maintenance #{$record->id} for {$asset->asset_code} and returned it. The asset remains Under maintenance until Admin or Asset Controller confirms receipt."
                    : "IT updated maintenance #{$record->id} for {$asset->asset_code}: {$record->statusLabel()}.",
            );
        });

        return to_route('operations.maintenance.show', $maintenanceRecord)->with('status',
            $validated['status'] === 'awaiting_receipt' ? 'Repair completed and returned for receipt confirmation.' : 'Repair progress updated.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'timezone' => ['sometimes', 'timezone'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
        ]);

        CompanySetting::query()->updateOrCreate(['id' => 1], $validated);

        return $this->backTo('settings', 'Company settings saved.');
    }

    /**
     * Category names must differ by more than capital letters ("Mobile phone" vs "Mobile Phone"),
     * so the same kind of asset doesn't end up in two lists.
     */
    private function categoryNameIsNew(?Category $ignore = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($ignore): void {
            $exists = Category::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $value))])
                ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))
                ->exists();

            if ($exists) {
                $fail('An item with this name already exists.');
            }
        };
    }

    private function backTo(string $section, string $message): RedirectResponse
    {
        $route = match ($section) {
            'categories' => 'admin.categories',
            'locations' => 'admin.locations',
            'departments' => 'admin.departments',
            'users' => 'admin.users',
            'maintenance' => 'admin.maintenance',
            'settings' => 'admin.settings',
        };

        return to_route($route)
            ->with('status', $message);
    }
}
