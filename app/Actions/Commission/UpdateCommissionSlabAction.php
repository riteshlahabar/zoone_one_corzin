<?php

declare(strict_types=1);

namespace App\Actions\Commission;

use App\Actions\Commission\Data\CommissionSlabData;
use App\Models\CommissionSlab;
use RuntimeException;

/**
 * Edits a shared slab in place.
 *
 * This is safe only because OrderLine snapshots the rate it charged alongside
 * the slab id — editing a slab cannot reprice an order that already used it.
 * If that snapshot is ever dropped, this action has to become copy-on-write
 * the way SetSellerCommissionAction already is.
 *
 * An override is refused: closing the outgoing row is the override action's
 * job, and doing it here would leave two rows live on the same day.
 */
final class UpdateCommissionSlabAction
{
    public function handle(CommissionSlab $slab, CommissionSlabData $data): CommissionSlab
    {
        if ($slab->isSellerOverride()) {
            throw new RuntimeException(
                'A per-seller override is edited by saving a new override, not in place.'
            );
        }

        $slab->update($data->toAttributes());

        return $slab->refresh();
    }
}
