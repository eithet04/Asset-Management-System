{{--
    Shared page for every asset-operations section. Each section lives in
    operations/sections/{section}.blade.php and gets these shared variables:
    $role, $statusOptions, $conditionOptions, $formatName.
--}}
@php
    $role = auth()->user()->role?->slug;
    $canRecordReturns = $role !== 'admin';
    $statusOptions = ['available' => 'Available', 'assigned' => 'Assigned', 'disposed' => 'Disposed'];
    $conditionOptions = ['good' => 'Good', 'fair' => 'Fair', 'damaged' => 'Damaged', 'under_maintenance' => 'Under maintenance'];
    $formatName = fn ($person) => $person ? trim($person->first_name.' '.$person->last_name) : null;
    $descriptions = [
        'assets' => 'Register, search and update every asset in the company register.',
        'categories' => $role === 'admin' ? 'Archive items instead of deleting them, so asset history stays intact.' : 'Read-only list. The System Admin manages item setup.',
        'assignments' => 'Give available assets to employees and record returns.',
        'returns' => 'Close active assignments and set each asset’s next status.',
        'transfers' => 'Move an asset to a new holder or location. Every move is kept in the history.',
        'status' => 'Statuses: Available, Assigned, Disposed. Conditions: Good, Fair, Damaged, Under maintenance.',
        'requests' => 'Review requests, inspect existing allocations, assign matching available assets, or cancel with a reason.',
        'my-requests' => 'Ask for equipment and follow each request until it is fulfilled.',
        'my-maintenance' => 'Report a problem with an authorized asset and follow its repair progress.',
        'history' => 'Registration, assignment, return, transfer, maintenance and status events, with who did them.',
        'reports' => 'View and download the asset register, assignments, availability, grouped counts and movement history.',
        'purchases' => 'Supplier, purchase order, invoice, cost and the date each item was received.',
        'warranties' => 'Reminders go out 30, 7 and 1 day before a warranty expires.',
        'verification' => 'Record physical checks and flag missing, mismatched or unregistered equipment.',
        'disposals' => 'Disposal needs approval. Assets that are assigned or in maintenance can’t be disposed.',
        'maintenance' => 'Report problems, assign a technician and track each repair.',
        'people' => 'Active employees and the assets they currently hold.',
        'notifications' => 'Assignments, request decisions, maintenance and warranty reminders.',
    ];
@endphp

<x-layouts.app :title="$pageTitle" section="Asset operations">
    <div class="ui-page">
        @include('operations.sections.'.$section)
    </div>
</x-layouts.app>
