<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\CommissionStage;
use App\Models\CommissionEntry;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Orders and service bookings read as one list of sales (point 79). What is
 * earned is App\Models\Concerns\EarnsCommission's rule, not restated here.
 */
interface CommissionLedgerRepositoryContract
{
    /**
     * One row per order or booking in a stage. Earned rows are dated by delivery
     * or completion, the others by the day they were placed. A row that earned
     * nothing carries no commission and no payout.
     *
     * @return Builder<CommissionEntry>
     */
    public function entries(
        CommissionStage $stage,
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?string $businessType = null,
    ): Builder;

    /**
     * What each store earned in the window, to join on `earned_seller_id`:
     * delivered_count, booked_count, gmv_rupees, commission_rupees, payout_rupees.
     */
    public function earnedPerStore(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): QueryBuilder;

    /**
     * What each marketplace category sold in the window, to join on `root_id`:
     * orders_count, bookings_count, units, sales, commission. Sales are after
     * discounts and without delivery or visit fees, which no category earns.
     */
    public function earnedPerCategory(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): QueryBuilder;
}
