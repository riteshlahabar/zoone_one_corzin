<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Enums\RefundRequestStatus;
use App\Models\Order;
use App\Models\RefundRequest;
use App\Repositories\Contracts\CustomerReturnRepositoryContract;
use App\Support\ReturnStreak;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class CustomerReturnRepository implements CustomerReturnRepositoryContract
{
    public function deliveredOutcomes(array $customerIds): Collection
    {
        $accepted = array_column(ReturnStreak::ACCEPTED, 'value');

        return Order::query()
            ->select(['id', 'customer_id', 'status', 'delivered_at'])
            ->withExists([
                // Several requests on one order are still one returned order.
                'refundRequests as return_accepted' => fn (Builder $q) => $q->whereIn('status', $accepted),
                'refundRequests as return_open' => fn (Builder $q) => $q->where('status', RefundRequestStatus::Pending->value),
            ])
            ->whereIn('customer_id', RefundRequest::query()
                ->select('customer_id')
                ->whereIn('customer_id', $customerIds)
                ->whereIn('status', $accepted))
            // Refunded is also reached from rejected and cancelled orders;
            // only an order that was delivered carries delivered_at.
            ->whereIn('status', [OrderStatus::Delivered->value, OrderStatus::Refunded->value])
            ->whereNotNull('delivered_at')
            ->orderByDesc('delivered_at')
            ->orderByDesc('id')
            ->toBase()
            ->get();
    }

    public function historyQuery(int $customerId): Builder
    {
        return RefundRequest::query()
            ->with(['order:id,order_number', 'order.lines:id,order_id,item_name,quantity', 'seller:id,store_name', 'lines.orderLine:id,item_name'])
            ->where('customer_id', $customerId)
            ->latest('id');
    }
}
