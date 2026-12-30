<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\ServiceWalkIn;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Places on service slots taken by customers without a booking. Every read is scoped to one store. */
interface ServiceWalkInRepositoryContract
{
    /**
     * Walk-ins that hold a place at some moment between the two, in the order
     * they were added.
     *
     * @return Collection<int, ServiceWalkIn>
     */
    public function holding(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): Collection;
}
