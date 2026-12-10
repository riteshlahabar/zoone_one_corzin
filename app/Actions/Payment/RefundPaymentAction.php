<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\Order\MarkOrderRefundedAction;
use App\Actions\Payment\Concerns\ChangesPaymentStatus;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentFailedException;
use App\Models\Payment;
use App\Models\User;
use App\Payment\Contracts\PaymentGateway;
use App\StateMachine\OrderStateMachine;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/**
 * Send a captured payment back, then move the order to Refunded.
 *
 * Both checks happen before the provider is called, because the one order of
 * events there is no recovering from is money leaving and the order not
 * moving. Whether the order is owed a refund is asked of the state machine
 * rather than re-listed here, so the answer stays in TransitionTable.
 *
 * No partial refund and no amount argument: v1 refunds a dead order whole.
 */
final class RefundPaymentAction
{
    use ChangesPaymentStatus;

    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly OrderStateMachine $machine,
        private readonly MarkOrderRefundedAction $markRefunded,
    ) {}

    /** @throws PaymentFailedException */
    public function handle(
        Payment $payment,
        OrderActor $actor = OrderActor::System,
        ?User $by = null,
        ?string $reason = null,
    ): Payment {
        $payment->loadMissing('order');
        $order = $payment->order;

        if (! $payment->isRefundable()) {
            throw PaymentFailedException::notRefundable($payment->status);
        }

        // The driver bound today is not necessarily the one holding this
        // money: an order paid before a gateway switch has to go back through
        // the provider that took it.
        if ($payment->gateway !== $this->gateway->key()) {
            throw PaymentFailedException::wrongGateway(
                (string) $payment->gateway,
                $this->gateway->key(),
            );
        }

        if (! $this->machine->allows($order->status, OrderStatus::Refunded, $actor)) {
            throw PaymentFailedException::refundNotOwed($order->status);
        }

        $refund = $this->gateway->refund($payment);

        return DB::transaction(function () use ($payment, $order, $refund, $actor, $by, $reason): Payment {
            $refunded = $this->applyPaymentStatus($payment, PaymentStatus::Refunded, [
                'gateway_refund_id' => $refund->gatewayRefundId,
                'refunded_at' => IstDate::now(),
            ]);

            $this->markRefunded->handle($order, $actor, $by, $reason);

            return $refunded;
        });
    }
}
