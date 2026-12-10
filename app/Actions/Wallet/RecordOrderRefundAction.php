<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\LedgerHoldStatus;
use App\Models\Order;
use App\Models\SellerLedgerEntry;

/**
 * Reverses a delivered order's wallet entry when the order becomes Refunded.
 *
 *   - Online (order_earning credit): ZooneOne returned the customer's money,
 *     so the store's earning is debited back.
 *   - COD (commission_due debit): the store returns the cash it holds, so
 *     ZooneOne's commission is credited back.
 *
 * A held earning is also marked Reversed. The full delivery entry is reversed
 * whatever the approved amount (partial refunds: decision pending).
 *
 * An order that never reached delivery has no entry, so nothing is posted.
 * Once per order: PostLedgerEntryAction keys on (order_id, type).
 */
final class RecordOrderRefundAction
{
    public function __construct(private readonly PostLedgerEntryAction $post) {}

    public function handle(Order $order): ?SellerLedgerEntry
    {
        $delivery = SellerLedgerEntry::query()
            ->where('order_id', $order->id)
            ->whereIn('type', [LedgerEntryType::OrderEarning->value, LedgerEntryType::CommissionDue->value])
            ->first();

        if ($delivery === null) {
            return null;
        }

        $refund = $this->post->handle(
            sellerId: (int) $order->seller_id,
            type: LedgerEntryType::Refund,
            direction: $delivery->direction === LedgerDirection::Credit ? LedgerDirection::Debit : LedgerDirection::Credit,
            amountPaise: (int) $delivery->amount_paise,
            orderId: (int) $order->id,
            note: 'Order '.$order->order_number.' refunded',
        );

        // Refunded inside the hold: the earning never becomes available. The
        // refund debit cancels the credit, and the row leaves "On hold".
        SellerLedgerEntry::query()
            ->whereKey($delivery->id)
            ->where('hold_status', LedgerHoldStatus::OnHold->value)
            ->update(['hold_status' => LedgerHoldStatus::Reversed->value]);

        return $refund;
    }
}
