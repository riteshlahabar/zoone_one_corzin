<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Ceilings for the seller login's emailed codes, the same as its WhatsApp ones:
 *
 *  - 3 sends per address and IP per 10 minutes;
 *  - 5 per address per hour from anywhere;
 *  - 10 per IP per hour across addresses.
 *
 * Entering a code: 10 per address and IP per 10 minutes, on top of the five
 * guesses each code allows. Every typed address counts, registered or not: the
 * screen says when one is not registered, and none may be checked in bulk.
 */
trait ThrottlesEmailCode
{
    private function throttleCodeSend(string $email): void
    {
        foreach ($this->sendLimits($email) as [$key, $limit, $decay]) {
            $this->countOrRefuse($key, $limit, $decay, 'email');
        }
    }

    private function throttleCodeEntry(string $email): void
    {
        $this->countOrRefuse($this->codeEntryKey($email), 10, 600, 'otp');
    }

    /** Seconds until this address may be sent a code again; 0 when it may now. */
    private function codeSendWaitSeconds(string $email): int
    {
        $wait = 0;

        foreach ($this->sendLimits($email) as [$key, $limit]) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                $wait = max($wait, RateLimiter::availableIn($key));
            }
        }

        return $wait;
    }

    /** Only this person's own ceilings lift on success; the hourly ones stay. */
    private function clearCodeThrottles(string $email): void
    {
        RateLimiter::clear($this->sendLimits($email)[0][0]);
        RateLimiter::clear($this->codeEntryKey($email));
    }

    /** @return list<array{0: string, 1: int, 2: int}> key, limit, decay seconds; narrowest first */
    private function sendLimits(string $email): array
    {
        $ip = (string) request()->ip();

        return [
            ['seller-email-otp-request:'.$email.'|'.$ip, 3, 600],
            ['seller-email-otp-address:'.$email, 5, 3600],
            ['seller-email-otp-ip:'.$ip, 10, 3600],
        ];
    }

    private function codeEntryKey(string $email): string
    {
        return 'seller-email-otp-verify:'.$email.'|'.request()->ip();
    }

    /** Counted before it is judged, so parallel requests cannot slip past together. */
    private function countOrRefuse(string $key, int $limit, int $decay, string $field): void
    {
        if (RateLimiter::hit($key, $decay) <= $limit) {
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
}
