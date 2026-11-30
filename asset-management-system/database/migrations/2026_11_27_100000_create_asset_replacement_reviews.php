<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_replacement_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('replacement_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->string('decision', 32);
            $table->text('reason');
            $table->text('comments')->nullable();
            $table->decimal('estimated_cost', 14, 2)->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();
            $table->index(['asset_id', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_replacement_reviews');
    }
};
