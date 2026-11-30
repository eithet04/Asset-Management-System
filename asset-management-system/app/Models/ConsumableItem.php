<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['item_id', 'name', 'category_id', 'brand_id', 'description', 'unit_of_measure', 'current_stock', 'minimum_stock', 'unit_cost', 'storage_location_id', 'is_active'])]
class ConsumableItem extends Model
{
    protected static function booted(): void
    {
        static::saving(function (self $inventory): void {
            $master = $inventory->item_id ? Category::query()->findOrFail($inventory->item_id) : null;
            if (! $master) {
                $master = Category::query()->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($inventory->getRawOriginal('name') ?? $inventory->getAttributes()['name'] ?? ''))])->first();
                $master ??= Category::query()->create([
                    'name' => $inventory->getAttributes()['name'], 'code' => 'CON-'.strtoupper((string) str()->ulid()),
                    'parent_id' => $inventory->category_id, 'is_active' => true,
                ]);
            }
            $inventory->item_id = $master->id;
            $inventory->name = $master->name;
            $inventory->category_id ??= $master->parent_id ?? $master->id;
        });
    }

    public function masterItem(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'item_id');
    }

    public function getNameAttribute(?string $value): ?string
    {
        return $this->masterItem?->name ?? $value;
    }

    protected function casts(): array
    {
        return ['current_stock' => 'integer', 'minimum_stock' => 'integer', 'unit_cost' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function storageLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'storage_location_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(ConsumableTransaction::class);
    }

    public function stockStatus(): string
    {
        return $this->current_stock === 0 ? 'out' : ($this->current_stock <= $this->minimum_stock ? 'low' : 'healthy');
    }
}
