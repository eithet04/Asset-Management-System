<?php

namespace App\Actions\Consumables;

use App\Models\AssetPurchaseRecord;
use App\Models\ConsumableItem;
use App\Models\PurchaseMaster;
use Illuminate\Validation\ValidationException;

/** Called inside the stock receipt transaction with the inventory row locked. */
class LinkConsumablePurchase
{
    public function handle(ConsumableItem $item, array $data, int $actorId): AssetPurchaseRecord
    {
        if (! empty($data['purchase_record_id'])) {
            $purchase = AssetPurchaseRecord::query()->with('purchaseMaster')->lockForUpdate()->findOrFail($data['purchase_record_id']);
            if ($purchase->purchaseMaster?->status !== 'submitted') {
                throw ValidationException::withMessages(['purchase_record_id' => 'Submit the purchase draft before receiving stock.']);
            }
            if ($purchase->inventory_type !== 'consumable' || $purchase->category_id !== $item->item_id
                || $purchase->brand_id !== $item->brand_id) {
                throw ValidationException::withMessages(['purchase_record_id' => 'Select a consumable purchase for this item and brand.']);
            }
            if ((int) $data['quantity'] > $purchase->remainingToRegister()) {
                throw ValidationException::withMessages(['quantity' => 'Only '.$purchase->remainingToRegister().' purchased units remain to receive.']);
            }
            if (substr($data['occurred_at'], 0, 10) < $purchase->purchaseMaster->received_at->toDateString()) {
                throw ValidationException::withMessages(['occurred_at' => 'The stock receipt cannot predate the purchase.']);
            }

            return $purchase;
        }
        // Legacy/manual deliveries and CSV opening stock create an actual purchase voucher.
        $master = PurchaseMaster::query()->create([
            'supplier' => $data['supplier'], 'purchase_order_reference' => $data['reference'] ?? null,
            'received_at' => substr($data['occurred_at'], 0, 10), 'recorded_by_user_id' => $actorId,
        ]);

        return $master->items()->create([
            'category_id' => $item->item_id, 'item_name' => $item->name, 'inventory_type' => 'consumable',
            'brand_id' => $item->brand_id, 'brand' => $item->brand?->name,
            'quantity' => $data['quantity'], 'purchase_cost' => $data['unit_cost'],
        ])->load('purchaseMaster');
    }
}
