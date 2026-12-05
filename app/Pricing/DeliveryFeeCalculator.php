<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Enums\DeliveryType;
use App\Models\Seller;
use App\Support\Money;

/**
 * What delivery costs on this order, and who ends up with it.
 *
 * One flat fee per order, taken from the store's own setting. v1 has no fleet:
 * the store that charges the fee is the store that drives, so the fee is part
 * of what the seller is owed and PlaceOrderAction adds it to seller_payout.
 * No commission is charged on it — the platform did not deliver it.
 *
 * A pickup order is free by definition, whatever the store has set.
 */
final class DeliveryFeeCalculator
{
    public function for(Seller $seller, DeliveryType $deliveryType): Money
    {
        return $deliveryType === DeliveryType::Pickup
            ? Money::zero()
            : $seller->deliveryFee();
    }

    /**
     * Whether the fee belongs to the seller. Always true while the seller is
     * the one delivering; the day a fleet exists, this is the single place
     * that changes.
     */
    public function sellerKeepsFee(DeliveryType $deliveryType): bool
    {
        return $deliveryType !== DeliveryType::Pickup;
    }
}
