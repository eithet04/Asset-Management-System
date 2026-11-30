<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['purchase_record_id', 'consumable_item_id', 'type', 'quantity_change', 'previous_stock', 'new_stock', 'unit_cost', 'supplier', 'reference', 'storage_location_id', 'recipient_employee_id', 'recipient_location_id', 'recipient_manager_user_id', 'purpose', 'reason', 'notes', 'occurred_at', 'recorded_by_user_id'])]
class ConsumableTransaction extends Model
{
    protected function casts(): array
    {
        return ['quantity_change' => 'integer', 'previous_stock' => 'integer', 'new_stock' => 'integer', 'unit_cost' => 'decimal:2', 'occurred_at' => 'datetime'];
    }

    public function purchaseRecord(): BelongsTo
    {
        return $this->belongsTo(AssetPurchaseRecord::class, 'purchase_record_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ConsumableItem::class, 'consumable_item_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function recipientEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'recipient_employee_id');
    }

    public function recipientLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'recipient_location_id');
    }

    public function recipientManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_manager_user_id');
    }

    public function storageLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'storage_location_id');
    }
}
