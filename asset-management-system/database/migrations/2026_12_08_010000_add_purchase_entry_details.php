<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_masters', function (Blueprint $table): void {
            $table->string('payment_method')->nullable();
            $table->decimal('discount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('status')->default('submitted')->index();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_masters', fn (Blueprint $table) => $table->dropColumn(['payment_method', 'discount', 'notes', 'status']));
    }
};
