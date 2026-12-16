<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\LedgerHoldStatus;
use App\Models\Order;
use App\Models\SellerLedgerEntry;
use App\Support\Refund\RefundQuote;

/**
 * Reverses a delivered order's wallet entry: the whole of it when the order
 * becomes Refunded, or only the returned products' part of it when some
 * products are refunded and the order stays Delivered.
 *
 *   - Online (order_earning credit): ZooneOne returned the customer's money,
 *     so the store's earning is debited back.
 *   - COD (commission_due debit): the store returns the cash it holds, so
 *     ZooneOne's commission is credited back.
 *
 * A whole refund also marks a held earning Reversed. After a part refund the
 * rest stays on hold until the window closes; SellerLedgerRepository::onHold
 * leaves the refunded part out.
 *
 * An order that never reached delivery has no entry, so nothing is posted.
 * Once per order: PostLedgerEntryAction keys on (order_id, type).
 */
final class RecordOrderRefundAction
{
    public function __construct(private readonly PostLedgerEntryAction $post) {}

    /** @param  RefundQuote|null  $part  the returned products; null reverses the whole order */
    public function handle(Order $order, ?RefundQuote $part = null): ?SellerLedgerEntry
    {
        $delivery = SellerLedgerEntry::query()
            ->where('order_id', $order->id)
            ->whereIn('type', [LedgerEntryType::OrderEarning->value, LedgerEntryType::CommissionDue->value])
            ->first();

        if ($delivery === null) {
            return null;
        }

        $earned = $delivery->direction === LedgerDirection::Credit;

        $refund = $this->post->handle(
            sellerId: (int) $order->seller_id,
            type: LedgerEntryType::Refund,
            direction: $earned ? LedgerDirection::Debit : LedgerDirection::Credit,
            amountPaise: match (true) {
                $part === null => (int) $delivery->amount_paise,
                $earned => $part->storeShare->toPaise(),
                default => $part->commission->toPaise(),
            },
            orderId: (int) $order->id,
            note: $part === null
                ? 'Order '.$order->order_number.' refunded'
                : mb_strimwidth('Refunded: '.$part->products(), 0, 255, '…'),
        );

        if ($part !== null) {
            return $refund;
        }

        // Refunded inside the hold: the earning never becomes available. The
        // refund debit cancels the credit, and the row leaves "On hold".
        SellerLedgerEntry::query()
            ->whereKey($delivery->id)
            ->where('hold_status', LedgerHoldStatus::OnHold->value)
            ->update(['hold_status' => LedgerHoldStatus::Reversed->value]);

        return $refund;
    }
}
