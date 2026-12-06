{{--
    A small coloured label. Either pass a tone (success, warning, danger,
    info, neutral, primary) and text, or pass a status and the tone and
    text are picked for you: <x-badge status="under_maintenance" />
--}}
@props([
    'status' => null,
    'tone' => null,
])

@php
    $statusTones = [
        'available' => 'success', 'active' => 'success', 'completed' => 'success', 'good' => 'success', 'open' => 'success',
        'fulfilled' => 'success', 'verified' => 'success', 'found' => 'success',
        'assigned' => 'primary', 'in_use' => 'primary',
        'pending' => 'warning', 'requested' => 'warning', 'reported' => 'warning', 'approved' => 'info', 'awaiting_receipt' => 'warning', 'under_maintenance' => 'warning', 'fair' => 'warning', 'expiring' => 'warning',
        'in_progress' => 'info', 'transferred' => 'info', 'returned' => 'info', 'in_review' => 'info', 'unregistered' => 'info', 'submitted' => 'warning', 'mismatch' => 'warning',
        'rejected' => 'danger', 'cancelled' => 'danger', 'damaged' => 'danger', 'missing' => 'danger', 'expired' => 'danger', 'lost' => 'danger',
        'disposed' => 'neutral', 'inactive' => 'neutral', 'closed' => 'neutral',
    ];
    $key = $status !== null ? str_replace(['-', ' '], '_', strtolower(trim((string) $status))) : null;
    $resolvedTone = $tone ?? ($key !== null ? ($statusTones[$key] ?? 'neutral') : 'neutral');
@endphp

<span {{ $attributes->merge(['class' => 'ui-badge ui-tone-'.$resolvedTone, 'data-status' => $key]) }}>{{ $slot->isEmpty() && $key !== null ? ucfirst(str_replace('_', ' ', $key)) : $slot }}</span>
