<?php

namespace App\Actions\Maintenance;

use App\Models\Asset;
use App\Models\AssetActivity;
use App\Models\AssetStatusHistory;
use App\Models\MaintenanceRecord;
use App\Models\User;
use App\Notifications\AssetOperationNotification;
use Illuminate\Support\Facades\Storage;

/**
 * Sends an asset to IT for repair (Phase 10).
 *
 * Either opens a new repair request, or forwards a problem someone reported
 * ($report). The asset shows Damaged while IT has it. IT technicians, admins
 * and managers are told; the person who reported the problem is told it went to IT.
 * Call it inside a transaction with the asset locked.
 */
class OpenMaintenanceRequest
{
    public function __construct(private NotifyMaintenanceParticipants $notifyMaintenanceParticipants) {}

    /**
     * @param  string|null  $photoToCopy  A photo on the local disk to copy onto the request (for example the employee's return photo).
     */
    public function handle(
        Asset $asset,
        User $sentBy,
        string $description,
        ?string $photoToCopy = null,
        ?int $technicianId = null,
        ?MaintenanceRecord $report = null,
    ): MaintenanceRecord {
        $attachmentPath = null;
        if ($photoToCopy && Storage::disk('local')->exists($photoToCopy)) {
            $attachmentPath = 'maintenance-photos/'.uniqid('', true).'-'.basename($photoToCopy);
            Storage::disk('local')->copy($photoToCopy, $attachmentPath);
        }

        $fields = [
            'status' => 'requested',
            'sent_to_it_at' => now(),
            'sent_by_user_id' => $sentBy->id,
            'assigned_to_user_id' => $technicianId,
        ];
        if ($report) {
            $report->update($fields + ($report->description ? [] : ['description' => $description]));
            $record = $report;
        } else {
            $record = MaintenanceRecord::query()->create($fields + [
                'asset_id' => $asset->id,
                'description' => $description,
                'created_by_user_id' => $sentBy->id,
                'reported_at' => now(),
                'attachment_path' => $attachmentPath,
            ]);
        }

        if ($asset->status !== 'damaged') {
            $oldStatus = $asset->status;
            $asset->update(['status' => 'damaged', 'updated_by' => $sentBy->id]);
            AssetStatusHistory::query()->create([
                'asset_id' => $asset->id,
                'changed_by_user_id' => $sentBy->id,
                'old_status' => $oldStatus,
                'new_status' => 'damaged',
                'old_condition' => $asset->condition,
                'new_condition' => $asset->condition,
                'changed_at' => now(),
                'remarks' => "Sent to IT for repair (maintenance #{$record->id}).",
            ]);
        }

        AssetActivity::query()->create([
            'asset_id' => $asset->id,
            'user_id' => $sentBy->id,
            'action_type' => 'maintenance_requested',
            'description' => "Sent {$asset->asset_code} to IT for repair: {$record->description}",
            'details' => ['maintenance_record_id' => $record->id],
            'occurred_at' => now(),
        ]);

        $this->notifyMaintenanceParticipants->handle(
            $record,
            'Repair needed',
            "{$sentBy->name} sent {$asset->asset_code} · {$asset->name} to IT: {$record->description}",
            except: $sentBy,
            skipReporter: true,
        );
        $reporter = $record->createdBy;
        if ($reporter && $reporter->isNot($sentBy)) {
            $reporter->notify(new AssetOperationNotification(
                kind: 'maintenance_update',
                title: 'Sent to IT',
                message: "Your report about {$asset->asset_code} · {$asset->name} was sent to IT for repair.",
                url: $reporter->role?->slug === User::ROLE_EMPLOYEE ? route('employee.dashboard') : route('operations.history', ['asset_id' => $asset->id]),
                details: ['maintenance_record_id' => $record->id, 'asset_id' => $asset->id],
            ));
        }

        return $record;
    }
}
