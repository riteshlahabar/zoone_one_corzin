<?php

declare(strict_types=1);

namespace Modules\Admin\Order\Livewire\Concerns;

use App\Actions\Payment\RefundPaymentAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\PaymentFailedException;
use App\Models\Order;
use App\Models\Payment;
use App\Payment\Exceptions\GatewayRefusedException;
use App\StateMachine\OrderStateMachine;

/**
 * Sending a captured payment back. The admin console is the only screen that
 * does this: a customer cannot refund themselves and a seller never holds the
 * money.
 *
 * It asks for nothing but a confirmation, because every decision has already
 * been taken elsewhere. RefundPaymentAction asks the state machine whether the
 * order is owed a refund, so this trait never re-lists which statuses qualify
 * — it asks the same machine the same question, only to decide whether to draw
 * the button. In practice an order has to be cancelled or rejected first.
 *
 * v1 refunds a dead order whole. There is no amount field because there are no
 * partial refunds to type one into.
 *
 * Expects the host component to provide orderOrFail() and closePanel().
 */
trait RefundsAnOrder
{
    /**
     * The attempt holding the customer's money, out of the attempts already
     * loaded for the screen. Null means nothing was ever captured, or it has
     * gone back already.
     */
    private function capturedPayment(Order $order): ?Payment
    {
        return $order->payments->first(fn (Payment $payment): bool => $payment->isRefundable());
    }

    /**
     * What the button is drawn from: money is held AND the order is dead
     * enough to owe it back. Offering the button on a live order would be
     * offering a click that can only fail — the same reason the seller's
     * detail screen generates its buttons from the machine.
     */
    private function refundablePayment(Order $order): ?Payment
    {
        $owed = app(OrderStateMachine::class)->allows(
            $order->status,
            OrderStatus::Refunded,
            OrderActor::System,
        );

        return $owed ? $this->capturedPayment($order) : null;
    }

    public function refundOrder(): void
    {
        $order = $this->orderOrFail();
        $payment = $this->capturedPayment($order);

        // The one refusal the Action cannot phrase, because it is handed a
        // payment and there is no payment to hand it.
        if ($payment === null) {
            session()->flash('error', 'There is no captured payment on this order to send back.');
            $this->closePanel();

            return;
        }

        try {
            $refunded = app(RefundPaymentAction::class)->handle($payment);

            session()->flash(
                'success',
                "{$refunded->amount()->format()} went back to the customer. Order {$order->order_number} is refunded.",
            );
        } catch (PaymentFailedException|GatewayRefusedException $e) {
            // Two different failures reported the same way: our own rules
            // refusing, and the provider refusing. Only the second is worth
            // retrying, and the message says which it was.
            session()->flash('error', $e->getMessage());
        }

        $this->closePanel();
    }
}
