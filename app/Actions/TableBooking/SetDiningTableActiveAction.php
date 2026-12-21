<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Models\DiningTable;

/** Offers a table to new bookings, or stops offering it. Bookings it has keep it. */
final class SetDiningTableActiveAction
{
    public function handle(DiningTable $table, bool $active): void
    {
        $table->update(['is_active' => $active]);
    }
}
