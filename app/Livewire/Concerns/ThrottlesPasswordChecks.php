<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Caps how often a signed-in account may guess its own current password.
 *
 * The password-change and "sign out other devices" forms check
 * `current_password`. Without a cap, someone holding a stolen session could
 * try passwords there as fast as Livewire answers and learn the real one.
 * Five wrong answers lock the check for a minute; a right one clears the count.
 */
trait ThrottlesPasswordChecks
{
    private const PASSWORD_CHECK_ATTEMPTS = 5;

    private const PASSWORD_CHECK_DECAY_SECONDS = 60;

    /**
     * Runs $validate. A failure on $field counts as a wrong password.
     *
     * @template T
     *
     * @param  Closure(): T  $validate
     * @return T
     */
    protected function checkingCurrentPassword(string $field, Closure $validate): mixed
    {
        $key = 'password-check:'.(int) Auth::id();

        if (RateLimiter::tooManyAttempts($key, self::PASSWORD_CHECK_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                $field => "Too many wrong passwords. Try again in {$seconds} seconds.",
            ]);
        }

        try {
            $result = $validate();
        } catch (ValidationException $e) {
            if (array_key_exists($field, $e->errors())) {
                RateLimiter::hit($key, self::PASSWORD_CHECK_DECAY_SECONDS);
            }

            throw $e;
        }

        RateLimiter::clear($key);

        return $result;
    }
}
