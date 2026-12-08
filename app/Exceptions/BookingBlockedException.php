<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A booking request the domain refuses: the slot is full, the package is not
 * bookable, the location is not offered. `field` names the form field the
 * message belongs under, so the screen can highlight it.
 */
final class BookingBlockedException extends RuntimeException
{
    public function __construct(string $message, public readonly string $field = 'slot')
    {
        parent::__construct($message);
    }
}
