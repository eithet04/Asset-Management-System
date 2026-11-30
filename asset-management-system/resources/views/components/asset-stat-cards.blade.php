{{--
    The four asset counts shown on overview dashboards: total, available, assigned and
    "needs attention" (under maintenance + damaged). Disposed assets are named under the total.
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
    $attention = $maintenance + $damaged;
    $cards = [
        ['Total assets', $total, $disposed > 0 ? number_format($disposed).' retired from service' : 'Registered in the system', 'assets', 'primary', null],
        ['Available', $available, 'Not currently assigned', 'check-circle', 'success', 'available'],
        ['Assigned', $assigned, 'With employees or locations', 'assignments', 'info', 'assigned'],
        ['Under maintenance', $maintenance, 'Inspection or repair', 'maintenance', 'warning', 'under_maintenance'],
        ['Damaged condition', $damaged, 'Not ready for use', 'alert', $damaged > 0 ? 'danger' : 'neutral', 'damaged'],
    ];
@endphp

<section {{ $attributes->merge(['class' => 'ui-stat-grid', 'aria-label' => 'Asset summary']) }}>
    @foreach ($cards as [$label, $value, $hint, $icon, $tone, $status])
        <x-stat-card :label="$label" :value="number_format($value)" :hint="$hint" :icon="$icon" :tone="$tone"
            :href="$filterRoute && ($status || $label === 'Total assets') ? route($filterRoute, array_filter([in_array($status, ['damaged', 'under_maintenance'], true) ? 'condition' : 'status' => $status])) : null" />
    @endforeach
</section>
