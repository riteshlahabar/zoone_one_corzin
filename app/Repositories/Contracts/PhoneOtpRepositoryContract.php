<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\PhoneOtp;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/** Mobile sign-in codes, and the account lookup they need. */
interface PhoneOtpRepositoryContract
{
    /**
     * Customers (active or switched off) with this 10-digit number; a few at
     * most, as the caller only needs none, one or more than one.
     *
     * @return Collection<int, User>
     */
    public function customersWithPhone(string $phone): Collection;

    /** The customer the code was issued to, if still active and still on that number. */
    public function activeCustomer(int $userId, string $phone): ?User;

    public function latestUnconsumed(string $phone): ?PhoneOtp;

    /** Marks every open code for the number used, so a new one kills the old. */
    public function supersede(string $phone): int;

    public function pruneExpired(): int;
}
