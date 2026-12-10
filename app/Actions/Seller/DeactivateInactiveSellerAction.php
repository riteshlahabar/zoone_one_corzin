<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Concerns\ChangesSellerStatus;
use App\Enums\SellerEvent;
use App\Enums\SellerStatus;
use App\Models\Seller;

/**
 * Takes a store that has gone quiet out of trading. The scheduler decides
 * this, not a person, so no admin is stamped on it — the reason says why and
 * the review screen shows it as a system decision.
 *
 * is_open is left exactly as the seller had it: SellerStatus::Inactive already
 * stops the store trading, and preserving the shutter means reactivation does
 * not have to guess what the seller wanted.
 */
final class DeactivateInactiveSellerAction
{
    use ChangesSellerStatus;

    public function handle(Seller $seller, int $afterDays): Seller
    {
        return $this->applyStatus(
            seller: $seller,
            target: SellerStatus::Inactive,
            event: SellerEvent::DeactivatedInactive,
            by: null,
            reason: "Deactivated automatically: the seller panel was not used for {$afterDays} days. "
                .'An administrator reactivates the store once its details are verified.',
        );
    }
}
