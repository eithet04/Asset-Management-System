<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetActivity;
use App\Models\AssetDisposal;
use App\Models\AssetRequest;
use App\Models\AssetWarranty;
use App\Models\MaintenanceRecord;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Phase 4: the Manager's own overview page (it used to open Assignments).
 */
class ManagerDashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        // Department managers share this route group but have their own dashboard.
        if ($request->user()->role?->slug === User::ROLE_DEPARTMENT_MANAGER) {
            return redirect()->route('department.dashboard');
        }

        $statusCounts = Asset::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('manager.dashboard', [
            'statusCounts' => $statusCounts,
            'pendingRequestCount' => AssetRequest::query()->where('status', 'pending')->count(),
            'openMaintenanceCount' => MaintenanceRecord::query()->whereIn('status', ['requested', 'in_progress'])->count(),
            'pendingDisposalCount' => AssetDisposal::query()->where('status', 'pending')->count(),
            'expiringWarrantyCount' => AssetWarranty::query()->whereBetween('expires_at', [today(), today()->addDays(30)])->count(),
            'pendingRequests' => AssetRequest::query()->with(['requester', 'category', 'department'])
                ->where('status', 'pending')->latest()->limit(5)->get(),
            'recentActivities' => AssetActivity::query()->with(['asset', 'user'])
                ->where('action_type', 'not like', 'warranty%')
                ->latest('occurred_at')->limit(6)->get(),
        ]);
    }
}
