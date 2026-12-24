<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A table taken by guests without a booking. Written only by App\Actions\TableBooking\SetTableWalkInAction. */
#[Fillable(['seller_id', 'dining_table_id', 'starts_at', 'ends_at'])]
class TableWalkIn extends Model
{
    protected function casts(): array
    {
        return [
            'dining_table_id' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }
}
