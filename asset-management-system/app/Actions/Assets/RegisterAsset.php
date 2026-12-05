<?php

namespace App\Actions\Assets;

use App\Models\Asset;
use App\Models\AssetStatusHistory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterAsset
{
    public function __construct(private GenerateAssetCode $generateAssetCode, private GenerateSerialNumber $generateSerialNumber) {}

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
     *     condition: string,
     *     status: string
     * } $attributes
     */
    public function handle(array $attributes, int $userId): Asset
    {
        try {
            return DB::transaction(fn () => $this->register($attributes, $userId));
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'serial_number' => 'An asset code or serial number was already used. Please submit again to generate fresh numbers, or enter a unique value.',
            ]);
        }
    }

    private function register(array $attributes, int $userId): Asset
    {
        if (blank($attributes['asset_code'] ?? null)) {
            $attributes['asset_code'] = $this->generateAssetCode->next();
        }

        if (blank($attributes['serial_number'] ?? null)) {
            $attributes['serial_number'] = $this->generateSerialNumber->next();
        } else {
            $attributes['serial_number'] = trim($attributes['serial_number']);
            if (Asset::query()->whereRaw('LOWER(serial_number) = ?', [mb_strtolower($attributes['serial_number'])])->exists()) {
                throw ValidationException::withMessages(['serial_number' => 'This serial number is already used by another asset.']);
            }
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
