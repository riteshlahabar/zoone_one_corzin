<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Booking\BookingRules;

/** A store's booking rules. Writes go through SaveBookingRulesAction. */
interface SellerBookingRuleRepositoryContract
{
    /** The store's saved rules, or BookingRules::defaults() when it has none. */
    public function forSeller(int $sellerId): BookingRules;
}
