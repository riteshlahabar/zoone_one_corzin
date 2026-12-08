<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A review the domain refuses: the order is not this customer's, it has not
 * been delivered, the item was not on it, or the line is already reviewed.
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
}
