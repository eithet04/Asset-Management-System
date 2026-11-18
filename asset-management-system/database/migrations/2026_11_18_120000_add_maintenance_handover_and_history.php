<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table): void {
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->string('problem_type')->nullable();
            $table->text('repair_description')->nullable();
            $table->text('technical_notes')->nullable();
            $table->text('replaced_parts')->nullable();
            $table->string('final_condition')->nullable();
            $table->dateTime('returned_at')->nullable();
            $table->foreignId('received_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('received_at')->nullable();
            $table->text('handover_remarks')->nullable();
        });

        Schema::create('maintenance_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('maintenance_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->string('action');
            $table->string('previous_status')->nullable();
            $table->string('new_status');
            $table->foreignId('performed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at')->useCurrent();
            $table->text('remarks')->nullable();
            $table->index(['maintenance_record_id', 'occurred_at']);
        });

        DB::table('maintenance_records')->orderBy('id')->each(function (object $record): void {
            DB::table('maintenance_histories')->insert([
                'maintenance_record_id' => $record->id,
                'asset_id' => $record->asset_id,
                'action' => 'record_migrated',
                'previous_status' => null,
                'new_status' => $record->status,
                'performed_by_user_id' => $record->created_by_user_id,
                'occurred_at' => $record->reported_at,
                'remarks' => 'Existing maintenance record retained during workflow upgrade.',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_histories');
        Schema::table('maintenance_records', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('approved_by_user_id');
            $table->dropConstrainedForeignId('received_by_user_id');
            $table->dropColumn([
                'approved_at', 'problem_type', 'repair_description', 'technical_notes', 'replaced_parts',
                'final_condition', 'returned_at', 'received_at', 'handover_remarks',
            ]);
        });
    }
};
