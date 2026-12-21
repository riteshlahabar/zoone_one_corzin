<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\IsOpeningDay;
use App\Support\OpeningDay;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One weekday of a store's trading hours: ISO `weekday` (1 = Monday), IST
 * wall-clock `opens_at` / `closes_at` as HH:mm:ss. opens_at > closes_at is an
 * overnight window that runs past midnight into the next day.
 */
#[Fillable(['seller_id', 'weekday', 'opens_at', 'closes_at', 'is_closed'])]
class SellerWeeklyHour extends Model implements OpeningDay
{
    use IsOpeningDay;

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
}
