<?php

declare(strict_types=1);

namespace App\Actions\Booking\Data;

/**
 * One more service the customer added to a booking: ids and answers only, as
 * in PlaceBookingData. $answers is question id => chosen option.
 */
final readonly class ChosenService
{
    /** @param array<int, string> $answers */
    public function __construct(
        public int $serviceId,
        public int $packageId,
        public array $answers = [],
    ) {}
}
