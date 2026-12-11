@props(['name' => 'brand_id', 'value' => null, 'brands' => collect(), 'label' => 'Brand'])
@php
    $fieldId = 'brand-'.\Illuminate\Support\Str::slug($name).'-'.uniqid();
    $selectedBrand = $brands->first(fn ($brand) => (string) $brand->id === (string) $value);
    $selectedLabel = $selectedBrand ? $selectedBrand->name.($selectedBrand->is_active ? '' : ' (inactive)') : '';
    $canCreateBrand = in_array(auth()->user()?->role?->slug, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_ASSET_CONTROLLER], true);
@endphp
<div
    class="ui-field brand-picker"
    data-brand-picker
    data-brand-options-url="{{ route('operations.brands.options') }}"
    @if ($canCreateBrand) data-brand-store-url="{{ route('operations.brands.store') }}" @endif
>
    <div class="brand-picker-head">
        <label class="ui-label" for="{{ $fieldId }}-search">{{ $label }}</label>
        @if ($canCreateBrand)
            <button class="brand-add-link" type="button" data-brand-add-trigger>
                <x-icon name="plus" />
                <span data-brand-add-label>Add new brand</span>
            </button>
        @endif
    </div>
    <div class="brand-combo" data-brand-combo>
        <input
            class="ui-control brand-combo-input"
            id="{{ $fieldId }}-search"
            type="search"
            value="{{ $selectedLabel }}"
            data-brand-search
            role="combobox"
            aria-autocomplete="list"
            aria-expanded="false"
            aria-controls="{{ $fieldId }}-listbox"
            placeholder="Select or search brand…"
            autocomplete="off"
        >
        <button class="brand-combo-toggle" type="button" data-brand-toggle aria-label="Toggle brands list" aria-expanded="false">▾</button>

        <div class="brand-combo-menu" id="{{ $fieldId }}-listbox" role="listbox" data-brand-menu hidden>
            <div class="brand-combo-list" data-brand-list></div>
        </div>
    </div>

    @if ($canCreateBrand)
        <div class="brand-inline-create" data-brand-inline-create hidden>
            <div class="brand-inline-create-row">
                <input class="ui-control" type="text" maxlength="255" placeholder="New brand name" data-brand-new-input autocomplete="off">
                <button class="ui-btn ui-btn-primary ui-btn-sm" type="button" data-brand-save>Add</button>
                <button class="ui-btn ui-btn-ghost ui-btn-sm" type="button" data-brand-cancel>Cancel</button>
            </div>
            <p class="ui-error" data-brand-error hidden></p>
        </div>
    @endif

    <select class="ui-control" id="{{ $fieldId }}" name="{{ $name }}" data-brand-select hidden>
        <option value="">No brand</option>
        @foreach ($brands as $brand)
            <option value="{{ $brand->id }}" @selected((string) $value === (string) $brand->id) @disabled(! $brand->is_active && (string) $value !== (string) $brand->id)>{{ $brand->name }}{{ $brand->is_active ? '' : ' (inactive)' }}</option>
        @endforeach
    </select>
</div>
