<?php

declare(strict_types=1);

namespace App\Models;

use App\Actions\Lodging\SaveRoomTypeAction;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One kind of room of a lodge, at one price. Written only by app/Actions/Lodging.
 * `photos` are stored paths from before each room had to have its own; nothing
 * adds to them any more. Read shownPhotos() or photosFor(), and show the paths
 * through App\Support\ItemPhotoUrl.
 */
#[Fillable(['seller_id', 'name', 'price_per_night_paise', 'max_guests', 'photos', 'facilities', 'is_active'])]
class LodgingRoomType extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'price_per_night_paise' => 'integer',
            'max_guests' => 'integer',
            'photos' => 'array',
            'facilities' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    /** In no order: names sort as people count (2 before 10), see LodgingRoomRepository::ofType(). */
    public function rooms(): HasMany
    {
        return $this->hasMany(LodgingRoom::class);
    }

    /**
     * The photos to show for one of its rooms, cover first: the room's own, or
     * the type's while it has none or once the room has been removed. A type
     * without photos has its other rooms stand in for a removed one.
     *
     * @return list<string>
     */
    public function photosFor(?LodgingRoom $room): array
    {
        return $room?->photos ?: $this->photos ?: ($room === null ? $this->shownPhotos() : []);
    }

    /**
     * The photos that stand for the type: the cover of each of its rooms, by
     * room name, or the type's own while no room has any. Load `rooms` first
     * for a list of types.
     *
     * @return list<string>
     */
    public function shownPhotos(): array
    {
        $covers = $this->rooms->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn (LodgingRoom $room): ?string => $room->photos[0] ?? null)
            ->filter()->take(SaveRoomTypeAction::MAX_PHOTOS)->values()->all();

        return $covers ?: ($this->photos ?? []);
    }

    public function pricePerNight(): Money
    {
        return Money::fromPaise((int) $this->price_per_night_paise);
    }

    /** The path of the first photo that stands for it, or null. */
    protected function coverPhoto(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->shownPhotos()[0] ?? null);
    }

    /** How many photos its rooms have, or the type itself while no room has any; null for none. */
    protected function photoCount(): Attribute
    {
        return Attribute::get(function (): ?int {
            $ofRooms = $this->rooms->sum(fn (LodgingRoom $room): int => count($room->photos ?? []));

            return ($ofRooms ?: count($this->photos ?? [])) ?: null;
        });
    }
}
