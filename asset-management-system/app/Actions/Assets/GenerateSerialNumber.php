<?php

namespace App\Actions\Assets;

use App\Models\Asset;

class GenerateSerialNumber
{
    public const PREFIX = 'SN-';

    private const FIRST_NUMBER = 1;

    /**
     * Get the next free serial number, e.g. "SN-306", one above the highest existing "SN-" number.
     */
    public function next(): string
    {
        $highestNumber = Asset::query()
            ->where('serial_number', 'like', self::PREFIX.'%')
            ->pluck('serial_number')
            ->map(fn (string $code): ?int => preg_match('/^'.preg_quote(self::PREFIX, '/').'(\d+)$/i', $code, $matches) ? (int) $matches[1] : null)
            ->filter()
            ->max();

        $number = max(self::FIRST_NUMBER, ($highestNumber ?? 0) + 1);

        while (Asset::query()->where('serial_number', $this->format($number))->exists()) {
            $number++;
        }

        return $this->format($number);
    }

    private function format(int $number): string
    {
        return self::PREFIX.$number;
    }
}
