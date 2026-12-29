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
 *    It is also throttled at 10 per IP per hour across addresses, as for
 *    mobile numbers: the screen says when an address is not registered, so
 *    every typed address counts and none can be checked in bulk.
 *  - **Entering** a code is throttled at 10 per address and IP per 10 minutes.
 *    EmailOtp::MAX_ATTEMPTS already kills one code after five wrong guesses,
 *    but on its own that just means an attacker requests a new code and
 *    carries on. This is the wall that makes the guessing pointless, and it is
 *    why both exist.
 *
 * The other two are keyed by address *and* IP: a tight IP-only key lets one
 * shared office connection lock out a whole building, and an address-only key
 * lets a botnet lock a named victim out of their own account.
 */
trait ThrottlesOtpLogin
{
    private const VERIFY_LIMIT = 10;

    private const DECAY_SECONDS = 600;

    /** Counted before it is judged, so parallel requests cannot slip past together. */
    protected function throttleCodeRequest(): void
    {
        foreach ($this->requestLimits() as [$key, $limit, $decay]) {
            if (RateLimiter::hit($key, $decay) > $limit) {
                $this->refuseTooMany($key, 'email');
            }
        }
    }

    protected function ensureCanEnterCode(): void
    {
        if (RateLimiter::tooManyAttempts($this->verifyKey(), self::VERIFY_LIMIT)) {
            $this->refuseTooMany($this->verifyKey(), 'code');
        }
    }

    protected function countCodeEntry(): void
    {
        RateLimiter::hit($this->verifyKey(), self::DECAY_SECONDS);
    }

    /** Only this person's own ceilings lift on success; the per-IP one stays. */
    protected function clearOtpThrottles(): void
    {
        RateLimiter::clear($this->requestLimits()[0][0]);
        RateLimiter::clear($this->verifyKey());
    }

    private function refuseTooMany(string $key, string $field): never
    {
        $seconds = RateLimiter::availableIn($key);
        $minutes = (int) ceil($seconds / 60);

        $this->dispatch('crud-focus-invalid', field: $field);

        throw ValidationException::withMessages([
            $field => $minutes > 1
                ? "Too many attempts. Try again in about {$minutes} minutes."
                : "Too many attempts. Try again in {$seconds} seconds.",
        ]);
    }

    /** @return list<array{0: string, 1: int, 2: int}> key, limit, decay seconds; narrowest first */
    private function requestLimits(): array
    {
        $ip = (string) request()->ip();

        return [
            ['otp-request:'.mb_strtolower(trim($this->email)).'|'.$ip, 3, self::DECAY_SECONDS],
            ['otp-ip:'.$ip, 10, 3600],
        ];
    }

    private function verifyKey(): string
    {
        return 'otp-verify:'.mb_strtolower(trim($this->email)).'|'.request()->ip();
    }
}
