<?php

declare(strict_types=1);

namespace App\Actions\SellingUnit;

use App\Exceptions\DeleteBlockedException;
use App\Models\SellingUnit;
use App\Repositories\Contracts\SellingUnitRepositoryContract;

/** Deletes an unused unit. One an item still uses is switched off instead. */
final class DeleteSellingUnitAction
{
    public function __construct(private readonly SellingUnitRepositoryContract $units) {}

    /** @throws DeleteBlockedException */
    public function handle(SellingUnit $unit): void
    {
        $used = $this->units->usageCount($unit);

        if ($used > 0) {
            throw DeleteBlockedException::because('selling unit', ['products or food items using it' => $used], 'Switch it off instead.');
        }

        $unit->delete();
    }
}
