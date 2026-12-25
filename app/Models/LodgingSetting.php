<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One lodge's row. Read it as App\Lodging\LodgingSettings. Written only by SaveLodgingSettingsAction. */
#[Fillable(['seller_id', 'check_in_time', 'check_out_time', 'cancel_window_hours'])]
class LodgingSetting extends Model
{
    protected function casts(): array
    {
        return ['cancel_window_hours' => 'integer'];
    }
}
