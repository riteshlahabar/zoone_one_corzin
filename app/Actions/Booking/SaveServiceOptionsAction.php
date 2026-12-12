<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Exceptions\BookingBlockedException;
use App\Models\Item;
use App\Support\Money;

/** Where a seller's service happens, and the visit fee for a home visit. */
final class SaveServiceOptionsAction
{
    public function handle(Item $service, bool $atCustomer, bool $atProvider, string $visitFeeRupees, bool $online = false): Item
    {
        // Online is its own choice: no shop visit and no home visit (decision #55).
        if ($online) {
            $atCustomer = false;
            $atProvider = false;
        }

        if (! $atCustomer && ! $atProvider && ! $online) {
            throw new BookingBlockedException('Offer at least one place for the service.', 'serves_at_customer');
        }

        $fee = trim($visitFeeRupees) === '' ? 0 : Money::fromRupees($visitFeeRupees)->toPaise();

        if ($fee < 0) {
            throw new BookingBlockedException('The visit fee cannot be negative.', 'visit_fee_rupees');
        }

        $service->fill([
            'serves_at_customer' => $atCustomer,
            'serves_at_provider' => $atProvider,
            'serves_online' => $online,
            'visit_fee_paise' => $atCustomer ? $fee : 0,
        ])->save();

        return $service->refresh();
    }
}
