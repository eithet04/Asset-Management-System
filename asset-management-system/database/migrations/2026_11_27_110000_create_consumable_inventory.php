<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consumable_items', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->foreignId('category_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('unit_of_measure', 40);
            $table->unsignedInteger('current_stock')->default(0);
            $table->unsignedInteger('minimum_stock')->default(0);
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->foreignId('storage_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['category_id', 'is_active']);
            $table->index(['current_stock', 'minimum_stock']);
        });

        Schema::create('consumable_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('consumable_item_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->integer('quantity_change');
            $table->unsignedInteger('previous_stock');
            $table->unsignedInteger('new_stock');
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->string('supplier')->nullable();
            $table->string('reference')->nullable();
            $table->foreignId('storage_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('recipient_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('recipient_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('purpose')->nullable();
            $table->string('reason', 40)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('occurred_at');
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['type', 'occurred_at']);
            $table->index(['consumable_item_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consumable_transactions');
        Schema::dropIfExists('consumable_items');
    }
};
