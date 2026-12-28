<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One kind of room of a lodge, at one price. Written only by app/Actions/Lodging.
 * `photos` are stored paths, cover first; show them through App\Support\ItemPhotoUrl.
 */
#[Fillable(['seller_id', 'name', 'price_per_night_paise', 'max_guests', 'photos', 'is_active'])]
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
     * the type's while it has none or once the room has been removed.
     *
     * @return list<string>
     */
    public function photosFor(?LodgingRoom $room): array
    {
        return $room?->photos ?: ($this->photos ?? []);
    }

    public function pricePerNight(): Money
    {
        return Money::fromPaise((int) $this->price_per_night_paise);
    }

    /** The first photo's path, or null. */
    protected function coverPhoto(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->photos[0] ?? null);
    }
}
