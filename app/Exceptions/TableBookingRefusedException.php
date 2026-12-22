<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Something about table booking the domain refuses. `field` names the form
 * field the message belongs under, so the screen can highlight it.
 */
final class TableBookingRefusedException extends RuntimeException
{
    public function __construct(string $message, public readonly string $field = 'time')
    {
        parent::__construct($message);
    }
}
