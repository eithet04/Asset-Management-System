<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The company name used to default to "Assetflow", an old working name, while the app is
 * called Axora. Only rows that still hold that untouched placeholder are renamed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table): void {
            $table->string('company_name')->default('Axora')->change();
        });

        DB::table('company_settings')->where('company_name', 'Assetflow')->update(['company_name' => 'Axora']);
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table): void {
            $table->string('company_name')->default('Assetflow')->change();
        });

        DB::table('company_settings')->where('company_name', 'Axora')->update(['company_name' => 'Assetflow']);
    }
};
