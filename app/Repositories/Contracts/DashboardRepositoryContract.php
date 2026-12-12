<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Support\Money;
use DateTimeInterface;

/** The admin dashboard's figures (point 60), all read from the database. */
interface DashboardRepositoryContract
{
    /** @return array<string, int> */
    public function vendorStats(): array;

    /** @return array<string, int> */
    public function catalogueStats(): array;

    /** @return array<string, int> Orders and bookings created in the period. */
    public function orderStats(DateTimeInterface $from, DateTimeInterface $to): array;

    /** @return array<string, mixed> */
    public function subscriptionStats(DateTimeInterface $from, DateTimeInterface $to): array;

    /** @return array<string, Money> */
    public function financeStats(DateTimeInterface $from, DateTimeInterface $to): array;
}
