<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('consumable_items', 'item_id')) {
            Schema::table('consumable_items', function (Blueprint $table): void {
                $table->foreignId('item_id')->nullable()->constrained('items')->restrictOnDelete();
            });
        }
        if (! Schema::hasColumn('asset_purchase_records', 'inventory_type')) {
            Schema::table('asset_purchase_records', function (Blueprint $table): void {
                $table->string('inventory_type')->default('asset')->index();
            });
        }
        if (! Schema::hasColumn('consumable_transactions', 'purchase_record_id')) {
            Schema::table('consumable_transactions', function (Blueprint $table): void {
                $table->foreignId('purchase_record_id')->nullable()->constrained('asset_purchase_records')->restrictOnDelete();
            });
        }
        DB::transaction(function (): void {
            foreach (DB::table('consumable_items')->orderBy('id')->get() as $inventory) {
                $master = DB::table('items')->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($inventory->name))])->first();
                $itemId = $master?->id ?? DB::table('items')->insertGetId([
                    'name' => $inventory->name, 'code' => 'CON-'.strtoupper((string) str()->ulid()),
                    'parent_id' => $inventory->category_id, 'is_active' => $inventory->is_active,
                    'created_at' => $inventory->created_at, 'updated_at' => $inventory->updated_at,
                ]);
                DB::table('consumable_items')->where('id', $inventory->id)->update(['item_id' => $itemId]);
                foreach (DB::table('consumable_transactions')->where('consumable_item_id', $inventory->id)->where('type', 'in')->whereNull('purchase_record_id')->orderBy('id')->get() as $receipt) {
                    // Reuse an existing voucher only when the item, brand, price, reference and supplier match.
                    $matches = collect();
                    if ($receipt->reference && $receipt->unit_cost !== null) {
                        $catalogExists = Schema::hasTable('catalog_items');
                        $matches = DB::table('asset_purchase_records as lines')
                            ->join('purchase_masters as vouchers', 'vouchers.id', '=', 'lines.purchase_master_id')
                            ->when($catalogExists, fn ($query) => $query->join('catalog_items as catalog', 'catalog.id', '=', 'lines.catalog_item_id'))
                            ->where('vouchers.purchase_order_reference', $receipt->reference)->where('vouchers.supplier', $receipt->supplier)
                            ->whereRaw('LOWER('.($catalogExists ? 'catalog.name' : 'lines.item_name').') = ?', [mb_strtolower($inventory->name)])
                            ->whereIn('lines.category_id', [$itemId, $inventory->category_id])
                            ->where($catalogExists ? 'catalog.brand_id' : 'lines.brand_id', $inventory->brand_id)->where('lines.purchase_cost', $receipt->unit_cost)
                            ->select('lines.*')->get()->filter(function ($line) use ($receipt): bool {
                                $assets = DB::table('assets')->where('purchase_record_id', $line->id)->count();
                                $received = DB::table('consumable_transactions')->where('purchase_record_id', $line->id)->where('type', 'in')->sum('quantity_change');

                                return $assets === 0 && $line->quantity - $received >= $receipt->quantity_change;
                            });
                    }
                    if ($matches->count() === 1) {
                        $purchaseId = $matches->first()->id;
                        $changes = ['inventory_type' => 'consumable', 'category_id' => $itemId];
                        if (Schema::hasTable('catalog_items')) {
                            $changes['catalog_item_id'] = \App\Models\CatalogItem::resolve($itemId, $inventory->name, $inventory->brand_id, null)->id;
                        }
                        DB::table('asset_purchase_records')->where('id', $purchaseId)->update($changes);
                        DB::table('consumable_transactions')->where('id', $receipt->id)->update(['purchase_record_id' => $purchaseId]);

                        continue;
                    }
                    $masterId = DB::table('purchase_masters')->insertGetId([
                        'supplier' => $receipt->supplier ?: 'Legacy consumable supplier', 'purchase_order_reference' => $receipt->reference,
                        'received_at' => substr($receipt->occurred_at, 0, 10), 'recorded_by_user_id' => $receipt->recorded_by_user_id,
                        'created_at' => $receipt->created_at, 'updated_at' => $receipt->updated_at,
                    ]);
                    $catalogExists = Schema::hasTable('catalog_items');
                    $purchaseId = DB::table('asset_purchase_records')->insertGetId([
                        'purchase_master_id' => $masterId, 'category_id' => $itemId,
                        ...($catalogExists
                            ? ['catalog_item_id' => \App\Models\CatalogItem::resolve($itemId, $inventory->name, $inventory->brand_id, null)->id]
                            : ['item_name' => $inventory->name, 'brand_id' => $inventory->brand_id]),
                        'inventory_type' => 'consumable',
                        'quantity' => $receipt->quantity_change, 'purchase_cost' => $receipt->unit_cost ?? 0,
                        'description' => 'Reconciled from existing consumable receipt #'.$receipt->id.'.'.($receipt->unit_cost === null ? ' Original unit cost unknown.' : ''),
                        'created_at' => $receipt->created_at, 'updated_at' => $receipt->updated_at,
                    ]);
                    DB::table('consumable_transactions')->where('id', $receipt->id)->update(['purchase_record_id' => $purchaseId]);
                }
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Restore the pre-migration backup to roll back the purchase and item reconciliation.');
    }
};
