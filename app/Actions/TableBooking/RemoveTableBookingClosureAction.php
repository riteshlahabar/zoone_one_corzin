<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Models\TableBookingClosure;

/** Opens a date again. The id is matched with the store, so another store's id removes nothing. */
final class RemoveTableBookingClosureAction
{
    public function handle(int $sellerId, int $closureId): bool
    {
        return TableBookingClosure::query()->where('seller_id', $sellerId)->whereKey($closureId)->delete() > 0;
    }
}
