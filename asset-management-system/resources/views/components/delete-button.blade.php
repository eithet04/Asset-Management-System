{{-- A small button that sends a DELETE request after the shared confirmation dialog. --}}
@props([
    'action',
    'confirm',
    'label' => 'Delete',
    'title' => null,
])

<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}" data-confirm-button="{{ $label }}" @if ($title) data-confirm-title="{{ $title }}" @endif>
    @csrf
    @method('DELETE')
    <button {{ $attributes->merge(['class' => 'ui-btn ui-btn-ghost ui-btn-sm', 'type' => 'submit']) }}>{{ $label }}</button>
</form>
