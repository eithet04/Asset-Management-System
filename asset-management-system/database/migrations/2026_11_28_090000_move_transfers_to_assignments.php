<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_assignments', function (Blueprint $table): void {
            $table->foreignId('previous_assignment_id')->nullable()->constrained('asset_assignments')->restrictOnDelete();
            $table->string('source_action')->default('INITIAL_ASSIGNMENT')->index();
            $table->text('transfer_reason')->nullable();
        });

        if (! Schema::hasTable('asset_transfers')) {
            return;
        }

        DB::transaction(function (): void {
            foreach (DB::table('asset_transfers')->orderBy('transferred_at')->orderBy('id')->get() as $transfer) {
                $previous = DB::table('asset_assignments')->where('asset_id', $transfer->asset_id)
                    ->where('assigned_at', '<=', $transfer->transferred_at)
                    ->where(function ($query) use ($transfer): void {
                        $query->whereNull('closed_at')->orWhere('closed_at', '>=', $transfer->transferred_at);
                    })
                    ->where('employee_id', $transfer->from_employee_id)
                    ->when(! $transfer->from_employee_id, fn ($query) => $query->where('location_id', $transfer->from_location_id))
                    ->orderByDesc('assigned_at')->orderByDesc('id')->first();
                if ($previous) {
                    DB::table('asset_assignments')->where('id', $previous->id)->update(['closed_at' => $transfer->transferred_at]);
                }
                $destination = DB::table('asset_assignments')->where('asset_id', $transfer->asset_id)
                    ->where('assigned_at', $transfer->transferred_at)
                    ->where('employee_id', $transfer->to_employee_id)
                    ->where('source_action', 'INITIAL_ASSIGNMENT')
                    ->when($previous, fn ($query) => $query->where('id', '!=', $previous->id))->first();
                if (! $previous && ($transfer->from_employee_id || $transfer->from_location_id)) {
                    $previousId = DB::table('asset_assignments')->insertGetId([
                        'asset_id' => $transfer->asset_id, 'employee_id' => $transfer->from_employee_id,
                        'assignment_type' => $transfer->from_employee_id ? 'employee' : 'location',
                        'location_id' => $transfer->from_location_id, 'assigned_at' => $transfer->transferred_at,
                        'closed_at' => $transfer->transferred_at, 'source_action' => 'INITIAL_ASSIGNMENT',
                        'remarks' => 'Origin reconstructed from legacy transfer; original assignment date unknown.',
                        'created_at' => $transfer->created_at, 'updated_at' => $transfer->updated_at,
                    ]);
                    $previous = (object) ['id' => $previousId];
                }
                $values = [
                    'previous_assignment_id' => $previous?->id,
                    'source_action' => 'TRANSFER',
                    'transfer_reason' => $transfer->reason,
                    'assignment_type' => $transfer->to_employee_id ? 'employee' : 'location',
                    'location_id' => $transfer->to_location_id,
                    'assigned_by_user_id' => $transfer->authorized_by_user_id,
                ];
                if ($destination) {
                    DB::table('asset_assignments')->where('id', $destination->id)->update($values);
                } else {
                    $next = DB::table('asset_assignments')->where('asset_id', $transfer->asset_id)
                        ->where('assigned_at', '>', $transfer->transferred_at)->min('assigned_at');
                    $nextTransfer = DB::table('asset_transfers')->where('asset_id', $transfer->asset_id)
                        ->where('transferred_at', '>', $transfer->transferred_at)->min('transferred_at');
                    $endActivity = DB::table('asset_activities')->where('asset_id', $transfer->asset_id)
                        ->whereIn('action_type', ['returned', 'disposed'])->where('occurred_at', '>=', $transfer->transferred_at)->min('occurred_at');
                    $closedAt = collect([$next, $nextTransfer, $endActivity])->filter()->sort()->first();
                    DB::table('asset_assignments')->insert($values + [
                        'asset_id' => $transfer->asset_id,
                        'employee_id' => $transfer->to_employee_id,
                        'department_id' => $transfer->to_employee_id ? DB::table('employees')->where('id', $transfer->to_employee_id)->value('department_id') : null,
                        'assigned_at' => $transfer->transferred_at,
                        'closed_at' => $closedAt,
                        'remarks' => $transfer->reason,
                        'created_at' => $transfer->created_at,
                        'updated_at' => $transfer->updated_at,
                    ]);
                }
            }
        });
        Schema::drop('asset_transfers');
    }

    public function down(): void
    {
        throw new RuntimeException('Transfer history migration cannot be reversed automatically. Restore a database backup to roll back.');
    }
};
