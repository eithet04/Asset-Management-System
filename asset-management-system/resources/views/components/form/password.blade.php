{{--
    A password field with a show/hide button (handled by data-password-toggle in app.js).

    <x-form.password name="password" label="Password" autocomplete="current-password" />
    error: the validation key to show under the field (defaults to the name).
--}}
@props([
    'name',
    'label',
    'id' => null,
    'error' => null,
])

@php
    $fieldId = $id ?? 'field-'.\Illuminate\Support\Str::slug($name);
@endphp

<x-form.field :name="$error ?? $name" :label="$label" :id="$fieldId">
    <div class="auth-password">
        <input {{ $attributes->merge(['id' => $fieldId, 'type' => 'password', 'name' => $name, 'class' => 'ui-control', 'required' => true, 'aria-invalid' => $errors->has($error ?? $name) ? 'true' : null]) }}>
        <button class="app-icon-button auth-password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="{{ $fieldId }}" data-password-toggle>
            <x-icon name="eye" data-eye-open />
            <x-icon name="eye-off" data-eye-closed hidden />
        </button>
    </div>
</x-form.field>
