<?php

declare(strict_types=1);

namespace App\Booking;

use App\Coupon\DiscountAllocator;
use App\Models\Booking;
use App\Models\BookingService;
use App\Models\CommissionSlab;
use App\Pricing\CommissionCharge;
use App\Pricing\ItemCommissionRate;
use App\Support\GstRateResolver;
use App\Support\Money;

/**
 * The money of each service in a booking that has several. As on the lines of
 * an order, every service is charged at its own rate and flat fee, on its own
 * price less its share of the coupon, without GST. BookingCommission adds the
 * services up for the booking itself.
 */
final class BundleCommission
{
    public function __construct(
        private readonly ItemCommissionRate $rates,
        private readonly GstRateResolver $gstRates,
    ) {}

    /** @return list<array<string, int>> the money columns of `booking_services`, in the bundle's order */
    public function forNewBooking(ServiceBundle $bundle, int $discountPaise): array
    {
        $prices = $bundle->prices();
        $discounts = DiscountAllocator::allocate($discountPaise, $prices);

        return array_map(function (BundledService $bundled, int $price, int $discount): array {
            $rate = $this->rates->for($bundled->service->seller, $bundled->service);
            $charge = new CommissionSlab([
                'rate_bps' => (int) ($rate->slab?->rate_bps ?? 0),
                'flat_fee_paise' => (int) ($rate->slab?->flat_fee_paise ?? 0),
            ]);

            return [
                'commission_rate_bps' => (int) $charge->rate_bps,
                'commission_flat_fee_paise' => (int) $charge->flat_fee_paise,
                ...$this->amounts($charge, $rate->gstRateBps, $price, $discount),
            ];
        }, $bundle->services, $prices, $discounts);
    }

    /**
     * The same columns at a newly agreed price for the whole booking. The
     * price is shared over the services as their old prices stood, and each
     * keeps the rate it was booked at.
     *
     * @return array<int, array<string, int>> by booking_services id
     */
    public function forAgreedPrice(Booking $booking, int $pricePaise, int $discountPaise): array
    {
        $services = $booking->services->values();
        $prices = $this->share($pricePaise, $services->map(fn (BookingService $s): int => (int) $s->price_paise)->all());
        $discounts = DiscountAllocator::allocate($discountPaise, $prices);
        $money = [];

        foreach ($services as $i => $line) {
            $charge = new CommissionSlab([
                'rate_bps' => (int) $line->commission_rate_bps,
                'flat_fee_paise' => (int) $line->commission_flat_fee_paise,
            ]);
            $gstBps = $line->service === null ? 0 : $this->gstRates->bpsFor($line->service, $booking->seller);
            $money[(int) $line->id] = $this->amounts($charge, $gstBps, $prices[$i], $discounts[$i]);
        }

        return $money;
    }

    /** @return array{price_paise: int, discount_paise: int, commission_paise: int} */
    private function amounts(CommissionSlab $charge, int $gstBps, int $price, int $discount): array
    {
        return [
            'price_paise' => $price,
            'discount_paise' => $discount,
            'commission_paise' => CommissionCharge::on($charge, Money::fromPaise(max(0, $price - $discount)), $gstBps)->toPaise(),
        ];
    }

    /**
     * Shares are rounded down and the last takes the rest, so they add up to
     * the price; sharing the old price out again changes nothing.
     *
     * @param  list<int>  $old
     * @return list<int>
     */
    private function share(int $price, array $old): array
    {
        $sum = array_sum($old);
        $shares = array_map(fn (int $was): int => $sum === 0 ? 0 : intdiv($price * $was, $sum), array_slice($old, 0, -1));

        return [...$shares, $price - array_sum($shares)];
    }
}
