{{--
    Asset counts shown on the Admin and Asset Controller dashboards.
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
        ['Total assets', $total, $disposed > 0 ? number_format($disposed).' retired from service' : 'Registered in the system', 'assets', 'primary', null],
        ['Available', $available, 'Unassigned and ready for use', 'check-circle', 'success', 'available'],
        ['Assigned', $assigned, 'With employees or locations', 'assignments', 'info', 'assigned'],
        ['Under maintenance', $maintenance, 'Inspection or repair', 'maintenance', 'warning', 'under_maintenance'],
        ['Damaged condition', $damaged, 'Not ready for use', 'alert', $damaged > 0 ? 'danger' : 'neutral', 'damaged'],
        ['Disposed', $disposed, 'Removed from service', 'disposals', 'neutral', 'disposed'],
    ];
@endphp

<section {{ $attributes->merge(['class' => 'ui-stat-grid ui-stat-grid--asset-summary', 'aria-label' => 'Asset summary']) }}>
    @foreach ($cards as [$label, $value, $hint, $icon, $tone, $status])
        <x-stat-card :label="$label" :value="number_format($value)" :hint="$hint" :icon="$icon" :tone="$tone"
            :href="$filterRoute && ($status || $label === 'Total assets') ? route($filterRoute, array_filter([in_array($status, ['damaged', 'under_maintenance'], true) ? 'condition' : 'status' => $status])) : null" />
    @endforeach
</section>
