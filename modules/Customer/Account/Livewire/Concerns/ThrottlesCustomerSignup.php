<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * The storefront signup throttle, lifted from
 * modules/Seller/Auth/Livewire/Register.php so both front doors behave the
 * same: five new accounts per connection per hour.
 *
 * Keyed by IP alone, unlike the sign-in throttle in
 * ThrottlesCustomerLogin. A signup has no existing account to key on — an
 * attacker varies the email by definition, so an email-keyed limit here would
 * reset itself on every attempt and limit nothing.
 *
 * Counted on success alone, so the limit is "how many accounts may one
 * connection open", not "how many typos may one person make".
 */
trait ThrottlesCustomerSignup
{
    protected function ensureSignupNotThrottled(): void
    {
        if (! RateLimiter::tooManyAttempts($this->signupThrottleKey(), maxAttempts: 5)) {
            return;
        }

        $minutes = (int) ceil(RateLimiter::availableIn($this->signupThrottleKey()) / 60);

        $this->dispatch('crud-focus-invalid', field: 'email');

        throw ValidationException::withMessages([
            'email' => "Several accounts have already been created from here. Try again in {$minutes} minutes.",
        ]);
    }

    protected function countSignup(): void
    {
        RateLimiter::hit($this->signupThrottleKey(), decaySeconds: 3600);
    }

    protected function signupThrottleKey(): string
    {
        return 'customer-signup:'.request()->ip();
    }
}
