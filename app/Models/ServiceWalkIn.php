<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One place on a service slot taken without a booking. Written only by App\Actions\Booking\SetServiceWalkInAction. */
#[Fillable(['seller_id', 'starts_at', 'ends_at'])]
class ServiceWalkIn extends Model
{
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }
}
