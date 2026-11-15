{{--
    A compact filter row for a list: the main filters in the default slot, the rest
    behind a "More filters" button (the `more` slot). Lists update as soon as a choice
    changes; the search box updates on Enter. Without JavaScript, "Apply filters" shows.

    <x-filter-bar :action="route('operations.assets')" :more-active="2" :active="true">
        ...main fields...
        <x-slot:more>...extra fields...</x-slot:more>
    </x-filter-bar>

    more-active: how many of the extra filters are in use (opens the extra row and shows the count).
    active: whether any filter is in use (shows "Clear").
--}}
@props([
    'action',
    'moreActive' => 0,
    'active' => false,
])

<form {{ $attributes->merge(['class' => 'ui-filters']) }} method="GET" action="{{ $action }}" data-filters>
    {{ $slot }}

    @isset($more)
        <div class="ui-filters-more" id="{{ $attributes->get('id', 'filters') }}-more" data-filters-more{{ $moreActive ? '' : ' hidden' }}>
            {{ $more }}
        </div>
    @endisset

    <div class="ui-filters-actions">
        @isset($more)
            <button class="ui-btn ui-btn-secondary" type="button" data-filters-toggle aria-controls="{{ $attributes->get('id', 'filters') }}-more" aria-expanded="{{ $moreActive ? 'true' : 'false' }}">
                <x-icon name="filter" /> {{ $moreActive ? 'Filters' : 'More filters' }}
                @if ($moreActive)
                    <span class="ui-count">{{ $moreActive }}</span>
                @endif
            </button>
        @endisset
        <button class="ui-btn ui-btn-primary" type="submit" data-filters-submit>Apply filters</button>
        @if ($active)
            <a class="ui-btn ui-btn-ghost" href="{{ $action }}">Clear</a>
        @endif
    </div>
</form>
