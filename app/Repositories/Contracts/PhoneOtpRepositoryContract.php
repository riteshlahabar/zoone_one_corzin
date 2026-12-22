<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\PhoneOtp;
use App\Models\User;

/** Mobile sign-in codes, and the account lookup they need. */
interface PhoneOtpRepositoryContract
{
    /**
     * The one active customer with this 10-digit number, or null when there
     * is none, or more than one (the code could not say which to open).
     */
    public function soleActiveCustomerFor(string $phone): ?User;

    /** The customer the code was issued to, if still active and still on that number. */
    public function activeCustomer(int $userId, string $phone): ?User;

    public function latestUnconsumed(string $phone): ?PhoneOtp;

    /** Marks every open code for the number used, so a new one kills the old. */
    public function supersede(string $phone): int;

    public function pruneExpired(): int;
}
