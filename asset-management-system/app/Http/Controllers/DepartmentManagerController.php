<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentManagerController extends Controller
{
    public function dashboard(Request $request): View
    {
        $manager = $request->user();
        abort_unless($manager->role?->slug === User::ROLE_DEPARTMENT_MANAGER, 403);
        $departmentId = (int) $manager->employee?->department_id;
        if ($departmentId < 1) {
            return view('department-manager.unassigned');
        }

        $department = Department::query()->findOrFail($departmentId);
        $assets = Asset::query()
            ->forDepartment($departmentId)
            ->with(['category', 'currentEmployee', 'location'])
            ->orderBy('asset_code')
            ->get();
        $requestQuery = AssetRequest::query()
            ->whereHas('requester.employee', fn (Builder $query) => $query->where('department_id', $departmentId));
        $recentRequests = (clone $requestQuery)
            ->with(['requester.employee.department', 'category', 'reviewedBy', 'fulfilledAsset'])
            ->latest()
            ->limit(5)
            ->get();

        return view('department-manager.dashboard', [
            'department' => $department,
            'assets' => $assets,
            'pendingRequestCount' => (clone $requestQuery)->where('status', 'pending')->count(),
            'recentRequests' => $recentRequests,
            'unreadNotificationCount' => $manager->unreadNotifications()->count(),
            'profileEmployee' => $manager->employee()->with('department')->first(),
        ]);
    }
}
