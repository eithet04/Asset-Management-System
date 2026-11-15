{{-- The title block at the top of a page. Buttons go in the actions slot. --}}
@props([
    'title',
    'description' => null,
])

<header {{ $attributes->merge(['class' => 'ui-page-header']) }}>
    <div>
        <h1 class="ui-page-title">{{ $title }}</h1>
        @if ($description)
            <p class="ui-page-description">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="ui-page-actions">{{ $actions }}</div>
    @endisset
</header>
