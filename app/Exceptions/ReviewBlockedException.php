<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A review the domain refuses: the order or booking is not this customer's,
 * it has not been delivered or completed, the item was not on it, or it is
 * already reviewed.
 * The message is written for the customer and is safe to show as-is.
 */
final class ReviewBlockedException extends RuntimeException
{
    public static function notReviewable(): self
    {
        return new self('That purchase cannot be reviewed. Only delivered orders can be reviewed.');
    }

    public static function alreadyReviewed(): self
    {
        return new self('You have already reviewed this item from this order.');
    }

    public static function everythingReviewed(): self
    {
        return new self('You have already reviewed this. Thank you.');
    }

    public static function notOpen(): self
    {
        return new self('This cannot be reviewed now. Please open the page again.');
    }

    public static function bookingNotReviewable(): self
    {
        return new self('That booking cannot be reviewed. Only completed bookings can be reviewed.');
    }

    public static function bookingAlreadyReviewed(): self
    {
        return new self('You have already reviewed this booking.');
    }
}
