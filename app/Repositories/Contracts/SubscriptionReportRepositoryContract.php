<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use DateTimeInterface;
use Illuminate\Support\Collection;

/**
 * Subscription money. Revenue is a confirmed (active) subscription, dated by
 * the day an admin confirmed it — the day ZooneOne knew the money was in.
 */
interface SubscriptionReportRepositoryContract
{
    /** @return array{revenuePaise: int, couponDiscountPaise: int, sold: int, running: int, expiringSoon: int, pending: int} */
    public function totals(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): array;

    /** @return Collection<int, object{plan_name: string, sold: int, revenue: int}> per plan, biggest first */
    public function byPlan(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): Collection;

    /** @return Collection<int, object{decided_at: mixed, price_paise: int}> confirmed rows in the window */
    public function confirmedIn(DateTimeInterface $from, DateTimeInterface $to): Collection;
}
