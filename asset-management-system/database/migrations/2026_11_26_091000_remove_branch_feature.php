<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('locations', 'location_type')) {
            DB::table('locations')->where('location_type', 'branch')->update(['location_type' => 'office']);
        }

        foreach (['locations', 'employees'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'branch_id')) {
                Schema::table($tableName, function ($table): void {
                    $table->dropConstrainedForeignId('branch_id');
                });
            }
        }

        Schema::dropIfExists('branches');
    }

    public function down(): void
    {
        // Branch records are intentionally not recreated; restoring them would require data that was removed.
    }
};
