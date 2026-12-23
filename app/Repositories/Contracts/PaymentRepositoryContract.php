<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\OrderStatus;
use App\Models\Payment;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * Payment lookups. The first two serve the gateway callback: a webhook arrives
 * holding the provider's own reference and nothing of ours — no session, no
 * order id, no customer. Both load the order with the payment, because every
 * caller moves the order next.
 *
 * None is scoped to a customer, and the first two cannot be: a webhook has no
 * session. A customer-facing screen must therefore load the order or booking
 * through its own customer-scoped lookup first and reach the payment from
 * there — handing a posted id straight to one of these is an IDOR.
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

    /**
     * The attempt that says where a booking's money is: the one that was
     * captured (or captured and refunded) over any later attempt that was not.
     */
    public function decisiveForBooking(int $bookingId): ?Payment;

    /**
     * Every attempt opened on the gateway for these store orders, this service
     * booking or this table booking. Not scoped: CustomerPayable, its caller,
     * has loaded them as the signed-in customer's own first.
     *
     * @param  list<int>  $orderIds
     * @return Collection<int, Payment>
     */
    public function onlineAttemptsFor(array $orderIds, ?int $bookingId, ?int $tableBookingId): Collection;

    /**
     * Orders the admin may still refund (TransitionTable: cancelled and
     * rejected) whose online payment is captured and not sent back — left
     * when the automatic refund failed. Refunded is listed too, but only while
     * a payment that arrived after the order was marked so is still held.
     * Every store's; admin only.
     *
     * @return list<array{status: OrderStatus, count: int, amount: Money}>
     */
    public function heldOnStoppedOrders(): array;
}
