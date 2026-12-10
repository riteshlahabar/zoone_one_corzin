<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Support\Money;
use RuntimeException;

/** A wallet move refused by the domain: the message is shown to the user. */
final class WalletException extends RuntimeException
{
    public static function notAnAdministrator(): self
    {
        return new self('Only an administrator may do this.');
    }

    public static function belowMinimum(Money $minimum): self
    {
        return new self("The smallest withdrawal is {$minimum->format()}.");
    }

    public static function aboveAvailable(Money $available): self
    {
        return new self("You can withdraw at most {$available->format()} right now.");
    }

    public static function bankNotVerified(): self
    {
        return new self('Add your bank details and wait for ZooneOne to verify them before withdrawing.');
    }

    public static function bankNotVerifiedForPayment(): self
    {
        return new self('This store\'s bank details are not verified. Verify them before approving.');
    }

    public static function alreadyDecided(): self
    {
        return new self('This withdrawal request has already been decided.');
    }

    public static function referenceRequired(): self
    {
        return new self('Enter the bank reference for the transfer.');
    }

    public static function reasonRequired(): self
    {
        return new self('Enter the reason for rejecting this request.');
    }

    public static function invalidAmount(): self
    {
        return new self('The amount must be more than zero.');
    }

    public static function automaticTypeOnly(): self
    {
        return new self('Earnings, COD commission, settlements and withdrawals are posted automatically, never by hand.');
    }

    public static function noteRequired(): self
    {
        return new self('An adjustment needs a note explaining it.');
    }
}
