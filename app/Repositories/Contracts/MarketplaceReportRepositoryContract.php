<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * The seller, customer and product reports. Every money figure is delivered
 * orders only, dated by delivery — the rule settlement uses. $from and $to are
 * instants on the IST clock (see IstDate); null means all time.
 */
interface MarketplaceReportRepositoryContract
{
    /** Every store with its catalog size, delivered orders, GMV, commission and running plan. */
    public function sellerQuery(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): Builder;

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
