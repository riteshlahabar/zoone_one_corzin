<?php

declare(strict_types=1);

namespace App\Support\Approval;

use App\Models\Item;

/**
 * An approved product with a change filled in, in memory only: what its form
 * opens with and what the next save is checked against. Never save it.
 */
final class ProposedProduct
{
    public static function of(Item $live, ?ProposedChange $change): Item
    {
        if ($change === null || $change->fields === []) {
            return $live;
        }

        $shown = clone $live;
        $shown->fill(array_intersect_key($change->fields, ApprovalRules::LABELS));
        $shown->unsetRelation('category');

        return $shown;
    }
}
