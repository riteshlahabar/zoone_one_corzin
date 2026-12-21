<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One restaurant's row. Read it as App\TableBooking\TableBookingSettings. */
#[Fillable(['seller_id', 'is_enabled', 'auto_confirm', 'hold_minutes'])]
class TableBookingSetting extends Model
{
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'auto_confirm' => 'boolean',
            'hold_minutes' => 'integer',
        ];
    }
}
