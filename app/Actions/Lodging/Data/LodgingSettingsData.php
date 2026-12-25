<?php

declare(strict_types=1);

namespace App\Actions\Lodging\Data;

/** A lodge's terms as the seller filled them in. */
final readonly class LodgingSettingsData
{
    /**
     * @param  string  $checkInTime  "12:00", 24-hour, from an <input type="time">
     * @param  string  $checkOutTime  as $checkInTime
     */
    public function __construct(
        public string $checkInTime,
        public string $checkOutTime,
        public int $cancelWindowHours,
    ) {}
}
