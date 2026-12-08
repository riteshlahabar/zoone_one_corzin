<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Exceptions\BookingBlockedException;
use App\Models\Item;
use App\Support\Money;

/** Where a seller's service happens, and the visit fee for a home visit. */
final class SaveServiceOptionsAction
{
    public function handle(Item $service, bool $atCustomer, bool $atProvider, string $visitFeeRupees): Item
    {
        if (! $atCustomer && ! $atProvider) {
            throw new BookingBlockedException('Offer at least one place for the service.', 'serves_at_customer');
        }

        $fee = trim($visitFeeRupees) === '' ? 0 : Money::fromRupees($visitFeeRupees)->toPaise();

        if ($fee < 0) {
            throw new BookingBlockedException('The visit fee cannot be negative.', 'visit_fee_rupees');
        }

        $service->fill([
            'serves_at_customer' => $atCustomer,
            'serves_at_provider' => $atProvider,
            'visit_fee_paise' => $atCustomer ? $fee : 0,
        ])->save();

        return $service->refresh();
    }
}
