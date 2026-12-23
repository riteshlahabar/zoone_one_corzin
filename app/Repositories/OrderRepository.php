<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\EarningsTotals;
use App\Support\RefundWindow;
use App\Support\StoreAddress;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class OrderRepository implements OrderRepositoryContract
{
    /** What an order line needs to draw its thumbnail (ItemPhotoUrl::forItem), and nothing else. */
    private const LINE_PHOTOS = ['lines', 'lines.item:id,parent_item_id,image_path,return_policy', 'lines.item.parent:id,image_path'];

    public function query(): Builder
    {
        return Order::query()
            ->withShown(['shown_commission' => NetOfRefunds::column(NetOfRefunds::COMMISSION_TOTAL)])
            ->with([
                'seller:id,seller_account_id,is_published,store_name',
                'customer:id,name,phone',
            ])
            // The admin list shows a line count per row, and it is this
            // query's only caller: counted here it is one aggregate, counted
            // in the view it is one query per row.
            ->withCount('lines')
            ->selectRaw(NetOfRefunds::LIST_COLUMNS);
    }

    public function find(int $id): ?Order
    {
        return Order::query()->find($id);
    }

    public function findForDetail(int $id): ?Order
    {
        return Order::query()
            ->with([
                'seller:id,seller_account_id,is_published,store_name,phone,city',
                'customer:id,name,email,phone',
                'lines',
                'statusChangedBy:id,name',
                // Every attempt, failures included: the admin detail screen is
                // where a disputed payment is reconciled, and the refund button
                // needs the captured one without a second query for it.
                'payments',
                // Whether this order has already been settled. Null is the
                // normal case, so it is a null check on a loaded relation
                // rather than a query the screen runs every time.
                'payoutLine:id,payout_id,order_id',
                'refundRequests.lines',
            ])
            ->find($id);
    }

    public function findForSeller(int $id, int $sellerId): ?Order
    {
        return Order::query()
            ->with(['customer:id,name,phone', 'lines', 'refundRequests.lines'])
            ->forSeller($sellerId)
            ->whereKey($id)
            ->first();
    }

    public function findForCustomer(int $id, int $customerId): ?Order
    {
        return Order::query()
            ->with(['seller:id,seller_account_id,is_published,store_name,phone,'.StoreAddress::COLUMNS, ...self::LINE_PHOTOS, 'statusEvents', 'refundRequests.lines'])
            ->forCustomer($customerId)
            ->whereKey($id)
            ->first();
    }

    public function ofCheckout(string $reference, int $customerId): Collection
    {
        return Order::query()->forCustomer($customerId)->where('checkout_reference', $reference)->orderBy('id')->get();
    }

    public function historyQuery(int $customerId): Builder
    {
        return Order::query()
            ->with(['seller:id,seller_account_id,is_published,store_name,slug'])
            ->withCount('lines')
            ->selectRaw(NetOfRefunds::LIST_COLUMNS)
            ->forCustomer($customerId)
            ->orderByDesc('id');
    }

    public function withPhotos(Builder $orders): Builder
    {
        return $orders->with([
            ...self::LINE_PHOTOS,
            'seller:id,seller_account_id,is_published,store_name,slug,logo_path',
            'reviews:id,order_id,item_id,rating',
        ]);
    }

    public function queueQuery(int $sellerId): Builder
    {
        return Order::query()
            ->with(['customer:id,name,phone'])
            ->forSeller($sellerId)
            ->whereIn('status', [
                OrderStatus::Placed->value,
                OrderStatus::Accepted->value,
                OrderStatus::Preparing->value,
                OrderStatus::Ready->value,
                OrderStatus::Dispatched->value,
            ])
            ->orderBy('placed_at');
    }

    /** Waiting on this store to accept or reject. Oldest first: it is a queue. */
    public function incomingQuery(int $sellerId): Builder
    {
        return $this->sellerQuery($sellerId)
            ->awaitingSeller()
            ->orderBy('placed_at');
    }

    /** Accepted through dispatched — what the store still owes a customer. */
    public function activeQuery(int $sellerId): Builder
    {
        return $this->sellerQuery($sellerId)
            ->live()
            ->orderBy('placed_at');
    }

    /**
     * Finished, one way or another. Newest first, because this is a history
     * screen rather than a queue.
     */
    public function settledQuery(int $sellerId): Builder
    {
        return $this->sellerQuery($sellerId)
            ->whereIn('status', OrderStatus::settledValues())
            ->selectRaw(NetOfRefunds::LIST_COLUMNS)
            ->orderByDesc('placed_at');
    }

    /**
     * The earnings statement's rows: this store's delivered orders, newest
     * delivery first, with the line count the list shows.
     */
    public function earningsQuery(int $sellerId): Builder
    {
        return Order::query()
            ->with(['customer:id,name'])
            ->withCount('lines')
            ->selectRaw(NetOfRefunds::LIST_COLUMNS)
            ->forSeller($sellerId)
            ->payoutEligible()
            ->orderByDesc('delivered_at');
    }

    /**
     * One aggregate trip for a period, over the (seller_id, delivered_at)
     * index. The select list is a fixed string with nothing interpolated into
     * it; the two bounds are bound parameters like any other where.
     */
    public function earningsTotals(
        int $sellerId,
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
    ): EarningsTotals {
        $row = Order::query()
            ->forSeller($sellerId)
            ->earned($from, $to)
            ->selectRaw(
                'count(*) as orders_count, '
                // Rupee columns summed exactly, returned as paise for EarningsTotals.
                // A refunded product is in none of them.
                .'round(coalesce(sum('.NetOfRefunds::SALE.'), 0) * 100) as gross_paise, '
                .'round(coalesce(sum('.NetOfRefunds::COMMISSION_TOTAL.'), 0) * 100) as commission_paise, '
                .'round(coalesce(sum(delivery_fee), 0) * 100) as delivery_paise, '
                .'round(coalesce(sum('.NetOfRefunds::SELLER_PAYOUT.'), 0) * 100) as net_paise'
            )
            ->first();

        return EarningsTotals::fromAggregate($row);
    }

    /**
     * Over the (seller_id, delivered_at) index. whereDoesntHave is the query
     * half of the once-only rule; payout_lines.order_id being unique is the
     * other half, and it is the one that holds under a concurrent run.
     */
    public function unsettledDeliveredQuery(
        int $sellerId,
        DateTimeInterface $from,
        DateTimeInterface $to,
    ): Builder {
        return Order::query()
            // A settlement is net of refunded products (Order::netPayout).
            ->with(['lines', 'refundRequests.lines'])
            ->forSeller($sellerId)
            ->payoutEligible()
            ->creditedToWallet()
            ->where('delivered_at', '>=', $from)
            ->where('delivered_at', '<=', $to)
            ->whereDoesntHave('payoutLine')
            // Money still inside the return window is not the store's yet.
            ->clearOfReturnWindow((new RefundWindow)->deliveredBefore())
            ->orderBy('delivered_at');
    }

    public function countsByStatus(): array
    {
        $counts = Order::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $all = [];

        foreach (OrderStatus::cases() as $status) {
            $all[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $all;
    }

    public function awaitingSellerCount(int $sellerId): int
    {
        return Order::query()->forSeller($sellerId)->awaitingSeller()->count();
    }

    public function existsForSeller(int $sellerId): bool
    {
        return Order::query()->forSeller($sellerId)->exists();
    }

    public function liveCountForSeller(int $sellerId): int
    {
        return Order::query()->forSeller($sellerId)->live()->count();
    }

    /**
     * An order that never reached placed has no placed_at: it is the
     * customer's abandoned checkout, not the store's business.
     */
    public function recentForSeller(int $sellerId, int $limit = 5): Collection
    {
        return Order::query()
            ->with(['customer:id,name'])
            ->forSeller($sellerId)
            ->whereNotNull('placed_at')
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function placedCountForSeller(int $sellerId, DateTimeInterface $from, DateTimeInterface $to): int
    {
        return Order::query()
            ->forSeller($sellerId)
            ->where('placed_at', '>=', $from)
            ->where('placed_at', '<=', $to)
            ->count();
    }

    /**
     * The one scoped starting point the three seller queues share, so the
     * where clause that keeps stores apart is written once.
     */
    private function sellerQuery(int $sellerId): Builder
    {
        return Order::query()
            ->with(['customer:id,name,phone'])
            ->withCount('lines')
            ->forSeller($sellerId);
    }
}
