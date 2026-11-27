<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_masters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('supplier');
            $table->string('purchase_order_reference')->nullable()->index();
            $table->string('invoice_path')->nullable();
            $table->date('received_at')->index();
            $table->timestamps();
        });

        Schema::table('asset_purchase_records', function (Blueprint $table): void {
            $table->foreignId('purchase_master_id')->nullable()->after('id')
                ->constrained('purchase_masters')->cascadeOnDelete();
        });

        DB::table('asset_purchase_records')->orderBy('id')->each(function (object $item): void {
            $masterId = DB::table('purchase_masters')->insertGetId([
                'recorded_by_user_id' => $item->recorded_by_user_id,
                'supplier' => $item->supplier,
                'purchase_order_reference' => $item->purchase_order_reference,
                'invoice_path' => $item->invoice_path,
                'received_at' => $item->received_at,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ]);
            DB::table('asset_purchase_records')->where('id', $item->id)->update(['purchase_master_id' => $masterId]);
        });

        Schema::table('asset_purchase_records', function (Blueprint $table): void {
            $table->dropIndex(['asset_id', 'received_at']);
            $table->dropConstrainedForeignId('asset_id');
            $table->dropConstrainedForeignId('recorded_by_user_id');
            $table->dropColumn(['supplier', 'purchase_order_reference', 'invoice_path', 'received_at']);
            $table->foreignId('purchase_master_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('asset_purchase_records', function (Blueprint $table): void {
            $table->foreignId('asset_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('supplier')->nullable();
            $table->string('purchase_order_reference')->nullable();
            $table->string('invoice_path')->nullable();
            $table->date('received_at')->nullable();
            $table->index(['asset_id', 'received_at']);
        });

        DB::table('asset_purchase_records')->orderBy('id')->each(function (object $item): void {
            $master = DB::table('purchase_masters')->where('id', $item->purchase_master_id)->first();
            if (! $master) {
                return;
            }
            DB::table('asset_purchase_records')->where('id', $item->id)->update([
                'recorded_by_user_id' => $master->recorded_by_user_id,
                'supplier' => $master->supplier,
                'purchase_order_reference' => $master->purchase_order_reference,
                'invoice_path' => $master->invoice_path,
                'received_at' => $master->received_at,
            ]);
        });

        Schema::table('asset_purchase_records', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('purchase_master_id');
            $table->date('received_at')->nullable(false)->change();
        });
        Schema::dropIfExists('purchase_masters');
    }
};
