<?php

namespace App\Http\Controllers;

use App\Models\AssetPurchaseRecord;
use App\Models\AssetWarranty;
use App\Models\CompanySetting;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Phase 4: the Finance Officer's overview page (it used to land on Purchases).
 */
class FinanceDashboardController extends Controller
{
    public function __invoke(): View
    {
        $thisMonth = AssetPurchaseRecord::query()->whereHas('purchaseMaster', fn ($query) => $query->whereBetween('received_at', [today()->startOfMonth(), today()->endOfMonth()]));
        $yearItems = AssetPurchaseRecord::query()->whereHas('purchaseMaster', fn ($query) => $query->whereYear('received_at', today()->year));
        $expiringSoon = AssetWarranty::query()->whereBetween('expires_at', [today(), today()->addDays(30)]);

        return view('finance.dashboard', [
            'currency' => CompanySetting::query()->value('currency') ?: 'USD',
            'monthPurchaseCount' => (clone $thisMonth)->distinct('purchase_master_id')->count('purchase_master_id'),
            'monthSpend' => (float) (clone $thisMonth)->sum(DB::raw('purchase_cost * quantity')),
            'yearSpend' => (float) $yearItems->sum(DB::raw('purchase_cost * quantity')),
            'expiringWarrantyCount' => (clone $expiringSoon)->count(),
            'expiringWarranties' => (clone $expiringSoon)->with('asset')->orderBy('expires_at')->limit(8)->get(),
            'recentPurchases' => AssetPurchaseRecord::query()->with(['purchaseMaster.recordedBy'])->withCount('registeredAssets')
                ->latest('id')->limit(8)->get(),
        ]);
    }
}
