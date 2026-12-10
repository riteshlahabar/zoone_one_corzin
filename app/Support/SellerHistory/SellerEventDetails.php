<?php

declare(strict_types=1);

namespace App\Support\SellerHistory;

use Illuminate\Support\Str;

/**
 * Turns an event's meta into one readable line for the history table and its
 * exports: {"is_open": {"old": true, "new": false}} → "Is open: Yes → No".
 */
final class SellerEventDetails
{
    /** @param  array<string, mixed>  $meta */
    public static function describe(array $meta): string
    {
        $parts = [];

        foreach ($meta as $key => $value) {
            if ($key === 'backfilled') {
                $parts[] = 'Backfilled from existing records';

                continue;
            }

            $label = Str::headline((string) $key);

            $parts[] = is_array($value) && array_key_exists('old', $value)
                ? $label.': '.self::scalar($value['old']).' → '.self::scalar($value['new'] ?? null)
                : $label.': '.self::scalar($value);
        }

        return implode(' · ', $parts);
    }

    private static function scalar(mixed $value): string
    {
        return match (true) {
            $value === null || $value === '' => '—',
            is_bool($value) => $value ? 'Yes' : 'No',
            is_array($value) => (string) json_encode($value),
            default => (string) $value,
        };
    }
}
