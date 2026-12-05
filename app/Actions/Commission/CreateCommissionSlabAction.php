<?php

declare(strict_types=1);

namespace App\Actions\Commission;

use App\Actions\Commission\Data\CommissionSlabData;
use App\Models\CommissionSlab;

/**
 * Creates a shared slab — one a vertical can point its default at. Never an
 * override: a row created here always has a null seller_id.
 */
final class CreateCommissionSlabAction
{
    public function handle(CommissionSlabData $data): CommissionSlab
    {
        return CommissionSlab::query()->create($data->toAttributes());
    }
}
