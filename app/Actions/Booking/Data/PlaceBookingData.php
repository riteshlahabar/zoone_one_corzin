<?php

declare(strict_types=1);

namespace App\Actions\Booking\Data;

use App\Enums\ServiceLocation;
use Carbon\CarbonImmutable;

/**
 * What a customer chose across the booking steps. Ids only — every price,
 * name and duration is read fresh from the catalog by PlaceBookingAction, so
 * nothing the browser sends can set what the booking costs.
 *
 * $answers is question id => chosen option, for $serviceId. $others are the
 * further services of the same shop booked together with it.
 */
final class PlaceBookingData
{
    /**
     * @param  array<int, string>  $answers
     * @param  list<ChosenService>  $others
     */
    public function __construct(
        public readonly int $customerId,
        public readonly int $serviceId,
        public readonly int $packageId,
        public readonly ServiceLocation $location,
        public readonly ?int $addressId,
        public readonly CarbonImmutable $startsAt,
        public readonly array $answers = [],
        public readonly ?string $notes = null,
        /** A seller coupon code; re-checked by PlaceBookingAction. */
        public readonly ?string $couponCode = null,
        // Requirement 7.1: pay online now, or pay the provider after the service.
        public readonly bool $payOnline = false,
        public readonly array $others = [],
    ) {}
}
