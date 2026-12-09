<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\Location;

/**
 * Turns stored activity records into text a person can read.
 *
 * Activity descriptions and details are written by the code, so they can hold raw values
 * such as "under_maintenance", database ids or a stray space before a full stop
 * (an employee without a last name). This cleans them up for display only;
 * the stored records are not changed.
 */
final class ActivityText
{
    /** Stored codes and the words shown instead. */
    private const WORDS = [
        'under_maintenance' => 'under maintenance',
        'in_progress' => 'in progress',
        'not_found' => 'not found',
    ];

    /** Detail keys that only make sense to the database. */
    private const HIDDEN_KEYS = ['id', 'user_id', 'changed_fields'];

    public static function description(?string $text, ?array $details = null): string
    {
        if ($details && ! isset($details['to_holder']) && array_key_exists('from_employee_id', $details) && array_key_exists('to_employee_id', $details)) {
            $from = self::holder($details['from_employee_id'], $details['from_location_id'] ?? null);
            $to = self::holder($details['to_employee_id'], $details['to_location_id'] ?? null);
            $text = rtrim((string) $text, '. ').'. From '.$from.' to '.$to.'.';
        }
        $text = trim((string) $text);
        $text = preg_replace('/^Returned (.+?); next status: [a-z_ ]+\.$/i', '$1 was returned.', $text) ?? $text;
        $text = preg_replace('/^Disposed (?!asset:)([A-Za-z0-9_-]+): .+$/i', '$1 was disposed of.', $text) ?? $text;
        $text = preg_replace('/^Disposed asset: .+$/i', 'Asset was disposed of.', $text) ?? $text;
        $text = strtr($text, self::WORDS);
        $text = preg_replace('/\s+([.,;:])/', '$1', $text) ?? $text;

        return preg_replace('/\s{2,}/', ' ', $text) ?? $text;
    }

    /**
     * The details as "Label: value" pairs, without ids or empty values.
     *
     * @param  array<string, mixed>|null  $details
     * @return list<string>
     */
    public static function details(?array $details): array
    {
        $parts = [];

        foreach ($details ?? [] as $key => $value) {
            $key = (string) $key;

            if (in_array($key, self::HIDDEN_KEYS, true) || str_ends_with($key, '_id') || $value === null || $value === '' || ! is_scalar($value)) {
                continue;
            }

            $parts[] = ucfirst(str_replace('_', ' ', $key)).': '.self::value($value);
        }

        return $parts;
    }

    private static function holder(int|string|null $employeeId, int|string|null $locationId): string
    {
        if ($employeeId) {
            $employee = Employee::query()->with('user')->find($employeeId);

            return $employee?->user?->name ?? (trim(($employee?->first_name ?? '').' '.($employee?->last_name ?? '')) ?: 'Former employee');
        }

        return $locationId ? (Location::query()->find($locationId)?->name ?? 'Former location') : 'Unassigned';
    }

    private static function value(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        $text = (string) $value;

        return preg_match('/^[a-z]+(_[a-z]+)*$/', $text) ? ucfirst(strtr($text, self::WORDS + ['_' => ' '])) : $text;
    }
}
