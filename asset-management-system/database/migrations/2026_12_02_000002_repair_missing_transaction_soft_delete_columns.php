<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'asset_assignments', 'asset_returns', 'asset_disposals', 'asset_status_histories',
            'asset_purchase_records', 'purchase_masters', 'asset_warranties', 'warranty_claims',
            'asset_verification_sessions', 'asset_verification_items',
        ] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, fn (Blueprint $table) => $table->softDeletes());
            }
        }
    }

    public function down(): void
    {
        // Keep existing soft-delete data when rolling back this schema repair.
    }
};
