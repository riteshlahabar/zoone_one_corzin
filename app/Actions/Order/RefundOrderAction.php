<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Payment\RefundPaymentAction;
use App\Enums\OrderActor;
use App\Exceptions\OrderTransitionDeniedException;
use App\Exceptions\PaymentFailedException;
use App\Models\Order;
use App\Models\User;

/**
 * Moves an order to Refunded the right way for how it was paid.
 *
 * A captured online payment goes back through the gateway that took it
 * (RefundPaymentAction). Without one — cash / offline, the only method today —
 * there is nothing to send, so the refund is recorded on the order alone
 * (MarkOrderRefundedAction) and the money is handed back off-platform.
 *
 * Whether the actor may refund at all is the state machine's answer, asked by
 * whichever of the two actions runs.
 */
final class RefundOrderAction
{
    public function __construct(
        private readonly RefundPaymentAction $refundPayment,
        private readonly MarkOrderRefundedAction $markRefunded,
    ) {}

    /**
     * @throws OrderTransitionDeniedException
     * @throws PaymentFailedException
     */
    public function handle(Order $order, OrderActor $actor, User $by, string $reason): Order
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new OrderTransitionDeniedException('A refund needs a reason.');
        }

        $payment = $order->capturedPayment()->first();

        if ($payment !== null) {
            $this->refundPayment->handle($payment, $actor, $by, $reason);

            return $order->refresh();
        }

        return $this->markRefunded->handle($order, $actor, $by, $reason);
    }
}
