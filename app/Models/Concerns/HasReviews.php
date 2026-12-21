<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Review;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An order or a booking: what its customer wrote about it, items and shop. */
trait HasReviews
{
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
