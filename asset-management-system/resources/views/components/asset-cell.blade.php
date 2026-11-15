{{--
    Table cell content for an asset: an icon for its type, the name, and a quieter line under it.
    The icon comes from the category (App\Support\AssetIcon), so load `category` with the asset.

    <x-asset-cell :asset="$asset" />
    <x-asset-cell :asset="$asset" :sub="$asset->asset_code.' · SN '.$asset->serial_number" />
--}}
@props([
    'asset',
    'sub' => null,
])

@php
    $icon = \App\Support\AssetIcon::for($asset?->category);
    $label = $asset?->category?->name ?? 'Asset';
@endphp

<div {{ $attributes->merge(['class' => 'ui-asset-cell']) }}>
    <span class="ui-asset-icon" title="{{ $label }}"><x-icon :name="$icon" /></span>
    <span>
        <span class="ui-cell-main">{{ $asset?->name ?? '—' }}</span>
        <span class="ui-cell-sub ui-code">{{ $sub ?? $asset?->asset_code }}</span>
    </span>
</div>
