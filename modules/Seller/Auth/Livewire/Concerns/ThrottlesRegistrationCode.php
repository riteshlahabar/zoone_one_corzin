<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire\Concerns;

use App\WhatsApp\WhatsAppNumber;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Ceilings for the seller registration and sign-in codes, the same as the
 * customer ones and on the same limiter keys, so one number or one machine has
 * one budget of WhatsApp messages whichever screen asks:
 *
 *  - 3 sends per number and IP per 10 minutes;
 *  - 5 per number per hour from anywhere;
 *  - 10 per IP per hour across numbers.
 *
 * Entering a code: 10 per number and IP per 10 minutes, on top of the five
 * guesses each code allows.
 */
trait ThrottlesRegistrationCode
{
    private const CODE_DECAY = 600;

    private function ensureCanSendCode(): void
    {
        foreach ($this->sendLimits() as [$key, $limit]) {
            $this->guardCode($key, $limit, 'phone');
        }
    }

    private function countCodeSend(): void
    {
        foreach ($this->sendLimits() as [$key, , $decay]) {
            RateLimiter::hit($key, $decay);
        }
    }

    private function ensureCanEnterCode(): void
    {
        $this->guardCode($this->codeEntryKey(), 10, 'otp');
    }

    private function countCodeEntry(): void
    {
        RateLimiter::hit($this->codeEntryKey(), self::CODE_DECAY);
    }

    /** Seconds until this number may be sent a code again; 0 when it may now. */
    private function codeSendWaitSeconds(): int
    {
        $wait = 0;

        foreach ($this->sendLimits() as [$key, $limit]) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                $wait = max($wait, RateLimiter::availableIn($key));
            }
        }

        return $wait;
    }

    /** Only this person's own ceilings lift on success; the per-IP one stays. */
    private function clearCodeThrottles(): void
    {
        RateLimiter::clear($this->sendLimits()[0][0]);
        RateLimiter::clear($this->codeEntryKey());
    }

    /** @return list<array{0: string, 1: int, 2: int}> key, limit, decay seconds */
    private function sendLimits(): array
    {
        $phone = $this->codeThrottlePhone($this->phone);
        $ip = (string) request()->ip();

        return [
            ['phone-otp-request:'.$phone.'|'.$ip, 3, self::CODE_DECAY],
            ['phone-otp-number:'.$phone, 5, 3600],
            ['phone-otp-ip:'.$ip, 10, 3600],
        ];
    }

    private function codeEntryKey(): string
    {
        return 'phone-otp-verify:'.$this->codeThrottlePhone($this->sentTo).'|'.request()->ip();
    }

    /** Sends count against the number typed; entries against the number the code went to. */
    private function codeThrottlePhone(string $raw): string
    {
        return WhatsAppNumber::tenDigits($raw) ?? 'invalid';
    }

    private function guardCode(string $key, int $limit, string $field): void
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
