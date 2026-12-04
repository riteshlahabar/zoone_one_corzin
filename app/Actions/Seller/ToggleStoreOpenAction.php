<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Models\Seller;

/**
 * The shutter. A seller flips this many times a day, so it is its own use case
 * rather than a field on a settings form.
 *
 * Only an approved store may open: the flag alone does not make a suspended
 * shop tradeable, and Seller::isOpenNow() enforces the same rule on read.
 */
final class ToggleStoreOpenAction
{
    public function handle(Seller $seller, ?bool $open = null): Seller
    {
        $target = $open ?? ! $seller->is_open;

        $seller->update(['is_open' => $target && $seller->status->canTrade()]);

        return $seller->refresh();
    }
}
