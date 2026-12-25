<?php

declare(strict_types=1);

namespace App\Support;

/**
 * "ZSV-261205-7K3QXM" — the design's ZSV prefix, the IST day, then six
 * characters from an alphabet with no 0/O/1/I, as OrderNumber does. Random
 * rather than sequential, so a reference does not reveal booking volume.
 */
final class BookingReference
{
    public const PREFIX = 'ZSV';

    /** Table bookings of restaurants. */
    public const TABLE_PREFIX = 'ZTB';

    /** Stays at lodges. */
    public const LODGING_PREFIX = 'ZLB';

    private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public static function generate(string $prefix = self::PREFIX): string
    {
        $alphabet = self::ALPHABET;
        $last = strlen($alphabet) - 1;
        $part = '';

        for ($i = 0; $i < 6; $i++) {
            $part .= $alphabet[random_int(0, $last)];
        }

        return $prefix.'-'.IstDate::now()->format('ymd').'-'.$part;
    }
}
