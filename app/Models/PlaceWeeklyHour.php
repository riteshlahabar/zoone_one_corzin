<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\IsOpeningDay;
use App\Support\OpeningDay;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One weekday of a nearby place's opening hours, read the same way as a store's (SellerWeeklyHour). */
#[Fillable(['place_id', 'weekday', 'opens_at', 'closes_at', 'is_closed'])]
class PlaceWeeklyHour extends Model implements OpeningDay
{
    use IsOpeningDay {
        label as private windowLabel;
    }

    public const ALL_DAY = 'Open 24 hours';

    protected function casts(): array
    {
        return ['weekday' => 'integer', 'is_closed' => 'boolean'];
    }

    public function label(): string
    {
        $allDay = ! $this->is_closed && str_starts_with((string) $this->opens_at, '00:00') && str_starts_with((string) $this->closes_at, '23:59');

        return $allDay ? self::ALL_DAY : $this->windowLabel();
    }
}
