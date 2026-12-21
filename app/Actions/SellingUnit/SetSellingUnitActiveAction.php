<?php

declare(strict_types=1);

namespace App\Actions\SellingUnit;

use App\Models\SellingUnit;

/** Offers a unit to sellers, or stops offering it. Items that have it keep it. */
final class SetSellingUnitActiveAction
{
    public function handle(SellingUnit $unit, bool $active): void
    {
        $unit->update(['is_active' => $active]);
    }
}
