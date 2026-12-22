<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\IstDate;
use App\Support\TradingHours;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One start time of a restaurant: `tables` tables may be booked at
 * `starts_at` (IST wall clock), each held for `duration_minutes`, either on
 * one `slot_date` or, without one, every `weekday` (ISO 1–7) from `starts_on`
 * to `ends_on`. Which rows apply on a date is decided by
 * App\TableBooking\TableSlotResolver only. Dates stay Y-m-d strings: IST days.
 */
#[Fillable([
    'seller_id', 'weekday', 'slot_date', 'starts_on', 'ends_on', 'starts_at',
    'duration_minutes', 'tables', 'is_active', 'is_removed', 'replaces_slot_id',
])]
class TableBookingSlot extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true, 'is_removed' => false];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'duration_minutes' => 'integer',
            'tables' => 'integer',
            'is_active' => 'boolean',
            'is_removed' => 'boolean',
            'replaces_slot_id' => 'integer',
        ];
    }

    public function repeats(): bool
    {
        return $this->slot_date === null;
    }

    /** "19:00" — the start as a key: compared, sorted and put in time inputs. */
    public function startLabel(): string
    {
        return substr((string) $this->starts_at, 0, 5);
    }

    /** "07:00 PM – 08:00 PM" */
    public function rangeLabel(): string
    {
        $start = IstDate::today()->setTimeFromTimeString($this->startLabel());

        return IstDate::time($start).' – '.IstDate::time($start->addMinutes($this->duration_minutes));
    }

    public function weekdayLabel(): string
    {
        return TradingHours::DAY_NAMES[$this->weekday] ?? '';
    }
}
