<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['recorded_by_user_id', 'supplier', 'purchase_order_reference', 'invoice_path', 'received_at'])]
class PurchaseMaster extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['received_at' => 'date'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(AssetPurchaseRecord::class, 'purchase_master_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function total(): float
    {
        $totalCents = $this->items->sum(fn (AssetPurchaseRecord $item): int =>
            (int) round((float) $item->purchase_cost * 100) * (int) $item->quantity);

        return $totalCents / 100;
    }
}
