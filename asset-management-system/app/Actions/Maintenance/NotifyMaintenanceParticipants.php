<?php

namespace App\Actions\Maintenance;

use App\Models\MaintenanceRecord;
use App\Models\User;
use App\Notifications\AssetOperationNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Tells everyone involved in a repair what changed: the person who asked for
 * it, the assigned technician, Admins and Asset Controllers.
 *
 * Requesters get a link to their own maintenance request list.
 */
class NotifyMaintenanceParticipants
{
    /**
     * Roles that can open the Maintenance page.
     *
     * @var list<string>
     */
    private const MAINTENANCE_PAGE_ROLES = [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER, User::ROLE_IT_TECHNICIAN];

    /**
     * @param  bool  $skipReporter  the caller tells the reporter separately
     */
    public function handle(MaintenanceRecord $record, string $title, string $message, ?User $except = null, bool $skipReporter = false): void
    {
        $record->loadMissing(['asset.category', 'createdBy.role', 'assignedTo.role']);

        $roles = [User::ROLE_ADMIN, User::ROLE_ASSET_CONTROLLER];
        $roleUsers = User::query()->with('role')
            ->where('is_active', true)
            ->whereHas('role', fn ($query) => $query->whereIn('slug', $roles))
            ->get();
        /** @var Collection<int, User> $recipients */
        $recipients = collect([$skipReporter ? null : $record->createdBy, $record->assignedTo])
            ->filter()
            ->merge($roleUsers)
            ->unique('id')
            ->reject(fn (User $user) => $except && $user->is($except))
            ->values();

        [$canOpenMaintenance, $others] = $recipients->partition(
            fn (User $user) => in_array($user->role?->slug, self::MAINTENANCE_PAGE_ROLES, true),
        );
        [$employees, $others] = $others->partition(fn (User $user) => $user->role?->slug === User::ROLE_EMPLOYEE);
        $details = [
            'maintenance_record_id' => $record->id,
            'request_id' => $record->id,
            'asset_id' => $record->asset_id,
            'assigned_it_staff_id' => $record->assigned_to_user_id,
        ];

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
            url: route('operations.my-maintenance'),
            details: $details,
        ));
        Notification::send($employees, new AssetOperationNotification(
            kind: 'maintenance_update',
            title: $title,
            message: $message,
            url: route('operations.my-maintenance'),
            details: $details,
        ));
    }
}
