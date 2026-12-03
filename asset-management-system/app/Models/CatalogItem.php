<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['category_id', 'brand_id', 'name', 'model', 'identity_hash'])]
class CatalogItem extends Model
{
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public static function resolve(int $categoryId, string $name, ?int $brandId, ?string $model): self
    {
        $name = trim($name);
        $model = filled($model) ? trim($model) : null;
        $hash = hash('sha256', json_encode([$categoryId, mb_strtolower($name), (int) $brandId, mb_strtolower($model ?? '')]));

        return self::query()->firstOrCreate(['identity_hash' => $hash], [
            'category_id' => $categoryId, 'brand_id' => $brandId,
            'name' => $name, 'model' => $model,
        ]);
    }
}
