{{-- A small button that sends a DELETE request after the shared confirmation dialog. --}}
@props([
    'action',
    'confirm',
    'label' => 'Delete',
    'title' => null,
    'icon' => null,
    'tooltip' => null,
])

<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}" data-confirm-button="{{ $label }}" @if ($title) data-confirm-title="{{ $title }}" @endif>
    @csrf
    @method('DELETE')
    <button {{ $attributes->merge(['class' => 'ui-btn ui-btn-ghost ui-btn-sm', 'type' => 'submit']) }} @if ($tooltip) title="{{ $tooltip }}" @endif>@if ($icon)<x-icon :name="$icon" /><span class="sr-only">{{ $label }}</span>@else{{ $label }}@endif</button>
</form>
