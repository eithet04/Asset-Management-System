<?php

namespace App\Actions\Maintenance;

use App\Models\Asset;
use App\Models\AssetActivity;
use App\Models\MaintenanceRecord;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Opens a repair request for an asset and tells IT about it.
 *
 * Used when the Asset Controller sends an asset for repair from the return
 * form or the Status page. It does not change the asset's status: the caller
 * does that and writes the status history itself.
 */
class OpenMaintenanceRequest
{
    public function __construct(private NotifyMaintenanceParticipants $notifyMaintenanceParticipants) {}

    /**
     * @param  string|null  $photoToCopy  A photo on the local disk to copy onto the request (for example the employee's return photo).
     */
    public function handle(Asset $asset, User $requestedBy, string $description, ?string $photoToCopy = null): MaintenanceRecord
    {
        $attachmentPath = null;
        if ($photoToCopy && Storage::disk('local')->exists($photoToCopy)) {
            $attachmentPath = 'maintenance-photos/'.basename($photoToCopy);
            Storage::disk('local')->copy($photoToCopy, $attachmentPath);
        }

        $record = MaintenanceRecord::query()->create([
            'asset_id' => $asset->id,
            'description' => $description,
            'created_by_user_id' => $requestedBy->id,
            'status' => 'requested',
            'reported_at' => now(),
            'attachment_path' => $attachmentPath,
        ]);

        AssetActivity::query()->create([
            'asset_id' => $asset->id,
            'user_id' => $requestedBy->id,
            'action_type' => 'maintenance_requested',
            'description' => "Sent {$asset->asset_code} for repair: {$description}",
            'details' => ['maintenance_record_id' => $record->id],
            'occurred_at' => now(),
        ]);

        $this->notifyMaintenanceParticipants->handle(
            $record,
            'Repair needed',
            "{$requestedBy->name} sent {$asset->asset_code} · {$asset->name} for repair: {$description}",
            except: $requestedBy,
        );

        return $record;
    }
}
