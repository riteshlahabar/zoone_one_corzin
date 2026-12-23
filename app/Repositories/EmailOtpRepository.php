<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\EmailOtpPurpose;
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
    public function latestUnconsumed(string $email, EmailOtpPurpose $purpose): ?EmailOtp
    {
        return EmailOtp::query()
            ->where('email', $this->normalise($email))
            ->where('purpose', $purpose->value)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();
    }

    public function supersede(string $email, EmailOtpPurpose $purpose): int
    {
        return EmailOtp::query()
            ->where('email', $this->normalise($email))
            ->where('purpose', $purpose->value)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => Carbon::now()]);
    }

    public function activeAccountFor(string $email, EmailOtpPurpose $purpose): ?User
    {
        return User::query()
            ->where('email', $this->normalise($email))
            // Role and active state are part of the query, never a check after
            // the fact, so no panel account can be mailed a storefront code
            // and no customer a seller one.
            ->whereIn('role', $purpose->signInRoles())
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
