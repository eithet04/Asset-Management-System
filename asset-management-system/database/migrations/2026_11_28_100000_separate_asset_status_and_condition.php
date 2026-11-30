<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('assets')->where('condition', 'poor')->update(['condition' => 'damaged']);
            DB::table('assets')->where('status', 'damaged')->update(['condition' => 'damaged', 'status' => 'under_maintenance']);
            foreach (DB::table('assets')->orderBy('id')->get() as $asset) {
                $assignments = DB::table('asset_assignments')->where('asset_id', $asset->id)->whereNull('closed_at')->get();
                if ($assignments->count() > 1) {
                    throw new RuntimeException("Asset {$asset->asset_code} has multiple active assignments. Resolve them before migrating.");
                }
                $active = $assignments->first();
                $atIt = DB::table('maintenance_records')->where('asset_id', $asset->id)->whereIn('status', ['requested', 'in_progress', 'awaiting_receipt'])->exists();
                $status = $asset->status === 'retired' ? 'disposed' : $asset->status;
                $employeeId = $active ? $active->employee_id : $asset->current_employee_id;
                $locationId = $active ? $active->location_id : $asset->location_id;
                if ($status === 'disposed') {
                    DB::table('asset_assignments')->where('asset_id', $asset->id)->whereNull('closed_at')->update(['closed_at' => now()]);
                    $employeeId = null;
                    $locationId = null;
                } else {
                    if (! $active && ($employeeId || $locationId)) {
                        DB::table('asset_assignments')->insert([
                            'asset_id' => $asset->id, 'employee_id' => $employeeId,
                            'location_id' => $locationId, 'assignment_type' => $employeeId ? 'employee' : 'location',
                            'department_id' => $employeeId ? DB::table('employees')->where('id', $employeeId)->value('department_id') : null,
                            'source_action' => 'INITIAL_ASSIGNMENT', 'assigned_at' => $asset->created_at ?? now(),
                            'assigned_by_user_id' => $asset->created_by,
                            'remarks' => 'Current holder/location reconciled during asset state migration.',
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                    $status = $atIt ? 'under_maintenance' : (($employeeId || $locationId) ? 'assigned' : ($asset->condition === 'damaged' ? 'under_maintenance' : ($status === 'under_maintenance' ? 'under_maintenance' : 'available')));
                }
                DB::table('assets')->where('id', $asset->id)->update([
                    'status' => $status, 'current_employee_id' => $employeeId, 'location_id' => $locationId,
                ]);
            }
            DB::table('asset_returns')->where('returned_condition', 'poor')->update(['returned_condition' => 'damaged']);
            DB::table('asset_returns')->where('next_status', 'damaged')->update(['next_status' => 'under_maintenance']);
            DB::table('asset_returns')->where('returned_condition', 'damaged')->where('next_status', 'available')->update(['next_status' => 'under_maintenance']);
            foreach (['old_condition', 'new_condition'] as $column) {
                DB::table('asset_status_histories')->where($column, 'poor')->update([$column => 'damaged']);
            }
            foreach (['old_status', 'new_status'] as $column) {
                DB::table('asset_status_histories')->where($column, 'damaged')->update([$column => 'under_maintenance']);
            }
            DB::table('maintenance_records')->where('final_condition', 'poor')->update(['final_condition' => 'damaged']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Restore the pre-migration backup to recover the previous asset classifications.');
    }
};
