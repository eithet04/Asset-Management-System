{{--
    A data table with consistent spacing, borders and a horizontal scroll on
    small screens. Put <thead>/<tbody> in the slot. Optional slots: toolbar
    (above the table) and footer (below it, e.g. pagination links).
--}}
@props([
    'caption' => null,
])

<div {{ $attributes->merge(['class' => 'ui-table-card']) }}>
    @if (isset($toolbar) && trim((string) $toolbar) !== '')
        <div class="ui-table-toolbar">{{ $toolbar }}</div>
    @endif
    <div class="ui-table-scroll">
        <table class="ui-table">
            @if ($caption)
                <caption class="sr-only">{{ $caption }}</caption>
            @endif
            {{ $slot }}
        </table>
    </div>
    @if (isset($footer) && trim((string) $footer) !== '')
        <div class="ui-table-footer">{{ $footer }}</div>
    @endif
</div>
