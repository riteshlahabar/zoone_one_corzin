<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\BusinessType;
use App\Enums\DeliveryType;
use App\Models\Seller;

/**
 * The words a customer reads for how an order arrives and what that costs.
 *
 * "Free" is said only where the store really delivers at no charge; a
 * collected order is Self Pickup. Words only: DeliveryFeeCalculator owns the
 * fee.
 */
final class DeliveryText
{
    public const PICKUP = 'Self Pickup';

    public const FREE = 'Free Delivery';

    /**
     * Whether orders leave this store at all. One in a service or lodging
     * category takes bookings, so no delivery wording belongs on it.
     */
    public static function appliesTo(Seller $seller): bool
    {
        return ($seller->businessType() ?? BusinessType::Product)->takesOrders();
    }

    /** Everything a store offers, in one line. */
    public static function forStore(Seller $seller): string
    {
        return implode(' · ', array_filter([self::offer($seller), self::pickupNote($seller)]));
    }

    /** What the store offers first: delivery with its price, else pickup. */
    public static function offer(Seller $seller): string
    {
        return self::option($seller->delivery_type->allowsDelivery() ? DeliveryType::Seller : DeliveryType::Pickup, $seller);
    }

    /** Said beside the delivery offer when the customer may also collect. */
    public static function pickupNote(Seller $seller): ?string
    {
        return $seller->delivery_type === DeliveryType::Both ? self::PICKUP.' available' : null;
    }

    /** One way of receiving an order from this store, with its price. */
    public static function option(DeliveryType $option, Seller $seller): string
    {
        $fee = $seller->deliveryFee();

        return match (true) {
            $option === DeliveryType::Pickup => self::PICKUP,
            $fee->isZero() => self::FREE,
            default => 'Delivery '.$fee->format(),
        };
    }

    /** The value on one order's "Delivery charges" line. */
    public static function charge(DeliveryType $chosen, Money $fee): string
    {
        return self::collected($chosen, $fee) ?? ($fee->isZero() ? self::FREE : $fee->format());
    }

    /**
     * "Self Pickup" for a collected order, else null. A fee that was really
     * charged is never hidden behind the words.
     */
    public static function collected(DeliveryType $chosen, Money $fee): ?string
    {
        return $chosen === DeliveryType::Pickup && $fee->isZero() ? self::PICKUP : null;
    }

    /**
     * The "Delivery charges" line across several stores.
     *
     * @param  list<DeliveryType>  $chosen  one per store
     */
    public static function total(array $chosen, Money $fees): string
    {
        return match (true) {
            ! $fees->isZero() => $fees->format(),
            in_array(DeliveryType::Seller, $chosen, true) => 'Free',
            default => self::PICKUP,
        };
    }
}
