<?php

declare(strict_types=1);

namespace App\Payment\Data;

/**
 * What a provider hands back when the amount is registered with it: its own
 * reference, and the amount it believes it is collecting.
 *
 * The amount comes back rather than being assumed so the action can check the
 * provider agrees — a gateway collecting a different figure from the one on
 * the order is a bug worth catching before the customer is sent to it.
 */
final readonly class GatewayOrder
{
    public function __construct(
        public string $gatewayOrderId,
        public int $amountPaise,
    ) {}
}
