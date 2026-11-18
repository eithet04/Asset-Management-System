<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One purchase line (Phase 10): what was bought (category, name, brand, model),
 * how many, the unit cost and the supplier. Each unit becomes its own asset when
 * it is registered (assets.purchase_record_id). asset_id is only set on records
 * made before Phase 10, which were tied to one asset.
 */
#[Fillable([
    'asset_id', 'category_id', 'item_name', 'brand', 'model', 'quantity', 'recorded_by_user_id', 'supplier',
    'purchase_order_reference', 'invoice_path', 'purchase_cost', 'received_at', 'warranty_expiry_date', 'description',
])]
class AssetPurchaseRecord extends Model
{
    protected function casts(): array
    {
        return [
            'received_at' => 'date',
            'warranty_expiry_date' => 'date',
            'purchase_cost' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    /** Assets registered from this purchase, one per unit. */
    public function registeredAssets(): HasMany
    {
        return $this->hasMany(Asset::class, 'purchase_record_id');
    }

    public function itemLabel(): string
    {
        return $this->item_name ?? $this->asset?->name ?? 'Purchase #'.$this->id;
    }

    /** Units still to register. Needs registered_assets_count (withCount) or loads it. */
    public function remainingToRegister(): int
    {
        $registered = $this->registered_assets_count ?? $this->registeredAssets()->count();

        return max(0, (int) $this->quantity - (int) $registered);
    }

    public function totalCost(): float
    {
        return (float) $this->purchase_cost * (int) $this->quantity;
    }
}
