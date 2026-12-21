<?php

declare(strict_types=1);

namespace App\Actions\SellingUnit;

use App\Enums\SellingUnitUse;
use App\Models\SellingUnit;

/**
 * Create or edit a selling unit. A new short name is used from the next time a
 * seller picks the unit: the text on saved items and orders is not rewritten.
 */
final class SaveSellingUnitAction
{
    public function handle(string $name, string $shortName, SellingUnitUse $usedFor, bool $isActive, ?SellingUnit $unit = null): SellingUnit
    {
        $unit ??= new SellingUnit;
        $unit->fill([
            'name' => trim($name),
            'short_name' => trim($shortName),
            'used_for' => $usedFor,
            'is_active' => $isActive,
        ])->save();

        return $unit;
    }
}
