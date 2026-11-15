<x-page-header :title="$pageTitle" :description="$descriptions['departments']">
    <x-slot:actions>
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="add-department"><x-icon name="plus" /> Add department</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<x-table caption="Departments">
    <thead><tr><th>Department</th><th class="ui-col-num">Employees</th><th class="ui-col-num">Assignments</th><th>Status</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($departments as $department)
            <tr>
                <td><span class="ui-cell-main">{{ $department->name }}</span>@if ($department->description)<span class="ui-cell-sub ui-clamp">{{ $department->description }}</span>@endif</td>
                <td class="ui-col-num">{{ $department->employees_count }}</td>
                <td class="ui-col-num">{{ $department->asset_assignments_count }}</td>
                <td><x-badge :status="$department->is_active ? 'active' : 'inactive'" /></td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-department-{{ $department->id }}">Edit</button>
                        <x-delete-button :action="route('admin.departments.destroy', $department)" confirm="Delete this department from active use? Existing employee and assignment records will be retained." />
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="5" title="No departments yet." icon="departments" />
        @endforelse
    </tbody>
</x-table>

<x-dialog-form id="add-department" title="Add department" :action="route('admin.departments.store')" submit="Add department">
    <x-form.field scope="add-department" name="name" label="Department name" required maxlength="255" placeholder="e.g. Finance" :wide="true" />
    <x-form.field scope="add-department" name="description" label="Description" type="textarea" rows="2" maxlength="5000" :wide="true" />
</x-dialog-form>

@foreach ($departments as $department)
    @php($scope = 'edit-department-'.$department->id)
    <x-dialog-form :id="$scope" title="Edit department" :action="route('admin.departments.update', $department)" method="PUT">
        <x-form.field :scope="$scope" name="name" label="Department name" :value="$department->name" required maxlength="255" :wide="true" />
        <x-form.field :scope="$scope" name="description" label="Description" type="textarea" rows="2" :value="$department->description" maxlength="5000" :wide="true" />
        <x-form.field :scope="$scope" name="is_active" label="Status" type="select" :options="$activeOptions" :value="$department->is_active ? '1' : '0'" />
    </x-dialog-form>
@endforeach
