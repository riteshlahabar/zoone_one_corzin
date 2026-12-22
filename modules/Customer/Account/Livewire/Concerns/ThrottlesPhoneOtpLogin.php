<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire\Concerns;

use App\WhatsApp\WhatsAppNumber;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Ceilings for mobile code sign-in. Every code costs a WhatsApp message from
 * the business number, and too many messages get that number blocked, so
 * requesting is held tighter than for email:
 *
 *  - 3 requests per number and IP per 10 minutes (one person retrying);
 *  - 5 per number per hour from anywhere (a botnet aiming at one victim);
 *  - 10 per IP per hour across numbers (one machine spraying many numbers).
 *
 * Entering a code: 10 per number and IP per 10 minutes, on top of the five
 * guesses each code allows. The two walls together make guessing pointless.
 */
trait ThrottlesPhoneOtpLogin
{
    private const PHONE_DECAY = 600;

    protected function ensureCanRequestPhoneCode(): void
    {
        foreach ($this->requestLimits() as [$key, $limit]) {
            $this->guardPhone($key, $limit, 'phone');
        }
    }

    protected function countPhoneCodeRequest(): void
    {
        foreach ($this->requestLimits() as [$key, , $decay]) {
            RateLimiter::hit($key, $decay);
        }
    }

    protected function ensureCanEnterPhoneCode(): void
    {
        $this->guardPhone($this->phoneVerifyKey(), 10, 'code');
    }

    protected function countPhoneCodeEntry(): void
    {
        RateLimiter::hit($this->phoneVerifyKey(), self::PHONE_DECAY);
    }

    /** Seconds until this number may ask for a code again; 0 when it may now. */
    protected function phoneCodeWaitSeconds(): int
    {
        $wait = 0;

        foreach ($this->requestLimits() as [$key, $limit]) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                $wait = max($wait, RateLimiter::availableIn($key));
            }
        }

        return $wait;
    }

    /** Only this person's own ceilings lift on success; the per-IP one stays. */
    protected function clearPhoneOtpThrottles(): void
    {
        RateLimiter::clear($this->requestLimits()[0][0]);
        RateLimiter::clear($this->phoneVerifyKey());
    }

    /** @return list<array{0: string, 1: int, 2: int}> key, limit, decay seconds */
    private function requestLimits(): array
    {
        $phone = $this->throttlePhone();
        $ip = (string) request()->ip();

        return [
            ['phone-otp-request:'.$phone.'|'.$ip, 3, self::PHONE_DECAY],
            ['phone-otp-number:'.$phone, 5, 3600],
            ['phone-otp-ip:'.$ip, 10, 3600],
        ];
    }

    private function phoneVerifyKey(): string
    {
        return 'phone-otp-verify:'.$this->throttlePhone().'|'.request()->ip();
    }

    private function throttlePhone(): string
    {
        return WhatsAppNumber::tenDigits($this->phone) ?? 'invalid';
    }

    private function guardPhone(string $key, int $limit, string $field): void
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
}
