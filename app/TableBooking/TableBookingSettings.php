<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Models\TableBookingSetting;

/** One restaurant's table booking settings, with the limits that are the same for all. */
final readonly class TableBookingSettings
{
    /** How far ahead a customer can book a table. */
    public const HORIZON_DAYS = 30;

    /** The customer may cancel a confirmed booking, or change its time, until this long before it. */
    public const CHANGE_CUTOFF_MINUTES = 60;

    public function __construct(public bool $enabled = false) {}

    /** A restaurant that never saved any takes no table bookings. */
    public static function fromRow(?TableBookingSetting $row): self
    {
        return new self($row !== null && $row->is_enabled);
    }

    /** "1 hour 30 minutes" */
    public static function durationLabel(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return implode(' ', array_filter([
            $hours > 0 ? $hours.' '.($hours === 1 ? 'hour' : 'hours') : null,
            $rest > 0 ? $rest.' minutes' : null,
        ]));
    }

    public static function cutoffLabel(): string
    {
        return self::durationLabel(self::CHANGE_CUTOFF_MINUTES);
    }
}
