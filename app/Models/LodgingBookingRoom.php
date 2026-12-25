<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One room a lodging booking holds. Written only by PlaceLodgingBookingAction. */
#[Fillable(['lodging_booking_id', 'lodging_room_id', 'room_name'])]
class LodgingBookingRoom extends Model
{
    protected function casts(): array
    {
        return ['lodging_room_id' => 'integer'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(LodgingBooking::class, 'lodging_booking_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(LodgingRoom::class, 'lodging_room_id');
    }

    /** "Room 101", as it is called now; the name it had when the room has been removed since. */
    public function title(): string
    {
        return LodgingRoom::titleOf($this->room?->name ?? $this->room_name);
    }
}
