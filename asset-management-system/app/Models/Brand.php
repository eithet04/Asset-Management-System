<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'normalized_name', 'description', 'is_active'])]
class Brand extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(AssetPurchaseRecord::class);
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
