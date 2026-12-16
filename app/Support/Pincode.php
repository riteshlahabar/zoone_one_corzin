<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The one definition of a valid Indian pincode.
 *
 * Its own class because four callers need the same rule and the same message:
 * the header location picker, the customer address form, the seller store
 * form and the service booking card. A second spelling of this regex is a
 * screen that accepts what another refuses.
 *
 * No database here — PincodeRepository resolves a pincode to a centroid.
 * This only answers whether the six characters are a pincode at all.
 */
final class Pincode
{
    /** An Indian pincode is six digits and never starts with a zero. */
    public const RULE = 'regex:/^[1-9][0-9]{5}$/';

    public const MESSAGE = 'Enter a valid 6-digit Indian pincode, for example 411001.';

    /** The storefront's message for a malformed pincode. */
    public const CUSTOMER_MESSAGE = 'Enter a valid 6-digit pincode.';

    /** Nobody sells there, whether or not the pincode is in our list. */
    public static function noSellerMessage(string $pincode): string
    {
        return "No seller is available for pincode {$pincode} yet.";
    }

    public static function isValid(string $pincode): bool
    {
        return preg_match('/^[1-9][0-9]{5}$/', trim($pincode)) === 1;
    }

    /** Digits only, trimmed — what gets stored and compared. */
    public static function normalise(string $pincode): string
    {
        return trim($pincode);
    }
}
