<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Exceptions\LodgingRefusedException;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * The nights a room is taken: from the check-in date up to, not including,
 * the night of the check-out date. Both are midnight IST.
 */
final readonly class Stay
{
    /** A longer one is a typing mistake. */
    public const MAX_NIGHTS = 365;

    private function __construct(public CarbonImmutable $checkIn, public CarbonImmutable $checkOut) {}

    /** @throws LodgingRefusedException on `check_in` or `check_out` */
    public static function of(CarbonImmutable $checkIn, CarbonImmutable $checkOut): self
    {
        $checkIn = $checkIn->setTimezone(IstDate::TIMEZONE)->startOfDay();
        $checkOut = $checkOut->setTimezone(IstDate::TIMEZONE)->startOfDay();

        if ($checkIn < IstDate::today()) {
            throw new LodgingRefusedException('Check-in cannot be before today.', 'check_in');
        }

        if ($checkOut <= $checkIn) {
            throw new LodgingRefusedException('Check-out must be after check-in.', 'check_out');
        }

        if ($checkOut > $checkIn->addDays(self::MAX_NIGHTS)) {
            throw new LodgingRefusedException('A stay can be at most '.self::MAX_NIGHTS.' nights.', 'check_out');
        }

        return new self($checkIn, $checkOut);
    }

    public function nights(): int
    {
        return (int) $this->checkIn->diffInDays($this->checkOut);
    }

    /** Y-m-d, for a `date` column. */
    public function firstDay(): string
    {
        return $this->checkIn->format('Y-m-d');
    }

    /** Y-m-d, for a `date` column. The room is free again on it. */
    public function lastDay(): string
    {
        return $this->checkOut->format('Y-m-d');
    }
}
