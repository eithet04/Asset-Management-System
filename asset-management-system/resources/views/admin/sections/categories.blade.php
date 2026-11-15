{{-- Not reachable while /admin/categories redirects to /operations/categories (Phase 3 merge). --}}
<x-page-header :title="$pageTitle" :description="$descriptions['categories']">
    <x-slot:actions>
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="add-category"><x-icon name="plus" /> Add category</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<x-table caption="Categories">
    <thead><tr><th>Name</th><th class="ui-col-num">Assets</th><th>Status</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($categories as $category)
            <tr>
                <td><span class="ui-cell-main">{{ $category->name }}</span></td>
                <td class="ui-col-num">{{ $category->assets_count }}</td>
                <td><x-badge :status="$category->is_active ? 'active' : 'inactive'" /></td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-category-{{ $category->id }}">Edit</button>
                        <x-delete-button :action="route('admin.categories.destroy', $category)" confirm="Delete this category from active use? Existing asset records will be retained." />
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="4" title="No categories yet." />
        @endforelse
    </tbody>
</x-table>

<x-dialog-form id="add-category" title="Add category" :action="route('admin.categories.store')" submit="Add category" size="sm">
    <x-form.field scope="add-category" name="name" label="Category name" required maxlength="255" placeholder="e.g. Tablet" :wide="true" />
</x-dialog-form>

@foreach ($categories as $category)
    @php($scope = 'edit-category-'.$category->id)
    <x-dialog-form :id="$scope" title="Edit category" :action="route('admin.categories.update', $category)" method="PUT" size="sm">
        <x-form.field :scope="$scope" name="name" label="Category name" :value="$category->name" required maxlength="255" :wide="true" />
        <x-form.field :scope="$scope" name="is_active" label="Status" type="select" :options="$activeOptions" :value="$category->is_active ? '1' : '0'" :wide="true" />
    </x-dialog-form>
@endforeach
