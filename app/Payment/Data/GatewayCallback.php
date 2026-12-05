<?php

declare(strict_types=1);

namespace App\Payment\Data;

/**
 * What comes back from the provider when the customer has paid — a webhook
 * body or a browser redirect, both reduced to the three fields that matter.
 *
 * signature is Razorpay's razorpay_signature and is null for the offline
 * driver, which has nothing to sign with. The driver decides whether its
 * absence is fatal; this class only carries it.
 */
final readonly class GatewayCallback
{
    public function __construct(
        public string $gatewayOrderId,
        public string $gatewayPaymentId,
        public ?string $signature = null,
    ) {}

    /**
     * Built from a request payload. Every field is cast and trimmed here, so
     * no gateway driver ever reads raw request input.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            gatewayOrderId: trim((string) ($payload['gateway_order_id'] ?? '')),
            gatewayPaymentId: trim((string) ($payload['gateway_payment_id'] ?? '')),
            signature: trim((string) ($payload['signature'] ?? '')) ?: null,
        );
    }
}
