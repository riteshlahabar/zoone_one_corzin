<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DiningArea;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One table of a restaurant. Written only by app/Actions/TableBooking. */
#[Fillable(['seller_id', 'name', 'seats', 'area', 'is_active'])]
class DiningTable extends Model
{
    protected function casts(): array
    {
        return [
            'seats' => 'integer',
            'area' => DiningArea::class,
            'is_active' => 'boolean',
        ];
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
