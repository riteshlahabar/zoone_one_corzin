<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\EarningsTotals;
use App\Support\IstDate;
use Illuminate\Database\Eloquent\Collection;

/**
 * Every number and list the seller dashboard shows, each read from a
 * repository. It composes queries; it writes nothing and decides nothing.
 *
 * Day and month windows are built on the IST wall clock that placed_at and
 * delivered_at are written in (see App\Support\IstDate), so "today" is the
 * seller's today and not a UTC one shifted by 5½ hours.
 *
 * Earnings are delivered orders only — OrderStatus::isPayoutEligible() — read
 * from the snapshot columns via OrderRepository::earningsTotals(), the same
 * aggregate the Earnings screens use.
 */
final class DashboardFigures
{
    /** At or below this many units an item is shown as running low. */
    public const LOW_STOCK_AT = 5;

    public const LOW_STOCK_SHOWN = 6;

    public const RECENT_ORDERS_SHOWN = 5;

    public function __construct(
        private readonly OrderRepositoryContract $orders,
        private readonly ItemRepositoryContract $items,
        private readonly BookingRepositoryContract $bookings,
    ) {}

    /**
     * The figures that move while the screen is open, polled by LiveCounts.
     *
     * @return array{waiting: int, inProgress: int, todayOrders: int, today: EarningsTotals}
     */
    public function live(int $sellerId): array
    {
        $start = IstDate::today();
        $end = $start->endOfDay();

        return [
            'waiting' => $this->orders->awaitingSellerCount($sellerId),
            'inProgress' => $this->orders->liveCountForSeller($sellerId),
            'todayOrders' => $this->orders->placedCountForSeller($sellerId, $start, $end),
            'today' => $this->orders->earningsTotals($sellerId, $start, $end)
                ->plus($this->bookings->earningsTotals($sellerId, $start, $end)),
        ];
    }

    /** The IST calendar month in progress. */
    public function thisMonth(int $sellerId): EarningsTotals
    {
        $start = IstDate::today()->startOfMonth();

        return $this->orders->earningsTotals($sellerId, $start, $start->endOfMonth())
            ->plus($this->bookings->earningsTotals($sellerId, $start, $start->endOfMonth()));
    }

    /** @return array{onSale: int, catalogSize: int} */
    public function catalog(int $sellerId): array
    {
        return [
            'onSale' => $this->items->sellableCountForSeller($sellerId),
            'catalogSize' => $this->items->countForSeller($sellerId),
        ];
    }

    public function recentOrders(int $sellerId): Collection
    {
        return $this->orders->recentForSeller($sellerId, self::RECENT_ORDERS_SHOWN);
    }

    public function lowStock(int $sellerId): Collection
    {
        return $this->items->lowStockForSeller($sellerId, self::LOW_STOCK_AT, self::LOW_STOCK_SHOWN);
    }
}
