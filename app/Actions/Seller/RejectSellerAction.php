<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Concerns\ChangesSellerStatus;
use App\Enums\SellerEvent;
use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Models\User;

/** Rejection always carries a reason, so the applicant can be told why. */
final class RejectSellerAction
{
    use ChangesSellerStatus;

    public function handle(Seller $seller, string $reason, User $by): Seller
    {
        return $this->applyStatus(
            seller: $seller,
            target: SellerStatus::Rejected,
            event: SellerEvent::Rejected,
            by: $by,
            reason: trim($reason),
        );
    }
}
