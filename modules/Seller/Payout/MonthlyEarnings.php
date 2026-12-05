<?php

declare(strict_types=1);

namespace Modules\Seller\Payout;

use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\EarningsTotals;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * Earnings cut into IST calendar months.
 *
 * It exists because a month is a calendar question, not a query: delivered_at
 * is stored in UTC, and midnight on the 1st in Kolkata is 18:30 on the last of
 * the previous month in UTC. Grouping by a SQL month function would therefore
 * file the first five and a half hours of every month under the wrong one.
 *
 * So the windows are built here, in IST, converted to UTC instants, and handed
 * to the repository as plain bounds. One aggregate query per month shown, each
 * on the (seller_id, delivered_at) index — the price of being right about the
 * boundary, and the reason the breakdown is six months rather than sixty.
 */
final class MonthlyEarnings
{
    /** How many months the summary screen shows. */
    public const MONTHS_SHOWN = 6;

    public function __construct(private readonly OrderRepositoryContract $orders) {}

    /** One month's earnings. 0 is the month in progress, 1 the one before it. */
    public function month(int $sellerId, int $monthsAgo = 0): EarningsTotals
    {
        $start = $this->startOfMonth($monthsAgo);

        return $this->orders->earningsTotals(
            $sellerId,
            $start->utc(),
            $start->endOfMonth()->utc(),
        );
    }

    /** Everything the store has ever delivered, with no window at all. */
    public function lifetime(int $sellerId): EarningsTotals
    {
        return $this->orders->earningsTotals($sellerId);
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
