<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One independently identified line item within a purchase master.
 */
#[Fillable([
    'inventory_type', 'purchase_master_id', 'category_id', 'brand_id', 'item_name', 'brand', 'model', 'quantity', 'purchase_cost', 'warranty_expiry_date', 'description',
])]
class AssetPurchaseRecord extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'warranty_expiry_date' => 'date',
            'purchase_cost' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    public function purchaseMaster(): BelongsTo
    {
        return $this->belongsTo(PurchaseMaster::class, 'purchase_master_id')->withTrashed();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brandMaster(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function consumableReceipts(): HasMany
    {
        return $this->hasMany(ConsumableTransaction::class, 'purchase_record_id')->where('type', 'in');
    }

    public function receivedConsumableQuantity(): int
    {
        return (int) $this->consumableReceipts()->sum('quantity_change');
    }

    /** Assets registered from this purchase, one per unit. */
    public function registeredAssets(): HasMany
    {
        return $this->hasMany(Asset::class, 'purchase_record_id');
    }

    public function itemLabel(): string
    {
        return $this->item_name ?? 'Purchase item #'.$this->id;
    }

    /** Units still to register. Needs registered_assets_count (withCount) or loads it. */
    public function remainingToRegister(): int
    {
        $registered = $this->registered_assets_count ?? $this->registeredAssets()->count();

        return max(0, (int) $this->quantity - (int) $registered - $this->receivedConsumableQuantity());
    }

    public function totalCost(): float
    {
        return (int) round((float) $this->purchase_cost * 100) * (int) $this->quantity / 100;
    }
}
