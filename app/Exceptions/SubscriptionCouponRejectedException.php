<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Support\IstDate;
use App\Support\Money;
use DateTimeInterface;
use RuntimeException;

/**
 * Why a plan coupon cannot be used on this plan payment. One named constructor
 * per reason, so the seller reads the rule that failed.
 */
final class SubscriptionCouponRejectedException extends RuntimeException
{
    public static function invalidCode(): self
    {
        return new self('This code is not a valid plan coupon. Check the spelling.');
    }

    public static function inactive(): self
    {
        return new self('This coupon is not active right now.');
    }

    public static function notStarted(DateTimeInterface $startsOn): self
    {
        return new self('This coupon can be used from '.IstDate::date($startsOn).'.');
    }

    public static function expired(DateTimeInterface $endsOn): self
    {
        return new self('This coupon ended on '.IstDate::date($endsOn).'.');
    }

    public static function notForThisPlan(string $plan): self
    {
        return new self("This coupon cannot be used on the {$plan} plan.");
    }

    public static function usageLimitReached(): self
    {
        return new self('This coupon has reached its usage limit.');
    }

    public static function lastUseBeingPaid(): self
    {
        return new self('The last use of this coupon is on another seller\'s payment right now. Try again in 30 minutes.');
    }

    public static function alreadyUsed(int $limit): self
    {
        return new self($limit === 1
            ? 'You have already used this coupon.'
            : "You have already used this coupon {$limit} times, the most allowed.");
    }

    public static function heldByYourOtherStore(): self
    {
        return new self('This coupon is on an unpaid plan request of another store of yours. Pay or cancel that request first.');
    }

    public static function takesNothingOff(): self
    {
        return new self('This coupon cannot be used on this plan: at least ₹1.00 must be left to pay.');
    }

    public static function priceChanged(Money $total): self
    {
        return new self("The price changed after you applied this coupon. The total is now {$total->format()}. Check it, then continue.");
    }

    public static function offerChanged(): self
    {
        return new self('This coupon now takes off a different amount.');
    }
}
