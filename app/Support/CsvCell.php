<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A value as it goes into an exported CSV. Excel runs a cell that starts with
 * = + - @ as a formula, so text a customer or seller typed (a review, a name)
 * gets a leading apostrophe. Plain signed amounts and phone numbers stay.
 */
final class CsvCell
{
    public static function safe(string $value): string
    {
        if (preg_match('/^\s*[=+\-@]/', $value) !== 1 || preg_match('/^[+\-]?\s?₹?\s?\d[\d,. ]*%?$/u', $value) === 1 || $value === '-') {
            return $value;
        }

        return "'".$value;
    }

    /** What safe() was given: only an apostrophe it added is taken off, so a file it wrote reads back as it was. */
    public static function raw(string $cell): string
    {
        $value = substr($cell, 1);

        return str_starts_with($cell, "'") && self::safe($value) === $cell ? $value : $cell;
    }
}
