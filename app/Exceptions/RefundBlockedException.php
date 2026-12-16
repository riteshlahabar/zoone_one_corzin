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

    public static function nothingToRefund(): self
    {
        return new self('Nothing was paid for the chosen products, so there is nothing to refund.');
    }

    public static function beingProcessed(): self
    {
        return new self('This request is being processed right now. Wait a moment and reload the page.');
    }

    /** The gateway's own words, for the admin. Nothing is recorded, and a retry cannot refund twice. */
    public static function gatewayRefused(string $reason): self
    {
        return new self("The online refund did not go through, so the request is still waiting. You can approve it again. ({$reason})");
    }

    public static function orderNotDelivered(): self
    {
        return new self('Only products of a delivered order can be refunded here.');
    }

    public static function alreadySettled(): self
    {
        return new self('This order is already settled to the store, so it cannot be refunded here.');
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
