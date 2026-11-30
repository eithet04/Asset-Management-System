<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description', 'is_active'])]
class Department extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    public function scopeWithAssignmentCount(Builder $query, string $alias = 'asset_assignments_count', bool $activeOnly = false): Builder
    {
        $assignments = AssetAssignment::query()->selectRaw('COUNT(*)')
            ->where(fn ($holders) => $holders
                ->whereHas('employee', fn ($employee) => $employee->whereColumn('employees.department_id', 'departments.id'))
                ->orWhereHas('location', fn ($location) => $location->whereColumn('locations.department_id', 'departments.id')));
        if ($activeOnly) {
            $assignments->whereNull('closed_at');
        }

        return $query->addSelect(['departments.*'])->selectSub($assignments, $alias);
    }
}
