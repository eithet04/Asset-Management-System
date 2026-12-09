<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_masters', function (Blueprint $table): void {
            $table->string('supplier')->nullable()->change();
            $table->date('received_at')->nullable()->change();
            $table->json('draft_payload')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_masters', function (Blueprint $table): void {
            $table->dropColumn('draft_payload');
            $table->string('supplier')->nullable(false)->change();
            $table->date('received_at')->nullable(false)->change();
        });
    }
};
