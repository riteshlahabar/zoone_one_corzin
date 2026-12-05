<?php

declare(strict_types=1);

namespace App\Payment\Data;

/** The provider's reference for money sent back, and how much went. */
final readonly class GatewayRefund
{
    public function __construct(
        public string $gatewayRefundId,
        public int $amountPaise,
    ) {}
}
