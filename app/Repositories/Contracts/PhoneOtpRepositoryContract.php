<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\PhoneOtpPurpose;
use App\Models\PhoneOtp;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/** Mobile codes (sign-in and sign-up), and the account lookup they need. */
interface PhoneOtpRepositoryContract
{
    /**
     * Accounts (active or switched off) with this 10-digit number that a code
     * of this purpose may sign in; a few at most, as the caller only needs
     * none, one or more than one.
     *
     * @return Collection<int, User>
     */
    public function accountsWithPhone(string $phone, PhoneOtpPurpose $purpose): Collection;

    /** The account the code was issued to, if still active, on that number and in a role the purpose allows. */
    public function activeAccount(int $userId, string $phone, PhoneOtpPurpose $purpose): ?User;

    public function latestUnconsumed(string $phone, PhoneOtpPurpose $purpose): ?PhoneOtp;

    /** Marks every open code of this purpose for the number used, so a new one kills the old. */
    public function supersede(string $phone, PhoneOtpPurpose $purpose): int;

    public function pruneExpired(): int;
}
