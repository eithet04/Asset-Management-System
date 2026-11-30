<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumable_transactions', function (Blueprint $table): void {
            $table->foreignId('recipient_manager_user_id')->nullable()->after('recipient_location_id')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('consumable_transactions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('recipient_manager_user_id');
        });
    }
};
