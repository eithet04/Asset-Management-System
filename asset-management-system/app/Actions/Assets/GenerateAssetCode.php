<?php

namespace App\Actions\Assets;

use App\Models\Asset;

class GenerateAssetCode
{
    public const PREFIX = 'AST-';

    private const FIRST_NUMBER = 1001;

    /**
     * Get the next free asset code, e.g. "AST-1007", one above the highest existing "AST-" number.
     */
    public function next(): string
    {
        $highestNumber = Asset::query()
            ->where('asset_code', 'like', self::PREFIX.'%')
            ->pluck('asset_code')
            ->map(fn (string $code): ?int => preg_match('/^'.preg_quote(self::PREFIX, '/').'(\d+)$/', $code, $matches) ? (int) $matches[1] : null)
            ->filter()
            ->max();

        $number = max(self::FIRST_NUMBER, ($highestNumber ?? 0) + 1);

        while (Asset::query()->where('asset_code', $this->format($number))->exists()) {
            $number++;
        }

        return $this->format($number);
    }

    private function format(int $number): string
    {
        return self::PREFIX.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }
}
