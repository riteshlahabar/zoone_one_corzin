<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\FindsWithinBox;
use App\Places\PriceRange;
use App\Support\IstDate;
use App\Support\TradingHours;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One nearby place added by the admin. Written only by the Actions in
 * App\Actions\Place; image_path is theirs alone, so it is not fillable.
 */
#[Fillable([
    'name', 'category_id', 'subcategory_id', 'short_description', 'about', 'price_range', 'facilities',
    'phone', 'email', 'whatsapp', 'address_line', 'area', 'city', 'landmark', 'district', 'state', 'pincode',
    'lat', 'lng', 'is_active',
])]
class Place extends Model
{
    use FindsWithinBox;

    protected function casts(): array
    {
        return [
            'price_range' => PriceRange::class,
            'facilities' => 'array',
            'lat' => 'float',
            'lng' => 'float',
            'is_active' => 'boolean',
        ];
    }

    /** Its marketplace category. */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    /** What a customer may see: active itself, in a marketplace category that is switched on. */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->where('is_active', true)
            ->whereHas('category', fn (Builder $category) => $category->roots()->active());
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PlacePhoto::class)->orderBy('id');
    }

    public function weeklyHours(): HasMany
    {
        return $this->hasMany(PlaceWeeklyHour::class)->orderBy('weekday');
    }

    /** Null when the hours are not known. */
    public function tradingHours(): ?TradingHours
    {
        return $this->weeklyHours->isEmpty() ? null : new TradingHours($this->weeklyHours, [], IstDate::now());
    }

    /** Null when the hours are not known. */
    public function isOpenNow(): ?bool
    {
        return $this->tradingHours()?->isOpen();
    }

    /**
     * "Restaurants · Casual Dining", for customers. A subcategory that was
     * switched off, or moved to another category since, is left out.
     */
    public function categoryLabel(): string
    {
        $sub = $this->subcategory;
        $shown = $sub !== null && $sub->is_active && (int) $sub->parent_id === (int) $this->category_id;

        return $this->category->name.($shown ? ' · '.$sub->name : '');
    }

    /** The standard address on one line, blank parts left out. */
    public function fullAddress(): string
    {
        $parts = [$this->address_line, $this->area, $this->city, $this->landmark, $this->district];

        return implode(', ', array_unique(array_filter($parts, filled(...)))).', '.$this->state.' '.$this->pincode;
    }
}
