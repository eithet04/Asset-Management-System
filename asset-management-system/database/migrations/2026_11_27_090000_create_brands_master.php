<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('normalized_name')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        foreach (['assets', 'asset_purchase_records'] as $source) {
            Schema::table($source, function (Blueprint $table): void {
                $table->foreignId('brand_id')->nullable()->constrained('brands')->restrictOnDelete();
            });
        }

        $names = DB::table('assets')->whereNotNull('brand')->pluck('brand')
            ->merge(DB::table('asset_purchase_records')->whereNotNull('brand')->pluck('brand'));
        $brandIds = [];
        foreach ($names as $rawName) {
            $name = trim(preg_replace('/\s+/u', ' ', (string) $rawName));
            $key = mb_strtolower($name);
            if ($key === '' || isset($brandIds[$key])) continue;
            $brandIds[$key] = DB::table('brands')->insertGetId([
                'name' => $name, 'normalized_name' => $key, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach (['assets', 'asset_purchase_records'] as $source) {
            DB::table($source)->whereNotNull('brand')->orderBy('id')->select('id', 'brand')->chunkById(500, function ($rows) use ($source, $brandIds): void {
                foreach ($rows as $row) {
                    $key = mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $row->brand)));
                    if (isset($brandIds[$key])) DB::table($source)->where('id', $row->id)->update(['brand_id' => $brandIds[$key]]);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['assets', 'asset_purchase_records'] as $source) {
            Schema::table($source, fn (Blueprint $table) => $table->dropConstrainedForeignId('brand_id'));
        }
        Schema::dropIfExists('brands');
    }
};
