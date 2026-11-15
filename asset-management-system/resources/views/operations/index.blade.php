<x-layouts.app :title="$pageTitle" section="Asset operations">
            <div class="page-content management-page">
                <section class="page-heading">
                    <div>
                        <p class="eyebrow">ASSET LIFECYCLE</p>
                        <h1>{{ $pageTitle }}</h1>
                        <p class="page-subtitle">Record and review changes using the shared asset register.</p>
                    </div>
                </section>

                @include('components.flash-messages')
                @if ($errors->any())
                    <div class="management-alert management-alert-error" role="alert">
                        <strong>Please correct the following:</strong>
                        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                @if ($section === 'assets')
                    <section class="management-section" id="register-asset">
                        <div class="management-section-heading"><div><h2>Register a new asset</h2><p>Categories are maintained by the System Admin. Leave the asset code blank and one is generated for you. Asset codes and serial numbers must be unique.</p></div></div>
                        <form class="management-create-form" method="POST" action="{{ route('operations.assets.store') }}">@csrf
                            <label class="form-field">Asset code<input name="asset_code" value="{{ old('asset_code') }}" maxlength="255" placeholder="Auto: {{ $nextAssetCode }}" title="Leave blank to use {{ $nextAssetCode }}, or type your own code"></label>
                            <label class="form-field">Asset name<input name="name" value="{{ old('name') }}" required maxlength="255"></label>
                            <label class="form-field">Category<select name="category_id" required><option value="">Select category</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                            <label class="form-field">Serial number<input name="serial_number" value="{{ old('serial_number') }}" maxlength="255"></label>
                            <label class="form-field">Purchase date<input type="date" name="purchase_date" value="{{ old('purchase_date') }}" max="{{ now()->toDateString() }}"></label>
                            <label class="form-field">Purchase cost<input type="number" min="0" step="0.01" name="purchase_cost" value="{{ old('purchase_cost') }}"></label>
                            <label class="form-field">Warranty expiry<input type="date" name="warranty_expiry_date" value="{{ old('warranty_expiry_date') }}"></label>
                            <label class="form-field">Condition<select name="condition" required>@foreach (['good', 'fair', 'poor'] as $condition)<option value="{{ $condition }}" @selected(old('condition', 'good') === $condition)>{{ ucfirst($condition) }}</option>@endforeach</select></label>
                            <label class="form-field">Status<select name="status" required>@foreach (['available', 'under_maintenance', 'damaged', 'disposed'] as $status)<option value="{{ $status }}" @selected(old('status', 'available') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                            <label class="form-field">Location<select name="location_id"><option value="">No location</option>@foreach ($locations as $location)<option value="{{ $location->id }}" @selected(old('location_id') == $location->id)>{{ $location->name }}</option>@endforeach</select></label>
                            <label class="form-field">Description<textarea name="description" rows="2" maxlength="10000">{{ old('description') }}</textarea></label>
                            <label class="form-field">Remarks<input name="remarks" value="{{ old('remarks') }}" maxlength="5000"></label>
                            <button class="button button-primary" type="submit">Register asset</button>
                        </form>
                    </section>
                    <section class="management-section">
                        <div class="management-section-heading"><div><h2>All assets</h2><p>Search and filter the live asset register.</p></div>@if (auth()->user()->role?->slug === 'admin')<a class="button button-secondary" href="{{ route('admin.assets.export', array_filter($filters ?? [])) }}">Export CSV</a>@endif</div>
                        @if (auth()->user()->role?->slug === 'admin')
                            <form class="management-create-form" method="POST" action="{{ route('admin.assets.import') }}" enctype="multipart/form-data" id="import-assets">
                                @csrf
                                <label class="form-field">Import asset CSV<input name="csv_file" type="file" accept=".csv,text/csv" required></label>
                                <button class="button button-secondary" type="submit">Import CSV</button>
                            </form>
                            @if ($errors->import->any())
                                <div class="management-alert management-alert-error" role="alert"><ul>@foreach ($errors->import->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                            @endif
                        @endif
                        <form method="GET" action="{{ route('operations.assets') }}" class="management-create-form">
                            <label class="form-field">Search<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Code, name, serial or category"></label>
                            <label class="form-field">Category<select name="category_id"><option value="">All categories</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                            <label class="form-field">Department<select name="department_id"><option value="">All departments</option>@foreach ($departments as $department)<option value="{{ $department->id }}" @selected(($filters['department_id'] ?? '') == $department->id)>{{ $department->name }}</option>@endforeach</select></label>
                            <label class="form-field">Location<select name="location_id"><option value="">All locations</option>@foreach ($locations as $location)<option value="{{ $location->id }}" @selected(($filters['location_id'] ?? '') == $location->id)>{{ $location->name }}</option>@endforeach</select></label>
                            <label class="form-field">Condition<select name="condition"><option value="">All conditions</option>@foreach (['good', 'fair', 'poor'] as $condition)<option value="{{ $condition }}" @selected(($filters['condition'] ?? '') === $condition)>{{ ucfirst($condition) }}</option>@endforeach</select></label>
                            <label class="form-field">Status<select name="status"><option value="">All statuses</option>@foreach (['available', 'assigned', 'under_maintenance', 'damaged', 'disposed'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                            <button class="button button-primary" type="submit">Apply filters</button><a class="button button-secondary" href="{{ route('operations.assets') }}">Clear</a>
                        </form>
                        <div class="management-table-wrap"><table class="management-table"><thead><tr><th>Code</th><th>Asset</th><th>Category</th><th>Serial</th><th>Department</th><th>Location</th><th>Current holder</th><th>Condition</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                            @forelse ($assets as $asset)
                                <tr><td>{{ $asset->asset_code }}</td><td>{{ $asset->name }}</td><td>{{ $asset->category?->name ?? '—' }}</td><td>{{ $asset->serial_number ?? '—' }}</td><td>{{ $asset->currentEmployee?->department?->name ?? $asset->assignments->sortByDesc('assigned_at')->first()?->department?->name ?? '—' }}</td><td>{{ $asset->location?->name ?? '—' }}</td><td>{{ $asset->currentEmployee ? $asset->currentEmployee->first_name.' '.$asset->currentEmployee->last_name : '—' }}</td><td>{{ ucfirst($asset->condition) }}</td><td>{{ ucfirst(str_replace('_', ' ', $asset->status)) }}</td><td><a class="button button-secondary" href="{{ route('operations.history', ['asset_id' => $asset->id]) }}">History</a> <details><summary>Edit</summary><form class="management-create-form" method="POST" action="{{ route('operations.assets.update', $asset) }}">@csrf @method('PUT')
                                    <label class="form-field">Code<input name="asset_code" value="{{ $asset->asset_code }}" required></label><label class="form-field">Name<input name="name" value="{{ $asset->name }}" required></label>
                                    <label class="form-field">Category<select name="category_id" required>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected($asset->category_id === $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                                    <label class="form-field">Serial number<input name="serial_number" value="{{ $asset->serial_number }}"></label><label class="form-field">Purchase date<input type="date" name="purchase_date" value="{{ $asset->purchase_date?->format('Y-m-d') }}"></label><label class="form-field">Purchase cost<input type="number" min="0" step="0.01" name="purchase_cost" value="{{ $asset->purchase_cost }}"></label><label class="form-field">Warranty expiry<input type="date" name="warranty_expiry_date" value="{{ $asset->warranty_expiry_date?->format('Y-m-d') }}"></label>
                                    <label class="form-field">Condition<select name="condition">@foreach (['good', 'fair', 'poor'] as $condition)<option value="{{ $condition }}" @selected($asset->condition === $condition)>{{ ucfirst($condition) }}</option>@endforeach</select></label><label class="form-field">Location<select name="location_id"><option value="">No location</option>@foreach ($locations as $location)<option value="{{ $location->id }}" @selected($asset->location_id === $location->id)>{{ $location->name }}</option>@endforeach</select></label><label class="form-field">Description<textarea name="description" rows="2">{{ $asset->description }}</textarea></label><label class="form-field">Remarks<input name="remarks" maxlength="5000"></label><button class="button button-primary" type="submit">Save asset</button></form></details></td></tr>
                            @empty<tr><td colspan="10">No assets match these filters.</td></tr>@endforelse
                        </tbody></table></div>{{ $assets->links() }}
                    </section>
                @elseif ($section === 'categories')
                    @if (auth()->user()->role?->slug === 'admin')
                    <section class="management-section" id="categories">
                        <div class="management-section-heading"><div><h2>Asset categories</h2><p>Keep existing asset history by archiving categories instead of deleting them.</p></div></div>
                        <form class="management-create-form" method="POST" action="{{ route('admin.categories.store') }}">
                            @csrf
                            <label class="form-field">Category name<input name="name" value="{{ old('name') }}" required maxlength="255" placeholder="e.g. Tablet"></label>
                            <button class="button button-primary" type="submit">Add category</button>
                        </form>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Name</th><th>Assets</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody>@forelse ($categories as $category)
                                <tr>
                                    <td><form id="category-{{ $category->id }}" method="POST" action="{{ route('admin.categories.update', $category) }}">@csrf @method('PUT')</form><input form="category-{{ $category->id }}" name="name" value="{{ $category->name }}" required maxlength="255" aria-label="Category name"></td>
                                    <td>{{ $category->assets_count }}</td>
                                    <td><select form="category-{{ $category->id }}" name="is_active" aria-label="Category status"><option value="1" @selected($category->is_active)>Active</option><option value="0" @selected(! $category->is_active)>Archived</option></select></td>
                                    <td>
                                        <button class="button button-secondary" form="category-{{ $category->id }}" type="submit">Update</button>
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Delete this category from active use? Existing asset records will be retained." data-confirm-button="Delete">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form>
                                    </td>
                                </tr>
                            @empty<tr><td colspan="4">No categories yet. Add one above.</td></tr>@endforelse</tbody>
                        </table></div>{{ $categories->links() }}
                    </section>
                    @else
                    <section class="management-section"><div class="management-section-heading"><div><h2>Asset categories</h2><p>Read-only list. The System Admin manages category setup.</p></div></div><div class="management-table-wrap"><table class="management-table"><thead><tr><th>Code</th><th>Category</th><th>Parent category</th><th>Assets</th><th>Status</th></tr></thead><tbody>@forelse ($categories as $category)<tr><td>{{ $category->code ?? '—' }}</td><td>{{ $category->name }}</td><td>{{ $category->parent?->name ?? '—' }}</td><td>{{ $category->assets_count }}</td><td>{{ $category->is_active ? 'Active' : 'Inactive' }}</td></tr>@empty<tr><td colspan="5">No categories are configured.</td></tr>@endforelse</tbody></table></div>{{ $categories->links() }}</section>
                    @endif
                @elseif ($section === 'assignments')
                    <section class="management-section" id="assignment-history">
                        <div class="management-section-heading"><div><h2>Assign an available asset</h2><p>Only assets marked Available can be assigned.</p></div></div>
                        <form class="management-create-form" method="POST" action="{{ route('operations.assignments.store') }}">
                            @csrf
                            <label class="form-field">Asset
                                <select name="asset_id" required><option value="">Select an available asset</option>
                                    @foreach ($availableAssets as $asset)<option value="{{ $asset->id }}" @selected(old('asset_id') == $asset->id)>{{ $asset->asset_code }} — {{ $asset->name }}</option>@endforeach
                                </select>
                            </label>
                            <label class="form-field">Employee
                                <select name="employee_id" required><option value="">Select an employee</option>
                                    @foreach ($employees as $employee)<option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>{{ $employee->first_name }} {{ $employee->last_name }}{{ $employee->department ? ' — '.$employee->department->name : '' }}</option>@endforeach
                                </select>
                            </label>
                            @if (auth()->user()->role?->slug === 'department_manager')
                                <input type="hidden" name="department_id" value="{{ $departments->first()?->id }}">
                                <p class="form-field">Department: {{ $departments->first()?->name }}</p>
                            @else
                                <label class="form-field">Department
                                    <select name="department_id"><option value="">Use employee department</option>
                                        @foreach ($departments as $department)<option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>@endforeach
                                    </select>
                                </label>
                            @endif
                            <label class="form-field">Assignment date<input type="datetime-local" name="assigned_at" value="{{ old('assigned_at', now()->format('Y-m-d\TH:i')) }}" required></label>
                            <label class="form-field">Remarks<input name="remarks" value="{{ old('remarks') }}" maxlength="5000"></label>
                            <button class="button button-primary" type="submit">Assign asset</button>
                        </form>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Asset</th><th>Employee</th><th>Department</th><th>Assigned by</th><th>Assigned</th><th>Returned</th><th>Actions</th></tr></thead>
                            <tbody>@forelse ($assignments as $assignment)
                                <tr><td>{{ $assignment->asset?->asset_code }} · {{ $assignment->asset?->name }}</td><td>{{ $assignment->employee?->first_name }} {{ $assignment->employee?->last_name }}</td><td>{{ $assignment->department?->name ?? '—' }}</td><td>{{ $assignment->assignedBy?->name ?? '—' }}</td><td>{{ $assignment->assigned_at?->format('M j, Y') }}</td><td>{{ $assignment->closed_at?->format('M j, Y') ?? 'Active' }}</td>
                                    <td><details><summary>Update</summary><form method="POST" action="{{ route('operations.records.update', ['type' => 'assignment', 'record' => $assignment->id]) }}" class="management-create-form">@csrf @method('PUT')
                                        <label class="form-field">Assigned date<input type="datetime-local" name="assigned_at" value="{{ $assignment->assigned_at?->format('Y-m-d\TH:i') }}" required></label>
                                        <label class="form-field">Remarks<input name="remarks" value="{{ $assignment->remarks }}" maxlength="5000"></label>
                                        <button class="button button-secondary" type="submit">Save update</button></form></details>
                                        @unless ($assignment->assetReturn)<form method="POST" action="{{ route('operations.records.destroy', ['type' => 'assignment', 'record' => $assignment->id]) }}" data-confirm="Permanently delete this assignment?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form>@endunless</td></tr>
                            @empty<tr><td colspan="7">No assignments recorded yet.</td></tr>@endforelse</tbody>
                        </table></div>
                        {{ $assignments->links() }}
                    </section>
                @endif

                @if (in_array($section, ['assignments', 'returns'], true))
                    <section class="management-section" id="returns">
                        <div class="management-section-heading"><div><h2>Record an asset return</h2><p>Close an active assignment and set the asset’s next status.</p></div></div>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Asset / holder</th><th>Assigned</th><th>Return date</th><th>Condition</th><th>Next status</th><th>Remarks</th><th>Action</th></tr></thead>
                            <tbody>@forelse ($openAssignments as $assignment)
                                <tr>
                                    <td>{{ $assignment->asset?->asset_code }} · {{ $assignment->asset?->name }}<br>{{ $assignment->employee?->first_name }} {{ $assignment->employee?->last_name }}</td>
                                    <td>{{ $assignment->assigned_at?->format('M j, Y') }}</td>
                                    <td colspan="5"><form class="management-create-form" method="POST" action="{{ route('operations.returns.store', $assignment) }}">
                                        @csrf
                                        <label class="form-field">Returned<input type="datetime-local" name="returned_at" value="{{ now()->format('Y-m-d\TH:i') }}" required></label>
                                        <label class="form-field">Condition<select name="returned_condition" required>@foreach (['good', 'fair', 'poor'] as $condition)<option value="{{ $condition }}">{{ ucfirst($condition) }}</option>@endforeach</select></label>
                                        <label class="form-field">Next status<select name="next_status" required>@foreach (['available', 'under_maintenance', 'damaged'] as $status)<option value="{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                                        <label class="form-field">Remarks<input name="remarks" maxlength="5000"></label>
                                        <button class="button button-primary" type="submit">Record return</button>
                                    </form></td>
                                </tr>
                            @empty<tr><td colspan="7">There are no active assignments to return.</td></tr>@endforelse</tbody>
                        </table></div>
                        <h2 id="return-history">Recent returns</h2>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Asset</th><th>Previous holder</th><th>Received by</th><th>Returned</th><th>Condition</th><th>Next status</th><th>Actions</th></tr></thead>
                            <tbody>@forelse ($returns as $return)
                                <tr><td>{{ $return->asset?->asset_code }} · {{ $return->asset?->name }}</td><td>{{ $return->assetAssignment?->employee?->first_name }} {{ $return->assetAssignment?->employee?->last_name }}</td><td>{{ $return->receivedBy?->name ?? '—' }}</td><td>{{ $return->returned_at?->format('M j, Y') }}</td><td>{{ ucfirst($return->returned_condition) }}</td><td>{{ ucfirst(str_replace('_', ' ', $return->next_status)) }}</td>
                                    <td><details><summary>Update</summary><form method="POST" action="{{ route('operations.records.update', ['type' => 'return', 'record' => $return->id]) }}" class="management-create-form">@csrf @method('PUT')
                                        <label class="form-field">Returned<input type="datetime-local" name="returned_at" value="{{ $return->returned_at?->format('Y-m-d\TH:i') }}" required></label>
                                        <label class="form-field">Condition<select name="returned_condition">@foreach (['good', 'fair', 'poor'] as $condition)<option value="{{ $condition }}" @selected($return->returned_condition === $condition)>{{ ucfirst($condition) }}</option>@endforeach</select></label>
                                        <label class="form-field">Next status<select name="next_status">@foreach (['available', 'under_maintenance', 'damaged'] as $status)<option value="{{ $status }}" @selected($return->next_status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                                        <label class="form-field">Remarks<input name="remarks" value="{{ $return->remarks }}" maxlength="5000"></label>
                                        <button class="button button-secondary" type="submit">Save update</button></form></details>
                                        <form method="POST" action="{{ route('operations.records.destroy', ['type' => 'return', 'record' => $return->id]) }}" data-confirm="Permanently delete this return?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form></td></tr>
                            @empty<tr><td colspan="7">No asset returns have been recorded.</td></tr>@endforelse</tbody>
                        </table></div>
                        {{ $returns->links() }}
                    </section>
                @endif

                @if ($section === 'transfers')
                    <section class="management-section" id="transfer-history">
                        <div class="management-section-heading"><div><h2>Transfer an asset</h2><p>Record an authorized transfer. The existing workflow applies transfers immediately and retains movement history.</p></div></div>
                        <form class="management-create-form" method="POST" action="{{ route('operations.transfers.store') }}">
                            @csrf
                            <label class="form-field">Asset<select name="asset_id" required><option value="">Select asset</option>@foreach ($assets as $asset)<option value="{{ $asset->id }}">{{ $asset->asset_code }} — {{ $asset->name }}</option>@endforeach</select></label>
                            <label class="form-field">New holder<select name="to_employee_id"><option value="">No holder change</option>@foreach ($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select></label>
                            <label class="form-field">New location<select name="to_location_id"><option value="">Keep current location</option>@foreach ($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach</select></label>
                            <label class="form-field">Transfer date<input type="datetime-local" name="transferred_at" value="{{ now()->format('Y-m-d\TH:i') }}" required></label>
                            <label class="form-field">Reason<input name="reason" maxlength="5000" required></label>
                            <button class="button button-primary" type="submit">Record transfer</button>
                        </form>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Asset</th><th>Previous holder / location</th><th>New holder / location</th><th>Authorized by</th><th>Date</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody>@forelse ($transfers as $transfer)
                                <tr><td>{{ $transfer->asset?->asset_code }} · {{ $transfer->asset?->name }}</td><td>{{ $transfer->fromEmployee?->first_name }} {{ $transfer->fromEmployee?->last_name }}<br>{{ $transfer->fromLocation?->name ?? '—' }}</td><td>{{ $transfer->toEmployee?->first_name }} {{ $transfer->toEmployee?->last_name }}<br>{{ $transfer->toLocation?->name ?? '—' }}</td><td>{{ $transfer->authorizedBy?->name ?? '—' }}</td><td>{{ $transfer->transferred_at?->format('M j, Y') }}</td><td>{{ $transfer->reason }}</td>
                                    <td>Completed</td><td><details><summary>Update</summary><form method="POST" action="{{ route('operations.records.update', ['type' => 'transfer', 'record' => $transfer->id]) }}" class="management-create-form">@csrf @method('PUT')
                                        <label class="form-field">Transfer date<input type="datetime-local" name="transferred_at" value="{{ $transfer->transferred_at?->format('Y-m-d\TH:i') }}" required></label>
                                        <label class="form-field">Reason<input name="reason" value="{{ $transfer->reason }}" maxlength="5000" required></label>
                                        <button class="button button-secondary" type="submit">Save update</button></form></details>
                                        <form method="POST" action="{{ route('operations.records.destroy', ['type' => 'transfer', 'record' => $transfer->id]) }}" data-confirm="Permanently delete this transfer record?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form></td></tr>
                            @empty<tr><td colspan="8">No asset transfers have been recorded.</td></tr>@endforelse</tbody>
                        </table></div>
                        {{ $transfers->links() }}
                    </section>
                @endif

                @if ($section === 'status')
                    <section class="management-section">
                        <div class="management-section-heading"><div><h2>{{ auth()->user()->role?->slug === 'department_manager' ? 'Department assets' : 'Current asset register' }}</h2><p>Statuses: Available, Assigned, Under Maintenance, Damaged, Disposed. Conditions: Good, Fair, Poor.</p></div></div>
                        @php
                            $canEditStatus = in_array(auth()->user()->role?->slug, ['admin', 'manager', 'asset_controller', 'it_technician'], true);
                            $statusBadgeClasses = ['assigned' => 'status-assigned', 'under_maintenance' => 'status-maintenance', 'damaged' => 'status-damaged', 'disposed' => 'status-disposed'];
                        @endphp
                        <div class="management-table-wrap"><table class="management-table status-table">
                            <thead><tr><th>Asset</th><th>Category / location</th><th>Holder</th><th>Status</th><th>Condition</th>@if ($canEditStatus)<th>Reason</th><th><span class="sr-only">Actions</span></th>@endif</tr></thead>
                            <tbody>@foreach ($assets as $asset)
                                <tr>
                                    <td><strong>{{ $asset->name }}</strong><br><small class="management-note">{{ $asset->asset_code }}</small></td>
                                    <td>{{ $asset->category?->name }}<br><small class="management-note">{{ $asset->location?->name ?? 'No location' }}</small></td>
                                    <td>{{ $asset->currentEmployee ? $asset->currentEmployee->first_name.' '.$asset->currentEmployee->last_name : '—' }}</td>
                                    @if ($canEditStatus)
                                        <td><select form="status-form-{{ $asset->id }}" name="status" required aria-label="Status for {{ $asset->asset_code }}">@foreach (['available', 'assigned', 'under_maintenance', 'damaged', 'disposed'] as $status)<option value="{{ $status }}" @selected($asset->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></td>
                                        <td><select form="status-form-{{ $asset->id }}" name="condition" required aria-label="Condition for {{ $asset->asset_code }}">@foreach (['good', 'fair', 'poor'] as $condition)<option value="{{ $condition }}" @selected($asset->condition === $condition)>{{ ucfirst($condition) }}</option>@endforeach</select></td>
                                        <td><input form="status-form-{{ $asset->id }}" name="remarks" maxlength="5000" placeholder="Why is it changing?" aria-label="Reason for changing {{ $asset->asset_code }}"></td>
                                        <td><form id="status-form-{{ $asset->id }}" method="POST" action="{{ route('operations.status.update', $asset) }}">@csrf @method('PUT')<button class="button button-secondary" type="submit">Save</button></form></td>
                                    @else
                                        <td><span class="status-badge {{ $statusBadgeClasses[$asset->status] ?? 'status-available' }}"><span></span>{{ ucfirst(str_replace('_', ' ', $asset->status)) }}</span></td>
                                        <td>{{ ucfirst($asset->condition) }}</td>
                                    @endif
                                </tr>
                            @endforeach</tbody>
                        </table></div>
                        {{ $assets->links() }}
                    </section>
                @endif

                @if ($section === 'requests')
                    <section class="management-section"><div class="management-section-heading"><div><h2>Employee asset requests</h2><p>Approve or reject pending requests. Optionally select an available asset to approve and assign it immediately.</p></div></div>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Requester</th><th>Request</th><th>Department</th><th>Status</th><th>Review</th><th>Actions</th></tr></thead>
                            <tbody>@forelse ($requests as $assetRequest)
                                <tr><td>{{ $assetRequest->requester?->name }}<br>{{ $assetRequest->requester?->email }}<br>{{ $assetRequest->requester?->employee?->job_title ?? 'Employee' }} @if ($assetRequest->requester?->phone)<br>{{ $assetRequest->requester->phone }}@endif</td>
                                    <td>{{ $assetRequest->category?->name ?? 'Any category' }}<br>{{ $assetRequest->business_reason }}</td>
                                    <td>{{ $assetRequest->department?->name ?? '—' }}</td>
                                    <td>{{ ucfirst($assetRequest->status) }}<br>{{ $assetRequest->fulfilledAsset?->asset_code }}@if ($assetRequest->reviewed_at)<br>{{ $assetRequest->reviewedBy?->name }} · {{ $assetRequest->reviewed_at->format('M j, Y') }}@endif</td>
                                    <td>
                                        @if ($assetRequest->status === 'pending')
                                            <form method="POST" action="{{ route('operations.requests.review', $assetRequest) }}" class="management-create-form">@csrf @method('PUT')
                                                <label class="form-field">Decision<select name="decision" required><option value="approve">Approve</option><option value="reject">Reject</option></select></label>
                                                <label class="form-field">Assign available asset (optional)<select name="asset_id"><option value="">Approve without assignment</option>@foreach ($availableAssets as $asset)<option value="{{ $asset->id }}" @disabled($assetRequest->category_id && $asset->category_id !== $assetRequest->category_id)>{{ $asset->asset_code }} — {{ $asset->name }}</option>@endforeach</select></label>
                                                <label class="form-field">Approval comment / rejection reason<input name="reviewer_remarks" maxlength="5000" placeholder="Required when rejecting"></label>
                                                <button class="button button-primary" type="submit">Save decision</button>
                                            </form>
                                        @elseif ($assetRequest->status === 'approved')
                                            <form method="POST" action="{{ route('operations.requests.fulfill', $assetRequest) }}" class="management-create-form">@csrf
                                                <label class="form-field">Assign available asset<select name="asset_id" required><option value="">Select asset</option>@foreach ($availableAssets as $asset)<option value="{{ $asset->id }}" @disabled($assetRequest->category_id && $asset->category_id !== $assetRequest->category_id)>{{ $asset->asset_code }} — {{ $asset->name }}</option>@endforeach</select></label>
                                                <button class="button button-primary" type="submit">Fulfill request</button>
                                            </form>
                                            <p>{{ $assetRequest->reviewer_remarks }}</p>
                                        @else
                                            <span>{{ $assetRequest->reviewedBy?->name ?? 'Reviewed' }} · {{ $assetRequest->reviewed_at?->format('M j, Y') }}</span>
                                            <p>{{ $assetRequest->reviewer_remarks }}</p>
                                        @endif
                                    </td><td><form method="POST" action="{{ route('operations.records.destroy', ['type' => 'request', 'record' => $assetRequest->id]) }}" data-confirm="Permanently delete this asset request?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form></td>
                                </tr>
                            @empty<tr><td colspan="6">No asset requests have been submitted.</td></tr>@endforelse</tbody>
                        </table></div>
                        {{ $requests->links() }}
                    </section>
                @endif

                @if ($section === 'my-requests')
                    <section class="management-section">
                        <div class="management-section-heading"><div><h2>Submit an asset request</h2><p>Explain the business reason. Your request will be sent to a manager for review.</p></div></div>
                        <form class="management-create-form" method="POST" action="{{ route('employee.requests.store') }}">@csrf
                            <label class="form-field">Category<select name="category_id"><option value="">No preference</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                            <label class="form-field">Department<select name="department_id"><option value="">Not specified</option>@foreach ($departments as $department)<option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>@endforeach</select></label>
                            <label class="form-field">Requested asset<input name="requested_asset" value="{{ old('requested_asset') }}" maxlength="255" required placeholder="Asset or equipment name"></label>
                            <label class="form-field">Business reason<input name="business_reason" value="{{ old('business_reason') }}" minlength="10" maxlength="3500" required placeholder="Explain what equipment is needed and why"></label>
                            <label class="form-field">Additional remarks<textarea name="additional_remarks" maxlength="1000">{{ old('additional_remarks') }}</textarea></label>
                            <button class="button button-primary" type="submit">Submit request</button>
                        </form>
                        <h2>My request history</h2>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Category</th><th>Department</th><th>Business reason</th><th>Status</th><th>Reviewed by</th><th>Asset / remarks</th><th>Submitted</th><th>Actions</th></tr></thead>
                            <tbody>@forelse ($requests as $assetRequest)
                                <tr><td>{{ $assetRequest->category?->name ?? 'Any category' }}</td><td>{{ $assetRequest->department?->name ?? '—' }}</td><td>{{ $assetRequest->business_reason }}</td><td>{{ ucfirst($assetRequest->status) }}</td><td>{{ $assetRequest->reviewedBy?->name ?? '—' }}</td><td>{{ $assetRequest->fulfilledAsset?->asset_code }}<br>{{ $assetRequest->reviewer_remarks }}</td><td>{{ $assetRequest->created_at?->format('M j, Y') }}</td>
                                    <td>@if ($assetRequest->status === 'pending')
                                        <details><summary>Update</summary><form method="POST" action="{{ route('employee.requests.update', $assetRequest) }}" class="management-create-form">@csrf @method('PUT')
                                            <label class="form-field">Business reason<input name="business_reason" value="{{ $assetRequest->business_reason }}" minlength="10" maxlength="5000" required></label>
                                            <label class="form-field">Category<select name="category_id"><option value="">No preference</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected($assetRequest->category_id === $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                                            <label class="form-field">Department<select name="department_id"><option value="">Not specified</option>@foreach ($departments as $department)<option value="{{ $department->id }}" @selected($assetRequest->department_id === $department->id)>{{ $department->name }}</option>@endforeach</select></label>
                                            <button class="button button-secondary" type="submit">Save update</button></form></details>
                                        <form method="POST" action="{{ route('employee.requests.destroy', $assetRequest) }}" data-confirm="Permanently delete this request?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form>
                                    @endif</td></tr>
                            @empty<tr><td colspan="8">You have not requested an asset yet.</td></tr>@endforelse</tbody>
                        </table></div>
                        {{ $requests->links() }}
                    </section>
                @endif

                @if ($section === 'history')
                    <section class="management-section"><div class="management-section-heading"><div><h2>Asset activity history</h2><p>Registration, assignment, return, transfer, maintenance, and status events with responsible users.</p></div></div>
                        <form method="GET" action="{{ route('operations.history') }}" class="management-create-form">
                            <label class="form-field">Filter asset<select name="asset_id"><option value="">All assets</option>@foreach ($assets as $asset)<option value="{{ $asset->id }}" @selected(request('asset_id') == $asset->id)>{{ $asset->asset_code }} — {{ $asset->name }}</option>@endforeach</select></label>
                            <button class="button button-secondary" type="submit">Filter history</button>
                        </form>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Date</th><th>Asset</th><th>Event</th><th>Responsible user</th><th>Details</th></tr></thead>
                            <tbody>@forelse ($activities as $activity)
                                <tr><td>{{ $activity->occurred_at?->format('M j, Y H:i') }}</td><td>{{ $activity->asset?->asset_code }} · {{ $activity->asset?->name }}</td><td>{{ ucfirst(str_replace('_', ' ', $activity->action_type)) }}</td><td>{{ $activity->user?->name ?? 'System' }}</td><td>{{ $activity->description }}@if ($activity->details)<br><small>@foreach ($activity->details as $key => $value)@if (! $loop->first) · @endif<strong>{{ str($key)->replace('_', ' ')->title() }}:</strong> {{ is_scalar($value) ? ($key === 'status' ? ucfirst(str_replace('_', ' ', (string) $value)) : $value) : ($value === null ? '—' : json_encode($value, JSON_UNESCAPED_SLASHES)) }}@endforeach</small>@endif</td></tr>
                            @empty<tr><td colspan="5">No history events match this filter.</td></tr>@endforelse</tbody>
                        </table></div>
                        {{ $activities->links() }}
                        <h2>Status and condition changes</h2>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Date</th><th>Asset</th><th>Previous status / condition</th><th>New status / condition</th><th>Responsible user</th><th>Remarks</th></tr></thead>
                            <tbody>@forelse ($statusHistories as $history)
                                <tr><td>{{ $history->changed_at?->format('M j, Y H:i') }}</td><td>{{ $history->asset?->asset_code }} · {{ $history->asset?->name }}</td><td>{{ ucfirst(str_replace('_', ' ', $history->old_status ?? '—')) }} / {{ ucfirst($history->old_condition ?? '—') }}</td><td>{{ ucfirst(str_replace('_', ' ', $history->new_status)) }} / {{ ucfirst($history->new_condition ?? '—') }}</td><td>{{ $history->changedBy?->name ?? 'System' }}</td><td>{{ $history->remarks ?? '—' }}</td></tr>
                            @empty<tr><td colspan="6">No status or condition changes found.</td></tr>@endforelse</tbody>
                        </table></div>
                        {{ $statusHistories->links() }}
                    </section>
                @endif

                @if ($section === 'reports')
                    <section class="management-section"><div class="management-section-heading"><div><h2>Asset reports</h2><p>View and download the asset register, assignment list, availability, grouped counts and movement history.</p></div></div>
                        <nav class="management-tabs" aria-label="Report types">
                            @php
                                $reportTypes = auth()->user()->role?->slug === 'department_manager'
                                    ? ['assets' => 'Department asset register', 'employee_allocation' => 'Employee asset allocation', 'available' => 'Available assets', 'movements' => 'Asset movement history', 'department_summary' => 'Department asset summary']
                                    : ['assets' => 'Asset register', 'assignments' => 'Assignments', 'available' => 'Available assets', 'department' => 'By department', 'location' => 'By location', 'category' => 'By category', 'movements' => 'Movement history'];
                            @endphp
                            @foreach ($reportTypes as $type => $label)
                                <a href="{{ route('operations.reports', ['type' => $type]) }}" @if ($reportType === $type) aria-current="page" @endif>{{ $label }}</a>
                            @endforeach
                        </nav>
                        <p><a class="button button-secondary" href="{{ route('operations.reports', ['type' => $reportType, 'download' => 1]) }}">Download CSV</a></p>
                        @if ($reportType === 'department_summary')
                            <div class="stats-grid manager-stats" aria-label="Department asset summary">
                                @foreach ($departmentSummary as $metric => $value)
                                    @if ($metric !== 'department')<article class="manager-stat"><p class="stat-label">{{ ucfirst(str_replace('_', ' ', $metric)) }}</p><strong class="stat-value">{{ $value }}</strong></article>@endif
                                @endforeach
                            </div>
                        @endif
                        @if ($reportType !== 'department_summary')
                        <div class="management-table-wrap"><table class="management-table">
                            @if (in_array($reportType, ['assignments', 'employee_allocation'], true))
                                <thead><tr><th>Asset</th><th>Employee</th><th>Department</th><th>Assigned by</th><th>Assigned</th><th>Returned</th></tr></thead>
                                <tbody>@forelse ($reportRows as $row)<tr><td>{{ $row->asset?->asset_code }} · {{ $row->asset?->name }}</td><td>{{ $row->employee?->first_name }} {{ $row->employee?->last_name }}</td><td>{{ $row->department?->name ?? '—' }}</td><td>{{ $row->assignedBy?->name ?? '—' }}</td><td>{{ $row->assigned_at?->format('M j, Y') }}</td><td>{{ $row->closed_at?->format('M j, Y') ?? 'Active' }}</td></tr>@empty<tr><td colspan="6">No assignment records.</td></tr>@endforelse</tbody>
                            @elseif ($reportType === 'movements')
                                <thead><tr><th>Date</th><th>Asset</th><th>Action</th><th>Description</th><th>Responsible user</th></tr></thead>
                                <tbody>@forelse ($reportRows as $row)<tr><td>{{ $row->occurred_at?->format('M j, Y H:i') }}</td><td>{{ $row->asset?->asset_code }} · {{ $row->asset?->name }}</td><td>{{ ucfirst(str_replace('_', ' ', $row->action_type)) }}</td><td>{{ $row->description }}</td><td>{{ $row->user?->name ?? 'System' }}</td></tr>@empty<tr><td colspan="5">No asset movements found.</td></tr>@endforelse</tbody>
                            @elseif (in_array($reportType, ['department', 'location', 'category'], true))
                                <thead><tr><th>{{ ucfirst($reportType) }}</th><th>{{ $reportType === 'department' ? 'Current assignments' : 'Assets' }}</th></tr></thead>
                                <tbody>@forelse ($reportRows as $row)<tr><td>{{ $row->name }}</td><td>{{ $reportType === 'department' ? $row->assigned_assets_count : $row->assets_count }}</td></tr>@empty<tr><td colspan="2">No group records found.</td></tr>@endforelse</tbody>
                            @else
                                <thead><tr><th>Asset code</th><th>Asset</th><th>Category</th><th>Location</th><th>Holder</th><th>Status</th><th>Condition</th></tr></thead>
                                <tbody>@forelse ($reportRows as $row)<tr><td>{{ $row->asset_code }}</td><td>{{ $row->name }}</td><td>{{ $row->category?->name }}</td><td>{{ $row->location?->name ?? '—' }}</td><td>{{ $row->currentEmployee?->first_name }} {{ $row->currentEmployee?->last_name }}</td><td>{{ ucfirst(str_replace('_', ' ', $row->status)) }}</td><td>{{ ucfirst($row->condition) }}</td></tr>@empty<tr><td colspan="7">No assets found.</td></tr>@endforelse</tbody>
                            @endif
                        </table></div>
                        @if ($reportRows){{ $reportRows->links() }}@endif
                        @endif
                    </section>
                @endif

                @if ($section === 'purchases')
                    <section class="management-section">
                        <div class="management-section-heading"><div><h2>Record a purchase</h2><p>Track supplier, purchase order, invoice, cost, and the date equipment was received.</p></div></div>
                        <form class="management-create-form" method="POST" enctype="multipart/form-data" action="{{ route('operations.purchases.store') }}">@csrf
                            <label class="form-field">Asset<select name="asset_id" required><option value="">Select asset</option>@foreach ($assets as $asset)<option value="{{ $asset->id }}">{{ $asset->asset_code }} · {{ $asset->name }}</option>@endforeach</select></label>
                            <label class="form-field">Supplier<input name="supplier" required maxlength="255" value="{{ old('supplier') }}"></label>
                            <label class="form-field">Purchase order reference<input name="purchase_order_reference" maxlength="255" value="{{ old('purchase_order_reference') }}"></label>
                            <label class="form-field">Invoice attachment<input type="file" name="invoice" accept=".pdf,.jpg,.jpeg,.png"></label>
                            <label class="form-field">Purchase cost<input type="number" name="purchase_cost" min="0" step="0.01" required value="{{ old('purchase_cost') }}"></label>
                            <label class="form-field">Received date<input type="date" name="received_at" required value="{{ old('received_at', today()->toDateString()) }}"></label>
                            <button class="button button-primary" type="submit">Save purchase</button>
                        </form>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Received</th><th>Asset</th><th>Supplier</th><th>PO reference</th><th>Cost</th><th>Invoice</th><th>Recorded by</th><th>Actions</th></tr></thead>
                            <tbody>@forelse ($purchaseRecords as $purchase)
                                <tr><td>{{ $purchase->received_at?->format('M j, Y') }}</td><td>{{ $purchase->asset?->asset_code }} · {{ $purchase->asset?->name }}</td><td>{{ $purchase->supplier }}</td><td>{{ $purchase->purchase_order_reference ?? '—' }}</td><td>{{ number_format((float) $purchase->purchase_cost, 2) }}</td><td>@if ($purchase->invoice_path)<a href="{{ route('operations.attachments.download', ['type' => 'invoice', 'id' => $purchase->id]) }}">Download invoice</a>@else — @endif</td><td>{{ $purchase->recordedBy?->name ?? '—' }}</td>
                                    <td><details><summary>Update</summary><form method="POST" action="{{ route('operations.records.update', ['type' => 'purchase', 'record' => $purchase->id]) }}" class="management-create-form">@csrf @method('PUT')
                                        <label class="form-field">Supplier<input name="supplier" value="{{ $purchase->supplier }}" required maxlength="255"></label>
                                        <label class="form-field">PO reference<input name="purchase_order_reference" value="{{ $purchase->purchase_order_reference }}" maxlength="255"></label>
                                        <label class="form-field">Cost<input type="number" name="purchase_cost" min="0" step="0.01" value="{{ $purchase->purchase_cost }}" required></label>
                                        <label class="form-field">Received date<input type="date" name="received_at" value="{{ $purchase->received_at?->format('Y-m-d') }}" required></label>
                                        <button class="button button-secondary" type="submit">Save update</button></form></details>
                                        @if (auth()->user()->role?->slug !== 'finance_officer')<form method="POST" action="{{ route('operations.records.destroy', ['type' => 'purchase', 'record' => $purchase->id]) }}" data-confirm="Permanently delete this purchase record and its invoice?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form>@endif</td></tr>
                            @empty<tr><td colspan="8">No purchase records have been added.</td></tr>@endforelse</tbody>
                        </table></div>{{ $purchaseRecords->links() }}
                    </section>
                @endif

                @if ($section === 'warranties')
                    <section class="management-section">
                        <div class="management-section-heading"><div><h2>Register a warranty</h2><p>Expiry reminders are generated 30, 7, and 1 day before expiry by the daily scheduler.</p></div></div>
                        <form class="management-create-form" method="POST" enctype="multipart/form-data" action="{{ route('operations.warranties.store') }}">@csrf
                            <label class="form-field">Asset<select name="asset_id" required><option value="">Select asset</option>@foreach ($assets as $asset)<option value="{{ $asset->id }}">{{ $asset->asset_code }} · {{ $asset->name }}</option>@endforeach</select></label>
                            <label class="form-field">Warranty provider<input name="provider" required maxlength="255"></label>
                            <label class="form-field">Start date<input type="date" name="starts_at" required></label>
                            <label class="form-field">Expiry date<input type="date" name="expires_at" required></label>
                            <label class="form-field">Warranty document<input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png"></label>
                            <button class="button button-primary" type="submit">Save warranty</button>
                        </form>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Asset</th><th>Provider</th><th>Starts</th><th>Expires</th><th>Document</th><th>Claim records</th><th>Actions</th></tr></thead>
                            <tbody>@forelse ($warranties as $warranty)
                                <tr><td>{{ $warranty->asset?->asset_code }} · {{ $warranty->asset?->name }}</td><td>{{ $warranty->provider }}</td><td>{{ $warranty->starts_at?->format('M j, Y') }}</td><td>{{ $warranty->expires_at?->format('M j, Y') }} @if ($warranty->expires_at?->lt(today()))<strong>Expired</strong>@endif</td><td>@if ($warranty->document_path)<a href="{{ route('operations.attachments.download', ['type' => 'warranty', 'id' => $warranty->id]) }}">Download document</a>@else — @endif</td>
                                    <td>
                                        <form method="POST" action="{{ route('operations.warranties.claims.store', $warranty) }}" class="management-create-form">@csrf
                                            <label class="form-field">Claim reference<input name="claim_reference" maxlength="255"></label>
                                            <label class="form-field">Claim description<input name="description" required maxlength="5000"></label>
                                            <label class="form-field">Submitted date<input type="date" name="submitted_at" required value="{{ today()->toDateString() }}"></label>
                                            <button class="button button-secondary" type="submit">Add claim</button>
                                        </form>
                                        @foreach ($warranty->claims as $claim)
                                            <form method="POST" action="{{ route('operations.warranties.claims.update', $claim) }}" class="management-create-form">@csrf @method('PUT')
                                                <span>{{ $claim->claim_reference ?? 'Claim #'.$claim->id }}: {{ $claim->description }}</span>
                                                <label class="form-field">Status<select name="status">@foreach (['submitted', 'in_review', 'approved', 'rejected', 'completed'] as $status)<option value="{{ $status }}" @selected($claim->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                                                <label class="form-field">Resolution<input name="resolution" value="{{ $claim->resolution }}" maxlength="5000"></label>
                                                <button class="button button-secondary" type="submit">Update claim</button>
                                            </form>
                                                <form method="POST" action="{{ route('operations.records.destroy', ['type' => 'claim', 'record' => $claim->id]) }}" data-confirm="Permanently delete this warranty claim?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete claim</button></form>
                                        @endforeach
                                    </td><td><details><summary>Update</summary><form method="POST" action="{{ route('operations.records.update', ['type' => 'warranty', 'record' => $warranty->id]) }}" class="management-create-form">@csrf @method('PUT')
                                        <label class="form-field">Provider<input name="provider" value="{{ $warranty->provider }}" maxlength="255" required></label>
                                        <label class="form-field">Starts<input type="date" name="starts_at" value="{{ $warranty->starts_at?->format('Y-m-d') }}" required></label>
                                        <label class="form-field">Expires<input type="date" name="expires_at" value="{{ $warranty->expires_at?->format('Y-m-d') }}" required></label>
                                        <button class="button button-secondary" type="submit">Save update</button></form></details>
                                        <form method="POST" action="{{ route('operations.records.destroy', ['type' => 'warranty', 'record' => $warranty->id]) }}" data-confirm="Permanently delete this warranty and its claims?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form></td>
                                </tr>
                            @empty<tr><td colspan="7">No warranty records have been added.</td></tr>@endforelse</tbody>
                        </table></div>{{ $warranties->links() }}
                    </section>
                @endif

                @if ($section === 'verification')
                    <section class="management-section">
                        <div class="management-section-heading"><div><h2>Record an asset check</h2><p>Record the verifier and identify missing, mismatched, or unregistered equipment.</p></div></div>
                        <form class="management-create-form" method="POST" action="{{ route('operations.verification.store') }}">@csrf
                            <label class="form-field">Finding<select name="finding" required>@foreach (['verified', 'missing', 'mismatch', 'unregistered'] as $finding)<option value="{{ $finding }}">{{ ucfirst($finding) }}</option>@endforeach</select></label>
                            <label class="form-field">Expected asset<select name="asset_id"><option value="">Not registered / not applicable</option>@foreach ($assets as $asset)<option value="{{ $asset->id }}">{{ $asset->asset_code }} · {{ $asset->name }}</option>@endforeach</select></label>
                            <label class="form-field">Observed asset code<input name="observed_asset_code" maxlength="255"></label>
                            <label class="form-field">Verified date<input type="datetime-local" name="verified_at" required value="{{ now()->format('Y-m-d\TH:i') }}"></label>
                            <label class="form-field">Notes<input name="notes" maxlength="5000"></label>
                            <button class="button button-primary" type="submit">Save verification</button>
                        </form>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Date</th><th>Verifier</th><th>Asset expected</th><th>Observed code</th><th>Finding</th><th>Notes</th><th>Actions</th></tr></thead>
                            <tbody>@forelse ($verificationSessions as $session)
                                @forelse ($session->items as $item)
                                    <tr><td>{{ $session->verified_at?->format('M j, Y H:i') }}</td><td>{{ $session->verifier?->name }}</td><td>{{ $item->asset?->asset_code ?? '—' }}</td><td>{{ $item->observed_asset_code ?? '—' }}</td><td>{{ ucfirst($item->finding) }}</td><td>{{ $item->notes ?? $session->notes }}</td>
                                        <td><details><summary>Update</summary><form method="POST" action="{{ route('operations.records.update', ['type' => 'verification', 'record' => $item->id]) }}" class="management-create-form">@csrf @method('PUT')
                                            <label class="form-field">Date<input type="datetime-local" name="verified_at" value="{{ $session->verified_at?->format('Y-m-d\TH:i') }}" required></label>
                                            <label class="form-field">Finding<select name="finding">@foreach (['verified', 'missing', 'mismatch', 'unregistered'] as $finding)<option value="{{ $finding }}" @selected($item->finding === $finding)>{{ ucfirst($finding) }}</option>@endforeach</select></label>
                                            <label class="form-field">Observed code<input name="observed_asset_code" value="{{ $item->observed_asset_code }}" maxlength="255"></label>
                                            <label class="form-field">Notes<input name="notes" value="{{ $item->notes }}" maxlength="5000"></label>
                                            <button class="button button-secondary" type="submit">Save update</button></form></details>
                                            <form method="POST" action="{{ route('operations.records.destroy', ['type' => 'verification', 'record' => $item->id]) }}" data-confirm="Permanently delete this verification finding?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form></td></tr>
                                @empty<tr><td colspan="7">No findings in this verification session.</td></tr>@endforelse
                            @empty<tr><td colspan="7">No asset verifications recorded.</td></tr>@endforelse</tbody>
                        </table></div>{{ $verificationSessions->links() }}
                    </section>
                @endif

                @if ($section === 'disposals')
                    <section class="management-section">
                        <div class="management-section-heading"><div><h2>Request asset disposal</h2><p>Disposal approval is required; assets with active assignments or maintenance cannot be disposed.</p></div></div>
                        <form class="management-create-form" method="POST" action="{{ route('operations.disposals.store') }}">@csrf
                            <label class="form-field">Asset<select name="asset_id" required><option value="">Select asset</option>@foreach ($assets as $asset)<option value="{{ $asset->id }}">{{ $asset->asset_code }} · {{ $asset->name }}</option>@endforeach</select></label>
                            <label class="form-field">Disposal reason<input name="reason" required minlength="10" maxlength="5000"></label>
                            <button class="button button-primary" type="submit">Request disposal</button>
                        </form>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Asset</th><th>Reason</th><th>Requested by</th><th>Status</th><th>Approval / disposal date</th><th>Actions</th></tr></thead>
                            <tbody>@forelse ($disposals as $disposal)
                                <tr><td>{{ $disposal->asset?->asset_code }} · {{ $disposal->asset?->name }}</td><td>{{ $disposal->reason }}</td><td>{{ $disposal->requestedBy?->name }}</td><td>{{ ucfirst($disposal->status) }}</td>
                                    <td>@if ($disposal->status === 'pending')
                                        <form method="POST" action="{{ route('operations.disposals.review', $disposal) }}" class="management-create-form">@csrf @method('PUT')
                                            <label class="form-field">Decision<select name="decision" required><option value="approve">Approve</option><option value="reject">Reject</option></select></label>
                                            <label class="form-field">Disposal date<input type="datetime-local" name="disposed_at" value="{{ now()->format('Y-m-d\TH:i') }}"></label>
                                            <label class="form-field">Review remarks<input name="reviewer_remarks" maxlength="5000"></label>
                                            <button class="button button-primary" type="submit">Review</button>
                                        </form>
                                    @else {{ $disposal->reviewedBy?->name }} · {{ $disposal->disposed_at?->format('M j, Y') ?? 'Not disposed' }}<br>{{ $disposal->reviewer_remarks }} @endif</td>
                                    <td>@if (in_array($disposal->status, ['pending', 'rejected'], true))<form method="POST" action="{{ route('operations.records.destroy', ['type' => 'disposal', 'record' => $disposal->id]) }}" data-confirm="Permanently delete this disposal request?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form>@else — @endif</td>
                                </tr>
                            @empty<tr><td colspan="6">No disposal requests recorded.</td></tr>@endforelse</tbody>
                        </table></div>{{ $disposals->links() }}
                    </section>
                @endif

                @if ($section === 'maintenance')
                    <section class="management-section">
                        <div class="management-section-heading"><div><h2>Submit a maintenance request</h2><p>Describe the problem, attach a photo, and assign a technician.</p></div></div>
                        <form class="management-create-form" method="POST" enctype="multipart/form-data" action="{{ route('operations.maintenance.store') }}">@csrf
                            <label class="form-field">Asset<select name="asset_id" required><option value="">Select asset</option>@foreach ($assets as $asset)<option value="{{ $asset->id }}">{{ $asset->asset_code }} · {{ $asset->name }}</option>@endforeach</select></label>
                            @if (auth()->user()->role?->slug === 'it_technician')
                                <input type="hidden" name="assigned_to_user_id" value="{{ auth()->id() }}">
                                <p class="form-field">Assigned technician: {{ auth()->user()->name }}</p>
                            @else
                                <label class="form-field">Technician<select name="assigned_to_user_id"><option value="">Unassigned</option>@foreach ($technicians as $technician)<option value="{{ $technician->id }}">{{ $technician->name }}</option>@endforeach</select></label>
                            @endif
                            <label class="form-field">Problem description<input name="description" required maxlength="5000"></label>
                            <label class="form-field">Photo attachment<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
                            <button class="button button-primary" type="submit">Create maintenance request</button>
                        </form>
                        <form class="management-create-form" method="GET" action="{{ route('operations.maintenance') }}">
                            <label class="form-field">Filter maintenance status<select name="status"><option value="">All statuses</option>@foreach (['requested', 'in_progress', 'completed'] as $status)<option value="{{ $status }}" @selected(($maintenanceStatus ?? '') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                            <button class="button button-secondary" type="submit">Apply filter</button><a class="button button-secondary" href="{{ route('operations.maintenance') }}">Clear</a>
                        </form>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Maintenance ID</th><th>Reported</th><th>Asset / problem</th><th>Reported by</th><th>Photo</th><th>Technician</th><th>Status</th><th>Cost</th><th>Completed</th><th>Save</th></tr></thead>
                            <tbody>@forelse ($maintenanceRecords as $record)
                                <tr><td>#{{ $record->id }}</td><td>{{ $record->reported_at?->format('M j, Y') }}</td><td>{{ $record->asset?->asset_code }} · {{ $record->asset?->name }}<br>{{ $record->description }}</td><td>{{ $record->createdBy?->name ?? '—' }}</td>
                                    <td>@if ($record->attachment_path && (auth()->user()->role?->slug !== 'it_technician' || $record->assigned_to_user_id === auth()->id()))<a href="{{ route('operations.attachments.download', ['type' => 'maintenance', 'id' => $record->id]) }}">View photo</a>@else — @endif</td>
                                    <td colspan="5"><form id="ops-maintenance-{{ $record->id }}" method="POST" action="{{ route('operations.maintenance.update', $record) }}" class="management-create-form">@csrf @method('PUT')
                                        @if (auth()->user()->role?->slug === 'it_technician')
                                            <input type="hidden" name="assigned_to_user_id" value="{{ auth()->id() }}">
                                            <p class="form-field">Technician: {{ auth()->user()->name }}</p>
                                        @else
                                            <label class="form-field">Technician<select name="assigned_to_user_id"><option value="">Unassigned</option>@foreach ($technicians as $technician)<option value="{{ $technician->id }}" @selected($record->assigned_to_user_id === $technician->id)>{{ $technician->name }}</option>@endforeach</select></label>
                                        @endif
                                        <label class="form-field">Repair status<select name="status">@foreach (['requested', 'in_progress', 'completed'] as $status)<option value="{{ $status }}" @selected($record->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                                        <label class="form-field">Cost<input type="number" min="0" step="0.01" name="cost" value="{{ $record->cost }}"></label>
                                        <label class="form-field">Completion date<input type="datetime-local" name="completed_at" value="{{ $record->completed_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i') }}"></label>
                                        @if (auth()->user()->role?->slug === 'it_technician')<label class="form-field">Technical notes<textarea name="technical_notes" rows="2" required minlength="3" maxlength="5000">{{ old('technical_notes') }}</textarea></label>@endif
                                        <button class="button button-secondary" type="submit">Save update</button>
                                    </form>@if ($record->status === 'completed' && in_array(auth()->user()->role?->slug, ['admin', 'manager', 'asset_controller'], true))<form method="POST" action="{{ route('operations.records.destroy', ['type' => 'maintenance', 'record' => $record->id]) }}" data-confirm="Permanently delete this completed maintenance record and attachment?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form>@endif</td>
                                </tr>
                            @empty<tr><td colspan="10">No maintenance requests yet.</td></tr>@endforelse</tbody>
                        </table></div>{{ $maintenanceRecords->links() }}
                    </section>
                @endif

                @if ($section === 'people')
                    <section class="management-section">
                        <div class="management-section-heading"><div><h2>Employee asset register</h2><p>Read-only view of active employees and the assets currently assigned to them.</p></div></div>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Employee</th><th>Department</th><th>Job title</th><th>Asset count</th><th>Assigned assets</th></tr></thead>
                            <tbody>@forelse ($employees as $employee)
                                <tr>
                                    <td>{{ $employee->first_name }} {{ $employee->last_name }}<br>{{ $employee->email }}</td>
                                    <td>{{ $employee->department?->name ?? '—' }}</td>
                                    <td>{{ $employee->job_title ?? '—' }}</td>
                                    <td>{{ $employee->assets->count() }}</td>
                                    <td>@forelse ($employee->assets as $asset)<span>{{ $asset->asset_code }} · {{ $asset->name }} ({{ ucfirst(str_replace('_', ' ', $asset->status)) }})</span>@if (! $loop->last)<br>@endif @empty — @endforelse</td>
                                </tr>
                            @empty<tr><td colspan="5">No active employee profiles found.</td></tr>@endforelse</tbody>
                        </table></div>
                        {{ $employees->links() }}
                    </section>
                @endif

                @if ($section === 'notifications')
                    <section class="management-section">
                        <div class="management-section-heading"><div><h2>Your notifications</h2><p>{{ $unreadNotificationCount }} unread notification(s). Assignments, request approvals, maintenance, and warranty reminders appear here.</p></div>
                            @if ($unreadNotificationCount > 0)
                                <form method="POST" action="{{ auth()->user()->role?->slug === 'employee' ? route('employee.notifications.read-all') : route('operations.notifications.read-all') }}">@csrf<button class="button button-secondary" type="submit">Mark all read</button></form>
                            @endif
                        </div>
                        <div class="management-table-wrap"><table class="management-table">
                            <thead><tr><th>Date</th><th>Notification</th><th>Status</th><th>Action</th></tr></thead>
                            <tbody>@forelse ($notifications as $notification)
                                <tr><td>{{ $notification->created_at?->format('M j, Y H:i') }}</td><td><strong>{{ $notification->data['title'] ?? 'Asset update' }}</strong><br>{{ $notification->data['message'] ?? '' }}</td>
                                    <td>{{ $notification->read_at ? 'Read' : 'Unread' }}</td><td>
                                        @if (! $notification->read_at)
                                            <form method="POST" action="{{ auth()->user()->role?->slug === 'employee' ? route('employee.notifications.read', $notification->id) : route('operations.notifications.read', $notification->id) }}">@csrf<button class="button button-secondary" type="submit">Mark read</button></form>
                                        @endif
                                        @if (auth()->user()->role?->slug === 'employee' || in_array(auth()->user()->role?->slug, ['admin', 'manager', 'asset_controller'], true))<form method="POST" action="{{ auth()->user()->role?->slug === 'employee' ? route('employee.notifications.destroy', $notification->id) : route('operations.records.destroy', ['type' => 'notification', 'record' => $notification->id]) }}" data-confirm="Permanently delete this notification?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form>@endif
                                        @if (! empty($notification->data['url']))<a href="{{ $notification->data['url'] }}">Open</a>@endif
                                    </td></tr>
                            @empty<tr><td colspan="4">You have no notifications.</td></tr>@endforelse</tbody>
                        </table></div>{{ $notifications->links() }}
                    </section>
                @endif
            </div>
</x-layouts.app>
