<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'asset_id',
    'assigned_to_user_id',
    'created_by_user_id',
    'description',
    'status',
    'outcome',
    'reported_at',
    'completed_at',
    'cost',
    'attachment_path',
])]
class MaintenanceRecord extends Model
{
    use SoftDeletes;

    /**
     * How a completed repair ended, and what it does to the asset.
     *
     * @var array<string, string>
     */
    public const OUTCOMES = [
        'repaired' => 'Repaired: asset can be used again',
        'not_repairable' => 'Cannot be repaired: asset becomes Damaged',
    ];

    public function outcomeLabel(): ?string
    {
        return match ($this->outcome) {
            'repaired' => 'Repaired',
            'not_repairable' => 'Cannot be repaired',
            default => null,
        };
    }

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'completed_at' => 'datetime',
            'cost' => 'decimal:2',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
