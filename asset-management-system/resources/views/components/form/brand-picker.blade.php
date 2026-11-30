@props(['name' => 'brand_id', 'value' => null, 'brands' => collect(), 'label' => 'Brand'])
@php($fieldId = 'brand-'.\Illuminate\Support\Str::slug($name).'-'.uniqid())
<div class="ui-field brand-picker" data-brand-picker data-brand-options-url="{{ route('operations.brands.options') }}">
    <label class="ui-label" for="{{ $fieldId }}">{{ $label }}</label>
    <input class="ui-control" type="search" data-brand-search aria-label="Search brands" placeholder="Type to search brands" autocomplete="off">
    <select class="ui-control" id="{{ $fieldId }}" name="{{ $name }}" data-brand-select>
        <option value="">No brand</option>
        @foreach ($brands as $brand)
            <option value="{{ $brand->id }}" @selected((string) $value === (string) $brand->id) @disabled(! $brand->is_active && (string) $value !== (string) $brand->id)>{{ $brand->name }}{{ $brand->is_active ? '' : ' (inactive)' }}</option>
        @endforeach
    </select>
    @if (in_array(auth()->user()?->role?->slug, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_ASSET_CONTROLLER], true))
        <a class="ui-link brand-picker-add" data-brand-add data-brand-add-url="{{ route('operations.brands') }}" href="{{ route('operations.brands') }}#add-brand" target="_blank" rel="noopener">Add a new brand</a>
    @endif
</div>
