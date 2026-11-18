<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'category_id',
    'location_id',
    'purchase_record_id',
    'current_employee_id',
    'created_by',
    'updated_by',
    'asset_code',
    'name',
    'brand',
    'model',
    'serial_number',
    'purchase_date',
    'purchase_cost',
    'warranty_expiry_date',
    'condition',
    'status',
    'description',
])]
class Asset extends Model
{
    public const IT_CATEGORY_CODES = [
        'LAPTOP',
        'DESKTOP',
        'PRINTER',
        'MOBILE',
        'MOBILE-PHONE',
        'TABLET',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'purchase_cost' => 'decimal:2',
            'warranty_expiry_date' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeForDepartment(Builder $query, int $departmentId): Builder
    {
        $latestAssignmentId = AssetAssignment::query()
            ->select('asset_assignments.id')
            ->whereColumn('asset_assignments.asset_id', 'assets.id')
            ->orderByDesc('asset_assignments.assigned_at')
            ->orderByDesc('asset_assignments.id')
            ->limit(1);

        return $query->where(function (Builder $scope) use ($departmentId, $latestAssignmentId): void {
            $scope->where(function (Builder $assigned) use ($departmentId): void {
                $assigned->whereNotNull('assets.current_employee_id')
                    ->whereHas('currentEmployee', fn (Builder $employee) => $employee->where('department_id', $departmentId));
            })->orWhere(function (Builder $unassigned) use ($departmentId, $latestAssignmentId): void {
                $unassigned->whereNull('assets.current_employee_id')
                    ->whereHas('assignments', fn (Builder $assignment) => $assignment
                        ->where('department_id', $departmentId)
                        ->whereIn('asset_assignments.id', $latestAssignmentId));
            });
        });
    }

    public function scopeItAssets(Builder $query): Builder
    {
        return $query->whereHas('category', fn (Builder $category) => $category
            ->whereIn('code', self::IT_CATEGORY_CODES));
    }

    public function isItAsset(): bool
    {
        return in_array($this->category?->code, self::IT_CATEGORY_CODES, true);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function currentEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'current_employee_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }

    public function currentAssignment(): HasOne
    {
        return $this->hasOne(AssetAssignment::class)->latestOfMany();
    }

    public function returns(): HasMany
    {
        return $this->hasMany(AssetReturn::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(AssetTransfer::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(AssetStatusHistory::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(AssetActivity::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(AssetRequest::class, 'fulfilled_asset_id');
    }

    public function purchaseRecords(): HasMany
    {
        return $this->hasMany(AssetPurchaseRecord::class);
    }

    /** The purchase this asset was registered from (Phase 10), if any. */
    public function purchaseRecord(): BelongsTo
    {
        return $this->belongsTo(AssetPurchaseRecord::class, 'purchase_record_id');
    }

    public function warranties(): HasMany
    {
        return $this->hasMany(AssetWarranty::class);
    }

    public function verificationItems(): HasMany
    {
        return $this->hasMany(AssetVerificationItem::class);
    }

    public function disposals(): HasMany
    {
        return $this->hasMany(AssetDisposal::class);
    }

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class);
    }
}
