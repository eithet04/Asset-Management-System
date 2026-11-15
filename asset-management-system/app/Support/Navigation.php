<?php

namespace App\Support;

use App\Models\AssetRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The sidebar menu for each role, in one place.
 *
 * Every page renders the same menu for a role; only the highlighted item changes.
 * An item is highlighted when the current route matches its route (or one of its
 * extra `active` route names). Links to a section of a page (`fragment`) are never
 * highlighted by the server, so only one item is ever active.
 */
final class Navigation
{
    /**
     * @return list<array{label: string, items: list<array{label: string, icon: string, url: string, active: bool, badge: int|null}>}>
     */
    public static function for(User $user): array
    {
        $groups = self::groupsFor($user->role?->slug);
        $badges = self::badgeCounts($user, $groups);

        return array_map(fn (array $group): array => [
            'label' => $group['label'],
            'items' => array_map(fn (array $item): array => [
                'label' => $item['label'],
                'icon' => $item['icon'],
                'url' => route($item['route'], $item['params'] ?? []).(isset($item['fragment']) ? '#'.$item['fragment'] : ''),
                'active' => ! isset($item['fragment']) && request()->routeIs($item['route'], ...($item['active'] ?? [])),
                'badge' => isset($item['badge']) ? ($badges[$item['badge']] ?: null) : null,
            ], $group['items']),
        ], $groups);
    }

