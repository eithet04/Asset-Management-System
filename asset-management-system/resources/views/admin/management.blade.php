{{--
    Admin set-up pages. Each section lives in admin/sections/{section}.blade.php.
    (Items and Maintenance now open the shared operations pages; their
    sections are kept here so the Phase 3 page merge can still be undone.)
--}}
@php
    $descriptions = [
        'categories' => 'Archive items instead of deleting them, so asset history stays intact.',
        'locations' => 'Manage godowns, storerooms, offices and meeting rooms by name.',
        'departments' => 'Manage employee departments while keeping assignment history intact.',
        'users' => 'Create accounts, assign roles, and turn sign-in access on or off.',
        'maintenance' => 'Record a repair, assign a technician and track progress. In-progress work updates the asset status.',
        'settings' => 'Company name, support contact and currency.',
    ];
    $activeOptions = ['1' => 'Active', '0' => 'Inactive'];
@endphp

<x-layouts.app :title="$pageTitle" section="Administration">
    <div class="ui-page">
        @include('admin.sections.'.$section)
    </div>
</x-layouts.app>
