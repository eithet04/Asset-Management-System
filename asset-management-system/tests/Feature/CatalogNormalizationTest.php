<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetPurchaseRecord;
use App\Models\Brand;
use App\Models\Category;
use App\Models\PurchaseMaster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CatalogNormalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchases_and_assets_share_descriptions_from_the_catalog(): void
    {
        $category = Category::query()->create(['code' => 'CATALOG-LAPTOP', 'name' => 'Laptop']);
        $brand = Brand::query()->create(['name' => 'Dell', 'normalized_name' => 'dell']);
        $master = PurchaseMaster::query()->create(['supplier' => 'Vendor', 'received_at' => today()]);
        $purchase = $master->items()->create([
            'category_id' => $category->id, 'item_name' => 'Work laptop',
            'brand_id' => $brand->id, 'model' => 'Latitude 5440',
            'quantity' => 2, 'purchase_cost' => 100,
        ]);
        $asset = Asset::query()->create([
            'category_id' => $category->id, 'purchase_record_id' => $purchase->id,
            'asset_code' => 'CATALOG-1', 'name' => 'Work laptop', 'brand_id' => $brand->id,
            'model' => 'Latitude 5440', 'status' => 'available', 'condition' => 'good',
        ]);

        $this->assertSame($purchase->catalog_item_id, $asset->catalog_item_id);
        $this->assertDatabaseCount('catalog_items', 1);
        $this->assertSame('Work laptop', $asset->fresh()->name);
        $this->assertSame('Latitude 5440', $purchase->fresh()->model);
        $this->assertSame(1, $brand->assets()->count());
        $this->assertSame(1, $brand->purchaseItems()->count());
        $this->assertSame($brand->id, $asset->fresh()->brandMaster?->id);
        $this->assertSame($brand->id, Asset::query()->with('brandMaster')->findOrFail($asset->id)->brandMaster?->id);
        foreach (['name', 'brand', 'brand_id', 'model'] as $column) {
            $this->assertFalse(Schema::hasColumn('assets', $column));
        }
        foreach (['item_name', 'brand', 'brand_id', 'model'] as $column) {
            $this->assertFalse(Schema::hasColumn('asset_purchase_records', $column));
        }

        $brand->update(['name' => 'Dell Technologies']);
        $this->assertSame('Dell Technologies', $asset->fresh()->brand);
        $this->assertSame('Dell Technologies', $purchase->fresh()->brand);
        $asset->update(['model' => null]);
        $this->assertNull($asset->fresh()->model);
        $this->assertSame('Latitude 5440', $purchase->fresh()->model);
    }

    public function test_migration_preserves_existing_purchase_and_asset_descriptions(): void
    {
        $category = Category::query()->create(['code' => 'LEGACY-LAPTOP', 'name' => 'Laptop']);
        $brand = Brand::query()->create(['name' => 'Lenovo', 'normalized_name' => 'lenovo']);
        $migration = require database_path('migrations/2026_12_03_000000_move_asset_descriptions_to_catalog.php');
        $migration->down();

        $masterId = DB::table('purchase_masters')->insertGetId([
            'supplier' => 'Legacy vendor', 'received_at' => today()->toDateString(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $purchaseId = DB::table('asset_purchase_records')->insertGetId([
            'purchase_master_id' => $masterId, 'category_id' => $category->id,
            'item_name' => 'Legacy laptop', 'brand_id' => $brand->id,
            'brand' => 'Lenovo', 'model' => 'ThinkPad X1',
            'quantity' => 1, 'purchase_cost' => 200,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $assetId = DB::table('assets')->insertGetId([
            'category_id' => $category->id, 'purchase_record_id' => $purchaseId,
            'asset_code' => 'LEGACY-1', 'name' => 'Legacy laptop',
            'brand_id' => $brand->id, 'brand' => 'Lenovo', 'model' => 'ThinkPad X1',
            'status' => 'available', 'condition' => 'good',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $migration->up();

        $asset = Asset::query()->findOrFail($assetId);
        $purchase = AssetPurchaseRecord::query()->findOrFail($purchaseId);
        $this->assertSame($purchase->catalog_item_id, $asset->catalog_item_id);
        $this->assertSame(['Legacy laptop', 'Lenovo', 'ThinkPad X1'], [$asset->name, $asset->brand, $asset->model]);
        $this->assertSame('Legacy laptop', $purchase->itemLabel());
        $this->assertFalse(Schema::hasColumn('assets', 'name'));
    }
}
