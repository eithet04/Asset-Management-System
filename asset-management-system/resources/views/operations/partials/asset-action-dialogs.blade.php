{{--
    Phase 10 one-page asset actions: one form per action, shared by every row.
    The row's button fills it in (data-fill-* in resources/js/shell.js): the asset id,
    the label shown at the top and, for a return, the employee's reason.

    @include('operations.partials.asset-action-dialogs', [
        'actionDialogs' => ['assign', 'return', 'transfer', 'send'],
        'redirectTo' => 'assets',            // page to come back to: assets or status
        'actionEmployees' => $employees,     // active employees (a department manager sees only theirs)
        'actionDepartments' => $departments,
        'actionLocations' => $locations,     // transfer only
        'actionTechnicians' => $technicians, // send to IT only
    ])
--}}
@php
    $employeeOptions = $actionEmployees->mapWithKeys(fn ($employee) => [$employee->id => trim($employee->first_name.' '.$employee->last_name).($employee->department ? ' — '.$employee->department->name : '')])->all();
    $oldAsset = fn (string $dialog) => old('_dialog') === $dialog ? old('asset_id') : '';
@endphp

@if (in_array('assign', $actionDialogs, true))
    <x-dialog-form id="asset-assign" title="Assign asset" :action="route('operations.assignments.store')" submit="Assign">
        <input type="hidden" name="asset_id" value="{{ $oldAsset('asset-assign') }}">
        <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
        <div class="ui-field ui-field-full"><span class="ui-label">Asset</span><p class="ui-note" data-fill-text="asset">{{ $oldAsset('asset-assign') ? 'Selected asset' : '' }}</p></div>
        <x-form.field scope="asset-assign" name="assignment_type" label="Assign to" type="select" :options="['employee' => 'Employee', 'location' => 'Location']" required :wide="true" />
        <div class="ui-field-full" data-assignment-target="employee">
            <x-form.field scope="asset-assign" name="employee_id" label="Employee" type="select" :options="$employeeOptions" placeholder="Select an employee" :wide="true" data-searchable />
        </div>
        <div class="ui-field-full" data-assignment-target="location" hidden>
            <x-form.field scope="asset-assign" name="location_id" label="Location" type="select" :options="($actionLocations ?? $locations)->pluck('name', 'id')->all()" placeholder="Select a location" :wide="true" data-searchable />
        </div>
        <x-form.field scope="asset-assign" name="assigned_at" label="Assignment date" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
        <x-form.field scope="asset-assign" name="remarks" label="Remarks" maxlength="5000" :wide="true" />
    </x-dialog-form>
@endif

@if (in_array('return', $actionDialogs, true))
    <x-dialog-form id="asset-return" title="Record return" :action="route('operations.returns.store-for-asset')" submit="Record return">
        <input type="hidden" name="asset_id" value="{{ $oldAsset('asset-return') }}">
        <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
        <div class="ui-field ui-field-full"><span class="ui-label">Asset</span><p class="ui-note" data-fill-text="asset"></p></div>
        <div class="ui-field ui-field-full" data-fill-part="reason" hidden><span class="ui-label">Employee says</span><p class="ui-note" data-fill-text="reason"></p></div>
        <x-form.field scope="asset-return" name="returned_at" label="Returned" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
        <x-form.field scope="asset-return" name="return_location_id" label="Return location" type="select" :options="($actionLocations ?? $locations)->pluck('name', 'id')->all()" placeholder="Select location" required />
        <x-form.field scope="asset-return" name="returned_condition" label="Condition" type="select" :options="array_intersect_key($conditionOptions, array_flip(['good', 'fair', 'damaged']))" required />
        <x-form.field scope="asset-return" name="next_status" label="What happens next" type="select" required :wide="true" placeholder="Choose what happens next"
            :options="['available' => 'Available: no active assignment', 'send_to_it' => 'Report for maintenance review']" />
        <x-form.field scope="asset-return" name="remarks" label="Remarks" maxlength="5000" :wide="true" hint="When you send it to IT, this becomes the problem description." />
    </x-dialog-form>
@endif

@if (in_array('transfer', $actionDialogs, true))
    <x-dialog-form id="asset-transfer" title="Transfer asset" description="Choose either a new employee or a new location." :action="route('operations.transfers.store')" submit="Transfer">
        <input type="hidden" name="asset_id" value="{{ $oldAsset('asset-transfer') }}">
        <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
        <div class="ui-field ui-field-full"><span class="ui-label">Asset</span><p class="ui-note" data-fill-text="asset"></p></div>
        <x-form.field scope="asset-transfer" name="to_employee_id" label="New holder" type="select" :options="$employeeOptions" placeholder="Assign to location (no employee)" :wide="true" data-searchable />
        <x-form.field scope="asset-transfer" name="to_location_id" label="New location" type="select" :options="$actionLocations->pluck('name', 'id')->all()" placeholder="Select only for a location transfer" />
        <x-form.field scope="asset-transfer" name="transferred_at" label="Transfer date" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
        <x-form.field scope="asset-transfer" name="reason" label="Reason" type="textarea" rows="2" required maxlength="5000" :wide="true" />
    </x-dialog-form>
@endif

@if (in_array('send', $actionDialogs, true))
    <x-dialog-form id="asset-send" title="Send to IT" description="The asset condition becomes Under maintenance until receipt is confirmed." :action="route('operations.maintenance.store')" submit="Send to IT" :files="true">
        <input type="hidden" name="asset_id" value="{{ $oldAsset('asset-send') }}">
        <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
        <div class="ui-field ui-field-full"><span class="ui-label">Asset</span><p class="ui-note" data-fill-text="asset"></p></div>
        <x-form.field scope="asset-send" name="assigned_to_user_id" label="IT technician" type="select" :options="$actionTechnicians->pluck('name', 'id')->all()" placeholder="Select an IT technician" required :wide="true" />
        <x-form.field scope="asset-send" name="description" label="Problem description" type="textarea" required maxlength="5000" :wide="true" />
        <x-form.field scope="asset-send" name="photo" label="Photo (optional)" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WebP." :wide="true" />
    </x-dialog-form>
@endif

@include('operations.partials.assignment-target-script')
