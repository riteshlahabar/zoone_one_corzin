<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DiningArea;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One table of a restaurant. Written only by app/Actions/TableBooking. */
#[Fillable(['seller_id', 'name', 'seats', 'area', 'booking_charge_paise', 'is_active'])]
class DiningTable extends Model
{
    protected function casts(): array
    {
        return [
            'seats' => 'integer',
            'area' => DiningArea::class,
            'booking_charge_paise' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** What booking this table "table only" costs; zero is free. */
    public function bookingCharge(): Money
    {
        return Money::fromPaise((int) $this->booking_charge_paise);
    }

    /** "Table T1"; a name that already begins with the word is left as it is. */
    public function title(): string
    {
        return str_starts_with(mb_strtolower($this->name), 'table') ? $this->name : 'Table '.$this->name;
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(TableBooking::class);
    }
}
