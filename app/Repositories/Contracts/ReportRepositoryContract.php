<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Support\SalesTotals;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Marketplace reporting. Delivered orders only, everywhere — the same rule as
 * EarningsTotals and settlement, so a report can never disagree with what a
 * store was paid.
 *
 * $from and $to are instants, already in UTC: the caller owns the calendar,
 * because an IST day is not a UTC day. Both may be null for all time.
 */
interface ReportRepositoryContract
{
    /**
     * One row per store that delivered something in the window, carrying its
     * order count, GMV and commission as aggregates — so the breakdown is one
     * query however many stores it lists, and the kit can sort, paginate and
     * export it like any other table.
     */
    public function storeBreakdownQuery(
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?int $superCategoryId = null,
    ): Builder;

    /** The same window summed, for the report's own tiles. */
    public function totals(
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?int $superCategoryId = null,
    ): SalesTotals;

    /**
     * Orders a store is still working in this window — accepted through
     * dispatched. Not revenue, and not in the totals: it is there so an
     * operator reading a thin day knows whether it is thin or just unfinished.
     */
    public function inFlightCount(?int $superCategoryId = null): int;
}
