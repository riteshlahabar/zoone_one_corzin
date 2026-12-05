<?php

declare(strict_types=1);

namespace App\Actions\Commission;

use App\Exceptions\DeleteBlockedException;
use App\Models\CommissionSlab;
use App\Repositories\Contracts\CommissionRepositoryContract;

/**
 * Guarded delete. Both foreign keys pointing at a slab are nullOnDelete, so the
 * database would accept the delete quietly and leave either a vertical with no
 * commission or a payout line that can no longer name the rate it was built
 * from. Deactivating keeps both readable.
 */
final class DeleteCommissionSlabAction
{
    public function __construct(private readonly CommissionRepositoryContract $commission) {}

    /** @throws DeleteBlockedException */
    public function handle(CommissionSlab $slab): void
    {
        $references = $this->commission->references($slab);

        if ($references !== []) {
            throw DeleteBlockedException::because('commission slab', $references);
        }

        $slab->delete();
    }
}
