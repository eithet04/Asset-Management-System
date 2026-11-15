{{-- Shown when a list has nothing in it. Put an optional action button in the slot. --}}
@props([
    'title',
    'message' => null,
    'icon' => 'inbox',
])

<div {{ $attributes->merge(['class' => 'ui-empty']) }}>
    <span class="ui-empty-icon"><x-icon :name="$icon" /></span>
    <p class="ui-empty-title">{{ $title }}</p>
    @if ($message)
        <p class="ui-empty-message">{{ $message }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="ui-empty-action">{{ $slot }}</div>
    @endif
</div>
