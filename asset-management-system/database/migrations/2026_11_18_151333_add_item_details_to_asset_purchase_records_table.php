<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 10: a purchase line carries the asset details (category, name, brand,
 * model, warranty) and a quantity. Each unit is registered as its own asset
 * later, and assets.purchase_record_id says which purchase it came from.
 *
 * Existing purchase records were made for one registered asset: they become
 * quantity 1, take that asset's details, and the asset is linked back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_purchase_records', function (Blueprint $table) {
            $table->foreignId('asset_id')->nullable()->change();
            $table->foreignId('category_id')->nullable()->after('asset_id')->constrained()->nullOnDelete();
            $table->string('item_name')->nullable()->after('category_id');
            $table->string('brand')->nullable()->after('item_name');
            $table->string('model')->nullable()->after('brand');
            $table->unsignedInteger('quantity')->default(1)->after('model');
            $table->date('warranty_expiry_date')->nullable()->after('received_at');
            $table->text('description')->nullable()->after('warranty_expiry_date');
        });
        Schema::table('assets', function (Blueprint $table) {
            $table->foreignId('purchase_record_id')->nullable()->after('location_id')
                ->constrained('asset_purchase_records')->nullOnDelete();
        });

        DB::table('asset_purchase_records')->whereNotNull('asset_id')->orderBy('id')->each(function (object $purchase): void {
            $asset = DB::table('assets')->where('id', $purchase->asset_id)->first();
            if (! $asset) {
                return;
            }
            DB::table('asset_purchase_records')->where('id', $purchase->id)->update([
                'category_id' => $asset->category_id,
                'item_name' => $asset->name,
                'brand' => $asset->brand,
                'model' => $asset->model,
                'quantity' => 1,
                'warranty_expiry_date' => $asset->warranty_expiry_date,
            ]);
            DB::table('assets')->where('id', $asset->id)->whereNull('purchase_record_id')->update(['purchase_record_id' => $purchase->id]);
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_record_id');
        });
        Schema::table('asset_purchase_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['item_name', 'brand', 'model', 'quantity', 'warranty_expiry_date', 'description']);
        });
    }
};
