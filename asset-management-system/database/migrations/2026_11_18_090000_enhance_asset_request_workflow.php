<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_requests', function (Blueprint $table): void {
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->index(['department_id', 'status']);
        });

        DB::table('asset_requests')->where('status', 'rejected')->update([
            'status' => 'cancelled',
            'cancellation_reason' => DB::raw("COALESCE(reviewer_remarks, 'Request was rejected before cancellation reasons were recorded.')"),
            'cancelled_by_user_id' => DB::raw('reviewed_by_user_id'),
            'cancelled_at' => DB::raw('reviewed_at'),
        ]);

        Schema::create('asset_request_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_request_id')->constrained()->restrictOnDelete();
            $table->string('action');
            $table->string('previous_status')->nullable();
            $table->string('new_status');
            $table->foreignId('performed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['asset_request_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_request_histories');
        Schema::table('asset_requests', function (Blueprint $table): void {
            $table->dropIndex(['department_id', 'status']);
            $table->dropConstrainedForeignId('cancelled_by_user_id');
            $table->dropColumn(['cancellation_reason', 'cancelled_at']);
        });
    }
};
