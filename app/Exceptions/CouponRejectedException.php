<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Support\IstDate;
use App\Support\Money;
use DateTimeInterface;
use RuntimeException;

/**
 * Why a coupon cannot be used on this basket. One named constructor per
 * reason, so the cart shows a message specific to the rule that failed.
 */
final class CouponRejectedException extends RuntimeException
{
    public static function invalidCode(string $storeName): self
    {
        return new self("This code is not valid at {$storeName}. Check the spelling or pick an available offer.");
    }

    public static function inactive(): self
    {
        return new self('This coupon is not active right now.');
    }

    public static function notStarted(DateTimeInterface $startsAt): self
    {
        return new self('This coupon starts on '.IstDate::dateTime($startsAt).' IST.');
    }

    public static function expired(DateTimeInterface $endsAt): self
    {
        return new self('This coupon expired on '.IstDate::dateTime($endsAt).' IST.');
    }

    public static function usageLimitReached(): self
    {
        return new self('This coupon has reached its usage limit.');
    }

    public static function alreadyUsed(int $limit): self
    {
        return new self($limit === 1
            ? 'You have already used this coupon.'
            : "You have already used this coupon {$limit} times, the most allowed.");
    }

    public static function firstOrderOnly(string $storeName): self
    {
        return new self("This coupon is only for your first order at {$storeName}.");
    }

    public static function firstBookingOnly(string $storeName): self
    {
        return new self("This coupon is only for your first booking with {$storeName}.");
    }

    public static function notForThisUse(bool $services): self
    {
        return new self($services
            ? 'This coupon is for products only, not service bookings.'
            : 'This coupon is for service bookings only, not products.');
    }

    /** $of is what the minimum is on: "order", or "booking" for a hotel stay. */
    public static function belowMinimum(Money $minimum, Money $shortfall, string $of = 'order'): self
    {
        return new self("Minimum {$of} {$minimum->format()} for this coupon. Add {$shortfall->format()} more to use it.");
    }

    /** A stay is paid online, and the gateway takes ₹1 or more. */
    public static function leavesNothingToPayOnline(): self
    {
        return new self('This coupon leaves less than ₹1 to pay. Rooms are paid for online, so it cannot be used on this booking.');
    }
}
