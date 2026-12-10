<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Models\Order;
use App\Models\SellerLedgerEntry;
use App\Payment\Gateways\OfflineGateway;

/**
 * Posts a delivered order to the store's wallet. Called by DeliverOrderAction
 * in the same transaction as the status move.
 *
 * Who holds the customer's money decides the entry:
 *   - Online (a captured payment through a real gateway): ZooneOne holds it,
 *     so the store is credited its snapshot payout (seller_payout_paise).
 *   - COD / offline (no captured payment, or the offline driver): the store
 *     collected grand_total in cash, so it is debited ZooneOne's share —
 *     grand_total − seller_payout, i.e. the commission snapshot.
 *
 * Amounts come only from the order's snapshot columns, as settlement does.
 */
final class RecordOrderDeliveryAction
{
    public function __construct(private readonly PostLedgerEntryAction $post) {}

    public function handle(Order $order): ?SellerLedgerEntry
    {
        if ($this->collectedOnline($order)) {
            return $this->post->handle(
                sellerId: (int) $order->seller_id,
                type: LedgerEntryType::OrderEarning,
                direction: LedgerDirection::Credit,
                amountPaise: (int) $order->seller_payout_paise,
                orderId: (int) $order->id,
            );
        }

        return $this->post->handle(
            sellerId: (int) $order->seller_id,
            type: LedgerEntryType::CommissionDue,
            direction: LedgerDirection::Debit,
            amountPaise: (int) $order->grand_total_paise - (int) $order->seller_payout_paise,
            orderId: (int) $order->id,
        );
    }

    private function collectedOnline(Order $order): bool
    {
        $payment = $order->capturedPayment()->first();

        return $payment !== null && $payment->gateway !== OfflineGateway::KEY;
    }
}
