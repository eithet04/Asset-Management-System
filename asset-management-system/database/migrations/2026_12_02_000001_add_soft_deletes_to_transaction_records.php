<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'asset_assignments',
            'asset_returns',
            'asset_disposals',
            'asset_status_histories',
            'asset_purchase_records',
            'purchase_masters',
            'asset_warranties',
            'warranty_claims',
            'asset_verification_sessions',
            'asset_verification_items',
        ] as $tableName) {
            if (! Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, fn (Blueprint $table) => $table->softDeletes());
            }
        }

        Schema::table('asset_returns', function (Blueprint $table): void {
            $table->dropUnique(['asset_assignment_id']);
            $table->index('asset_assignment_id');
        });
        DB::statement('CREATE UNIQUE INDEX asset_returns_active_assignment ON asset_returns (asset_assignment_id) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX asset_returns_active_assignment');
        Schema::table('asset_returns', function (Blueprint $table): void {
            $table->dropIndex(['asset_assignment_id']);
            $table->unique('asset_assignment_id');
        });

        foreach ([
            'asset_verification_items',
            'asset_verification_sessions',
            'warranty_claims',
            'asset_warranties',
            'asset_purchase_records',
            'purchase_masters',
            'asset_status_histories',
            'asset_disposals',
            'asset_returns',
            'asset_assignments',
        ] as $tableName) {
            if (Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropSoftDeletes());
            }
        }
    }
};