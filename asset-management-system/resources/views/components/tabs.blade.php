{{--
    Tabs that switch between sections of one page. Each tab points at the id of a
    panel marked data-tab-panel. The address keeps the open tab (#returns), so a link
    can open a tab directly. Without JavaScript every panel simply shows, one after another.

    <x-tabs label="Assignments" :tabs="['assignments' => 'Assignments', 'returns' => 'Record a return']" />
    <section id="assignments" data-tab-panel>...</section>

    counts: optional numbers shown next to each tab label.
--}}
@props([
    'label',
    'tabs',
    'counts' => [],
])

<div {{ $attributes->merge(['class' => 'ui-tabbar']) }} role="tablist" aria-label="{{ $label }}" data-tabs>
    @foreach ($tabs as $panelId => $tabLabel)
        <a class="ui-tab" href="#{{ $panelId }}" role="tab" id="tab-{{ $panelId }}" aria-controls="{{ $panelId }}" data-tab="{{ $panelId }}" @if ($loop->first) aria-selected="true" @else aria-selected="false" @endif>
            {{ $tabLabel }}
            @isset($counts[$panelId])
                <span class="ui-tab-count">{{ $counts[$panelId] }}</span>
            @endisset
        </a>
    @endforeach
</div>
