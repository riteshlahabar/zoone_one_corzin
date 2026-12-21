<?php

declare(strict_types=1);

namespace App\Places;

/**
 * Contact links of a place, built from what the admin typed. Each one is
 * reduced to the characters its scheme needs, so no typed text can become
 * another kind of link. Null when there is nothing to contact.
 */
final class PlaceContact
{
    public static function tel(?string $phone): ?string
    {
        $digits = (string) preg_replace('/[^0-9+]/', '', (string) $phone);

        return $digits === '' ? null : 'tel:'.$digits;
    }

    public static function mail(?string $email): ?string
    {
        return filter_var((string) $email, FILTER_VALIDATE_EMAIL) === false ? null : 'mailto:'.str_replace('%40', '@', rawurlencode((string) $email));
    }

    /** wa.me takes the number with its country code and digits only. */
    public static function whatsapp(?string $number): ?string
    {
        $digits = (string) preg_replace('/\D/', '', (string) $number);

        return strlen($digits) < 10 ? null : 'https://wa.me/'.(strlen($digits) === 10 ? '91'.$digits : $digits);
    }
}
