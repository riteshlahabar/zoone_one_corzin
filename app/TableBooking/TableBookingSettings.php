<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Models\TableBookingSetting;

/** One restaurant's table booking switches, with the limits that are the same for all. */
final readonly class TableBookingSettings
{
    /** How far ahead a table can be booked. */
    public const HORIZON_DAYS = 30;

    /** Start times are offered every half hour of a session. */
    public const STEP_MINUTES = 30;

    /** The customer may cancel a confirmed booking, or change its time, until this long before it. */
    public const CHANGE_CUTOFF_MINUTES = 60;

    /** How long a table may be held, in minutes. */
    public const HOLD_OPTIONS = [30, 45, 60, 75, 90, 105, 120, 150, 180, 240];

    public const DEFAULT_HOLD_MINUTES = 90;

    public function __construct(
        public bool $enabled = false,
        public bool $autoConfirm = false,
        public int $holdMinutes = self::DEFAULT_HOLD_MINUTES,
    ) {}

    /** A restaurant that never saved any takes no table bookings. */
    public static function fromRow(?TableBookingSetting $row): self
    {
        return $row === null ? new self : new self($row->is_enabled, $row->auto_confirm, $row->hold_minutes);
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

    /** @return array<int, string> minutes => label */
    public static function holdOptions(): array
    {
        return array_combine(self::HOLD_OPTIONS, array_map(self::durationLabel(...), self::HOLD_OPTIONS));
    }

    public static function cutoffLabel(): string
    {
        return self::durationLabel(self::CHANGE_CUTOFF_MINUTES);
    }
}
