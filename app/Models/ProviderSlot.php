<?php

declare(strict_types=1);

namespace App\Models;

use App\Booking\ClockTime;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One start time of a provider: `capacity` jobs at once may start at
 * `starts_at` (IST wall clock), either on one `slot_date` or, without one,
 * every `weekday` (ISO 1–7) from `starts_on` to `ends_on`. It lasts
 * `duration_minutes`; null on old rows whose length nobody recorded.
 *
 * Which rows apply on a date is decided by App\Booking\SlotResolver only.
 * The dates stay plain Y-m-d strings: they are IST days, not instants.
 */
#[Fillable([
    'seller_id', 'weekday', 'slot_date', 'starts_on', 'ends_on',
    'starts_at', 'duration_minutes', 'capacity', 'is_active', 'is_removed', 'replaces_slot_id',
])]
class ProviderSlot extends Model
{
    public const WEEKDAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true, 'is_removed' => false];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'duration_minutes' => 'integer',
            'capacity' => 'integer',
            'is_active' => 'boolean',
            'is_removed' => 'boolean',
            'replaces_slot_id' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function repeats(): bool
    {
        return $this->slot_date === null;
    }

    /** "09:00" — the wall-clock start without seconds. The key of a slot, not its display. */
    public function startLabel(): string
    {
        return substr((string) $this->starts_at, 0, 5);
    }

    /** "10:00", or null when the length is not known. */
    public function endLabel(): ?string
    {
        return $this->duration_minutes === null
            ? null
            : ClockTime::of(ClockTime::minutes($this->startLabel()) + $this->duration_minutes);
    }

    /** How every slot time is shown: "09:30" as "09:30 AM". */
    public static function clock(string $time): string
    {
        $hour = (int) substr($time, 0, 2) % 24;

        return sprintf('%02d:%s %s', $hour % 12 ?: 12, substr($time, 3, 2), $hour < 12 ? 'AM' : 'PM');
    }

    public function weekdayLabel(): string
    {
        return self::WEEKDAYS[$this->weekday] ?? '';
    }
}
