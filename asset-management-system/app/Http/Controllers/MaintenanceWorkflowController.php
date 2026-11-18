<?php

namespace App\Http\Controllers;

use App\Actions\Maintenance\OpenMaintenanceRequest;
use App\Models\Asset;
use App\Models\AssetActivity;
use App\Models\Employee;
use App\Models\MaintenanceRecord;
use App\Models\User;
use App\Notifications\AssetOperationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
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
    private const REVIEWERS = [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_ASSET_CONTROLLER];

    public function report(Request $request): RedirectResponse
    {
        $employee = Employee::query()->where('user_id', $request->user()->id)->firstOrFail();
        $validated = $request->validate([
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'description' => ['required', 'string', 'min:5', 'max:5000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $record = DB::transaction(function () use ($validated, $request, $employee): MaintenanceRecord {
            $asset = Asset::query()->lockForUpdate()->findOrFail($validated['asset_id']);
            abort_unless($asset->current_employee_id === $employee->id, 404);
            abort_if(MaintenanceRecord::query()->where('asset_id', $asset->id)->open()->exists(), 422,
                'A problem with this asset has already been reported. The Asset Controller will contact you.');

            $record = MaintenanceRecord::query()->create([
                'asset_id' => $asset->id,
                'description' => $validated['description'],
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

            return $record;
        });

        $asset = $record->asset;
        $reviewers = User::query()->where('is_active', true)
            ->whereHas('role', fn ($query) => $query->whereIn('slug', self::REVIEWERS))->get();
        Notification::send($reviewers, new AssetOperationNotification(
            kind: 'maintenance_report',
            title: 'Problem reported',
            message: "{$request->user()->name} reported a problem with {$asset->asset_code} · {$asset->name}: {$record->description}",
            url: route('operations.maintenance').'#reported',
            details: ['maintenance_record_id' => $record->id, 'asset_id' => $asset->id],
        ));
        $request->user()->notify(new AssetOperationNotification(
            kind: 'maintenance_report',
            title: 'Problem report sent',
            message: "Your report about {$asset->asset_code} was sent to the Asset Controller.",
            url: route('employee.dashboard'),
            details: ['maintenance_record_id' => $record->id],
        ));

        return to_route('employee.dashboard')->with('status', 'Your report was sent to the Asset Controller. You will be told when it goes to IT.');
    }

    public function sendToIt(Request $request, MaintenanceRecord $maintenanceRecord, OpenMaintenanceRequest $openMaintenanceRequest): RedirectResponse
    {
        abort_unless(in_array($request->user()->role?->slug, self::REVIEWERS, true), 403);
        $validated = $request->validate([
            'assigned_to_user_id' => ['nullable', Rule::exists('users', 'id')->where('is_active', true)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($maintenanceRecord, $request, $validated, $openMaintenanceRequest): void {
            $record = MaintenanceRecord::query()->lockForUpdate()->findOrFail($maintenanceRecord->id);
            abort_unless($record->status === 'reported', 422, 'Only a reported problem can be sent to IT.');
            $asset = Asset::query()->lockForUpdate()->findOrFail($record->asset_id);
            abort_if($asset->status === 'disposed', 422, 'This asset has been disposed.');
            if (! empty($validated['note'])) {
                $record->description = trim($record->description."\n\nAsset Controller: ".$validated['note']);
            }
            $openMaintenanceRequest->handle(
                $asset,
                $request->user(),
                $record->description,
                technicianId: isset($validated['assigned_to_user_id']) ? (int) $validated['assigned_to_user_id'] : null,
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
            abort_unless($record->status === 'reported', 422, 'Only a reported problem can be turned down.');
            $record->update(['status' => 'rejected', 'rejection_reason' => $validated['rejection_reason']]);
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
            url: $reporter->role?->slug === User::ROLE_EMPLOYEE ? route('employee.dashboard') : route('operations.notifications'),
            details: ['maintenance_record_id' => $record->id],
        ));

        return to_route('operations.maintenance')->with('status', 'Report turned down. The person who reported it has been told.');
    }
}
