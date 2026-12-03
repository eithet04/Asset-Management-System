<?php

namespace App\Models\Concerns;

use App\Models\Brand;
use App\Models\CatalogItem;

trait HasCatalogDescription
{
    /** @var array<string, mixed> */
    protected array $pendingCatalogDescription = [];

    protected function resolveCatalogDescription(): void
    {
        $categoryId = $this->attributes['category_id'] ?? null;
        if (! $categoryId) {
            return;
        }
        $current = $this->catalogItem;
        if ($this->pendingCatalogDescription === [] && $current && (int) $current->category_id === (int) $categoryId) {
            return;
        }

        $name = $this->pendingCatalogDescription['name'] ?? $current?->name;
        $name = filled($name) ? $name : $this->category()->value('name');
        $brandId = array_key_exists('brand_id', $this->pendingCatalogDescription)
            ? $this->pendingCatalogDescription['brand_id'] : $current?->brand_id;
        $brandName = $this->pendingCatalogDescription['brand'] ?? null;
        if (array_key_exists('brand', $this->pendingCatalogDescription) && ! array_key_exists('brand_id', $this->pendingCatalogDescription)) {
            $brandId = null;
        }
        if (! $brandId && filled($brandName)) {
            $brand = Brand::query()->firstOrCreate(
                ['normalized_name' => Brand::normalize($brandName)],
                ['name' => trim($brandName), 'is_active' => true],
            );
            $brandId = $brand->id;
        }
        $model = array_key_exists('model', $this->pendingCatalogDescription)
            ? $this->pendingCatalogDescription['model'] : $current?->model;
        $catalogItem = CatalogItem::resolve((int) $categoryId, (string) $name, $brandId ? (int) $brandId : null, $model);
        $this->attributes['catalog_item_id'] = $catalogItem->id;
        $this->setRelation('catalogItem', $catalogItem);
        $this->pendingCatalogDescription = [];
    }

    public function getNameAttribute(): ?string
    {
        return $this->pendingCatalogDescription['name'] ?? $this->catalogItem?->name;
    }

    public function setNameAttribute(?string $value): void
    {
        $this->pendingCatalogDescription['name'] = $value;
    }

    public function getItemNameAttribute(): ?string
    {
        return $this->getNameAttribute();
    }

    public function setItemNameAttribute(?string $value): void
    {
        $this->setNameAttribute($value);
    }

    public function getBrandAttribute(): ?string
    {
        return $this->pendingCatalogDescription['brand'] ?? $this->catalogItem?->brand?->name;
    }

    public function setBrandAttribute(?string $value): void
    {
        $this->pendingCatalogDescription['brand'] = $value;
    }

    public function getBrandIdAttribute(): ?int
    {
        return $this->pendingCatalogDescription['brand_id'] ?? $this->catalogItem?->brand_id;
    }

    public function setBrandIdAttribute(int|string|null $value): void
    {
        $this->pendingCatalogDescription['brand_id'] = filled($value) ? (int) $value : null;
    }

    public function getModelAttribute(): ?string
    {
        return $this->pendingCatalogDescription['model'] ?? $this->catalogItem?->model;
    }

    public function setModelAttribute(?string $value): void
    {
        $this->pendingCatalogDescription['model'] = $value;
    }
}
