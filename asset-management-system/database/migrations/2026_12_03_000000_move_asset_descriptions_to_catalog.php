<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->restrictOnDelete();
            $table->string('name');
            $table->string('model')->nullable();
            $table->string('identity_hash', 64)->unique();
            $table->timestamps();
        });

        foreach (['asset_purchase_records', 'assets'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->restrictOnDelete();
            });
        }

        if (DB::table('asset_purchase_records')->whereNull('category_id')->exists()) {
            $categoryId = DB::table('items')->where('code', 'UNCATEGORIZED-CATALOG')->value('id')
                ?: DB::table('items')->insertGetId([
                    'code' => 'UNCATEGORIZED-CATALOG', 'name' => 'Uncategorized item',
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            DB::table('asset_purchase_records')->whereNull('category_id')->update(['category_id' => $categoryId]);
        }

        $resolve = function (object $row, bool $purchase): int {
            $name = trim((string) ($purchase ? ($row->item_name ?? '') : ($row->name ?? '')));
            $name = $name !== '' ? $name : (string) DB::table('items')->where('id', $row->category_id)->value('name');
            $brandId = $row->brand_id;
            if (! $brandId && filled($row->brand)) {
                $normalized = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $row->brand)));
                $brandId = DB::table('brands')->where('normalized_name', $normalized)->value('id');
                if (! $brandId) {
                    $brandId = DB::table('brands')->insertGetId([
                        'name' => trim($row->brand), 'normalized_name' => $normalized,
                        'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
            $model = filled($row->model) ? trim($row->model) : null;
            $hash = hash('sha256', json_encode([(int) $row->category_id, mb_strtolower($name), (int) $brandId, mb_strtolower($model ?? '')]));
            $id = DB::table('catalog_items')->where('identity_hash', $hash)->value('id');

            return $id ?: DB::table('catalog_items')->insertGetId([
                'category_id' => $row->category_id, 'brand_id' => $brandId,
                'name' => $name, 'model' => $model, 'identity_hash' => $hash,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        };

        foreach (['asset_purchase_records' => true, 'assets' => false] as $tableName => $purchase) {
            DB::table($tableName)->orderBy('id')->chunkById(500, function ($rows) use ($tableName, $purchase, $resolve): void {
                foreach ($rows as $row) {
                    DB::table($tableName)->where('id', $row->id)->update(['catalog_item_id' => $resolve($row, $purchase)]);
                }
            });
        }

        Schema::table('asset_purchase_records', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('brand_id');
            $table->dropColumn(['item_name', 'brand', 'model']);
        });
        Schema::table('assets', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('brand_id');
            $table->dropColumn(['name', 'brand', 'model']);
        });
    }

    public function down(): void
    {
        Schema::table('asset_purchase_records', function (Blueprint $table): void {
            $table->foreignId('brand_id')->nullable()->constrained('brands')->restrictOnDelete();
            $table->string('item_name')->nullable();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
        });
        Schema::table('assets', function (Blueprint $table): void {
            $table->foreignId('brand_id')->nullable()->constrained('brands')->restrictOnDelete();
            $table->string('name')->nullable();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
        });

        foreach (['asset_purchase_records', 'assets'] as $tableName) {
            DB::table($tableName)->orderBy('id')->chunkById(500, function ($rows) use ($tableName): void {
                foreach ($rows as $row) {
                    $item = DB::table('catalog_items')->where('id', $row->catalog_item_id)->first();
                    if (! $item) {
                        continue;
                    }
                    DB::table($tableName)->where('id', $row->id)->update([
                        $tableName === 'assets' ? 'name' : 'item_name' => $item->name,
                        'brand_id' => $item->brand_id,
                        'brand' => $item->brand_id ? DB::table('brands')->where('id', $item->brand_id)->value('name') : null,
                        'model' => $item->model,
                    ]);
                }
            });
            Schema::table($tableName, fn (Blueprint $table) => $table->dropConstrainedForeignId('catalog_item_id'));
        }
        Schema::dropIfExists('catalog_items');
    }
};
