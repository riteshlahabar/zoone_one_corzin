<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ServicePriceType;
use App\Models\Item;

/**
 * How a service (or one of its packages) shows its price to customers,
 * by the service's pricing type (decision #54): "₹499", "From ₹499" or
 * "Price on quotation".
 */
final class ServicePrice
{
    public static function text(Item $service, ?Item $package = null): string
    {
        $price = Money::fromPaise((int) ($package ?? $service)->price_paise)->format();

        return match ($service->price_type) {
            ServicePriceType::Quotation => 'Price on quotation',
            ServicePriceType::Fixed => $price,
            default => 'From '.$price,
        };
    }
}
