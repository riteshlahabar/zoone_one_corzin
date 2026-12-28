<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One room of a lodge, by the name the seller gave it. Written only by app/Actions/Lodging.
 * `photos` are its own, stored paths with the cover first; show them through LodgingRoomType::photosFor().
 */
#[Fillable(['seller_id', 'lodging_room_type_id', 'name', 'photos', 'is_open'])]
class LodgingRoom extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['is_open' => true];

    protected function casts(): array
    {
        return [
            'lodging_room_type_id' => 'integer',
            'photos' => 'array',
            'is_open' => 'boolean',
        ];
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(LodgingRoomType::class, 'lodging_room_type_id');
    }

    public function bookings(): BelongsToMany
    {
        return $this->belongsToMany(LodgingBooking::class, 'lodging_booking_rooms');
    }

    public function walkIns(): HasMany
    {
        return $this->hasMany(LodgingWalkIn::class);
    }

    /** "Room 101"; a name that already says room, such as "Garden room", is left as it is. */
    public function title(): string
    {
        return self::titleOf($this->name);
    }

    public static function titleOf(string $name): string
    {
        return str_contains(mb_strtolower($name), 'room') ? $name : 'Room '.$name;
    }
}
