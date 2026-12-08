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

    private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public static function generate(): string
    {
        $alphabet = self::ALPHABET;
        $last = strlen($alphabet) - 1;
        $part = '';

        for ($i = 0; $i < 6; $i++) {
            $part .= $alphabet[random_int(0, $last)];
        }

        return self::PREFIX.'-'.IstDate::now()->format('ymd').'-'.$part;
    }
}
