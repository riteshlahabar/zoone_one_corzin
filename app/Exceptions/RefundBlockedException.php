<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A refund request or decision the domain refuses. The message is written for
 * the person who pressed the button and is safe to show as-is.
 */
final class RefundBlockedException extends RuntimeException
{
    public static function notRequestable(): self
    {
        return new self('A refund can only be requested on a delivered order of yours.');
    }

    public static function windowClosed(int $days): self
    {
        return new self("The refund window closed {$days} ".($days === 1 ? 'day' : 'days').' after delivery.');
    }

    public static function alreadyRequested(): self
    {
        return new self('A refund has already been requested for this order.');
    }

    public static function alreadyDecided(): self
    {
        return new self('This request has already been decided.');
    }

    public static function amountOutOfRange(): self
    {
        return new self('The refund must be more than ₹0 and no more than the order total.');
    }

    public static function alreadySettled(): self
    {
        return new self('This order is already settled to the store, so it cannot be refunded here.');
    }

    public static function partialOnlinePayment(): self
    {
        return new self('This order was paid online, and an online payment can only be refunded in full.');
    }

    public static function noItemsSelected(): self
    {
        return new self('Choose at least one item from this order.');
    }

    public static function invalidItem(): self
    {
        return new self('One of the chosen items is not on this order, or the quantity is more than was ordered.');
    }

    public static function notResolvableWithoutRefund(): self
    {
        return new self('Only a replacement or missing-item request can be resolved without a refund.');
    }

    public static function badPhoto(): self
    {
        return new self('The photo must be a JPG, PNG or WEBP image of at most 4 MB.');
    }
}
