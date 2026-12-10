<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One weekday of a store's trading hours: ISO `weekday` (1 = Monday), IST
 * wall-clock `opens_at` / `closes_at` as HH:mm:ss. opens_at > closes_at is an
 * overnight window that runs past midnight into the next day.
 */
#[Fillable(['seller_id', 'weekday', 'opens_at', 'closes_at', 'is_closed'])]
class SellerWeeklyHour extends Model
{
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'is_closed' => 'boolean',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function isOvernight(): bool
    {
        return (string) $this->opens_at > (string) $this->closes_at;
    }

    /** "09:00 – 21:00", or "Closed". */
    public function label(): string
    {
        return $this->is_closed
            ? 'Closed'
            : substr((string) $this->opens_at, 0, 5).' – '.substr((string) $this->closes_at, 0, 5);
    }
}
