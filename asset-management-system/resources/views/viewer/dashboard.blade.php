@extends('viewer.layout')

@section('content')
    @php
        $greeting = now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening');
    @endphp

    <x-page-header :title="'Good '.$greeting.', '.$user->name" description="A live, read-only view of company asset information.">
        <x-slot:actions><x-badge tone="info">Read-only access</x-badge></x-slot:actions>
    </x-page-header>

    <x-flash-messages />

    @if ($canViewStatistics)
        <section class="ui-stat-grid" aria-label="Asset statistics">
            <x-stat-card label="Total assets" :value="number_format($statusCounts->sum())" icon="assets" hint="Across the company inventory" />
            <x-stat-card label="Available" :value="number_format((int) $statusCounts->get('available', 0))" icon="check-circle" tone="success" hint="Ready for assignment" />
            <x-stat-card label="Assigned" :value="number_format((int) $statusCounts->get('assigned', 0))" icon="assignments" tone="info" hint="Currently in use" />
            @php
                $attention = (int) $statusCounts->get('under_maintenance', 0) + (int) $statusCounts->get('damaged', 0);
            @endphp
            <x-stat-card label="Needs attention" :value="number_format($attention)" icon="alert" :tone="$attention > 0 ? 'danger' : 'neutral'" :hint="number_format((int) $statusCounts->get('under_maintenance', 0)).' in repair · '.number_format((int) $statusCounts->get('damaged', 0)).' damaged'" />
        </section>

        <x-card title="Asset status breakdown" :description="number_format($statusCounts->sum()).' total assets, by operational status.'">
            <x-slot:actions><a class="ui-link" href="{{ route('viewer.assets') }}">All assets</a></x-slot:actions>
            <x-status-meters :counts="$statusCounts" label="Asset count by status" />
        </x-card>
    @else
        <x-card>
            <x-empty-state title="Company asset information" message="Browse the asset list, or see assets by category, department and location." icon="assets">
                <a class="ui-btn ui-btn-primary ui-btn-sm" href="{{ route('viewer.assets') }}">Open the asset list</a>
            </x-empty-state>
        </x-card>
    @endif

    <x-profile-form :user="$user" :avatar-url="$avatarUrl" :profile-action="route('viewer.profile.update')" :password-action="route('viewer.password.update')" />
@endsection
