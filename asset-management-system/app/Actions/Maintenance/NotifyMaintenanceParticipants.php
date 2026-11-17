<?php

namespace App\Actions\Maintenance;

use App\Models\MaintenanceRecord;
use App\Models\User;
use App\Notifications\AssetOperationNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Tells everyone involved in a repair what changed: the person who asked for
 * it, the assigned technician (or every IT technician while it is unassigned
 * and the asset is IT equipment), admins and managers.
 *
 * People who cannot open the Maintenance page (for example the Asset
 * Controller) get a link to the asset's history instead, so the link works.
 */
class NotifyMaintenanceParticipants
{
    /**
     * Roles that can open the Maintenance page.
     *
     * @var list<string>
     */
    private const MAINTENANCE_PAGE_ROLES = [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_IT_TECHNICIAN];

    public function handle(MaintenanceRecord $record, string $title, string $message, ?User $except = null): void
    {
        $record->loadMissing(['asset.category', 'createdBy.role', 'assignedTo.role']);

        $roleUsers = User::query()->with('role')
            ->where('is_active', true)
            ->whereHas('role', fn ($query) => $query->whereIn('slug', [User::ROLE_ADMIN, User::ROLE_MANAGER]))
            ->get();
        $technicians = $record->assigned_to_user_id === null && $record->asset?->isItAsset()
            ? User::query()->with('role')->where('is_active', true)
                ->whereHas('role', fn ($query) => $query->where('slug', User::ROLE_IT_TECHNICIAN))->get()
            : collect();

        /** @var Collection<int, User> $recipients */
        $recipients = collect([$record->createdBy, $record->assignedTo])
            ->filter()
            ->merge($roleUsers)
            ->merge($technicians)
            ->unique('id')
            ->reject(fn (User $user) => $except && $user->is($except))
            ->values();

        [$canOpenMaintenance, $others] = $recipients->partition(
            fn (User $user) => in_array($user->role?->slug, self::MAINTENANCE_PAGE_ROLES, true),
        );
        $details = ['maintenance_record_id' => $record->id, 'asset_id' => $record->asset_id];

        Notification::send($canOpenMaintenance, new AssetOperationNotification(
            kind: 'maintenance_update',
            title: $title,
            message: $message,
            url: route('operations.maintenance'),
            details: $details,
        ));
        Notification::send($others, new AssetOperationNotification(
            kind: 'maintenance_update',
            title: $title,
            message: $message,
            url: route('operations.history', ['asset_id' => $record->asset_id]),
            details: $details,
        ));
    }
}
