<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CoverageLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One place a store sells to: a state, a city in a state, or a pincode.
 * Written only by SaveSalesCoverageAction, from values checked against the
 * pincode master.
 */
class SellerCoverage extends Model
{
    protected $fillable = ['seller_id', 'level', 'state', 'city', 'pincode'];

    protected function casts(): array
    {
        return ['level' => CoverageLevel::class];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }
}