    /**
     * The raw menu definition per role.
     *
     * @return list<array{label: string, items: list<array{label: string, icon: string, route: string, params?: array<string, mixed>, fragment?: string, active?: list<string>, badge?: string}>}>
     */
    public static function groupsFor(?string $role): array
    {
        return match ($role) {
            User::ROLE_ADMIN => [
                ['label' => 'Workspace', 'items' => [
                    ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'admin.dashboard'],
                    ['label' => 'Asset register', 'icon' => 'assets', 'route' => 'admin.dashboard', 'fragment' => 'assets'],
                    ['label' => 'Notifications', 'icon' => 'notifications', 'route' => 'operations.notifications', 'badge' => 'notifications'],
                ]],
                ['label' => 'Asset operations', 'items' => [
                    ['label' => 'Assignments', 'icon' => 'assignments', 'route' => 'operations.assignments'],
                    ['label' => 'Returns', 'icon' => 'returns', 'route' => 'operations.returns'],
                    ['label' => 'Transfers', 'icon' => 'transfers', 'route' => 'operations.transfers'],
                    ['label' => 'Status & condition', 'icon' => 'status', 'route' => 'operations.status'],
                    ['label' => 'Request approvals', 'icon' => 'requests', 'route' => 'operations.requests'],
                    ['label' => 'Maintenance', 'icon' => 'maintenance', 'route' => 'operations.maintenance'],
                    ['label' => 'Purchases', 'icon' => 'purchases', 'route' => 'operations.purchases'],
                    ['label' => 'Warranties', 'icon' => 'warranties', 'route' => 'operations.warranties'],
                    ['label' => 'Verification', 'icon' => 'verification', 'route' => 'operations.verification'],
                    ['label' => 'Disposals', 'icon' => 'disposals', 'route' => 'operations.disposals'],
                    ['label' => 'Employee assets', 'icon' => 'people', 'route' => 'operations.people'],
                ]],
                ['label' => 'Insights', 'items' => [
                    ['label' => 'Reports', 'icon' => 'reports', 'route' => 'operations.reports'],
                    ['label' => 'Asset history', 'icon' => 'history', 'route' => 'operations.history'],
                ]],
                ['label' => 'Manage', 'items' => [
                    ['label' => 'Categories', 'icon' => 'categories', 'route' => 'admin.categories'],
                    ['label' => 'Locations', 'icon' => 'locations', 'route' => 'admin.locations'],
                    ['label' => 'Branches', 'icon' => 'branches', 'route' => 'admin.branches'],
                    ['label' => 'Departments', 'icon' => 'departments', 'route' => 'admin.departments'],
                    ['label' => 'User roles', 'icon' => 'users', 'route' => 'admin.users'],
                    ['label' => 'Maintenance', 'icon' => 'maintenance', 'route' => 'admin.maintenance'],
                    ['label' => 'Settings', 'icon' => 'settings', 'route' => 'admin.settings'],
                ]],
            ],
            User::ROLE_MANAGER => [
                ['label' => 'Workspace', 'items' => [
                    ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'manager.dashboard'],
                    ['label' => 'Notifications', 'icon' => 'notifications', 'route' => 'operations.notifications', 'badge' => 'notifications'],
                ]],
                ['label' => 'Asset operations', 'items' => [
                    ['label' => 'Assignments', 'icon' => 'assignments', 'route' => 'operations.assignments'],
                    ['label' => 'Returns', 'icon' => 'returns', 'route' => 'operations.returns'],
                    ['label' => 'Transfers', 'icon' => 'transfers', 'route' => 'operations.transfers'],
                    ['label' => 'Status & condition', 'icon' => 'status', 'route' => 'operations.status'],
                    ['label' => 'Request approvals', 'icon' => 'requests', 'route' => 'operations.requests'],
                    ['label' => 'Maintenance', 'icon' => 'maintenance', 'route' => 'operations.maintenance'],
                    ['label' => 'Purchases', 'icon' => 'purchases', 'route' => 'operations.purchases'],
                    ['label' => 'Warranties', 'icon' => 'warranties', 'route' => 'operations.warranties'],
                    ['label' => 'Verification', 'icon' => 'verification', 'route' => 'operations.verification'],
                    ['label' => 'Disposals', 'icon' => 'disposals', 'route' => 'operations.disposals'],
                    ['label' => 'Employee assets', 'icon' => 'people', 'route' => 'operations.people'],
                ]],
                ['label' => 'Insights', 'items' => [
                    ['label' => 'Reports', 'icon' => 'reports', 'route' => 'operations.reports'],
                    ['label' => 'Asset history', 'icon' => 'history', 'route' => 'operations.history'],
                ]],
            ],
            User::ROLE_ASSET_CONTROLLER => [
                ['label' => 'Workspace', 'items' => [
                    ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'asset-controller.dashboard'],
                    ['label' => 'Notifications', 'icon' => 'notifications', 'route' => 'operations.notifications', 'badge' => 'notifications'],
                ]],
                ['label' => 'Assets', 'items' => [
                    ['label' => 'Asset register', 'icon' => 'assets', 'route' => 'operations.assets'],
                    ['label' => 'Register an asset', 'icon' => 'plus', 'route' => 'operations.assets', 'fragment' => 'register-asset'],
                    ['label' => 'Categories', 'icon' => 'categories', 'route' => 'operations.categories'],
                ]],
                ['label' => 'Daily operations', 'items' => [
                    ['label' => 'Assignments', 'icon' => 'assignments', 'route' => 'operations.assignments'],
                    ['label' => 'Returns', 'icon' => 'returns', 'route' => 'operations.returns'],
                    ['label' => 'Transfers', 'icon' => 'transfers', 'route' => 'operations.transfers'],
                    ['label' => 'Status & condition', 'icon' => 'status', 'route' => 'operations.status'],
                ]],
                ['label' => 'Insights', 'items' => [
                    ['label' => 'Reports', 'icon' => 'reports', 'route' => 'operations.reports'],
                    ['label' => 'Asset history', 'icon' => 'history', 'route' => 'operations.history'],
                ]],
                ['label' => 'Account', 'items' => [
                    ['label' => 'My profile', 'icon' => 'profile', 'route' => 'asset-controller.dashboard', 'fragment' => 'my-profile'],
                ]],
            ],
            User::ROLE_DEPARTMENT_MANAGER => [
                ['label' => 'Workspace', 'items' => [
                    ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'department.dashboard'],
                    ['label' => 'Notifications', 'icon' => 'notifications', 'route' => 'operations.notifications', 'badge' => 'notifications'],
                ]],
                ['label' => 'My department', 'items' => [
                    ['label' => 'Department assets', 'icon' => 'assets', 'route' => 'operations.status'],
                    ['label' => 'Employee assets', 'icon' => 'people', 'route' => 'operations.people'],
                    ['label' => 'Asset requests', 'icon' => 'requests', 'route' => 'operations.requests', 'badge' => 'pendingDepartmentRequests'],
                    ['label' => 'Transfers', 'icon' => 'transfers', 'route' => 'operations.transfers'],
                    ['label' => 'Reports', 'icon' => 'reports', 'route' => 'operations.reports'],
                ]],
                ['label' => 'Account', 'items' => [
                    ['label' => 'My profile', 'icon' => 'profile', 'route' => 'department.dashboard', 'fragment' => 'profile'],
                ]],
            ],
            User::ROLE_EMPLOYEE => [
                ['label' => 'My workspace', 'items' => [
                    ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'employee.dashboard'],
                    ['label' => 'My assets', 'icon' => 'assets', 'route' => 'employee.dashboard', 'fragment' => 'my-assets'],
                    ['label' => 'Request an asset', 'icon' => 'plus', 'route' => 'employee.dashboard', 'fragment' => 'asset-request'],
                    ['label' => 'My requests', 'icon' => 'requests', 'route' => 'employee.requests'],
                    ['label' => 'Return an asset', 'icon' => 'returns', 'route' => 'employee.dashboard', 'fragment' => 'return-request'],
                    ['label' => 'Notifications', 'icon' => 'notifications', 'route' => 'employee.notifications', 'badge' => 'notifications'],
                ]],
                ['label' => 'Account', 'items' => [
                    ['label' => 'My profile', 'icon' => 'profile', 'route' => 'employee.dashboard', 'fragment' => 'my-profile'],
                ]],
            ],
            User::ROLE_IT_TECHNICIAN => [
                ['label' => 'Workspace', 'items' => [
                    ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'it.dashboard', 'active' => ['it.assets.show']],
                    ['label' => 'IT assets', 'icon' => 'assets', 'route' => 'it.dashboard', 'fragment' => 'asset-overview'],
                    ['label' => 'Inspection records', 'icon' => 'inspection', 'route' => 'it.dashboard', 'fragment' => 'inspection-records'],
                    ['label' => 'Notifications', 'icon' => 'notifications', 'route' => 'operations.notifications', 'badge' => 'notifications'],
                ]],
                ['label' => 'Technical work', 'items' => [
                    ['label' => 'Maintenance', 'icon' => 'maintenance', 'route' => 'operations.maintenance'],
                    ['label' => 'Asset history', 'icon' => 'history', 'route' => 'operations.history'],
                    ['label' => 'IT reports', 'icon' => 'reports', 'route' => 'it.reports'],
                ]],
                ['label' => 'Account', 'items' => [
                    ['label' => 'My profile', 'icon' => 'profile', 'route' => 'it.dashboard', 'fragment' => 'my-profile'],
                ]],
            ],
            User::ROLE_HR_ADMIN_STAFF => [
                ['label' => 'Workspace', 'items' => [
                    ['label' => 'Employee assets', 'icon' => 'people', 'route' => 'operations.people'],
                    ['label' => 'Notifications', 'icon' => 'notifications', 'route' => 'operations.notifications', 'badge' => 'notifications'],
                ]],
            ],
            User::ROLE_MANAGEMENT_VIEWER => [
                ['label' => 'Workspace', 'items' => [
                    ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'viewer.dashboard', 'active' => ['viewer.assets.show']],
                    ['label' => 'Asset overview', 'icon' => 'assets', 'route' => 'viewer.dashboard', 'fragment' => 'asset-overview'],
                    ['label' => 'Categories', 'icon' => 'categories', 'route' => 'viewer.dashboard', 'fragment' => 'asset-categories'],
                    ['label' => 'Departments', 'icon' => 'departments', 'route' => 'viewer.dashboard', 'fragment' => 'departments'],
                    ['label' => 'Locations', 'icon' => 'locations', 'route' => 'viewer.dashboard', 'fragment' => 'locations'],
                    ['label' => 'Reports', 'icon' => 'reports', 'route' => 'operations.reports'],
                    ['label' => 'Notifications', 'icon' => 'notifications', 'route' => 'operations.notifications', 'badge' => 'notifications'],
                ]],
                ['label' => 'Account', 'items' => [
                    ['label' => 'My profile', 'icon' => 'profile', 'route' => 'viewer.dashboard', 'fragment' => 'my-profile'],
                ]],
            ],
            User::ROLE_FINANCE_OFFICER => [
                ['label' => 'Workspace', 'items' => [
                    ['label' => 'Purchases', 'icon' => 'purchases', 'route' => 'operations.purchases'],
                    ['label' => 'Reports', 'icon' => 'reports', 'route' => 'operations.reports'],
                    ['label' => 'Notifications', 'icon' => 'notifications', 'route' => 'operations.notifications', 'badge' => 'notifications'],
                ]],
            ],
            default => [],
        };
    }

    /**
     * Count only the badges this menu actually shows.
     *
     * @param  list<array{label: string, items: list<array<string, mixed>>}>  $groups
     * @return array<string, int>
     */
    private static function badgeCounts(User $user, array $groups): array
    {
        $wanted = collect($groups)->pluck('items')->flatten(1)->pluck('badge')->filter()->unique();
        $counts = [];

        if ($wanted->contains('notifications')) {
            $counts['notifications'] = $user->unreadNotifications()->count();
        }

        if ($wanted->contains('pendingDepartmentRequests')) {
            $departmentId = (int) $user->employee?->department_id;
            $counts['pendingDepartmentRequests'] = $departmentId < 1 ? 0 : AssetRequest::query()
                ->where('status', 'pending')
                ->whereHas('requester.employee', fn (Builder $query) => $query->where('department_id', $departmentId))
                ->count();
        }

        return $counts;
    }
}
