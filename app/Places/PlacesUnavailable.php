<?php

declare(strict_types=1);

namespace App\Places;

use RuntimeException;

/**
 * The places lookup could not answer: no key, a timeout, an error or used-up
 * quota at the provider, or too many lookups from one visitor. Screens catch
 * it and offer Google Maps links; it must never reach an exception page.
 *
 * The message is written for the visitor. The technical reason goes to the
 * log where it happened, never in here.
 */
final class PlacesUnavailable extends RuntimeException
{
    private function __construct(string $message, public readonly bool $canRetry)
    {
        parent::__construct($message);
    }

    public static function failed(): self
    {
        return new self("Couldn't load the list right now. You can still see these places on Google Maps.", true);
    }

    public static function busy(): self
    {
        return new self("You've searched a lot in the last minute. Wait a moment, or open Google Maps instead.", true);
    }

    /** The pincode has no point on the map yet, so nothing can be measured from it. */
    public static function noCoordinates(): self
    {
        return self::notConfigured();
    }

    /** No key set: the normal, quiet state of a site that has not bought the list. */
    public static function notConfigured(): self
    {
        return new self('See these places on Google Maps', false);
    }
}
