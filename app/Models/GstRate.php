<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** One GST slab admin offers, e.g. "GST 18%" = 1800 basis points. */
#[Fillable(['name', 'rate_bps', 'is_active'])]
class GstRate extends Model
{
    protected function casts(): array
    {
        return ['rate_bps' => 'integer', 'is_active' => 'boolean'];
    }

    /** "18%" or "2.5%". */
    public function percent(): string
    {
        return rtrim(rtrim(number_format($this->rate_bps / 100, 2), '0'), '.').'%';
    }

    /** For list columns. */
    public function getPercentLabelAttribute(): string
    {
        return $this->percent();
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
