<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingSetting;
use App\Support\IstDate;

/**
 * One lodge's own terms. A lodge that never saved any has none, and takes no
 * bookings (LodgingSettingRepositoryContract::forSeller() is null). A booking
 * keeps the terms it was made on.
 */
final readonly class LodgingSettings
{
    /** The longest cancel window a lodge may set: 30 days. */
    public const MAX_CANCEL_WINDOW_HOURS = 720;

    /**
     * @param  string  $checkInTime  "12:00", 24-hour as an <input type="time"> has it; show it with IstDate::time()
     * @param  string  $checkOutTime  as $checkInTime
     * @param  int  $cancelWindowHours  the customer may cancel a confirmed booking until this long before check-in; 0 = until check-in
     */
    public function __construct(
        public string $checkInTime,
        public string $checkOutTime,
        public int $cancelWindowHours,
    ) {}

    public static function fromRow(LodgingSetting $row): self
    {
        return new self(substr((string) $row->check_in_time, 0, 5), substr((string) $row->check_out_time, 0, 5), (int) $row->cancel_window_hours);
    }

    /**
     * As a table slot that has started is not offered: a request made after
     * check-in time would be expired before the lodge could answer it.
     *
     * @throws LodgingRefusedException on `check_in`
     */
    public function assertStillArrives(Stay $stay): void
    {
        if ($stay->checkIn->setTimeFromTimeString($this->checkInTime) <= IstDate::now()) {
            throw new LodgingRefusedException('Check-in for today was at '.IstDate::time($this->checkInTime).'. Please choose a later date.', 'check_in');
        }
    }
}
