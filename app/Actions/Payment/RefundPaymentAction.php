<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\Order\MarkOrderRefundedAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\PaymentFailedException;
use App\Models\Payment;
use App\Models\User;
use App\StateMachine\OrderStateMachine;
use Illuminate\Support\Facades\DB;

/**
 * Send a captured payment back, then move the order to Refunded.
 *
 * Both checks happen before the provider is called, because the one order of
 * events there is no recovering from is money leaving and the order not
 * moving. Whether the order is owed a refund is asked of the state machine
 * rather than re-listed here, so the answer stays in TransitionTable.
 *
 * An order marked refunded before its online payment arrived has made that
 * move already: only the money goes back, and the reason is kept on the payment.
 *
 * No amount argument: an order cancelled or rejected goes back whole. Returned
 * products of a delivered order are ApproveRefundRequestAction's.
 */
final class RefundPaymentAction
{
    public function __construct(
        private readonly SendGatewayRefundAction $send,
        private readonly RecordPaymentRefundAction $record,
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

        $this->send->assertPossible($payment, (int) $payment->amount_paise);

        // Only the automatic refund of a late payment: nobody else refunds an order twice.
        $marked = $order->status === OrderStatus::Refunded && $actor === OrderActor::System;

        if (! $marked && ! $this->machine->allows($order->status, OrderStatus::Refunded, $actor)) {
            throw PaymentFailedException::refundNotOwed($order->status);
        }

        $refund = $this->send->handle($payment, (int) $payment->amount_paise);

        return DB::transaction(function () use ($payment, $order, $marked, $refund, $actor, $by, $reason): Payment {
            $refunded = $this->record->handle($payment, $refund, whole: true);

            if ($marked) {
                $refunded->forceFill(['failure_reason' => $reason])->save();

                return $refunded;
            }

            $this->markRefunded->handle($order, $actor, $by, $reason);

            return $refunded;
        });
    }
}
