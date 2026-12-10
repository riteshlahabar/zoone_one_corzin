<?php

declare(strict_types=1);

namespace App\Places;

use RuntimeException;

/**
 * The places lookup could not answer: timeout, an error from Overpass, a
 * malformed reply or too many lookups from one visitor. Screens catch it and
 * show userMessage(); it must never reach an exception page.
 */
final class PlacesUnavailable extends RuntimeException
{
    public const DEFAULT_MESSAGE = "Couldn't load nearby places right now. Please try again in a little while.";

    public const BUSY_MESSAGE = "You've searched a lot in the last minute. Please wait a moment and try again.";

    public static function failed(string $reason): self
    {
        return new self(self::DEFAULT_MESSAGE.' ['.$reason.']');
    }

    public static function busy(): self
    {
        return new self(self::BUSY_MESSAGE);
    }

    /** The text a visitor sees, without the internal reason. */
    public function userMessage(): string
    {
        return str_starts_with($this->getMessage(), self::BUSY_MESSAGE) ? self::BUSY_MESSAGE : self::DEFAULT_MESSAGE;
    }
}
