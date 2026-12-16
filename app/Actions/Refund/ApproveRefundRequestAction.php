<?php

declare(strict_types=1);

namespace App\Actions\Refund;

use App\Actions\Order\RefundOrderAction;
use App\Enums\OrderActor;
use App\Enums\RefundRequestStatus;
use App\Exceptions\OrderTransitionDeniedException;
use App\Exceptions\PaymentFailedException;
use App\Exceptions\RefundBlockedException;
use App\Models\Order;
use App\Models\RefundRequest;
use App\Models\User;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * An admin approving a refund request, in full or in part.
 *
 * The amount is integer paise, above zero and at most the order's grand
 * total. The order then moves to Refunded through RefundOrderAction as
 * OrderActor::System — the only actor TransitionTable lets refund a delivered
 * order — with the admin recorded as the person behind it.
 *
 * Two refusals worth knowing:
 *  - an order already settled to the store cannot be refunded here, because
 *    that payout cannot be unwound by a status change;
 *  - an online payment refunds whole (the gateway has no amount argument), so
 *    a partial approval is refused when a captured payment exists.
 *
 * No stock is restored: returned goods may be damaged, so the store re-counts.
 */
final class ApproveRefundRequestAction
{
    public function __construct(private readonly RefundOrderAction $refundOrder) {}

    /**
     * The single amount an order paid online can be refunded: the whole
     * payment. Null for a cash order, where any amount up to the total may be
     * approved. The review screen reads it too, so it states this same rule.
     */
    public function onlyAmountFor(Order $order): ?Money
    {
        $payment = $order->capturedPayment()->first();

        return $payment === null ? null : Money::fromPaise((int) $payment->amount_paise);
    }

    /**
     * @throws RefundBlockedException
     * @throws OrderTransitionDeniedException
     * @throws PaymentFailedException
     */
    public function handle(RefundRequest $request, Money $amount, User $admin, ?string $note = null): RefundRequest
    {
        return DB::transaction(function () use ($request, $amount, $admin, $note): RefundRequest {
            $locked = RefundRequest::query()->lockForUpdate()->findOrFail($request->getKey());

            if (! $locked->isPending()) {
                throw RefundBlockedException::alreadyDecided();
            }

            $order = $locked->order()->firstOrFail();
            $paise = $amount->toPaise();

            if ($paise <= 0 || $paise > (int) $order->grand_total_paise) {
                throw RefundBlockedException::amountOutOfRange();
            }

            if ($order->payoutLine()->exists()) {
                throw RefundBlockedException::alreadySettled();
            }

            $onlyAmount = $this->onlyAmountFor($order);

            if ($onlyAmount !== null && $paise !== $onlyAmount->toPaise()) {
                throw RefundBlockedException::partialOnlinePayment();
            }

            $note = trim((string) $note);

            $locked->forceFill([
                'status' => RefundRequestStatus::Approved->value,
                'approved_paise' => $paise,
                'decision_note' => $note === '' ? null : mb_substr($note, 0, 1000),
                'decided_by' => $admin->getKey(),
                'decided_at' => IstDate::now(),
            ])->save();

            $this->refundOrder->handle(
                $order,
                OrderActor::System,
                $admin,
                'Refund request approved: '.$amount->format(),
            );

            return $locked->refresh();
        });
    }
}
