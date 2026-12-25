<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Concerns\LocksTheLodge;
use App\Actions\Lodging\Data\LodgingSettingsData;
use App\Exceptions\LodgingRefusedException;
use App\Lodging\LodgingSettings;
use App\Models\LodgingSetting;
use Illuminate\Support\Facades\DB;

/**
 * Saves the terms of one lodge. The seller id comes from the signed-in store.
 * Bookings already made keep the terms they were made on.
 */
final class SaveLodgingSettingsAction
{
    use LocksTheLodge;

    /** @throws LodgingRefusedException on `check_in_time`, `check_out_time` (not a time, or later than check-in: the next guest comes that day) or `cancel_window_hours` */
    public function handle(int $sellerId, LodgingSettingsData $data): void
    {
        $this->assertTime($data->checkInTime, 'check_in_time', 'Enter the check-in time.');
        $this->assertTime($data->checkOutTime, 'check_out_time', 'Enter the check-out time.');

        // Both are "HH:MM", so they compare as text.
        if ($data->checkOutTime > $data->checkInTime) {
            throw new LodgingRefusedException('Check-out time cannot be later than check-in time: the next guest can arrive that day.', 'check_out_time');
        }

        if ($data->cancelWindowHours < 0 || $data->cancelWindowHours > LodgingSettings::MAX_CANCEL_WINDOW_HOURS) {
            throw new LodgingRefusedException('Enter the cancel window in hours, from 0 to '.LodgingSettings::MAX_CANCEL_WINDOW_HOURS.'.', 'cancel_window_hours');
        }

        DB::transaction(function () use ($sellerId, $data): void {
            $this->lockStore($sellerId);
            LodgingSetting::query()->updateOrCreate(['seller_id' => $sellerId], [
                'check_in_time' => $data->checkInTime,
                'check_out_time' => $data->checkOutTime,
                'cancel_window_hours' => $data->cancelWindowHours,
            ]);
        });
    }

    private function assertTime(string $time, string $field, string $message): void
    {
        if (preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $time) !== 1) {
            throw new LodgingRefusedException($message, $field);
        }
    }
}
