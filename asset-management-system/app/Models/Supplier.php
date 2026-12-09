<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'normalized_name', 'description', 'is_active'])]
class Supplier extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function purchaseMasters(): HasMany
    {
        return $this->hasMany(PurchaseMaster::class);
    }

    public static function normalize(string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));
    }

    public static function resolveOrCreate(string $name): self
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        $normalizedName = self::normalize($name);

        return self::query()->firstOrCreate(
            ['normalized_name' => $normalizedName],
            ['name' => $name, 'is_active' => true],
        );
    }
}
