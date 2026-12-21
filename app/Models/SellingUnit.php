<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SellingUnitUse;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** One unit admin offers sellers, e.g. "Kilogram", written "kg" after the quantity. */
#[Fillable(['name', 'short_name', 'used_for', 'is_active'])]
class SellingUnit extends Model
{
    protected function casts(): array
    {
        return ['used_for' => SellingUnitUse::class, 'is_active' => 'boolean'];
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
