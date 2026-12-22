<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Models\TableBookingSetting;

/**
 * Switches table booking on or off for one restaurant. The seller id comes
 * from the signed-in store. Bookings already made stay as they are.
 */
final class SaveTableBookingSetupAction
{
    public function handle(int $sellerId, bool $enabled): void
    {
        TableBookingSetting::query()->updateOrCreate(['seller_id' => $sellerId], ['is_enabled' => $enabled]);
    }
}
