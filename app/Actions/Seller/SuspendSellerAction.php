<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Concerns\ChangesSellerStatus;
use App\Enums\SellerEvent;
use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Models\User;

/**
 * Suspension stops trading but leaves the account able to sign in, so the
 * seller can read the reason on their own panel.
 *
 * is_open is left as the seller had it, as in DeactivateInactiveSellerAction:
 * the status alone already stops trading everywhere, so a store approved again
 * comes back open or closed exactly as it was.
 */
final class SuspendSellerAction
{
    use ChangesSellerStatus;

    public function handle(Seller $seller, string $reason, User $by): Seller
    {
        return $this->applyStatus(
            seller: $seller,
            target: SellerStatus::Suspended,
            event: SellerEvent::Suspended,
            by: $by,
            reason: trim($reason),
        );
    }
}
