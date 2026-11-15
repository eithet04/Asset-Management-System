{{--
    A labelled form control with its hint and validation error.

    <x-form.field name="serial_number" label="Serial number" />
    <x-form.field name="condition" label="Condition" type="select" :options="['good' => 'Good', 'fair' => 'Fair']" />
    <x-form.field name="notes" label="Notes" type="textarea" />

    For anything custom, put your own control in the slot; it is used instead.
    Extra attributes (required, maxlength, min, placeholder...) go on the control.
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'options' => [],
    'placeholder' => null,
    'hint' => null,
    'id' => null,
])

@php
    $fieldId = $id ?? 'field-'.\Illuminate\Support\Str::slug(str_replace(['[', ']'], '-', $name));
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $hasError = $errors->has($errorKey);
    $current = old($errorKey, $value);
    $describedBy = trim(($hint ? $fieldId.'-hint ' : '').($hasError ? $fieldId.'-error' : ''));
    $controlAttributes = $attributes->merge([
        'id' => $fieldId,
        'name' => $name,
        'class' => 'ui-control',
        'aria-invalid' => $hasError ? 'true' : null,
        'aria-describedby' => $describedBy ?: null,
    ]);
@endphp

<div @class(['ui-field', 'has-error' => $hasError])>
    <label class="ui-label" for="{{ $fieldId }}">
        {{ $label }}
        @if ($attributes->has('required'))
            <span class="ui-required" aria-hidden="true">*</span>
        @endif
    </label>

    @if ($slot->isNotEmpty())
        {{ $slot }}
    @elseif ($type === 'select')
        <select {{ $controlAttributes }}>
            @if ($placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea {{ $controlAttributes->merge(['rows' => 3, 'placeholder' => $placeholder]) }}>{{ $current }}</textarea>
    @else
        <input {{ $controlAttributes->merge(['type' => $type, 'value' => in_array($type, ['password', 'file'], true) ? null : $current, 'placeholder' => $placeholder]) }}>
    @endif

    @if ($hint)
        <p class="ui-hint" id="{{ $fieldId }}-hint">{{ $hint }}</p>
    @endif
    @if ($hasError)
        <p class="ui-error" id="{{ $fieldId }}-error">{{ $errors->first($errorKey) }}</p>
    @endif
</div>
