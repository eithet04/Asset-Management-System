{{--
    A modal dialog built on the native <dialog> element.
    Open it with any element that has data-dialog-open="{id}".
    Close it with data-dialog-close, the Escape key, or a click outside.
    Add :open="true" to show it straight away (e.g. after a validation error).
--}}
@props([
    'id',
    'title',
    'description' => null,
    'size' => 'md',
    'open' => false,
])

<dialog {{ $attributes->merge(['class' => "ui-dialog ui-dialog-{$size}", 'id' => $id, 'aria-labelledby' => "{$id}-title"]) }} @if ($open) data-open-on-load @endif>
    <div class="ui-dialog-panel">
        <div class="ui-dialog-head">
            <div>
                <h2 class="ui-dialog-title" id="{{ $id }}-title">{{ $title }}</h2>
                @if ($description)
                    <p class="ui-dialog-description">{{ $description }}</p>
                @endif
            </div>
            <button class="app-icon-button" type="button" data-dialog-close aria-label="Close">
                <x-icon name="close" />
            </button>
        </div>
        <div class="ui-dialog-body">
            {{ $slot }}
        </div>
        @isset($footer)
            <div class="ui-dialog-foot">
                {{ $footer }}
            </div>
        @endisset
    </div>
</dialog>
