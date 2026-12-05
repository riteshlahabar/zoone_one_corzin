<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The reference a customer reads out on the phone: ZO-261204-K7M2QP.
 *
 * Deliberately not derived from the id — an order's auto-increment is a count
 * of every order on the marketplace, and no seller should be able to read the
 * platform's volume off a printed bill.
 *
 * The date part is the IST calendar day, so support and the seller agree on
 * which day an order belongs to.
 */
final class OrderNumber
{
    public const PREFIX = 'ZO';

    /** No 0/O, 1/I: these get read aloud and mistyped. */
    private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const RANDOM_LENGTH = 6;

    public static function generate(): string
    {
        $day = IstDate::now()->format('ymd');

        return self::PREFIX."-{$day}-".self::randomPart();
    }

    private static function randomPart(): string
    {
        $alphabet = self::ALPHABET;
        $last = strlen($alphabet) - 1;
        $part = '';

        for ($i = 0; $i < self::RANDOM_LENGTH; $i++) {
            $part .= $alphabet[random_int(0, $last)];
        }

        return $part;
    }
}
