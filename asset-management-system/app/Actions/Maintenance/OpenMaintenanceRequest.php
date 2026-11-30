<?php

namespace App\Actions\Maintenance;

use App\Models\Asset;
use App\Models\AssetActivity;
use App\Models\AssetStatusHistory;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceHistory;
use App\Models\User;
use App\Notifications\AssetOperationNotification;
use Illuminate\Support\Facades\Storage;

/**
 * Sends an asset to IT for repair (Phase 10).
 *
 * Either opens a new repair request, or forwards a problem someone reported
 * ($report). The asset has condition Under maintenance while IT has it. IT technicians, admins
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
        ?User $requester = null,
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
        $previousRequestStatus = $report?->status;
        if ($report) {
            $report->update($fields + ($report->description ? [] : ['description' => $description]));
            $record = $report;
        } else {
            $record = MaintenanceRecord::query()->create($fields + [
                'asset_id' => $asset->id,
                'description' => $description,
                'created_by_user_id' => $requester?->id ?? $sentBy->id,
                'reported_at' => now(),
                'attachment_path' => $attachmentPath,
            ]);
        }

        MaintenanceHistory::query()->create([
            'maintenance_record_id' => $record->id,
            'asset_id' => $asset->id,
            'action' => 'asset_sent_to_it',
            'previous_status' => $previousRequestStatus,
            'new_status' => 'requested',
            'performed_by_user_id' => $sentBy->id,
            'occurred_at' => now(),
            'remarks' => $description,
        ]);
        if ($record->assigned_to_user_id !== null) {
            $record->loadMissing('assignedTo');
            MaintenanceHistory::query()->create([
                'maintenance_record_id' => $record->id,
                'asset_id' => $asset->id,
                'action' => 'technician_assigned',
                'previous_status' => 'approved',
                'new_status' => 'requested',
                'performed_by_user_id' => $sentBy->id,
                'occurred_at' => now(),
                'remarks' => 'Assigned to '.($record->assignedTo?->name ?? 'IT staff').'.',
            ]);
        }

        $previousAssetStatus = $asset->status;
        $previousCondition = $asset->condition;
        $asset->update(['condition' => 'under_maintenance', 'updated_by' => $sentBy->id]);
        if ($previousCondition !== $asset->condition) {
            AssetStatusHistory::query()->create([
                'asset_id' => $asset->id, 'changed_by_user_id' => $sentBy->id,
                'old_status' => $previousAssetStatus, 'new_status' => $asset->status,
                'old_condition' => $previousCondition, 'new_condition' => $asset->condition,
                'changed_at' => now(), 'remarks' => "Sent to IT for repair (maintenance #{$record->id}).",
            ]);
        }

        AssetActivity::query()->create([
            'asset_id' => $asset->id,
            'user_id' => $sentBy->id,
            'action_type' => 'maintenance_requested',
            'description' => "Sent {$asset->asset_code} to IT for repair: {$record->description}",
            'previous_status' => $previousAssetStatus, 'new_status' => $asset->status,
            'previous_condition' => $previousCondition, 'new_condition' => $asset->condition,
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
        $record->loadMissing('assignedTo');
        $reporter = $record->createdBy;
        if ($reporter && $reporter->isNot($sentBy)) {
            $reporter->notify(new AssetOperationNotification(
                kind: 'maintenance_update',
                title: 'Asset sent for maintenance',
                message: "Your maintenance request #{$record->id} for {$asset->name} ({$asset->asset_code}) was reviewed and sent to IT. Assigned technician: ".($record->assignedTo?->name ?? 'IT Staff').'. Date sent: '.now()->format('M j, Y H:i').'.',
                url: route('operations.my-maintenance'),
                details: [
                    'maintenance_record_id' => $record->id,
                    'request_id' => $record->id,
                    'asset_id' => $asset->id,
                    'asset_code' => $asset->asset_code,
                    'assigned_it_staff_id' => $record->assigned_to_user_id,
                    'sent_to_it_at' => $record->sent_to_it_at?->toIso8601String(),
                ],
            ));
        }

        return $record;
    }
}
