<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\OrderStatus;
use App\Enums\RefundReason;
use App\Enums\RefundRequestStatus;
use App\Models\Item;
use App\Models\Order;
use App\Models\RefundRequest;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Delivered orders with a chosen age and return result, on top of
 * BuildsAnOrder. The rows are written directly because the age is the point;
 * ReturnStreakSmokeTest walks one return through the real Actions as well.
 */
trait BuildsAReturnHistory
{
    use DrivesCustomerOrders;

    private Item $item;

    /** Null result: the customer never asked for a return. */
    private function deliveredDaysAgo(
        int $days,
        ?RefundRequestStatus $result,
        ?Seller $store = null,
        ?User $customer = null,
    ): Order {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $order->forceFill([
            'customer_id' => ($customer ?? $this->customer)->id,
            'seller_id' => ($store ?? $this->store)->id,
            'status' => $result === RefundRequestStatus::Approved ? OrderStatus::Refunded->value : OrderStatus::Delivered->value,
            'delivered_at' => Carbon::now()->subDays($days),
        ])->saveQuietly();

        if ($result !== null) {
            $request = new RefundRequest([
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'seller_id' => $order->seller_id,
                'reason' => RefundReason::SizeFit->value,
            ]);
            $request->forceFill(['status' => $result->value])->save();
        }

        return $order->refresh();
    }

    /** Accepted returns, the newest one delivered $newest days ago. */
    private function returnsInARow(int $count, int $newest = 10, ?Seller $store = null, ?User $customer = null): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->deliveredDaysAgo($newest + $i, RefundRequestStatus::Approved, $store, $customer);
        }
    }
}
