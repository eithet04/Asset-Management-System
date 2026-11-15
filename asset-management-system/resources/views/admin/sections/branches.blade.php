<x-page-header :title="$pageTitle" :description="$descriptions['branches']">
    <x-slot:actions>
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="add-branch"><x-icon name="plus" /> Add branch</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<x-table caption="Branches">
    <thead><tr><th>Branch</th><th>Phone</th><th class="ui-col-num">Locations</th><th class="ui-col-num">Employees</th><th>Status</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($branches as $branch)
            <tr>
                <td><span class="ui-cell-main">{{ $branch->name }}</span><span class="ui-cell-sub">{{ $branch->address ?: 'No address' }}</span></td>
                <td>{{ $branch->phone ?: '—' }}</td>
                <td class="ui-col-num">{{ $branch->locations_count }}</td>
                <td class="ui-col-num">{{ $branch->employees_count }}</td>
                <td><x-badge :status="$branch->is_active ? 'active' : 'inactive'" /></td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-branch-{{ $branch->id }}">Edit</button>
                        <x-delete-button :action="route('admin.branches.destroy', $branch)" confirm="Delete this branch from active use? Existing locations and employee records will be retained." />
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="6" title="No branches yet." icon="branches" />
        @endforelse
    </tbody>
</x-table>

<x-dialog-form id="add-branch" title="Add branch" :action="route('admin.branches.store')" submit="Add branch">
    <x-form.field scope="add-branch" name="name" label="Branch name" required maxlength="255" placeholder="e.g. Yangon Office" :wide="true" />
    <x-form.field scope="add-branch" name="address" label="Address" maxlength="255" />
    <x-form.field scope="add-branch" name="phone" label="Phone" maxlength="255" />
</x-dialog-form>

@foreach ($branches as $branch)
    @php($scope = 'edit-branch-'.$branch->id)
    <x-dialog-form :id="$scope" title="Edit branch" :action="route('admin.branches.update', $branch)" method="PUT">
        <x-form.field :scope="$scope" name="name" label="Branch name" :value="$branch->name" required maxlength="255" :wide="true" />
        <x-form.field :scope="$scope" name="address" label="Address" :value="$branch->address" maxlength="255" />
        <x-form.field :scope="$scope" name="phone" label="Phone" :value="$branch->phone" maxlength="255" />
        <x-form.field :scope="$scope" name="is_active" label="Status" type="select" :options="$activeOptions" :value="$branch->is_active ? '1' : '0'" />
    </x-dialog-form>
@endforeach
