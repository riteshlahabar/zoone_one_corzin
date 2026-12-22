<?php

declare(strict_types=1);

namespace App\Actions\TableBooking\Data;

use Carbon\CarbonImmutable;

/**
 * What the customer chose; who they are comes from the session, never the
 * form. With food, $plates is item id => plates and $cartItemIds the dishes
 * that came from the basket. No amount: every price is read on the server.
 */
final readonly class PlaceTableBookingData
{
    /**
     * @param  array<int|string, mixed>  $plates
     * @param  list<int>  $cartItemIds
     */
    public function __construct(
        public int $customerId,
        public int $sellerId,
        public CarbonImmutable $startsAt,
        public int $guests,
        public string $contactName,
        public string $contactPhone,
        public ?string $note = null,
        public bool $withFood = false,
        public array $plates = [],
        public array $cartItemIds = [],
    ) {}
}
