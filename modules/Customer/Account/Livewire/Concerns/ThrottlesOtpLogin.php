<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Two separate ceilings for code login, because the two abuses are different.
 *
 *  - **Requesting** a code is throttled at 3 per address and IP per 10
 *    minutes. The thing being protected there is somebody else's inbox: an
 *    unthrottled Send button is a free mail bomb aimed at any address an
 *    attacker types, and it spends the platform's sending reputation doing it.
 *  - **Entering** a code is throttled at 10 per address and IP per 10 minutes.
 *    EmailOtp::MAX_ATTEMPTS already kills one code after five wrong guesses,
 *    but on its own that just means an attacker requests a new code and
 *    carries on. This is the wall that makes the guessing pointless, and it is
 *    why both exist.
 *
 * Keyed by address *and* IP, like ThrottlesCustomerLogin: an IP-only key lets
 * one shared office connection lock out a whole building, and an
 * address-only key lets a botnet lock a named victim out of their own account.
 */
trait ThrottlesOtpLogin
{
    private const REQUEST_LIMIT = 3;

    private const VERIFY_LIMIT = 10;

    private const DECAY_SECONDS = 600;

    protected function ensureCanRequestCode(): void
    {
        $this->guard($this->requestKey(), self::REQUEST_LIMIT, 'email');
    }

    protected function countCodeRequest(): void
    {
        RateLimiter::hit($this->requestKey(), self::DECAY_SECONDS);
    }

    protected function ensureCanEnterCode(): void
    {
        $this->guard($this->verifyKey(), self::VERIFY_LIMIT, 'code');
    }

    protected function countCodeEntry(): void
    {
        RateLimiter::hit($this->verifyKey(), self::DECAY_SECONDS);
    }

    /** Both ceilings lift together once a code actually opens the account. */
    protected function clearOtpThrottles(): void
    {
        RateLimiter::clear($this->requestKey());
        RateLimiter::clear($this->verifyKey());
    }

    private function guard(string $key, int $limit, string $field): void
    {
        if (! RateLimiter::tooManyAttempts($key, $limit)) {
            return;
        }

        $seconds = RateLimiter::availableIn($key);
        $minutes = (int) ceil($seconds / 60);

        $this->dispatch('crud-focus-invalid', field: $field);

        throw ValidationException::withMessages([
            $field => $minutes > 1
                ? "Too many attempts. Try again in about {$minutes} minutes."
                : "Too many attempts. Try again in {$seconds} seconds.",
        ]);
    }

    private function requestKey(): string
    {
        return 'otp-request:'.mb_strtolower(trim($this->email)).'|'.request()->ip();
    }

    private function verifyKey(): string
    {
        return 'otp-verify:'.mb_strtolower(trim($this->email)).'|'.request()->ip();
    }
}
