@php
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening');
@endphp

<x-layouts.app title="Dashboard" section="Workspace">
    <div class="ui-page">
        <x-page-header :title="'Good '.$greeting.', '.auth()->user()->name" description="Here’s what’s happening with your assets today.">
            <x-slot:actions>
                <a class="ui-btn ui-btn-secondary" href="{{ route('operations.assets') }}">Open asset register</a>
                <a class="ui-btn ui-btn-primary" href="{{ route('operations.assets') }}#register-asset"><x-icon name="plus" /> Register asset</a>
            </x-slot:actions>
        </x-page-header>

        <x-flash-messages />

        <x-asset-stat-cards :total="$totalAssets" :available="$availableAssets" :assigned="$assignedAssets"
            :maintenance="$maintenanceAssets" :damaged="$damagedAssets" :disposed="$disposedAssets" filter-route="operations.assets" />

        <x-card title="Recent activities" description="Latest registrations, assignments, returns, transfers and status changes.">
            <x-slot:actions>
                <a class="ui-link" href="{{ route('operations.history') }}">View all history</a>
            </x-slot:actions>
            <x-activity-feed :activities="$recentActivities" />
        </x-card>
    </div>
</x-layouts.app>
