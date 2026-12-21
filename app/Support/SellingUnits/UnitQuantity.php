<?php

declare(strict_types=1);

namespace App\Support\SellingUnits;

/** The number before a selling unit, kept as text so 0.1 stays exactly 0.1. Fits DECIMAL(8,3). */
final class UnitQuantity
{
    /** Above 0, at most 99999.999, up to 3 decimals. Null for anything else. */
    public static function parse(string $input): ?string
    {
        if (preg_match('/^(\d{0,5})(?:\.(\d{1,3}))?$/D', trim($input), $parts) !== 1) {
            return null;
        }

        $number = self::text($parts[1].'.'.($parts[2] ?? ''));

        return $number === '0' ? null : $number;
    }

    /** "0500.500" as "500.5". */
    public static function text(string $number): string
    {
        [$whole, $decimals] = array_pad(explode('.', $number, 2), 2, '');
        $whole = ltrim($whole, '0');
        $decimals = rtrim($decimals, '0');

        return ($whole === '' ? '0' : $whole).($decimals === '' ? '' : '.'.$decimals);
    }
}
