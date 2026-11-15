@extends('viewer.layout')

@section('breadcrumb', 'Breakdown')

@section('content')
    <x-page-header title="Breakdown" description="How many assets each category, department and location holds." />

    <x-flash-messages />

    <div class="ui-split">
        <x-card title="Asset categories" id="asset-categories">
            <x-table caption="Asset categories">
                <thead><tr><th>Category</th><th class="ui-col-num">Assets</th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr><td><span class="ui-cell-main">{{ $category->name }} <span class="ui-code">{{ $category->code }}</span></span>@if ($category->description)<span class="ui-cell-sub">{{ $category->description }}</span>@endif</td><td class="ui-col-num">{{ number_format($category->assets_count) }}</td></tr>
                    @empty
                        <x-table.empty colspan="2" title="No categories to display." />
                    @endforelse
                </tbody>
            </x-table>
        </x-card>

        <x-card title="Departments" description="Based on current and latest assignments." id="departments">
            <x-table caption="Departments">
                <thead><tr><th>Department</th><th class="ui-col-num">Assets</th><th class="ui-col-num">Assigned</th><th class="ui-col-num">Available</th></tr></thead>
                <tbody>
                    @forelse ($departments as $department)
                        <tr><td><span class="ui-cell-main">{{ $department->name }}</span></td><td class="ui-col-num">{{ number_format($department->assets_count) }}</td><td class="ui-col-num">{{ number_format($department->assigned_assets_count) }}</td><td class="ui-col-num">{{ number_format($department->available_assets_count) }}</td></tr>
                    @empty
                        <x-table.empty colspan="4" title="No departments to display." />
                    @endforelse
                </tbody>
            </x-table>
        </x-card>
    </div>

    <x-card title="Locations" description="Asset locations and the departments using each site." id="locations">
        <x-table caption="Locations">
            <thead><tr><th>Location</th><th>Departments</th><th class="ui-col-num">Assets</th></tr></thead>
            <tbody>
                @forelse ($locations as $location)
                    <tr>
                        <td><span class="ui-cell-main">{{ $location->name }}</span>@if ($location->branch)<span class="ui-cell-sub">{{ $location->branch->name }}</span>@endif</td>
                        <td>{{ $location->department_names->isNotEmpty() ? $location->department_names->implode(', ') : '—' }}</td>
                        <td class="ui-col-num">{{ number_format($location->assets_count) }}</td>
                    </tr>
                @empty
                    <x-table.empty colspan="3" title="No locations to display." />
                @endforelse
            </tbody>
        </x-table>
    </x-card>

@endsection
