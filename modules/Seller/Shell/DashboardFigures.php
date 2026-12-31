<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\Support\EarningsTotals;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;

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

    public const RECENT_SHOWN = 5;

    public function __construct(
        private readonly OrderRepositoryContract $orders,
        private readonly ItemRepositoryContract $items,
        private readonly BookingRepositoryContract $bookings,
        private readonly LodgingBookingRepositoryContract $stays,
        private readonly TableBookingRepositoryContract $tables,
    ) {}

    /**
     * The figures that move while the screen is open, polled by LiveCounts.
     *
     * @return array{waiting: int, inProgress: int, todayOrders: int, today: EarningsTotals}
     */
    public function live(int $sellerId): array
    {
        [$start, $end] = $this->today();

        return [
            'waiting' => $this->orders->awaitingSellerCount($sellerId),
            'inProgress' => $this->orders->liveCountForSeller($sellerId),
            'todayOrders' => $this->orders->placedCountForSeller($sellerId, $start, $end),
            'today' => $this->earned($sellerId, $start, $end),
        ];
    }

    /**
     * The same four tiles for a store that takes bookings.
     *
     * @return array{waiting: int, inProgress: int, todayBookings: int, today: EarningsTotals}
     */
    public function liveBookings(int $sellerId): array
    {
        [$start, $end] = $this->today();
        $counts = $this->bookings->sellerCounts($sellerId);

        return [
            'waiting' => $counts['incoming'],
            'inProgress' => $counts['upcoming'] + $counts['active'],
            'todayBookings' => $this->bookings->appointmentCountForSeller($sellerId, $start, $end),
            'today' => $this->earned($sellerId, $start, $end),
        ];
    }

    /** The IST calendar month in progress. */
    public function thisMonth(int $sellerId): EarningsTotals
    {
        $start = IstDate::today()->startOfMonth();

        return $this->earned($sellerId, $start, $start->endOfMonth());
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
        return $this->orders->recentForSeller($sellerId, self::RECENT_SHOWN);
    }

    public function recentBookings(int $sellerId): BaseCollection
    {
        return $this->bookings->recentForSeller($sellerId, self::RECENT_SHOWN);
    }

    public function lowStock(int $sellerId): Collection
    {
        return $this->items->lowStockForSeller($sellerId, self::LOW_STOCK_AT, self::LOW_STOCK_SHOWN);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function today(): array
    {
        $start = IstDate::today();

        return [$start, $start->endOfDay()];
    }

    /** Delivered orders, completed bookings, and stays (by check-out day) and table bookings (by credit day) on the wallet, of one window, together. */
    private function earned(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): EarningsTotals
    {
        return $this->orders->earningsTotals($sellerId, $from, $to)
            ->plus($this->bookings->earningsTotals($sellerId, $from, $to))
            ->plus($this->stays->earningsTotals($sellerId, $from, $to))
            ->plus($this->tables->earningsTotals($sellerId, $from, $to));
    }
}
