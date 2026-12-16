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

    /**
     * Who did this, for one of the two parties to read: "you", "customer",
     * "provider" or the marketplace's name. A payment is recorded by the
     * system but made by the customer. Null for what happened by itself.
     */
    public function doneByFor(BookingActor $reader): ?string
    {
        $actor = $this->kind === BookingEventKind::Paid ? BookingActor::Customer : $this->actor;

        return match ($actor) {
            $reader => 'you',
            BookingActor::Customer => 'customer',
            BookingActor::Provider => 'provider',
            BookingActor::Admin => $actor->label(),
            BookingActor::System => null,
        };
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
