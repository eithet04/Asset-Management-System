{{-- A panel for one page section, with an optional heading and actions. --}}
@props([
    'title' => null,
    'description' => null,
])

<section {{ $attributes->merge(['class' => 'ui-card']) }}>
    @if ($title || isset($actions))
        <div class="ui-card-head">
            <div>
                @if ($title)
                    <h2 class="ui-card-title">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="ui-card-description">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="ui-card-actions">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    <div class="ui-card-body">
        {{ $slot }}
    </div>
</section>
