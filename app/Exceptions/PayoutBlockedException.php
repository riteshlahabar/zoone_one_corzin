<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\PayoutStatus;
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
        return new self("{$storeName} has no unsettled delivered orders in that period.");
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
