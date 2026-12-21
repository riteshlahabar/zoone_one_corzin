<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\FindsWithinBox;
use App\Places\PlaceType;
use App\Places\PriceRange;
use App\Support\IstDate;
use App\Support\TradingHours;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One nearby place added by the admin. Written only by the Actions in
 * App\Actions\Place; image_path is theirs alone, so it is not fillable.
 */
#[Fillable([
    'name', 'type', 'sub_type', 'short_description', 'about', 'price_range', 'facilities',
    'phone', 'email', 'whatsapp', 'address_line', 'area', 'city', 'landmark', 'district', 'state', 'pincode',
    'lat', 'lng', 'is_active',
])]
class Place extends Model
{
    use FindsWithinBox;

    protected function casts(): array
    {
        return [
            'type' => PlaceType::class,
            'price_range' => PriceRange::class,
            'facilities' => 'array',
            'lat' => 'float',
            'lng' => 'float',
            'is_active' => 'boolean',
        ];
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

    /** "Restaurant · Casual Dining" */
    public function typeLabel(): string
    {
        return $this->type->label().(blank($this->sub_type) ? '' : ' · '.$this->sub_type);
    }

    /** The standard address on one line, blank parts left out. */
    public function fullAddress(): string
    {
        $parts = [$this->address_line, $this->area, $this->city, $this->landmark, $this->district];

        return implode(', ', array_unique(array_filter($parts, filled(...)))).', '.$this->state.' '.$this->pincode;
    }
}
