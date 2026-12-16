<?php

declare(strict_types=1);

namespace App\Support;

/**
 * One spelling for a city or district name, whoever typed it: "PUNE" from the
 * government list and "pune" from a seller both become "Pune", so city
 * coverage matches them. Mixed case is kept: somebody meant it.
 */
final class PlaceName
{
    /** pincodes.city and pincodes.state are 80 characters. */
    private const MAX_LENGTH = 80;

    public static function tidy(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', mb_scrub($name)));

        if ($name === mb_strtoupper($name) || $name === mb_strtolower($name)) {
            $name = mb_convert_case(mb_strtolower($name), MB_CASE_TITLE);
        }

        return mb_substr($name, 0, self::MAX_LENGTH);
    }
}
