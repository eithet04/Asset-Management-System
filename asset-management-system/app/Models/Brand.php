<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['name', 'normalized_name', 'description', 'is_active'])]
class Brand extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function assets(): HasManyThrough
    {
        return $this->hasManyThrough(Asset::class, CatalogItem::class, 'brand_id', 'catalog_item_id');
    }

    public function purchaseItems(): HasManyThrough
    {
        return $this->hasManyThrough(AssetPurchaseRecord::class, CatalogItem::class, 'brand_id', 'catalog_item_id');
    }

    public function consumableItems(): HasMany
    {
        return $this->hasMany(ConsumableItem::class);
    }

    public static function normalize(string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));
    }
}
