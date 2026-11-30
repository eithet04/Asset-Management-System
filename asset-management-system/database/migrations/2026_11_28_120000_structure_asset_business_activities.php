<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('asset_activities', 'reference_type')) {
            Schema::table('asset_activities', function (Blueprint $table): void {
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->string('previous_status')->nullable();
                $table->string('new_status')->nullable();
                $table->string('previous_condition')->nullable();
                $table->string('new_condition')->nullable();
                $table->foreignId('performed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->index(['reference_type', 'reference_id']);
                $table->index(['asset_id', 'occurred_at']);
            });
        }
        DB::transaction(function (): void {
            DB::table('asset_activities')->where('action_type', 'registered')->delete();
            DB::table('asset_activities')->orderBy('id')->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $details = json_decode($row->details ?? '{}', true) ?: [];
                    [$type, $id] = $this->reference($row, $details);
                    if ($id && in_array($row->action_type, ['assigned', 'transferred', 'returned', 'disposed'], true)) {
                        $dateColumn = match ($type) {
                            'asset_assignments' => 'assigned_at', 'asset_returns' => 'returned_at', 'asset_disposals' => 'disposed_at', default => null
                        };
                        if ($dateColumn) {
                            $row->occurred_at = DB::table($type)->where('id', $id)->value($dateColumn) ?? $row->occurred_at;
                        }
                    }
                    $actor = $row->user_id;
                    if ($type === 'asset_returns' && $id) {
                        $source = DB::table($type)->where('id', $id)->first();
                        $details['status'] ??= $source?->next_status;
                        $details['condition'] ??= $source?->returned_condition;
                    }
                    if ($actor === null && $id) {
                        $actorColumn = match ($type) {
                            'asset_assignments' => 'assigned_by_user_id', 'asset_returns' => 'received_by_user_id',
                            'asset_disposals' => $row->action_type === 'disposal_requested' ? 'requested_by_user_id' : 'reviewed_by_user_id',
                            default => null,
                        };
                        if ($actorColumn) {
                            $actor = DB::table($type)->where('id', $id)->value($actorColumn);
                        }
                    }
                    DB::table('asset_activities')->where('id', $row->id)->update($this->states($row, $details) + [
                        'reference_type' => $type, 'reference_id' => $id,
                        'performed_by_user_id' => $actor, 'user_id' => $actor, 'occurred_at' => $row->occurred_at,
                    ]);
                }
            });
            foreach (DB::table('asset_assignments')->orderBy('id')->get() as $source) {
                $transfer = $source->source_action === 'TRANSFER';
                $this->append($source, 'asset_assignments', $transfer ? 'transferred' : 'assigned', $source->assigned_at, $source->assigned_by_user_id, [
                    'assignment_id' => $source->id, 'previous_assignment_id' => $source->previous_assignment_id,
                    'employee_id' => $source->employee_id, 'reason' => $source->transfer_reason ?? $source->remarks,
                ]);
            }
            foreach (DB::table('asset_returns')->orderBy('id')->get() as $source) {
                $this->append($source, 'asset_returns', 'returned', $source->returned_at, $source->received_by_user_id, [
                    'return_id' => $source->id, 'assignment_id' => $source->asset_assignment_id,
                    'previous_status' => 'assigned', 'status' => $source->next_status, 'condition' => $source->returned_condition,
                ]);
            }
            foreach (DB::table('asset_disposals')->where('status', 'approved')->whereNotNull('disposed_at')->orderBy('id')->get() as $source) {
                $this->append($source, 'asset_disposals', 'disposed', $source->disposed_at, $source->reviewed_by_user_id, [
                    'disposal_id' => $source->id, 'status' => 'disposed', 'reason' => $source->reason,
                ]);
            }
            foreach (['assigned', 'transferred', 'returned', 'disposed'] as $action) {
                $synthetic = ucfirst($action).' asset (historical transaction).';
                foreach (DB::table('asset_activities')->where('action_type', $action)->where('description', $synthetic)->whereNotNull('reference_id')->get() as $row) {
                    $hasOriginal = DB::table('asset_activities')->where('asset_id', $row->asset_id)->where('action_type', $action)
                        ->where('reference_type', $row->reference_type)->where('reference_id', $row->reference_id)
                        ->where('id', '!=', $row->id)->where('description', '!=', $synthetic)->exists();
                    if ($hasOriginal) {
                        DB::table('asset_activities')->where('id', $row->id)->delete();
                    }
                }
            }

        });
    }

    private function reference(object $row, array $details): array
    {
        if ($row->reference_type && $row->reference_id) {
            return [$row->reference_type, $row->reference_id];
        }
        $type = match ($row->action_type) {
            'assigned', 'transferred' => 'asset_assignments',
            'returned' => 'asset_returns',
            'disposed', 'disposal_requested' => 'asset_disposals',
            default => null,
        };
        if ($type) {
            $key = match ($type) {
                'asset_assignments' => 'assignment_id', 'asset_returns' => 'return_id', default => 'disposal_id'
            };
            $query = DB::table($type)->where('asset_id', $row->asset_id);
            if ($row->action_type === 'transferred') {
                $query->where('source_action', 'TRANSFER');
            }
            if ($row->action_type === 'assigned') {
                $query->where('source_action', '!=', 'TRANSFER');
            }
            if (! empty($details[$key])) {
                $id = (clone $query)->where('id', $details[$key])->value('id');
                if ($id) {
                    return [$type, $id];
                }
            }
            if ($type === 'asset_returns' && isset($details['assignment_id'])) {
                $query->where('asset_assignment_id', $details['assignment_id']);
            }
            if ($type === 'asset_assignments') {
                $employeeKey = $row->action_type === 'transferred' ? 'to_employee_id' : 'employee_id';
                if (array_key_exists($employeeKey, $details)) {
                    $query->where('employee_id', $details[$employeeKey]);
                }
            }
            $date = match ($type) {
                'asset_assignments' => 'assigned_at', 'asset_returns' => 'returned_at', default => 'disposed_at'
            };
            $exact = (clone $query)->where($date, $row->occurred_at)->pluck('id');
            if ($exact->count() === 1) {
                return [$type, $exact->first()];
            }
            $sameDay = (clone $query)->whereDate($date, substr($row->occurred_at, 0, 10))->pluck('id');
            if ($sameDay->count() === 1) {
                return [$type, $sameDay->first()];
            }
            $ids = $query->pluck('id');

            return $ids->count() === 1 ? [$type, $ids->first()] : [null, null];
        }
        foreach (['maintenance_record_id' => 'maintenance_records', 'request_id' => 'asset_requests', 'warranty_id' => 'asset_warranties', 'claim_id' => 'warranty_claims'] as $key => $table) {
            if (isset($details[$key]) && DB::table($table)->where('id', $details[$key])->exists()) {
                return [$table, $details[$key]];
            }
        }

        return $row->asset_id ? ['assets', $row->asset_id] : [null, null];
    }

    private function states(object $row, array $details): array
    {
        $history = DB::table('asset_status_histories')->where('asset_id', $row->asset_id)->where('changed_at', '<=', $row->occurred_at)
            ->orderByDesc('changed_at')->orderByDesc('id')->first();
        $exact = $history && $history->changed_at === $row->occurred_at;
        $newStatus = $details['new_status'] ?? $details['status'] ?? match ($row->action_type) {
            'assigned', 'transferred' => 'assigned', 'disposed' => 'disposed', default => $history?->new_status,
        };
        $newCondition = $details['new_condition'] ?? $details['condition'] ?? $details['updated_condition'] ?? $history?->new_condition;
        // A creation-time storage allocation can precede its initial state snapshot by one second.
        $asset = DB::table('assets')->where('id', $row->asset_id)->first();
        if ($newCondition === null && $asset && $row->occurred_at === $asset->created_at) {
            $initial = DB::table('asset_status_histories')->where('asset_id', $row->asset_id)->whereNull('old_status')->orderBy('changed_at')->orderBy('id')->first();
            $newCondition = $initial?->new_condition;
        }
        $previousStatus = $details['previous_status'] ?? ($exact ? $history->old_status : ($row->action_type === 'returned' ? 'assigned' : $history?->new_status));
        $previousCondition = $details['previous_condition'] ?? ($exact ? $history->old_condition : $history?->new_condition);

        return [
            'previous_status' => match ($previousStatus) {
                'damaged' => 'under_maintenance', 'retired' => 'disposed', default => $previousStatus
            },
            'new_status' => match ($newStatus) {
                'damaged' => 'under_maintenance', 'retired' => 'disposed', default => $newStatus
            },
            'previous_condition' => $previousCondition === 'poor' ? 'damaged' : $previousCondition,
            'new_condition' => $newCondition === 'poor' ? 'damaged' : $newCondition,
        ];
    }

    private function append(object $source, string $type, string $action, string $date, ?int $actor, array $details): void
    {
        if (DB::table('asset_activities')->where('asset_id', $source->asset_id)->where('action_type', $action)->where('reference_type', $type)->where('reference_id', $source->id)->exists()) {
            return;
        }
        $row = (object) ['asset_id' => $source->asset_id, 'action_type' => $action, 'occurred_at' => $date];
        DB::table('asset_activities')->insert($this->states($row, $details) + [
            'asset_id' => $source->asset_id, 'action_type' => $action,
            'reference_type' => $type, 'reference_id' => $source->id,
            'user_id' => $actor, 'performed_by_user_id' => $actor, 'occurred_at' => $date,
            'description' => ucfirst($action).' asset (historical transaction).',
            'details' => json_encode($details), 'created_at' => $source->created_at, 'updated_at' => $source->updated_at,
        ]);
    }

    public function down(): void
    {
        throw new RuntimeException('Restore the activity backup to recover registration rows and the previous activity structure.');
    }
};
