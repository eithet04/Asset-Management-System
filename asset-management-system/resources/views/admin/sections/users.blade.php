@php
    $roleOptions = $roles->pluck('name', 'id')->all();
    $departmentOptions = $departments->pluck('name', 'id')->all();
    $activeDepartmentOptions = $departments->where('is_active', true)->pluck('name', 'id')->all();
@endphp

<x-page-header :title="$pageTitle" :description="$descriptions['users']">
    <x-slot:actions>
        <a class="ui-btn ui-btn-secondary" href="{{ route('admin.users.import-template') }}">Download import template</a>
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="add-user"><x-icon name="plus" /> Add user</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<x-card title="Import employee list" description="Upload a CSV or Excel workbook (.xlsx). Each employee gets an active Employee account linked to their profile.">
    <form method="POST" action="{{ route('admin.users.import') }}" enctype="multipart/form-data" class="ui-form">
        @csrf
        <x-form.field name="employee_file" label="Employee file" type="file" accept=".csv,.xlsx,text/csv" required :wide="true" hint="Required columns: employee_code, first_name, last_name, email. Optional: phone, department, job_title. Emails must be Gmail addresses. Department names must match an active department." />
        <p class="ui-note">Each successful row creates an active Employee account and sends that employee the default password Axora123# by email. They must change it at first sign-in. Rows with errors are skipped. A secure mail transport must be configured for credential delivery.</p>
        <button class="ui-btn ui-btn-primary" type="submit">Import employees</button>
    </form>
</x-card>

@if (session('import_failures'))
    <x-card title="Import failures" description="No credentials are shown here. Correct the listed rows and import them again.">
        <ul class="ui-list">@foreach (session('import_failures') as $failure)<li>{{ $failure }}</li>@endforeach</ul>
    </x-card>
@endif

<x-table caption="User accounts">
    <x-slot:toolbar>
        <form class="ui-filters" method="GET" action="{{ route('admin.users') }}">
            <x-form.field name="q" label="Search" type="search" :value="$userFilters['q'] ?? ''" placeholder="Name, email or employee code" />
            <x-form.field name="role_id" label="Role" type="select" :options="$roleOptions" :value="$userFilters['role_id'] ?? ''" placeholder="All roles" />
            <x-form.field name="department_id" label="Department" type="select" :options="$departmentOptions" :value="$userFilters['department_id'] ?? ''" placeholder="All departments" />
            <x-form.field name="access" label="Access" type="select" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="$userFilters['access'] ?? ''" placeholder="All access" />
            <button class="ui-btn ui-btn-primary" type="submit">Apply filters</button>
            <a class="ui-btn ui-btn-ghost" href="{{ route('admin.users') }}">Clear</a>
        </form>
    </x-slot:toolbar>
    <thead><tr><th>User</th><th>Role</th><th>Department</th><th>Access</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($users as $user)
            <tr>
                <td>
                    <span class="ui-cell-main">{{ $user->name }} @if ($user->is(auth()->user()))<span class="ui-muted">(you)</span>@endif</span>
                    <span class="ui-cell-sub">{{ $user->email }}@if ($user->phone) · {{ $user->phone }}@endif</span>
                </td>
                <td>{{ $user->role?->name ?? '—' }}</td>
                <td>{{ $user->employee?->department?->name ?? 'Not assigned' }}</td>
                <td><x-badge :status="$user->is_active ? 'active' : 'inactive'" /></td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-user-{{ $user->id }}">Edit</button>
                        @if ($user->is_active && $user->isNot(auth()->user()))
                            <x-delete-button :action="route('admin.users.destroy', $user)" label="Deactivate" title="Deactivate this user?"
                                :confirm="'Deactivate '.$user->name.'? They will no longer be able to sign in. Their records are kept, and you can reactivate them later with Edit.'" />
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="5" title="No users match these filters." icon="users" />
        @endforelse
    </tbody>
</x-table>

<x-dialog-form id="add-user" title="Add user" description="The user signs in with this email and the temporary password." :action="route('admin.users.store')" submit="Add user">
    <x-form.field scope="add-user" name="name" label="Full name" required maxlength="255" autocomplete="name" placeholder="Enter full name" />
    <x-form.field scope="add-user" name="email" label="Gmail address" type="email" required maxlength="255" autocomplete="email" placeholder="name@gmail.com" />
    <x-form.field scope="add-user" name="phone" label="Phone number" type="tel" placeholder="09..." autocomplete="tel" />
    <x-form.field scope="add-user" name="role_id" label="Role" type="select" :options="$roleOptions" placeholder="Select role" required />
    <x-form.field scope="add-user" name="department_id" label="Department" type="select" :options="$activeDepartmentOptions" placeholder="Not assigned" />
    <x-form.field scope="add-user" name="password" label="Temporary password" type="password" required autocomplete="new-password" placeholder="Create a secure password" />
    <x-form.field scope="add-user" name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" placeholder="Re-enter password" />
</x-dialog-form>

@foreach ($users as $user)
    @php($scope = 'edit-user-'.$user->id)
    <x-dialog-form :id="$scope" title="Edit user" :description="$user->name.' · '.$user->email" :action="route('admin.users.update', $user)" method="PUT">
        <x-form.field :scope="$scope" name="email" label="Gmail address" type="email" :value="$user->email" required maxlength="255" autocomplete="off" placeholder="name@gmail.com" hint="They sign in with this address, and sign-in codes go here." />
        <x-form.field :scope="$scope" name="phone" label="Phone number" type="tel" :value="$user->phone" placeholder="+959..." hint="Myanmar mobile number." />
        <x-form.field :scope="$scope" name="role_id" label="Role" type="select" :options="$roleOptions" placeholder="Select role" :value="$user->role_id" />
        <x-form.field :scope="$scope" name="department_id" label="Department" type="select" :options="$activeDepartmentOptions + ($user->employee?->department ? [$user->employee->department_id => $user->employee->department->name] : [])" placeholder="Not assigned" :value="$user->employee?->department_id" />
        @if ($user->employee)
            <x-form.field :scope="$scope" name="employee_code" label="Employee code" :value="$user->employee->employee_code" required maxlength="255" />
            <x-form.field :scope="$scope" name="employment_status" label="Employment status" type="select" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="$user->employee->employment_status" required hint="Changing employment status preserves all assignment history. Account access is managed separately." />
        @endif
        <x-form.field :scope="$scope" name="is_active" label="Access" type="select" :options="$activeOptions" :value="$user->is_active ? '1' : '0'" />
    </x-dialog-form>
@endforeach
