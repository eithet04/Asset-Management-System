{{-- Asset requests: a tab on the Asset operations page (Phase 11). The filter form goes through
     /operations/requests, which comes back to this tab with the filters. --}}
<x-card title="Asset requests" :description="$descriptions['requests']" id="requests" data-tab-panel role="tabpanel" aria-labelledby="tab-requests">
@php
    $requestRoles = ['employee' => 'Employee', 'department_manager' => 'Department Manager'];
    $requestStatuses = ['pending' => 'Pending', 'approved' => 'Approved', 'fulfilled' => 'Fulfilled', 'cancelled' => 'Cancelled'];
@endphp
<x-table caption="Asset request management">
    <x-slot:toolbar>
        <form class="ui-filters" method="GET" action="{{ route('operations.requests') }}" data-filters>
            <x-form.field name="q" label="Requester" type="search" :value="$requestFilters['q'] ?? ''" placeholder="Name or employee ID" id="requester-search" />
            <x-form.field name="department_id" label="Department" type="select" :options="$requestDepartments" placeholder="All departments" :value="$requestFilters['department_id'] ?? ''" id="request-department" />
            <x-form.field name="requester_role" label="Requester role" type="select" :options="$requestRoles" placeholder="All roles" :value="$requestFilters['requester_role'] ?? ''" id="request-role" />
            <x-form.field name="request_category_id" label="Item" type="select" :options="$requestCategories" placeholder="All items" :value="$requestFilters['request_category_id'] ?? ''" id="request-category" />
            <x-form.field name="request_status" label="Status" type="select" :options="$requestStatuses" placeholder="All statuses" :value="$requestFilters['request_status'] ?? ''" id="request-status" />
            <div class="ui-filter-summary ui-field-full">
                <x-filter-summary :total="$requests->total()" noun="request" :filters="[
                    'Requester' => $requestFilters['q'] ?? null,
                    'Department' => isset($requestFilters['department_id']) ? $requestDepartments[$requestFilters['department_id']] : null,
                    'Role' => isset($requestFilters['requester_role']) ? $requestRoles[$requestFilters['requester_role']] : null,
                    'Item' => isset($requestFilters['request_category_id']) ? $requestCategories[$requestFilters['request_category_id']] : null,
                    'Status' => isset($requestFilters['request_status']) ? $requestStatuses[$requestFilters['request_status']] : null,
                ]" />
                <button class="ui-btn ui-btn-primary" type="submit">Filter</button>
                <a class="ui-btn ui-btn-ghost" href="{{ route('operations.requests') }}">Clear</a>
            </div>
        </form>
    </x-slot:toolbar>

    <thead><tr><th>Request</th><th>Requester</th><th>Department</th><th>Item</th><th>Reason</th><th>Request date</th><th>Status</th><th class="ui-col-actions">Actions</th></tr></thead>
    <tbody>
        @forelse ($requests as $assetRequest)
            @php($requester = $assetRequest->requester)
            <tr>
                <td><span class="ui-code">#{{ $assetRequest->id }}</span></td>
                <td>
                    <span class="ui-cell-main">{{ $requester?->name ?? 'Former user' }}</span>
                    <span class="ui-cell-sub">{{ \Illuminate\Support\Str::headline($requester?->role?->slug ?? 'unknown') }}@if ($requester?->employee?->employee_code) · {{ $requester->employee->employee_code }}@endif</span>
                </td>
                <td>{{ $assetRequest->department?->name ?? '—' }}</td>
                <td>{{ $assetRequest->category?->name ?? '—' }}</td>
                <td><span class="ui-cell-sub ui-clamp" title="{{ $assetRequest->business_reason }}">{{ $assetRequest->business_reason }}</span></td>
                <td>{{ $assetRequest->created_at?->format('M j, Y H:i') }}</td>
                <td><x-badge :status="$assetRequest->status" /></td>
                <td class="ui-col-actions"><a class="ui-btn ui-btn-secondary ui-btn-sm" href="{{ route('operations.requests.show', $assetRequest) }}">View details</a></td>
            </tr>
        @empty
            <x-table.empty colspan="8" title="No asset requests found." message="Change or clear the filters to see other requests." icon="requests" />
        @endforelse
    </tbody>
    <x-slot:footer>{{ $requests->links() }}</x-slot:footer>
</x-table>
</x-card>
