<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Concerns\ChangesSellerStatus;
use App\Enums\SellerEvent;
use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Models\User;
use App\Support\IstDate;

/**
 * Brings a store deactivated for inactivity back into trading. Separate from
 * ApproveSellerAction because it is a different decision: the admin is not
 * approving an application, they are recording that they verified a store that
 * had gone quiet. The note they write is that record.
 *
 * The clock restarts here, so a store reactivated today has a full month
 * before the sweep can look at it again.
 */
final class ReactivateSellerAction
{
    use ChangesSellerStatus;

    public function handle(Seller $seller, string $note, User $by): Seller
    {
        return $this->applyStatus(
            seller: $seller,
            target: SellerStatus::Approved,
            event: SellerEvent::Reactivated,
            by: $by,
            reason: trim($note),
            extra: ['last_active_at' => IstDate::now()],
        );
    }
}
