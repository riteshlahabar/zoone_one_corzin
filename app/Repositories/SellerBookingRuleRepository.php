<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Booking\BookingRules;
use App\Models\SellerBookingRule;
use App\Repositories\Contracts\SellerBookingRuleRepositoryContract;

final class SellerBookingRuleRepository implements SellerBookingRuleRepositoryContract
{
    public function forSeller(int $sellerId): BookingRules
    {
        return BookingRules::fromRow(
            SellerBookingRule::query()->where('seller_id', $sellerId)->first(),
        );
    }
}
