<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An employee's request to return an asset, waiting for the Asset Controller.
 */
#[Fillable([
    'asset_assignment_id',
    'asset_id',
    'employee_id',
    'requested_by_user_id',
    'reason_type',
    'reason',
    'photo_path',
    'status',
    'asset_return_id',
    'handled_by_user_id',
    'handled_at',
])]
class AssetReturnRequest extends Model
{
    /**
     * Why the employee is returning the asset. "damaged" and "not_working"
     * tell the Asset Controller to inspect it or send it to IT.
     *
     * @var array<string, string>
     */
    public const REASON_TYPES = [
        'no_longer_needed' => 'No longer needed',
        'damaged' => 'Damaged or broken',
        'not_working' => 'Not working properly',
        'other' => 'Other',
    ];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function assetAssignment(): BelongsTo
    {
        return $this->belongsTo(AssetAssignment::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_user_id');
    }

    public function reasonLabel(): string
    {
        return self::REASON_TYPES[$this->reason_type] ?? ucfirst(str_replace('_', ' ', $this->reason_type));
    }

    /**
     * True when the employee says the asset is broken or faulty.
     */
    public function reportsAProblem(): bool
    {
        return in_array($this->reason_type, ['damaged', 'not_working'], true);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }
}
