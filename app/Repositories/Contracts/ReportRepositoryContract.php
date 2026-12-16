<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Support\SalesTotals;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Marketplace reporting. Delivered orders and completed bookings only,
 * everywhere — the same rule as EarningsTotals and settlement, so a report can never disagree with what a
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
        ?string $businessType = null,
    ): Builder;

    /**
     * Delivered orders in the window, one row each, with their store — the
     * commission report's ledger.
     */
    public function deliveredOrderQuery(
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?string $businessType = null,
    ): Builder;

    /**
     * The bare figures of every delivered order and completed booking in a
     * bounded window, for the overview chart to bucket by IST day.
     *
     * @return Collection<int, object{delivered_at: mixed, grand_total_paise: int, commission_total_paise: int}>
     */
    public function deliveredFigures(DateTimeInterface $from, DateTimeInterface $to): Collection;

    /** The delivered orders of the window summed, for the report's own tiles. */
    public function totals(
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?string $businessType = null,
    ): SalesTotals;

    /**
     * The bookings completed in the window, summed. Add them to totals() with
     * plus() for what the marketplace earned; a cancelled or declined booking
     * is not in it.
     */
    public function bookingTotals(
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?string $businessType = null,
    ): SalesTotals;

    /**
     * Orders a store is still working in this window — accepted through
     * dispatched. Not revenue, and not in the totals: it is there so an
     * operator reading a thin day knows whether it is thin or just unfinished.
     */
    public function inFlightCount(?string $businessType = null): int;
}
