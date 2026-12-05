<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * The storefront sign-in throttle, lifted from
 * modules/Seller/Auth/Livewire/Login.php so both front doors behave the same:
 * five attempts per email and IP, then a countdown.
 *
 * Keyed by email *and* IP rather than IP alone — an IP-only key lets one
 * shared office connection lock everybody out, and an email-only key lets a
 * botnet lock a named victim out at will.
 */
trait ThrottlesCustomerLogin
{
    protected function ensureNotThrottled(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), maxAttempts: 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        $this->dispatch('crud-focus-invalid', field: 'email');

        throw ValidationException::withMessages([
            'email' => "Too many attempts. Try again in {$seconds} seconds.",
        ]);
    }

    protected function throttleKey(): string
    {
        return 'customer-login:'.mb_strtolower($this->email).'|'.request()->ip();
    }
}
