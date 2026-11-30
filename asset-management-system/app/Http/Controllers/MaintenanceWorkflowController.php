<?php

namespace App\Http\Controllers;

use App\Actions\Maintenance\OpenMaintenanceRequest;
use App\Models\Asset;
use App\Models\AssetActivity;
use App\Models\Employee;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceRecord;
use App\Models\User;
use App\Notifications\AssetOperationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Phase 10 maintenance flow, the steps before IT:
 * 1. someone reports a problem with an asset they hold (report);
 * 2. Admin or the Asset Controller sends it to IT (sendToIt) or turns it down (reject).
 * IT's own steps (in progress, completed) stay in ManagementController::updateMaintenance.
 */
class MaintenanceWorkflowController extends Controller
{
    /** Roles that receive problem reports and decide what happens next. */
    private const REVIEWERS = [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER];
    private const REQUESTERS = [User::ROLE_EMPLOYEE, User::ROLE_DEPARTMENT_MANAGER, User::ROLE_HR_ADMIN_STAFF, User::ROLE_FINANCE_OFFICER];

    public function report(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role?->slug, self::REQUESTERS, true), 403);
        $employee = Employee::query()->where('user_id', $user->id)->first();
        abort_unless($employee, 403, 'Your account needs an employee profile before reporting an asset problem.');
        $validated = $request->validate([
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'description' => ['required', 'string', 'min:5', 'max:5000'],
            'problem_type' => ['nullable', Rule::in(array_keys(MaintenanceRecord::PROBLEM_TYPES))],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $record = DB::transaction(function () use ($validated, $request, $employee): MaintenanceRecord {
            $asset = Asset::query()->lockForUpdate()->findOrFail($validated['asset_id']);
            $role = $request->user()->role?->slug;
            $authorized = $asset->current_employee_id === $employee->id
                || ($role === User::ROLE_DEPARTMENT_MANAGER && $employee->department_id
                    && Asset::query()->forDepartment($employee->department_id)->whereKey($asset->id)->exists());
            abort_unless($authorized, 404);
            abort_if(MaintenanceRecord::query()->where('asset_id', $asset->id)->open()->exists(), 422,
                'A problem with this asset has already been reported. The Asset Controller will contact you.');

            $record = MaintenanceRecord::query()->create([
                'asset_id' => $asset->id,
                'description' => $validated['description'],
                'problem_type' => $validated['problem_type'] ?? null,
                'created_by_user_id' => $request->user()->id,
                'status' => 'reported',
                'reported_at' => now(),
                'attachment_path' => $request->file('photo')?->store('maintenance-photos', 'local'),
            ]);
            AssetActivity::query()->create([
                'asset_id' => $asset->id,
                'user_id' => $request->user()->id,
                'action_type' => 'problem_reported',
                'description' => "Problem reported for {$asset->asset_code}: {$validated['description']}",
                'details' => ['maintenance_record_id' => $record->id],
                'occurred_at' => now(),
            ]);
            $this->history($record, 'request_submitted', null, 'reported', $request->user(), $record->description);

            return $record;
        });

        $asset = $record->asset;
        $reviewers = User::query()->where('is_active', true)
            ->whereHas('role', fn ($query) => $query->whereIn('slug', self::REVIEWERS))->get();
        foreach ($reviewers as $reviewer) {
            $reviewer->notify(new AssetOperationNotification(
                kind: 'maintenance_report', title: 'Problem reported',
                message: "{$request->user()->name} reported a problem with {$asset->asset_code} · {$asset->name}: {$record->description}",
                url: route('operations.maintenance').'#reported',
                details: ['maintenance_record_id' => $record->id, 'request_id' => $record->id, 'asset_id' => $asset->id],
            ));
        }
        $request->user()->notify(new AssetOperationNotification(
            kind: 'maintenance_report',
            title: 'Problem report sent',
            message: "Your report about {$asset->asset_code} was sent to the Asset Controller.",
            url: route('operations.my-maintenance'),
            details: ['maintenance_record_id' => $record->id, 'request_id' => $record->id, 'asset_id' => $asset->id],
        ));

        return to_route('operations.my-maintenance')->with('status', 'Your report was sent to the Asset Controller. You will be told when it goes to IT.');
    }

    public function approve(Request $request, MaintenanceRecord $maintenanceRecord): RedirectResponse
    {
        abort_unless(in_array($request->user()->role?->slug, self::REVIEWERS, true), 403);
        DB::transaction(function () use ($maintenanceRecord, $request): void {
            $record = MaintenanceRecord::query()->lockForUpdate()->findOrFail($maintenanceRecord->id);
            abort_unless($record->status === 'reported', 422, 'Only pending requests can be approved.');
            $record->update(['status' => 'approved', 'approved_by_user_id' => $request->user()->id, 'approved_at' => now()]);
            $this->history($record, 'request_approved', 'reported', 'approved', $request->user());
            $record->createdBy?->notify(new AssetOperationNotification(
                kind: 'maintenance_update', title: 'Maintenance request approved',
                message: "Your maintenance request #{$record->id} for {$record->asset?->asset_code} was approved and will be assigned to IT.",
                url: route('operations.my-maintenance'),
                details: ['maintenance_record_id' => $record->id, 'request_id' => $record->id, 'asset_id' => $record->asset_id],
            ));
        });

        return to_route('operations.maintenance')->with('status', 'Maintenance request approved. Assign an IT technician to forward it.');
    }

    public function sendToIt(Request $request, MaintenanceRecord $maintenanceRecord, OpenMaintenanceRequest $openMaintenanceRequest): RedirectResponse
    {
        abort_unless(in_array($request->user()->role?->slug, self::REVIEWERS, true), 403);
        $validated = $request->validate([
            'assigned_to_user_id' => ['required', Rule::exists('users', 'id')->where('is_active', true)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($maintenanceRecord, $request, $validated, $openMaintenanceRequest): void {
            $record = MaintenanceRecord::query()->lockForUpdate()->findOrFail($maintenanceRecord->id);
            abort_unless($record->status === 'approved', 422, 'Approve the maintenance request before sending it to IT.');
            $asset = Asset::query()->lockForUpdate()->findOrFail($record->asset_id);
            abort_if($asset->status === 'disposed', 422, 'This asset has been disposed.');
            $technician = User::query()->whereKey($validated['assigned_to_user_id'])
                ->where('is_active', true)
                ->whereHas('role', fn ($query) => $query->where('slug', User::ROLE_IT_TECHNICIAN))
                ->first();
            abort_unless($technician, 422, 'Select an active IT staff member.');
            abort_if(MaintenanceRecord::query()->where('asset_id', $asset->id)->where('id', '!=', $record->id)->open()->exists(), 422,
                'This asset already has another active maintenance task.');
            if (! empty($validated['note'])) {
                $record->description = trim($record->description."\n\nAsset Controller: ".$validated['note']);
            }
            $openMaintenanceRequest->handle(
                $asset,
                $request->user(),
                $record->description,
                technicianId: (int) $technician->id,
                report: $record,
            );
        });

        return to_route('operations.maintenance')->with('status', 'Sent to IT. The person who reported it has been told.');
    }

    public function reject(Request $request, MaintenanceRecord $maintenanceRecord): RedirectResponse
    {
        abort_unless(in_array($request->user()->role?->slug, self::REVIEWERS, true), 403);
        $validated = $request->validate(['rejection_reason' => ['required', 'string', 'min:3', 'max:2000']],
            ['rejection_reason.required' => 'Say why the report is turned down.']);

        $record = DB::transaction(function () use ($maintenanceRecord, $validated, $request): MaintenanceRecord {
            $record = MaintenanceRecord::query()->lockForUpdate()->findOrFail($maintenanceRecord->id);
            abort_unless($record->status === 'reported', 422, 'Only pending requests can be turned down.');
            $previousStatus = $record->status;
            $record->update(['status' => 'rejected', 'rejection_reason' => $validated['rejection_reason']]);
            $this->history($record, 'request_rejected', $previousStatus, 'rejected', $request->user(), $validated['rejection_reason']);
            AssetActivity::query()->create([
                'asset_id' => $record->asset_id,
                'user_id' => $request->user()->id,
                'action_type' => 'problem_report_rejected',
                'description' => "Problem report #{$record->id} turned down: {$validated['rejection_reason']}",
                'details' => ['maintenance_record_id' => $record->id],
                'occurred_at' => now(),
            ]);

            return $record;
        });

        $reporter = $record->createdBy;
        $reporter?->notify(new AssetOperationNotification(
            kind: 'maintenance_report',
            title: 'Problem report turned down',
            message: "Your report about {$record->asset?->asset_code} was turned down: {$record->rejection_reason}",
            url: route('operations.my-maintenance'),
            details: ['maintenance_record_id' => $record->id, 'request_id' => $record->id, 'asset_id' => $record->asset_id],
        ));

        return to_route('operations.maintenance')->with('status', 'Report turned down. The person who reported it has been told.');
    }

    public function confirmReceipt(Request $request, MaintenanceRecord $maintenanceRecord): RedirectResponse
    {
        abort_unless(in_array($request->user()->role?->slug, self::REVIEWERS, true), 403);
        $validated = $request->validate(['handover_remarks' => ['nullable', 'string', 'max:2000']]);
        $record = DB::transaction(function () use ($maintenanceRecord, $request, $validated): MaintenanceRecord {
            $record = MaintenanceRecord::query()->lockForUpdate()->findOrFail($maintenanceRecord->id);
            abort_unless($record->status === 'awaiting_receipt', 422, 'This task has not been handed back by IT.');
            $asset = Asset::query()->lockForUpdate()->findOrFail($record->asset_id);
            abort_unless($asset->condition === 'under_maintenance', 422, 'The asset condition must remain Under maintenance until receipt is confirmed.');
            $previousAssetStatus = $asset->status;
            $previousCondition = $asset->condition;
            $finalCondition = $record->outcome === 'repaired' ? ($record->final_condition ?? $asset->condition) : 'damaged';
            abort_if($record->outcome === 'repaired' && ! in_array($finalCondition, Asset::ASSIGNABLE_CONDITIONS, true), 422, 'A repaired asset must have Good or Fair condition.');
            $newAssetStatus = 'available';
            \App\Models\AssetAssignment::query()->where('asset_id', $asset->id)->whereNull('closed_at')->update(['closed_at' => now()]);
            $asset->update([
                'status' => $newAssetStatus,
                'current_employee_id' => null,
                'condition' => $finalCondition,
                'location_id' => null,
                'updated_by' => $request->user()->id,
            ]);
            if ($previousAssetStatus !== $asset->status || $previousCondition !== $asset->condition) {
                \App\Models\AssetStatusHistory::query()->create([
                    'asset_id' => $asset->id,
                    'changed_by_user_id' => $request->user()->id,
                    'old_status' => $previousAssetStatus,
                    'new_status' => $asset->status,
                    'old_condition' => $previousCondition,
                    'new_condition' => $asset->condition,
                    'changed_at' => now(),
                    'remarks' => "Maintenance #{$record->id} received and confirmed.",
                ]);
            }
            $previousStatus = $record->status;
            $record->update([
                'status' => 'completed',
                'received_by_user_id' => $request->user()->id,
                'received_at' => now(),
                'handover_remarks' => $validated['handover_remarks'] ?? null,
            ]);
            $this->history($record, 'asset_received_by_controller', $previousStatus, 'completed', $request->user(), $validated['handover_remarks'] ?? null);
            if ($newAssetStatus === 'available') {
                $this->history($record, 'asset_status_changed_to_available', $previousAssetStatus, 'available', $request->user(), $validated['handover_remarks'] ?? null);
            }
            AssetActivity::query()->create([
                'asset_id' => $asset->id,
                'user_id' => $request->user()->id,
                'action_type' => 'maintenance_received',
                'previous_status' => $previousAssetStatus, 'new_status' => $asset->status,
                'previous_condition' => $previousCondition, 'new_condition' => $asset->condition,
                'description' => "Repaired asset {$asset->asset_code} received; asset status is {$asset->status}.",
                'details' => ['maintenance_record_id' => $record->id],
                'occurred_at' => now(),
            ]);

            return $record->load(['asset', 'createdBy']);
        });

        $record->loadMissing('assignedTo');
        $repairSummary = $record->outcome === 'repaired'
            ? "Your asset {$record->asset?->name} ({$record->asset?->asset_code}) has been successfully repaired and returned."
            : "Your asset {$record->asset?->name} ({$record->asset?->asset_code}) was returned by IT but could not be repaired and remains Damaged.";
        $record->createdBy?->notify(new AssetOperationNotification(
            kind: 'maintenance_completed',
            title: 'Asset maintenance completed',
            message: $repairSummary.' Assigned technician: '.($record->assignedTo?->name ?? 'IT Staff').". Maintenance status: Completed. Asset status: {$record->asset?->status}. Completion date: {$record->completed_at?->format('M j, Y H:i')}. Please contact the Asset Controller to arrange collection or reassignment.",
            url: route('operations.my-maintenance'),
            details: [
                'maintenance_record_id' => $record->id,
                'request_id' => $record->id,
                'asset_id' => $record->asset_id,
                'assigned_it_staff_id' => $record->assigned_to_user_id,
            ],
        ));

        return to_route('operations.maintenance')->with('status', 'Repaired asset received and maintenance completed.');
    }

    private function history(
        MaintenanceRecord $record,
        string $action,
        ?string $previousStatus,
        string $newStatus,
        ?User $actor,
        ?string $remarks = null,
    ): void {
        MaintenanceHistory::query()->create([
            'maintenance_record_id' => $record->id,
            'asset_id' => $record->asset_id,
            'action' => $action,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'performed_by_user_id' => $actor?->id,
            'occurred_at' => now(),
            'remarks' => $remarks,
        ]);
    }
}
