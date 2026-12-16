<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\LedgerHoldStatus;
use App\Models\Order;
use App\Models\RefundRequest;
use App\Models\SellerLedgerEntry;
use App\Support\Refund\RefundQuote;

/**
 * Reverses a delivered order's wallet entry: the returned products' part of it
 * for each refund request, and whatever is left of it when the order becomes
 * Refunded, so the order's rows then add up to zero.
 *
 *   - Online (order_earning credit): ZooneOne returned the customer's money,
 *     so the store's earning is debited back.
 *   - COD (commission_due debit): the store returns the cash it holds, so
 *     ZooneOne's commission is credited back.
 *
 * The end of the order also marks a held earning Reversed. After a part refund
 * the rest stays on hold until the window closes; SellerLedgerRepository::onHold
 * leaves the refunded part out.
 *
 * An order that never reached delivery has no entry, so nothing is posted.
 * Once per request: PostLedgerEntryAction keys on refund_request_id.
 */
final class RecordOrderRefundAction
{
    public function __construct(private readonly PostLedgerEntryAction $post) {}

    /** The order became Refunded: reverse what its requests have not. Posts nothing when they covered it all. */
    public function handle(Order $order): ?SellerLedgerEntry
    {
        $delivery = $this->deliveryEntry($order);

        if ($delivery === null) {
            return null;
        }

        $refund = $this->reverse($delivery, $this->notReversed($delivery), 'Order '.$order->order_number.' refunded', orderId: (int) $order->id);

        // Refunded inside the hold: the earning never becomes available. The
        // refund debits cancel the credit, and the row leaves "On hold".
        SellerLedgerEntry::query()
            ->whereKey($delivery->id)
            ->where('hold_status', LedgerHoldStatus::OnHold->value)
            ->update(['hold_status' => LedgerHoldStatus::Reversed->value]);

        return $refund;
    }

    /** One approved request: its products' part, or the rest of the entry when it ends the order. */
    public function forRequest(Order $order, RefundRequest $request, RefundQuote $quote): ?SellerLedgerEntry
    {
        $delivery = $this->deliveryEntry($order);

        if ($delivery === null) {
            return null;
        }

        $left = $this->notReversed($delivery);
        $share = $delivery->direction === LedgerDirection::Credit ? $quote->storeShare : $quote->commission;

        return $this->reverse(
            $delivery,
            $quote->wholeOrder ? $left : min($left, $share->toPaise()),
            mb_strimwidth('Refunded: '.$quote->products(), 0, 255, '…'),
            requestId: (int) $request->id,
        );
    }

    private function deliveryEntry(Order $order): ?SellerLedgerEntry
    {
        return SellerLedgerEntry::query()
            ->where('order_id', $order->id)
            ->whereIn('type', [LedgerEntryType::OrderEarning->value, LedgerEntryType::CommissionDue->value])
            ->first();
    }

    private function notReversed(SellerLedgerEntry $delivery): int
    {
        $reversed = SellerLedgerEntry::query()
            ->ofOrders((int) $delivery->order_id)
            ->where('type', LedgerEntryType::Refund->value)
            ->get()->sum(fn (SellerLedgerEntry $entry): int => (int) $entry->amount_paise);

        return (int) $delivery->amount_paise - $reversed;
    }

    private function reverse(SellerLedgerEntry $delivery, int $paise, string $note, ?int $orderId = null, ?int $requestId = null): ?SellerLedgerEntry
    {
        return $this->post->handle(
            sellerId: (int) $delivery->seller_id,
            type: LedgerEntryType::Refund,
            direction: $delivery->direction === LedgerDirection::Credit ? LedgerDirection::Debit : LedgerDirection::Credit,
            amountPaise: $paise,
            orderId: $orderId,
            note: $note,
            refundRequestId: $requestId,
        );
    }
}
