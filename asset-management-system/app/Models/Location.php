<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['department_id', 'parent_id', 'code', 'name', 'location_type', 'description', 'is_active'])]
class Location extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function assetAssignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function storedConsumables(): HasMany
    {
        return $this->hasMany(ConsumableItem::class, 'storage_location_id');
    }

    public function transfersFrom(): HasMany
    {
        return $this->hasMany(AssetAssignment::class, 'location_id')->whereHas('nextAssignments', fn ($query) => $query->where('source_action', 'TRANSFER'));
    }

    public function transfersTo(): HasMany
    {
        return $this->hasMany(AssetAssignment::class, 'location_id')->where('source_action', 'TRANSFER');
    }
}
