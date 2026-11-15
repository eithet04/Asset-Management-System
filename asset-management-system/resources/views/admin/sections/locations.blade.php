@php
    $locationTypes = ['branch' => 'Branch', 'office' => 'Office', 'room' => 'Room', 'storage' => 'Storage', 'other' => 'Other'];
@endphp

<x-page-header :title="$pageTitle" :description="$descriptions['locations']">
    <x-slot:actions>
        <a class="ui-btn ui-btn-secondary" href="{{ route('admin.branches') }}"><x-icon name="branches" /> Manage branches</a>
        <button class="ui-btn ui-btn-primary" type="button" data-dialog-open="add-location"><x-icon name="plus" /> Add location</button>
    </x-slot:actions>
</x-page-header>

<x-flash-messages />

<x-table caption="Locations">
    <thead><tr><th>Name</th><th>Type</th><th>Branch</th><th class="ui-col-num">Assets</th><th>Status</th><th class="ui-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
        @forelse ($locations as $location)
            <tr>
                <td><span class="ui-cell-main">{{ $location->name }}</span></td>
                <td>{{ ucfirst($location->location_type) }}</td>
                <td>{{ $location->branch?->name ?? 'None' }}</td>
                <td class="ui-col-num">{{ $location->assets_count }}</td>
                <td><x-badge :status="$location->is_active ? 'active' : 'inactive'">{{ $location->is_active ? 'Active' : 'Archived' }}</x-badge></td>
                <td class="ui-col-actions">
                    <div class="ui-actions">
                        <button class="ui-btn ui-btn-secondary ui-btn-sm" type="button" data-dialog-open="edit-location-{{ $location->id }}">Edit</button>
                        <x-delete-button :action="route('admin.locations.destroy', $location)" confirm="Delete this location from active use? Existing asset records will be retained." />
                    </div>
                </td>
            </tr>
        @empty
            <x-table.empty colspan="6" title="No locations yet." message="Add an office, room or storage area." icon="locations" />
        @endforelse
    </tbody>
</x-table>

<x-dialog-form id="add-location" title="Add location" :action="route('admin.locations.store')" submit="Add location">
    <x-form.field scope="add-location" name="name" label="Name" required maxlength="255" placeholder="e.g. Main office" :wide="true" />
    <x-form.field scope="add-location" name="location_type" label="Type" type="select" :options="$locationTypes" value="office" required />
    <x-form.field scope="add-location" name="branch_id" label="Branch" type="select" :options="$branches->where('is_active', true)->pluck('name', 'id')->all()" placeholder="No branch" />
</x-dialog-form>

@foreach ($locations as $location)
    @php
        $scope = 'edit-location-'.$location->id;
        $branchOptions = $branches->filter(fn ($branch) => $branch->is_active || $location->branch_id === $branch->id)
            ->mapWithKeys(fn ($branch) => [$branch->id => $branch->name.($branch->is_active ? '' : ' (inactive)')])->all();
    @endphp
    <x-dialog-form :id="$scope" title="Edit location" :description="$location->name" :action="route('admin.locations.update', $location)" method="PUT">
        <x-form.field :scope="$scope" name="name" label="Name" :value="$location->name" required maxlength="255" :wide="true" />
        <x-form.field :scope="$scope" name="location_type" label="Type" type="select" :options="$locationTypes" :value="$location->location_type" required />
        <x-form.field :scope="$scope" name="branch_id" label="Branch" type="select" :options="$branchOptions" placeholder="No branch" :value="$location->branch_id" />
        <x-form.field :scope="$scope" name="is_active" label="Status" type="select" :options="['1' => 'Active', '0' => 'Archived']" :value="$location->is_active ? '1' : '0'" required />
    </x-dialog-form>
@endforeach
