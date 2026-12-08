<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Mail the app could not send: no SMTP account saved yet, or the provider
 * refused the handshake. `field` names the form field the message belongs
 * under, so the settings screen can highlight it — the same contract as
 * BookingBlockedException.
 */
final class MailBlockedException extends RuntimeException
{
    public function __construct(string $message, public readonly string $field = 'host')
    {
        parent::__construct($message);
    }
}
