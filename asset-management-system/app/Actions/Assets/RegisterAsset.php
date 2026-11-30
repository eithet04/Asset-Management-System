<?php

namespace App\Actions\Assets;

use App\Models\Asset;
use App\Models\AssetStatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterAsset
{
    public function __construct(private GenerateAssetCode $generateAssetCode) {}

    /**
     * @param array{
     *     asset_code?: string|null,
     *     name: string,
     *     category_id: int|string,
     *     location_id?: int|string|null,
     *     serial_number?: string|null,
     *     brand?: string|null,
     *     brand_id?: int|string|null,
     *     model?: string|null,
     *     purchase_date?: string|null,
     *     purchase_cost?: string|int|float|null,
     *     warranty_expiry_date?: string|null,
     *     condition: string,
     *     status: string
     * } $attributes
     */
    public function handle(array $attributes, int $userId): Asset
    {
        return DB::transaction(fn () => $this->register($attributes, $userId));
    }

    private function register(array $attributes, int $userId): Asset
    {
        if (blank($attributes['asset_code'] ?? null)) {
            $attributes['asset_code'] = $this->generateAssetCode->next();
        }

        if (($attributes['status'] ?? 'available') === 'assigned') {
            throw ValidationException::withMessages(['status' => 'Register the asset as Available, then create an employee or location assignment.']);
        }

        $asset = Asset::query()->create([
            ...$attributes,
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        AssetStatusHistory::query()->create([
            'asset_id' => $asset->id,
            'changed_by_user_id' => $userId,
            'new_status' => $asset->status,
            'new_condition' => $asset->condition,
            'changed_at' => now(),
            'remarks' => 'Initial asset registration.',
        ]);

        return $asset;
    }
}
