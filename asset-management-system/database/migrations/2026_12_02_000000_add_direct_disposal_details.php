<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_disposals', function (Blueprint $table): void {
            $table->string('method')->nullable();
            $table->foreignId('performed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('asset_disposals', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('performed_by_user_id');
            $table->dropColumn('method');
        });
    }
};
