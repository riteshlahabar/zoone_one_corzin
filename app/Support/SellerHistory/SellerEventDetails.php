<?php

declare(strict_types=1);

namespace App\Support\SellerHistory;

use App\Enums\DeliveryType;
use App\Support\FieldLabel;
use App\Support\Money;

/**
 * Turns an event's meta into one readable line for the history table and its
 * exports: {"is_open": {"old": true, "new": false}} → "Open: Yes → No".
 */
final class SellerEventDetails
{
    /** @param  array<string, mixed>  $meta */
    public static function describe(array $meta): string
    {
        $parts = [];

        foreach ($meta as $key => $value) {
            $key = (string) $key;

            if ($key === 'backfilled') {
                $parts[] = 'Backfilled from existing records';

                continue;
            }

            $parts[] = FieldLabel::for($key).': '.(is_array($value) && array_key_exists('old', $value)
                ? self::shown($key, $value['old']).' → '.self::shown($key, $value['new'] ?? null)
                : self::shown($key, $value));
        }

        return implode(' · ', $parts);
    }

    private static function shown(string $key, mixed $value): string
    {
        return match (true) {
            $value === null || $value === '' => '—',
            is_bool($value) => $value ? 'Yes' : 'No',
            is_array($value) => implode(', ', array_map(fn (mixed $one): string => self::shown($key, $one), $value)),
            // A trading-settings change records the stored columns as they are.
            $key === 'delivery_type' => DeliveryType::tryFrom((string) $value)?->label() ?? (string) $value,
            str_ends_with($key, '_paise') && is_numeric($value) => Money::fromPaise((int) $value)->format(),
            // Written as text; older events hold dd-mm-yyyy.
            $key === 'period', $key === 'effective_from' => (string) preg_replace('/\b(\d{2})-(\d{2})-(\d{4})\b/', '$1/$2/$3', (string) $value),
            default => (string) $value,
        };
    }
}
