<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One append-only line in a booking's activity list. */
#[Fillable(['booking_id', 'kind', 'actor', 'note'])]
class BookingEvent extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'kind' => BookingEventKind::class,
            'actor' => BookingActor::class,
            'created_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
