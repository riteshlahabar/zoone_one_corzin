<?php

declare(strict_types=1);

namespace App\WhatsApp;

/**
 * An Indian mobile number in the one shape the engine reads correctly.
 *
 * The engine adds 91 only when a number does not already start with 91, so a
 * real 10-digit number like 91234 56789 would go to the wrong person. Every
 * number therefore leaves here as 91 + 10 digits.
 */
final class WhatsAppNumber
{
    /** "9876543210", "+91 98765 43210", "09876543210" → "919876543210"; else null. */
    public static function forEngine(?string $raw): ?string
    {
        $ten = self::tenDigits($raw);

        return $ten === null ? null : '91'.$ten;
    }

    /** The 10-digit mobile number as stored on accounts, or null. */
    public static function tenDigits(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return preg_match('/^[6-9]\d{9}$/', $digits) === 1 ? $digits : null;
    }

    /** For the log and the screen: "98XXXXXX10". */
    public static function masked(?string $raw): string
    {
        $ten = self::tenDigits($raw);

        return $ten === null ? '—' : substr($ten, 0, 2).'XXXXXX'.substr($ten, -2);
    }
}
