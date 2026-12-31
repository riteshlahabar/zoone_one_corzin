<?php

declare(strict_types=1);

namespace Modules\Seller\Payout;

use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\Support\EarningsTotals;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * Earnings cut into IST calendar months.
 *
 * It exists because a month is a calendar question, not a query: the windows
 * are built here as IST calendar bounds and handed to the repository as plain
 * values. delivered_at holds an IST wall-clock reading (see App\Support\IstDate),
 * so the bounds stay in IST too — converting them to UTC shifted every month
 * 5½ hours early and filed a 20:00 delivery on the 30th under the next month.
 *
 * One aggregate query per month shown, each on the (seller_id, delivered_at) index — the price of being right about the
 * boundary, and the reason the breakdown is six months rather than sixty.
 */
final class MonthlyEarnings
{
    /** How many months the summary screen shows. */
    public const MONTHS_SHOWN = 6;

    public function __construct(
        private readonly OrderRepositoryContract $orders,
        private readonly BookingRepositoryContract $bookings,
        // Hotel stays, counted as the wallet credits them, by check-out day.
        private readonly LodgingBookingRepositoryContract $stays,
        // Table bookings, counted as the wallet credits them, by the credit's day.
        private readonly TableBookingRepositoryContract $tables,
    ) {}

    /** One month's earnings. 0 is the month in progress, 1 the one before it. */
    public function month(int $sellerId, int $monthsAgo = 0): EarningsTotals
    {
        $start = $this->startOfMonth($monthsAgo);

        return $this->orders->earningsTotals($sellerId, $start, $start->endOfMonth())
            ->plus($this->bookings->earningsTotals($sellerId, $start, $start->endOfMonth()))
            ->plus($this->stays->earningsTotals($sellerId, $start, $start->endOfMonth()))
            ->plus($this->tables->earningsTotals($sellerId, $start, $start->endOfMonth()));
    }

    /** Everything the store has ever delivered, with no window at all. */
    public function lifetime(int $sellerId): EarningsTotals
    {
        return $this->orders->earningsTotals($sellerId)
            ->plus($this->bookings->earningsTotals($sellerId))
            ->plus($this->stays->earningsTotals($sellerId))
            ->plus($this->tables->earningsTotals($sellerId));
    }

    /** "December 2026", in IST. */
    public function label(int $monthsAgo = 0): string
    {
        return $this->startOfMonth($monthsAgo)->format('F Y');
    }

    /**
     * The breakdown table: newest month first, every month in the window even
     * when it is empty, so a gap in trading reads as a gap rather than
     * vanishing from the list.
     *
     * @return list<array{label: string, totals: EarningsTotals}>
     */
    public function lastMonths(int $sellerId, int $count = self::MONTHS_SHOWN): array
    {
        $months = [];

        for ($monthsAgo = 0; $monthsAgo < max(1, $count); $monthsAgo++) {
            $months[] = [
                'label' => $this->label($monthsAgo),
                'totals' => $this->month($sellerId, $monthsAgo),
            ];
        }

        return $months;
    }

    private function startOfMonth(int $monthsAgo): CarbonImmutable
    {
        return IstDate::now()->startOfMonth()->subMonths(max(0, $monthsAgo));
    }
}
