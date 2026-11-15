{{--
    Admin set-up pages. Each section lives in admin/sections/{section}.blade.php.
    (Categories and Maintenance now open the shared operations pages; their
    sections are kept here so the Phase 3 page merge can still be undone.)
--}}
@php
    $descriptions = [
        'categories' => 'Archive categories instead of deleting them, so asset history stays intact.',
        'locations' => 'Organize assets by branch, office, room or storage area.',
        'branches' => 'Company branches. Locations and employees stay linked when a branch is made inactive.',
        'departments' => 'Employees and assignment history stay linked when a department is made inactive.',
        'users' => 'Create accounts, assign roles and departments, and turn sign-in access on or off.',
        'maintenance' => 'Record a repair, assign a technician and track progress. In-progress work updates the asset status.',
        'settings' => 'Company name, contact details, timezone and currency.',
    ];
    $activeOptions = ['1' => 'Active', '0' => 'Inactive'];
@endphp

<x-layouts.app :title="$pageTitle" section="Administration">
    <div class="ui-page">
        @include('admin.sections.'.$section)
    </div>
</x-layouts.app>
