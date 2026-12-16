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

    public static function requestOpen(): self
    {
        return new self('A request for this order is still waiting for a decision. You can ask for another product once it is decided.');
    }

    /** Every product is refunded, settled or was turned down. */
    public static function nothingLeft(): self
    {
        return new self('No product of this order is left to request: each one is already decided.');
    }

    public static function moreThanPaid(): self
    {
        return new self('The refunds on this order would be more than the customer paid, so nothing was refunded.');
    }

    /** The money is on its way back: the request can only be approved now. */
    public static function alreadySent(): self
    {
        return new self('The online refund for this request was already sent, so it cannot be turned down. Approve it again to finish; nothing is sent twice.');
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
        return new self('One of the chosen items is not on this order, or the quantity is more than can still be requested.');
    }

    public static function notResolvableWithoutRefund(): self
    {
        return new self('Only a replacement or missing-item request can be resolved without a refund.');
    }
}
