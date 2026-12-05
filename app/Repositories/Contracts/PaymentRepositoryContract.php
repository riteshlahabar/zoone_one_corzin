<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Payment;

/**
 * Payment lookups. There are exactly two, and they exist because the gateway
 * callback is the only caller: a webhook arrives holding the provider's own
 * reference and nothing of ours — no session, no order id, no customer.
 *
 * Both load the order with the payment, because every caller moves the order
 * next and a second query for it would be a second query for nothing.
 *
 * Neither is scoped to a customer, and neither can be: a webhook has no
 * session. A customer-facing screen must therefore load the order through
 * OrderRepository::findForCustomer() first and reach the payment from there —
 * handing a posted order id straight to latestForOrder() is an IDOR.
 */
interface PaymentRepositoryContract
{
    /** The attempt a gateway callback is about. Null means it is not ours. */
    public function findByGatewayOrderId(string $gatewayOrderId): ?Payment;

    /**
     * The newest attempt on an order — what a retry resumes and what a
     * "payment pending" screen shows. Null before the first one is opened.
     */
    public function latestForOrder(int $orderId): ?Payment;
}
