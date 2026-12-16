<?php

declare(strict_types=1);

namespace App\Booking;

use App\Models\Booking;
use App\Models\CommissionSlab;
use App\Models\Item;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\GstRateResolver;
use App\Support\GstSplit;
use App\Support\Money;

/**
 * What a booking owes ZooneOne and leaves the provider, whenever its price is
 * set: at booking, and again when the customer accepts a quotation or a
 * revised price (point 78: the confirmed final service amount).
 *
 * Requirements 8.1–8.3, as OrderLineData does for orders: commission is taken
 * on the price after the coupon, without GST (prices are GST-inclusive) and
 * without the visit fee, which like delivery is the provider's. The rate is
 * chosen once, when the booking is placed, and kept.
 */
final class BookingCommission
{
    public function __construct(
        private readonly SellerRepositoryContract $sellers,
        private readonly GstRateResolver $gstRates,
    ) {}

    /** @return array<string, int|null> the rate snapshot and the money columns of a new booking */
    public function forNewBooking(Item $service, int $pricePaise, int $visitFeePaise, int $discountPaise): array
    {
        $category = $service->loadMissing('category')->category;
        $marketplaceId = $category === null ? null : (int) ($category->parent_id ?? $category->id);
        $slab = $this->sellers->commissionWithSource($service->seller, $marketplaceId)['slab'];

        return [
            'commission_slab_id' => $slab?->exists ? (int) $slab->id : null,
            'commission_rate_bps' => (int) ($slab?->rate_bps ?? 0),
            ...$this->amounts($slab, $this->gstRates->bpsFor($service, $service->seller), $pricePaise, $visitFeePaise, $discountPaise),
        ];
    }

    /** @return array<string, int> the money columns at a newly agreed price, at the booking's own rate */
    public function forAgreedPrice(Booking $booking, int $pricePaise, int $discountPaise): array
    {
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

    /** @return array{total_paise: int, commission_paise: int, seller_payout_paise: int} */
    private function amounts(?CommissionSlab $rate, int $gstBps, int $price, int $visitFee, int $discount): array
    {
        $net = max(0, $price - $discount);
        $base = Money::fromPaise(GstSplit::ofInclusive($net, $gstBps)->taxablePaise);
        // A flat fee never takes more than the customer pays for the service.
        $commission = $rate === null ? 0 : min($rate->commissionOn($base)->toPaise(), $net);
        $total = $price + $visitFee - $discount;

        return [
            'total_paise' => $total,
            'commission_paise' => $commission,
            'seller_payout_paise' => $total - $commission,
        ];
    }
}
