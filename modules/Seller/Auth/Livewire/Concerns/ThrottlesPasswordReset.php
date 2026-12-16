<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Hourly ceilings on asking for a reset code and on entering one, each counted
 * per email address and, separately, per connection.
 *
 * The address limit protects one inbox and one account however many connections
 * are used; the connection limit stops one visitor working through a list of
 * addresses. Both count typed addresses, registered or not, so being refused
 * says nothing about whether an account exists.
 */
trait ThrottlesPasswordReset
{
    private const REQUESTS_PER_EMAIL = 5;

    private const REQUESTS_PER_IP = 20;

    private const ENTRIES_PER_EMAIL = 10;

    private const ENTRIES_PER_IP = 40;

    private function throttleCodeRequest(string $email): void
    {
        $this->countOrRefuse('seller-reset-request-ip:'.request()->ip(), self::REQUESTS_PER_IP, 'email');
        $this->countOrRefuse('seller-reset-request:'.$email, self::REQUESTS_PER_EMAIL, 'email');
    }

    private function throttleCodeEntry(string $email): void
    {
        $this->countOrRefuse('seller-reset-entry-ip:'.request()->ip(), self::ENTRIES_PER_IP, 'code');
        $this->countOrRefuse('seller-reset-entry:'.$email, self::ENTRIES_PER_EMAIL, 'code');
    }

    /** Counted before it is judged, so parallel requests cannot slip past together. */
    private function countOrRefuse(string $key, int $limit, string $field): void
    {
        if (RateLimiter::hit($key, decaySeconds: 3600) <= $limit) {
            return;
        }

        $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

        $this->dispatch('crud-focus-invalid', field: $field);

        throw ValidationException::withMessages([
            $field => "Too many attempts. Try again in {$minutes} ".($minutes === 1 ? 'minute.' : 'minutes.'),
        ]);
    }
}
