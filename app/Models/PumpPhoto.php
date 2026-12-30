<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One further photo of a seller's petrol pump; the cover stays sellers.cover_path. Written only by app/Actions/Pump. */
#[Fillable(['seller_id', 'path', 'is_active'])]
class PumpPhoto extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function title(): string
    {
        return 'Photo';
    }
}
