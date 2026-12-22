<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** An IST date on which the restaurant takes no table bookings. The shop itself may be open. */
#[Fillable(['seller_id', 'closed_on', 'note'])]
class TableBookingClosure extends Model
{
    protected function casts(): array
    {
        return ['closed_on' => 'date'];
    }
}
