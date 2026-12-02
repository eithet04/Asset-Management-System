<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

#[Fillable(['asset_id', 'user_id', 'performed_by_user_id', 'reference_type', 'reference_id', 'previous_status', 'new_status', 'previous_condition', 'new_condition', 'action_type', 'description', 'details', 'occurred_at'])]
class AssetActivity extends Model
{
    // This ledger records business transactions and asset state transitions, not CRUD audit metadata.
    public const REFERENCE_MODELS = [
        'asset_assignments' => AssetAssignment::class,
        'asset_returns' => AssetReturn::class,
        'asset_disposals' => AssetDisposal::class,
        'maintenance_records' => MaintenanceRecord::class,
        'asset_requests' => AssetRequest::class,
        'asset_warranties' => AssetWarranty::class,
        'warranty_claims' => WarrantyClaim::class,
        'assets' => Asset::class,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $activity): void {
            if ($activity->action_type === 'registered') {
                throw ValidationException::withMessages([
                    'action_type' => 'Registration comes from asset creation details and the audit log, not asset activities.',
                ]);
            }
            $details = $activity->details ?? [];
            $asset = $activity->asset;
            $attributes = $activity->getAttributes();
            $activity->performed_by_user_id ??= $activity->user_id;
            $activity->user_id = $activity->performed_by_user_id;
            foreach ([
                'new_status' => $details['new_status'] ?? $details['status'] ?? $asset?->status,
                'new_condition' => $details['new_condition'] ?? $details['condition'] ?? $asset?->condition,
            ] as $field => $value) {
                if (! array_key_exists($field, $attributes)) {
                    $activity->{$field} = $value;
                }
            }
            if (! array_key_exists('previous_status', $attributes)) {
                $activity->previous_status = $details['previous_status'] ?? $activity->new_status;
            }
            if (! array_key_exists('previous_condition', $attributes)) {
                $activity->previous_condition = $details['previous_condition'] ?? $activity->new_condition;
            }
            if (! $activity->reference_type) {
                $references = match ($activity->action_type) {
                    'assigned', 'transferred' => ['asset_assignments', $details['assignment_id'] ?? null],
                    'assignment_reversed', 'transfer_reversed' => ['asset_assignments', $details['assignment_id'] ?? null],
                    'returned' => ['asset_returns', $details['return_id'] ?? null],
                    'return_reversed' => ['asset_returns', $details['return_id'] ?? null],
                    'disposed', 'disposal_requested' => ['asset_disposals', $details['disposal_id'] ?? null],
                    'disposal_reversed' => ['asset_disposals', $details['disposal_id'] ?? null],
                    default => null,
                };
                if (! $references) {
                    foreach (['maintenance_record_id' => 'maintenance_records', 'request_id' => 'asset_requests', 'warranty_id' => 'asset_warranties', 'claim_id' => 'warranty_claims'] as $key => $type) {
                        if (isset($details[$key])) {
                            $references = [$type, $details[$key]];
                            break;
                        }
                    }
                }
                [$activity->reference_type, $activity->reference_id] = $references ?? ['assets', $activity->asset_id];
            }
        });
    }

    public function referenceRecord(): ?Model
    {
        $class = self::REFERENCE_MODELS[$this->reference_type] ?? null;

        return $class && $this->reference_id ? $class::query()->find($this->reference_id) : null;
    }

    public function referenceLabel(): string
    {
        $label = match ($this->reference_type) {
            'asset_assignments' => $this->action_type === 'transferred' ? 'Transfer assignment' : 'Assignment',
            'asset_returns' => 'Return', 'asset_disposals' => 'Disposal',
            'maintenance_records' => 'Maintenance', 'asset_requests' => 'Asset request',
            'asset_warranties' => 'Warranty', 'warranty_claims' => 'Warranty claim', 'assets' => 'Asset',
            default => 'Historical transaction',
        };

        return $this->reference_id ? $label.' #'.$this->reference_id : $label;
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by_user_id');
    }

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'reference_id' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by_user_id');
    }
}
