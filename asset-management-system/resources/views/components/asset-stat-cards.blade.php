{{--
    The six asset counts shown on overview dashboards.
    Pass filter-route (e.g. "operations.assets") to make each card open the
    asset list filtered by that status.
--}}
@props([
    'total',
    'available',
    'assigned',
    'maintenance',
    'damaged',
    'disposed',
    'filterRoute' => null,
])

@php
    $cards = [
        ['Total assets', $total, 'Registered in the system', 'assets', 'primary', null],
        ['Available', $available, 'Ready to assign', 'check-circle', 'success', 'available'],
        ['Assigned', $assigned, 'With employees', 'assignments', 'info', 'assigned'],
        ['Under maintenance', $maintenance, 'Being repaired', 'maintenance', 'warning', 'under_maintenance'],
        ['Damaged', $damaged, 'Needs attention', 'alert', 'danger', 'damaged'],
        ['Disposed', $disposed, 'Retired from service', 'disposals', 'neutral', 'disposed'],
    ];
@endphp

<section {{ $attributes->merge(['class' => 'ui-stat-grid', 'aria-label' => 'Asset summary']) }}>
    @foreach ($cards as [$label, $value, $hint, $icon, $tone, $status])
        <x-stat-card :label="$label" :value="number_format($value)" :hint="$hint" :icon="$icon" :tone="$tone"
            :href="$filterRoute ? route($filterRoute, array_filter(['status' => $status])) : null" />
    @endforeach
</section>
