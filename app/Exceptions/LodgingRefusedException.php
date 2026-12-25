<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Something about lodging the domain refuses. `field` names the form field
 * the message belongs under, so the screen can highlight it.
 */
final class LodgingRefusedException extends RuntimeException
{
    public function __construct(string $message, public readonly string $field)
    {
        parent::__construct($message);
    }
}
