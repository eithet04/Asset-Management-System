{{-- A single number with its label. Pass href to make the whole card a link. --}}
@props([
    'label',
    'value',
    'hint' => null,
    'icon' => null,
    'tone' => 'primary',
    'href' => null,
])

@php
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} {{ $attributes->merge(['class' => 'ui-stat ui-tone-'.$tone]) }} @if ($href) href="{{ $href }}" @endif>
    <div class="ui-stat-top">
        <span class="ui-stat-label">{{ $label }}</span>
        @if ($icon)
            <span class="ui-stat-icon"><x-icon :name="$icon" /></span>
        @endif
    </div>
    <strong class="ui-stat-value">{{ $value }}</strong>
    @if ($hint)
        <span class="ui-stat-hint">{{ $hint }}</span>
    @endif
</{{ $tag }}>
