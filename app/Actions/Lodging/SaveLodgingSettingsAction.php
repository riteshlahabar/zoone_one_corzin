<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Data\LodgingSettingsData;
use App\Exceptions\LodgingRefusedException;
use LogicException;

/**
 * Saves the terms of one lodge. The seller id comes from the signed-in store.
 * Bookings already made keep the terms they were made on.
 */
final class SaveLodgingSettingsAction
{
    /** @throws LodgingRefusedException on `check_in_time`, `check_out_time` (not a time, or later than check-in: the next guest comes that day) or `cancel_window_hours` */
    public function handle(int $sellerId, LodgingSettingsData $data): void
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
