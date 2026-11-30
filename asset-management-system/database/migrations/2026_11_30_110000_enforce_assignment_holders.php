<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            if (DB::table('asset_assignments')->select('asset_id')->whereNull('closed_at')->groupBy('asset_id')->havingRaw('COUNT(*) > 1')->exists()) {
                throw new RuntimeException('Resolve duplicate active assignments before migrating.');
            }
            if (DB::table('asset_assignments')->whereNull('employee_id')->whereNull('location_id')->exists()) {
                throw new RuntimeException('Resolve assignments without a holder before migrating.');
            }
            Schema::table('locations', function (Blueprint $table): void {
                $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            });
            // Preserve any location department information before removing assignment snapshots.
            $departments = DB::table('asset_assignments')->whereNull('employee_id')->whereNotNull('location_id')->whereNotNull('department_id')->get()->groupBy('location_id');
            foreach ($departments as $locationId => $rows) {
                $ids = $rows->pluck('department_id')->unique();
                if ($ids->count() > 1) {
                    throw new RuntimeException('Location '.$locationId.' has conflicting department snapshots; resolve before migrating.');
                }
                DB::table('locations')->where('id', $locationId)->update(['department_id' => $ids->first()]);
            }
            DB::table('asset_assignments')->whereNotNull('employee_id')->update(['assignment_type' => 'employee', 'location_id' => null]);
            DB::table('asset_assignments')->whereNull('employee_id')->update(['assignment_type' => 'location']);
            // Employee allocations carry no current location; storage remains location based.
            DB::table('assets')->whereNotNull('current_employee_id')->update(['location_id' => null]);
            Schema::table('asset_assignments', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('department_id');
            });
            DB::statement('CREATE UNIQUE INDEX asset_assignments_one_active ON asset_assignments (asset_id) WHERE closed_at IS NULL');
            $valid = "((assignment_type = 'employee' AND employee_id IS NOT NULL AND location_id IS NULL) OR (assignment_type = 'location' AND location_id IS NOT NULL AND employee_id IS NULL))";
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE asset_assignments ADD CONSTRAINT asset_assignments_one_holder CHECK ('.$valid.')');
            } elseif (DB::getDriverName() === 'sqlite') {
                foreach (['INSERT', 'UPDATE'] as $event) {
                    $newValid = str_replace(['assignment_type', 'employee_id', 'location_id'], ['NEW.assignment_type', 'NEW.employee_id', 'NEW.location_id'], $valid);
                    DB::unprepared("CREATE TRIGGER asset_assignments_holder_{$event} BEFORE {$event} ON asset_assignments WHEN NOT {$newValid} BEGIN SELECT RAISE(ABORT, 'Assignment requires exactly one holder'); END");
                }
            } else {
                throw new RuntimeException('Assignment constraints require PostgreSQL or SQLite.');
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Restore the pre-migration backup to recover department snapshots.');
    }
};
