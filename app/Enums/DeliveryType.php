<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\Support\DeliveryText;

/**
 * Who moves the order. v1 has no fleet, so the only options are the seller
 * delivering it themselves or the customer collecting it.
 */
enum DeliveryType: string
{
    use HasOptions;

    case Seller = 'seller';

    case Pickup = 'pickup';

    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Seller => 'Seller delivers',
            self::Pickup => 'Customer pickup',
            self::Both => 'Seller delivers or pickup',
        };
    }

    /** The same choice in the customer's words; label() stays the seller's and admin's. */
    public function customerLabel(): string
    {
        return match ($this) {
            self::Seller => 'Seller delivers',
            self::Pickup => DeliveryText::PICKUP,
            self::Both => 'Seller delivers or '.DeliveryText::PICKUP,
        };
    }

    /** The store setting for two on/off switches; null when both are off. */
    public static function fromToggles(bool $delivery, bool $pickup): ?self
    {
        return match (true) {
            $delivery && $pickup => self::Both,
            $delivery => self::Seller,
            $pickup => self::Pickup,
            default => null,
        };
    }

    public function allowsDelivery(): bool
    {
        return $this !== self::Pickup;
    }

    public function allowsPickup(): bool
    {
        return $this !== self::Seller;
    }
}
