<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How a finished repair ended: "repaired" (asset goes back to Available or
 * Assigned) or "not_repairable" (asset becomes Damaged). Empty while open.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->string('outcome')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->dropColumn('outcome');
        });
    }
};
