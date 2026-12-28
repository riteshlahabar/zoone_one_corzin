<?php

declare(strict_types=1);

namespace App\Actions\Cart\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * One change at a time to a customer's baskets. "One more" and "one less"
 * read a quantity and write the next one, so without this lock two quick taps
 * or two phones could both read 2 and both write 3.
 */
trait LocksTheBaskets
{
    /** Call inside a transaction, before any other read. */
    private function lockBaskets(int $customerId): void
    {
        DB::table('users')->where('id', $customerId)->lockForUpdate()->first(['id']);
    }
}
