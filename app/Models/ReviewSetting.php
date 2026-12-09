<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** The single row behind Admin → Settings → Reviews. */
#[Fillable(['home_min_average_tenths', 'home_min_reviews', 'home_store_limit'])]
class ReviewSetting extends Model
{
    public const DEFAULTS = [
        'home_min_average_tenths' => 40,
        'home_min_reviews' => 3,
        'home_store_limit' => 4,
    ];

    protected function casts(): array
    {
        return [
            'home_min_average_tenths' => 'integer',
            'home_min_reviews' => 'integer',
            'home_store_limit' => 'integer',
        ];
    }

    /** 4.0 — the home page's lowest qualifying store average. */
    public function homeMinAverage(): float
    {
        return $this->home_min_average_tenths / 10;
    }
}
