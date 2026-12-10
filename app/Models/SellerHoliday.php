<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A calendar date (IST) on which the store is shut all day. */
#[Fillable(['seller_id', 'closed_on', 'note'])]
class SellerHoliday extends Model
{
    protected function casts(): array
    {
        return [
            'closed_on' => 'date',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }
}
