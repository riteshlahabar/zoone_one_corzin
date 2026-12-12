<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SellerLedgerEntry;
use App\Payment\Contracts\PaymentGateway;
use App\Support\IstDate;
use App\Support\RefundWindow;

/**
 * Posts a delivered order to the store's wallet. Called by DeliverOrderAction
 * in the same transaction as the status move.
 *
 * Who holds the customer's money decides the entry:
 *   - Online (a captured payment through a real gateway): ZooneOne holds it,
 *     so the store is credited its snapshot payout (seller_payout_paise) —
 *     ON HOLD until delivered_at + the return window. ReleaseHeldEarningsAction
 *     frees it later; a refund inside the window reverses it.
 *   - COD / offline (no captured payment, or the offline driver): the store
 *     collected grand_total in cash, so it is debited ZooneOne's share —
 *     grand_total − seller_payout, i.e. the commission snapshot. Never held.
 *
 * Amounts come only from the order's snapshot columns, as settlement does.
 */
final class RecordOrderDeliveryAction
{
    public function __construct(
        private readonly PostLedgerEntryAction $post,
        private readonly RefundWindow $window,
        private readonly PaymentGateway $gateway,
    ) {}

    public function handle(Order $order): ?SellerLedgerEntry
    {
        // Requirement 7.2: the COD cash was collected on delivery.
        Payment::query()->where('order_id', $order->id)->where('gateway', Payment::COD)
            ->where('status', PaymentStatus::Created->value)
            ->update(['status' => PaymentStatus::Paid->value, 'paid_at' => IstDate::now()]);

        $payment = $this->onlinePayment($order);

        if ($payment !== null) {
            return $this->postHeldEarning($order, $payment);
        }

        return $this->post->handle(
            sellerId: (int) $order->seller_id,
            type: LedgerEntryType::CommissionDue,
            direction: LedgerDirection::Debit,
            amountPaise: (int) $order->grand_total_paise - (int) $order->seller_payout_paise,
            orderId: (int) $order->id,
        );
    }

    private function postHeldEarning(Order $order, Payment $payment): ?SellerLedgerEntry
    {
        $days = $this->window->days();
        // A zero-day window means no returns, so there is nothing to wait for.
        $releaseAt = $days > 0 ? $this->window->closesAt($order) : null;

        $entry = $this->post->handle(
            sellerId: (int) $order->seller_id,
            type: LedgerEntryType::OrderEarning,
            direction: LedgerDirection::Credit,
            amountPaise: (int) $order->seller_payout_paise,
            orderId: (int) $order->id,
            releaseAt: $releaseAt,
            holdDays: $days,
        );

        // Route seam: a no-op until stores have provider accounts.
        if ($entry !== null && $entry->wasRecentlyCreated && $releaseAt !== null) {
            $this->gateway->holdSellerShare($payment, (int) $entry->amount_paise, $releaseAt);
        }

        return $entry;
    }

    private function onlinePayment(Order $order): ?Payment
    {
        $payment = $order->capturedPayment()->first();

        return $payment !== null && $payment->isOnline() ? $payment : null;
    }
}
