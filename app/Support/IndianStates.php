<?php

declare(strict_types=1);

namespace App\Support;

/**
 * India's 28 states and 8 union territories, spelled one way.
 *
 * The store address picks from this list, and the pincode import maps the
 * directory's spellings (upper case, "&" for "and") onto it, so a store's
 * state and its pincode's state compare equal.
 */
final class IndianStates
{
    public const ALL = [
        'Andaman and Nicobar Islands', 'Andhra Pradesh', 'Arunachal Pradesh', 'Assam',
        'Bihar', 'Chandigarh', 'Chhattisgarh', 'Dadra and Nagar Haveli and Daman and Diu',
        'Delhi', 'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jammu and Kashmir',
        'Jharkhand', 'Karnataka', 'Kerala', 'Ladakh', 'Lakshadweep', 'Madhya Pradesh',
        'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha',
        'Puducherry', 'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana',
        'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal',
    ];

    /** Older or alternative spellings found in public pincode directories. */
    private const ALIASES = [
        'orissa' => 'Odisha',
        'pondicherry' => 'Puducherry',
        'uttaranchal' => 'Uttarakhand',
        'nct of delhi' => 'Delhi',
        'new delhi' => 'Delhi',
        'dadra and nagar haveli' => 'Dadra and Nagar Haveli and Daman and Diu',
        'daman and diu' => 'Dadra and Nagar Haveli and Daman and Diu',
        'andaman and nicobar' => 'Andaman and Nicobar Islands',
        'chattisgarh' => 'Chhattisgarh',
        'the dadra and nagar haveli and daman and diu' => 'Dadra and Nagar Haveli and Daman and Diu',
    ];

    /** @return array<string, string> value => label, for a select */
    public static function options(): array
    {
        return array_combine(self::ALL, self::ALL);
    }

    /** @return array<string, string> every accepted spelling, in lower case with "and" for "&" => the list's own */
    public static function spellings(): array
    {
        return [...array_combine(array_map(strtolower(...), self::ALL), self::ALL), ...self::ALIASES];
    }

    /** The list's spelling of `$name`, or null when it is not a state or UT. */
    public static function canonical(string $name): ?string
    {
        $key = strtolower(trim((string) preg_replace('/\s+/', ' ', str_replace('&', 'and', $name))));

        return self::spellings()[$key] ?? null;
    }
}
