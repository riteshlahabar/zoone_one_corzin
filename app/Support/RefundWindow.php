<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;

/**
 * How long after delivery a customer may still ask for a refund. One place,
 * read by the customer screen (to show the button) and RequestRefundAction
 * (to refuse), so the two can never disagree. Days come from config/refunds.php.
 */
final class RefundWindow
{
    public function days(): int
    {
        return max(0, (int) config('refunds.window_days', 2));
    }

    /** Orders delivered on or before this moment are past today's window. */
    public function deliveredBefore(): CarbonImmutable
    {
        return IstDate::now()->subDays($this->days());
    }

    /** Null for an order that has not been delivered. */
    public function closesAt(Order $order): ?CarbonImmutable
    {
        if ($order->delivered_at === null) {
            return null;
        }

        return CarbonImmutable::instance($order->delivered_at)->addDays($this->days());
    }

    public function isOpen(Order $order): bool
    {
        $closes = $this->closesAt($order);

        return $order->status === OrderStatus::Delivered
            && $closes !== null
            && IstDate::now()->lessThan($closes);
    }
}
