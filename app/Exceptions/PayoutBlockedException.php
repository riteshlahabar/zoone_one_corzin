<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\PayoutStatus;
use App\Support\Money;
use RuntimeException;

/** Thrown when a settlement cannot be built, or cannot be marked paid. */
final class PayoutBlockedException extends RuntimeException
{
    public static function invalidPeriod(): self
    {
        return new self('A settlement period needs a start and an end, the end on or after the start.');
    }

    public static function futurePeriod(): self
    {
        return new self('A settlement period cannot end in the future.');
    }

    public static function nothingToSettle(string $storeName): self
    {
        return new self("{$storeName} has no unsettled delivered orders or bookings paid online in that period.");
    }

    public static function nothingAvailable(string $storeName): self
    {
        return new self("{$storeName} has no money left in its wallet to settle. It is already withdrawn, waiting to be paid, or used for commission the store owes.");
    }

    public static function walletDoesNotCover(Money $net, Money $cover): self
    {
        return new self("Do not send this money. The settlement is {$net->format()}, but the store's wallet has only {$cover->format()} to pay out.");
    }

    public static function alreadyBuilt(string $storeName): self
    {
        return new self("{$storeName} already has a settlement for that period.");
    }

    public static function transitionDenied(PayoutStatus $current, PayoutStatus $target): self
    {
        return new self("A {$current->label()} settlement cannot become {$target->label()}.");
    }

    public static function referenceRequired(): self
    {
        return new self('Enter the bank reference for the transfer.');
    }

    public static function notAnAdministrator(): self
    {
        return new self('Only an administrator may mark a settlement paid.');
    }
}
