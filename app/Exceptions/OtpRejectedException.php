<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A sign-in code the domain refuses: wrong, expired, already used, or guessed
 * at too many times. `field` names the form field the message belongs under,
 * so the screen can highlight it — the same contract as
 * BookingBlockedException.
 *
 * The messages are deliberately specific about the *code* and silent about the
 * *account*. "That code has expired" tells the person in front of the screen
 * something useful and tells an attacker nothing they did not already supply.
 */
final class OtpRejectedException extends RuntimeException
{
    public function __construct(string $message, public readonly string $field = 'code')
    {
        parent::__construct($message);
    }
}
