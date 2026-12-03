<?php

namespace App\Http\Controllers;

use App\Models\AssetPurchaseRecord;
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

        return view('finance.dashboard', [
            'currency' => CompanySetting::query()->value('currency') ?: 'USD',
            'monthPurchaseCount' => (clone $thisMonth)->distinct('purchase_master_id')->count('purchase_master_id'),
            'monthSpend' => (float) (clone $thisMonth)->sum(DB::raw('purchase_cost * quantity')),
            'yearSpend' => (float) $yearItems->sum(DB::raw('purchase_cost * quantity')),
            'recentPurchases' => AssetPurchaseRecord::query()->with(['purchaseMaster.recordedBy'])->withCount('registeredAssets')
                ->latest('id')->limit(8)->get(),
        ]);
    }
}
