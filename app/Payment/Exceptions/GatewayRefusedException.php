<?php

declare(strict_types=1);

namespace App\Payment\Exceptions;

use RuntimeException;

/**
 * The provider said no, or could not be reached.
 *
 * Separate from PaymentFailedException, which is this application refusing on
 * its own rules: this one means the money question is genuinely unanswered, so
 * a caller may retry it where it would never retry a rule violation.
 */
final class GatewayRefusedException extends RuntimeException
{
    public static function creatingOrder(string $gateway, string $reason): self
    {
        return new self("{$gateway} refused to open a payment: {$reason}");
    }

    public static function refunding(string $gateway, string $reason): self
    {
        return new self("{$gateway} refused the refund: {$reason}");
    }
}
