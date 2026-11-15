{{-- A message box. Tones: success, danger, warning, info. --}}
@props([
    'tone' => 'info',
])

@php
    $icon = match ($tone) {
        'success' => 'check-circle',
        'info' => 'info',
        default => 'alert',
    };
@endphp

<div {{ $attributes->merge(['class' => 'ui-alert ui-tone-'.$tone, 'role' => in_array($tone, ['danger', 'warning'], true) ? 'alert' : 'status']) }}>
    <x-icon :name="$icon" />
    <div>{{ $slot }}</div>
</div>
