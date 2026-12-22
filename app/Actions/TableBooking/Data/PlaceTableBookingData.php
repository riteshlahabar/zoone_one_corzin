<?php

declare(strict_types=1);

namespace App\Actions\TableBooking\Data;

use Carbon\CarbonImmutable;

/** What the customer chose; who they are comes from the session, never the form. */
final readonly class PlaceTableBookingData
{
    public function __construct(
        public int $customerId,
        public int $sellerId,
        public CarbonImmutable $startsAt,
        public int $guests,
        public string $contactName,
        public string $contactPhone,
        public ?string $note = null,
    ) {}
}
