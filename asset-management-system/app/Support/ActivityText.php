<?php

namespace App\Support;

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

    public static function description(?string $text): string
    {
        $text = strtr(trim((string) $text), self::WORDS);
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

    private static function value(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        $text = (string) $value;

        return preg_match('/^[a-z]+(_[a-z]+)*$/', $text) ? ucfirst(strtr($text, self::WORDS + ['_' => ' '])) : $text;
    }
}
