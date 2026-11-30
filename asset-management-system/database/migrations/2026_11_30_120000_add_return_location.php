<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_returns', function (Blueprint $table): void {
            $table->foreignId('return_location_id')->nullable()->constrained('locations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('asset_returns', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('return_location_id');
        });
    }
};
