<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Support\Money;
use RuntimeException;

/**
 * This application refusing a payment move on its own rules — not the gateway
 * refusing, which is App\Payment\Exceptions\GatewayRefusedException.
 */
final class PaymentFailedException extends RuntimeException
{
    public static function orderNotPayable(OrderStatus $status): self
    {
        return new self("A {$status->label()} order is not waiting on payment.");
    }

    public static function alreadyPaid(string $orderNumber): self
    {
        return new self("Order {$orderNumber} has already been paid.");
    }

    public static function amountMismatch(int $expectedPaise, int $gatewayPaise): self
    {
        return new self(
            'The gateway opened a payment for '.Money::fromPaise($gatewayPaise)->format()
            .', not '.Money::fromPaise($expectedPaise)->format().'.'
        );
    }

    public static function notVerified(string $orderNumber): self
    {
        return new self("The payment confirmation for order {$orderNumber} did not verify.");
    }

    public static function notRefundable(PaymentStatus $status): self
    {
        return new self("A {$status->label()} payment cannot be refunded.");
    }

    public static function alreadyRefunded(): self
    {
        return new self('This payment has already been refunded.');
    }

    public static function refundTooLarge(int $askedPaise, int $paidPaise, int $sentBackPaise = 0): self
    {
        return new self(
            'A refund of '.Money::fromPaise($askedPaise)->format()
            .' is not possible on a payment of '.Money::fromPaise($paidPaise)->format()
            .($sentBackPaise > 0 ? ', of which '.Money::fromPaise($sentBackPaise)->format().' was already refunded.' : '.')
        );
    }

    public static function refundNotOwed(OrderStatus $status): self
    {
        return new self("A {$status->label()} order is not owed a refund.");
    }

    public static function transitionDenied(PaymentStatus $current, PaymentStatus $target): self
    {
        return new self("A {$current->label()} payment cannot become {$target->label()}.");
    }

    /** The bound driver is not the one holding this money. */
    public static function wrongGateway(string $holder, string $bound): self
    {
        return new self("This payment is held by {$holder}, not {$bound}.");
    }
}
