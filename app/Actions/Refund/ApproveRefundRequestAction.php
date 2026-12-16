<?php

declare(strict_types=1);

namespace App\Actions\Refund;

use App\Actions\Order\MarkOrderRefundedAction;
use App\Actions\Payment\RecordPaymentRefundAction;
use App\Actions\Payment\SendGatewayRefundAction;
use App\Actions\Wallet\RecordOrderRefundAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Enums\RefundRequestStatus;
use App\Exceptions\OrderTransitionDeniedException;
use App\Exceptions\PaymentFailedException;
use App\Exceptions\RefundBlockedException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\User;
use App\Payment\Data\GatewayRefund;
use App\Payment\Exceptions\GatewayRefusedException;
use App\Support\IstDate;
use App\Support\Refund\RefundQuote;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * An admin approving a refund request. Refunds work product by product: what
 * was paid for the requested products goes back, worked out by RefundQuote,
 * and no other product, order or store is touched. Nobody types an amount.
 *
 * When nothing of the order is left after it, the order becomes Refunded and
 * its delivery fee goes back too. Otherwise it stays Delivered, and another
 * product may be requested later.
 *
 * The gateway is called outside the database transaction and under
 * RefundRequestLock. If it refuses, nothing is written and the request can be
 * approved again: its own idempotency key keeps a retry to one refund. Once
 * the gateway has answered, its refund id is kept on the request at once.
 *
 * An order already settled to the store is refused: that payout cannot be
 * unwound here. No stock is restored: returned goods may be damaged, so the
 * store re-counts.
 */
final class ApproveRefundRequestAction
{
    public function __construct(
        private readonly RefundRequestLock $lock,
        private readonly SendGatewayRefundAction $send,
        private readonly RecordPaymentRefundAction $recordPayment,
        private readonly MarkOrderRefundedAction $markRefunded,
        private readonly RecordOrderRefundAction $reverseEarning,
    ) {}

    /**
     * @throws RefundBlockedException
     * @throws OrderTransitionDeniedException
     * @throws PaymentFailedException
     */
    public function handle(RefundRequest $request, User $admin, ?string $note = null): RefundRequest
    {
        return $this->lock->run($request, function () use ($request, $admin, $note): RefundRequest {
            $current = RefundRequest::query()->with(['lines', 'order.lines', 'order.refundRequests.lines'])->findOrFail($request->getKey());
            $order = $current->order;

            $this->assertApprovable($current, $order);

            $quote = RefundQuote::for($order, $current);

            if ($quote->amount->toPaise() <= 0) {
                throw RefundBlockedException::nothingToRefund();
            }

            if ($order->refundedAmount()->add($quote->amount)->greaterThan($order->grandTotal())) {
                throw RefundBlockedException::moreThanPaid();
            }

            $payment = $order->capturedPayment()->first();
            $sent = $payment === null ? null : $this->sendBack($current, $payment, $quote);

            try {
                if ($sent !== null) {
                    $current->forceFill(['gateway_refund_id' => $sent->gatewayRefundId])->save();
                }

                return DB::transaction(fn (): RefundRequest => $this->record($current, $order, $quote, $payment, $sent, $admin, $note));
            } catch (Throwable $e) {
                if ($sent !== null) {
                    Log::critical('Refund sent but not recorded; approve the request again.', [
                        'refund_request' => $current->id, 'gateway_refund' => $sent->gatewayRefundId, 'error' => $e->getMessage(),
                    ]);
                }

                throw $e;
            }
        });
    }

    private function assertApprovable(RefundRequest $request, Order $order): void
    {
        if (! $request->isPending()) {
            throw RefundBlockedException::alreadyDecided();
        }

        if ($order->status !== OrderStatus::Delivered) {
            throw RefundBlockedException::orderNotDelivered();
        }

        if ($order->payoutLine()->exists()) {
            throw RefundBlockedException::alreadySettled();
        }
    }

    private function sendBack(RefundRequest $request, Payment $payment, RefundQuote $quote): GatewayRefund
    {
        if ($request->isSentButNotRecorded()) {
            return new GatewayRefund((string) $request->gateway_refund_id, $quote->amount->toPaise());
        }

        try {
            return $this->send->handle($payment, $quote->amount->toPaise(), 'request-'.$request->getKey());
        } catch (GatewayRefusedException $e) {
            Log::warning('Gateway refused a product refund.', ['payment' => $payment->id, 'error' => $e->getMessage()]);

            throw RefundBlockedException::gatewayRefused($e->getMessage());
        }
    }

    private function record(
        RefundRequest $request,
        Order $order,
        RefundQuote $quote,
        ?Payment $payment,
        ?GatewayRefund $sent,
        User $admin,
        ?string $note,
    ): RefundRequest {
        $locked = RefundRequest::query()->lockForUpdate()->findOrFail($request->getKey());

        if (! $locked->isPending()) {
            throw RefundBlockedException::alreadyDecided();
        }

        $note = trim((string) $note);

        $locked->forceFill([
            'status' => RefundRequestStatus::Approved->value,
            'approved_paise' => $quote->amount->toPaise(),
            'decision_note' => $note === '' ? null : mb_substr($note, 0, 1000),
            'decided_by' => $admin->getKey(),
            'decided_at' => IstDate::now(),
            'refunded_at' => $sent === null ? null : IstDate::now(),
        ])->save();

        $this->alignLines($request, $quote);

        if ($payment !== null && $sent !== null) {
            $this->recordPayment->handle($payment, $sent, $quote->wholeOrder);
        }

        $this->reverseEarning->forRequest($order, $locked, $quote);

        if ($quote->wholeOrder) {
            $this->markRefunded->handle($order, OrderActor::System, $admin, 'Refund request approved: '.$quote->amount->format());
        }

        return $locked->refresh();
    }

    /** A request raised before coupon shares were taken off holds an older price. */
    private function alignLines(RefundRequest $request, RefundQuote $quote): void
    {
        $amounts = collect($quote->lines)->pluck('amountPaise', 'orderLineId');

        foreach ($request->lines as $line) {
            $line->amount_paise = $amounts[(int) $line->order_line_id];
            $line->save();
        }
    }
}
