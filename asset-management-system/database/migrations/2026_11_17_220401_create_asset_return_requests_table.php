<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An employee's request to hand an asset back. It stays "pending" until the
 * Asset Controller receives the asset (status "received", linked to the
 * return record) or it is cancelled by the employee or by a transfer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_return_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason_type');
            $table->text('reason');
            $table->string('photo_path')->nullable();
            $table->string('status')->default('pending')->index();
            $table->foreignId('asset_return_id')->nullable()->constrained('asset_returns')->nullOnDelete();
            $table->foreignId('handled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('handled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_return_requests');
    }
};
