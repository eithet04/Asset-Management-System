@props(['total', 'noun', 'filters'])

<div class="ui-filter-summary">
    <span>{{ number_format($total) }} {{ \Illuminate\Support\Str::plural($noun, $total) }}</span>
    @foreach ($filters as $label => $value)
        @if (filled($value))
            <x-badge tone="neutral">{{ $label }}: {{ $value }}</x-badge>
        @endif
    @endforeach
</div>
