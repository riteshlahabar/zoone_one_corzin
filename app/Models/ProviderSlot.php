<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\IstDate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One start time of a provider: `capacity` jobs at once may start at
 * `starts_at` (IST wall clock), either on one `slot_date` or, without one,
 * every `weekday` (ISO 1–7) from `starts_on` to `ends_on`.
 *
 * Which rows apply on a date is decided by App\Booking\SlotResolver only.
 * The dates stay plain Y-m-d strings: they are IST days, not instants.
 */
#[Fillable([
    'seller_id', 'weekday', 'slot_date', 'starts_on', 'ends_on',
    'starts_at', 'capacity', 'is_active', 'is_removed', 'replaces_slot_id',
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

    /** "09:00" — the start as a key: compared, sorted and put in time inputs. People read timeLabel(). */
    public function startLabel(): string
    {
        return substr((string) $this->starts_at, 0, 5);
    }

    /** "09:00 AM" — the start as people read it. */
    public function timeLabel(): string
    {
        return IstDate::time((string) $this->starts_at);
    }

    public function weekdayLabel(): string
    {
        return self::WEEKDAYS[$this->weekday] ?? '';
    }
}
