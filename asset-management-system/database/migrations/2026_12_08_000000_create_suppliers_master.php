<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('normalized_name')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('purchase_masters', function (Blueprint $table): void {
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->restrictOnDelete();
        });

        $supplierIds = [];
        DB::table('purchase_masters')->select('id', 'supplier')->orderBy('id')->chunk(500, function ($rows) use (&$supplierIds): void {
            foreach ($rows as $row) {
                $name = trim(preg_replace('/\s+/u', ' ', (string) $row->supplier));
                $normalizedName = mb_strtolower($name);
                if ($normalizedName === '') {
                    continue;
                }
                if (! isset($supplierIds[$normalizedName])) {
                    $supplierIds[$normalizedName] = DB::table('suppliers')->insertGetId([
                        'name' => $name,
                        'normalized_name' => $normalizedName,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                DB::table('purchase_masters')->where('id', $row->id)->update([
                    'supplier_id' => $supplierIds[$normalizedName],
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_masters', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('supplier_id');
        });

        Schema::dropIfExists('suppliers');
    }
};
