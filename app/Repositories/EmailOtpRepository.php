<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\UserRole;
use App\Models\EmailOtp;
use App\Models\User;
use App\Repositories\Contracts\EmailOtpRepositoryContract;
use Illuminate\Support\Carbon;

/**
 * Every query behind email code login. No raw SQL and no interpolation — the
 * address is always a bound parameter.
 */
final class EmailOtpRepository implements EmailOtpRepositoryContract
{
    public function latestUnconsumed(string $email): ?EmailOtp
    {
        return EmailOtp::query()
            ->where('email', $this->normalise($email))
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();
    }

    public function supersede(string $email): int
    {
        return EmailOtp::query()
            ->where('email', $this->normalise($email))
            ->whereNull('consumed_at')
            ->update(['consumed_at' => Carbon::now()]);
    }

    public function activeCustomerFor(string $email): ?User
    {
        return User::query()
            ->where('email', $this->normalise($email))
            // Role and active state are part of the query, never a check after
            // the fact, so no panel account can be mailed a storefront code.
            ->where('role', UserRole::Customer->value)
            ->where('is_active', true)
            ->first();
    }

    public function pruneExpired(): int
    {
        return EmailOtp::query()
            ->where('expires_at', '<', Carbon::now())
            ->delete();
    }

    /**
     * The users table collation is utf8mb4_bin, so an address stored lowercase
     * by CustomerRegistrationData is only found by a lowercase lookup. Codes
     * are keyed the same way for the same reason.
     */
    private function normalise(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
