<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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
    'rejection_reason',
    'reported_at',
    'sent_to_it_at',
    'sent_by_user_id',
    'completed_at',
    'cost',
    'attachment_path',
])]
class MaintenanceRecord extends Model
{
    use SoftDeletes;

    /**
     * The steps of a repair (Phase 10):
     * reported    someone reported a problem; waiting for Admin / Asset Controller
     * requested   sent to IT; waiting for a technician (the asset shows Damaged)
     * in_progress a technician is working on it (the asset shows Damaged)
     * completed   IT sent it back; see outcome
     * rejected    Admin / Asset Controller turned the report down
     *
     * @var array<string, string>
     */
    public const STATUSES = [
        'reported' => 'Reported',
        'requested' => 'Sent to IT',
        'in_progress' => 'In repair',
        'completed' => 'Back from IT',
        'rejected' => 'Rejected',
    ];

    /** Statuses in which the asset is with IT. */
    public const AT_IT = ['requested', 'in_progress'];

    /** Statuses in which a new report for the same asset would be a duplicate. */
    public const OPEN = ['reported', 'requested', 'in_progress'];

    /**
     * How a completed repair ended, and what it does to the asset.
     *
     * @var array<string, string>
     */
    public const OUTCOMES = [
        'repaired' => 'Repaired: asset can be used again',
        'not_repairable' => 'Cannot be repaired: asset stays Damaged',
    ];

    public function outcomeLabel(): ?string
    {
        return match ($this->outcome) {
            'repaired' => 'Repaired',
            'not_repairable' => 'Cannot be repaired',
            default => null,
        };
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'sent_to_it_at' => 'datetime',
            'completed_at' => 'datetime',
            'cost' => 'decimal:2',
        ];
    }

    public function scopeAtIt(Builder $query): Builder
    {
        return $query->whereIn('status', self::AT_IT);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN);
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

    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by_user_id');
    }
}
