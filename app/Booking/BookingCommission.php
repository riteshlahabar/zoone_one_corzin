<?php

declare(strict_types=1);

namespace App\Booking;

use App\Models\Booking;
use App\Models\CommissionSlab;
use App\Models\Item;
use App\Pricing\CommissionCharge;
use App\Pricing\ItemCommissionRate;
use App\Support\GstRateResolver;
use App\Support\Money;

/**
 * What a booking owes ZooneOne and leaves the provider, whenever its price is
 * set: at booking, and again when the customer accepts a quotation or a
 * revised price (point 78: the confirmed final service amount).
 *
 * Requirements 8.1–8.3, as OrderLineData does for orders: commission is taken
 * on the price after the coupon, without GST (prices are GST-inclusive) and
 * without the visit fee, which like delivery is the provider's. The rate is
 * chosen once, when the booking is placed, and kept. A booking with several
 * services adds up what BundleCommission charges on each.
 */
final class BookingCommission
{
    public function __construct(
        private readonly ItemCommissionRate $rates,
        private readonly GstRateResolver $gstRates,
        private readonly BundleCommission $bundles,
    ) {}

    /** @return array<string, int|null> the rate snapshot and the money columns of a new booking */
    public function forNewBooking(Item $service, int $pricePaise, int $visitFeePaise, int $discountPaise): array
    {
        $rate = $this->rates->for($service->seller, $service);
        $slab = $rate->slab;

        return [
            'commission_slab_id' => $slab?->exists ? (int) $slab->id : null,
            'commission_rate_bps' => (int) ($slab?->rate_bps ?? 0),
            ...$this->amounts($slab, $rate->gstRateBps, $pricePaise, $visitFeePaise, $discountPaise),
        ];
    }

    /**
     * The same for whatever the customer booked, and the columns of each
     * service when there are several. Their rates can differ, so the booking
     * then names no slab and its rate is the average they come to.
     *
     * @return array{booking: array<string, int|null>, services: list<array<string, int>>}
     */
    public function forNewBundle(ServiceBundle $bundle, int $visitFeePaise, int $discountPaise): array
    {
        if (! $bundle->hasSeveral()) {
            $booking = $this->forNewBooking($bundle->first()->service, $bundle->price()->toPaise(), $visitFeePaise, $discountPaise);

            return ['booking' => $booking, 'services' => []];
        }

        $lines = $this->bundles->forNewBooking($bundle, $discountPaise);

        return ['booking' => [
            'commission_slab_id' => null,
            'commission_rate_bps' => $this->averageRate($lines),
            ...$this->sumOf($lines, $visitFeePaise, $discountPaise),
        ], 'services' => $lines];
    }

    /** @return array<string, int> the money columns at a newly agreed price, at the booking's own rate */
    public function forAgreedPrice(Booking $booking, int $pricePaise, int $discountPaise): array
    {
        if ($booking->hasSeveralServices()) {
            return $this->sumOf($this->bundles->forAgreedPrice($booking, $pricePaise, $discountPaise), (int) $booking->visit_fee_paise, $discountPaise);
        }

        $service = $booking->service;
        $gstBps = $service === null ? 0 : $this->gstRates->bpsFor($service, $booking->seller);

        return $this->amounts($this->bookedRate($booking), $gstBps, $pricePaise, (int) $booking->visit_fee_paise, $discountPaise);
    }

    /**
     * The rate copied onto the booking, never the slab's present one. Bookings
     * carry no copy of the flat fee, so that part is read from their slab.
     */
    private function bookedRate(Booking $booking): CommissionSlab
    {
        $slab = $booking->commission_slab_id === null
            ? null
            : CommissionSlab::query()->find($booking->commission_slab_id);

        return new CommissionSlab([
            'rate_bps' => (int) $booking->commission_rate_bps,
            'flat_fee_paise' => (int) ($slab?->flat_fee_paise ?? 0),
        ]);
    }

    /**
     * @param  array<int, array<string, int>>  $lines
     * @return array{total_paise: int, commission_paise: int, seller_payout_paise: int}
     */
    private function sumOf(array $lines, int $visitFee, int $discount): array
    {
        return $this->totals(array_sum(array_column($lines, 'price_paise')), $visitFee, $discount, array_sum(array_column($lines, 'commission_paise')));
    }

    /** @param  array<int, array<string, int>>  $lines */
    private function averageRate(array $lines): int
    {
        $charged = array_sum(array_map(fn (array $l): int => $l['price_paise'] - $l['discount_paise'], $lines));

        return $charged <= 0 ? 0 : (int) round(array_sum(array_map(
            fn (array $l): int => $l['commission_rate_bps'] * ($l['price_paise'] - $l['discount_paise']),
            $lines,
        )) / $charged);
    }

    /** @return array{total_paise: int, commission_paise: int, seller_payout_paise: int} */
    private function amounts(?CommissionSlab $rate, int $gstBps, int $price, int $visitFee, int $discount): array
    {
        $net = max(0, $price - $discount);
        // A flat fee never takes more than the customer pays for the service.
        $commission = $rate === null ? 0 : CommissionCharge::on($rate, Money::fromPaise($net), $gstBps)->toPaise();

        return $this->totals($price, $visitFee, $discount, $commission);
    }

    /** @return array{total_paise: int, commission_paise: int, seller_payout_paise: int} */
    private function totals(int $price, int $visitFee, int $discount, int $commission): array
    {
        $total = $price + $visitFee - $discount;

        return [
            'total_paise' => $total,
            'commission_paise' => $commission,
            'seller_payout_paise' => $total - $commission,
        ];
    }
}
