<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Seller;

/**
 * A store's full address in the one order used everywhere: address, area /
 * locality, city / village, landmark, district, state, pincode. A part the
 * store has not given (older stores have no area or district) is left out.
 *
 * Load address_line, address_line_2, city, landmark, district, state and
 * pincode with the store, or the missing ones are silently left out too.
 */
final class StoreAddress
{
    /** The columns above, for a query that names what it loads. */
    public const COLUMNS = 'address_line,address_line_2,landmark,district,city,state,pincode';

    /** As people read it, on one line. */
    public static function line(?Seller $store): string
    {
        if ($store === null) {
            return '';
        }

        $district = trim((string) $store->district);

        return self::join([
            $store->address_line, $store->address_line_2, $store->city, $store->landmark,
            // Named, because a city and its district often share the name.
            $district === '' ? '' : 'Dist. '.$district,
            trim($store->state.' '.$store->pincode),
        ]);
    }

    /** As a map search reads it: without the landmark, which is only a hint for people. */
    public static function forMap(Seller $store): string
    {
        return self::join([
            $store->address_line, $store->address_line_2, $store->city, $store->district,
            trim($store->state.' '.$store->pincode),
        ]);
    }

    /** @param  list<?string>  $parts */
    private static function join(array $parts): string
    {
        return implode(', ', array_filter(array_map(fn (?string $part): string => trim((string) $part), $parts), fn (string $part): bool => $part !== ''));
    }
}
