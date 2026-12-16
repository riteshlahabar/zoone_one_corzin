<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * The seller, category, customer and product reports. The seller and category
 * figures are delivered orders and completed bookings, dated by that day — the
 * rule settlement uses; the customer and product ones are orders only. $from and $to are
 * instants on the IST clock (see IstDate); null means all time.
 */
interface MarketplaceReportRepositoryContract
{
    /** Every store with its catalog size, delivered orders, completed bookings, GMV, commission and running plan. */
    public function sellerQuery(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): Builder;

    /** Every marketplace category with its orders, bookings, units, sales and commission in the window. */
    public function categoryQuery(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): Builder;

    /** @return array{stores: int, approved: int, onPlan: int, selling: int} */
    public function sellerTotals(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): array;

    /** Customers who received an order in the window, with spend and the stores they bought from. */
    public function customerQuery(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): Builder;

    /** @return array{customers: int, joined: int, buyers: int, repeat: int} */
    public function customerTotals(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): array;

    /** Items sold in the window, with units, revenue and commission. */
    public function itemQuery(?DateTimeInterface $from = null, ?DateTimeInterface $to = null, ?string $businessType = null): Builder;

    /** @return array{units: int, revenuePaise: int, commissionPaise: int, items: int} */
    public function itemTotals(?DateTimeInterface $from = null, ?DateTimeInterface $to = null, ?string $businessType = null): array;
}
