<?php

declare(strict_types=1);

namespace App\Actions\TableBooking\Data;

use Carbon\CarbonImmutable;

/**
 * What the customer chose; who they are comes from the session, never the
 * form. $tableId is looked up among the store's own tables. With food,
 * $plates is item id => plates and $cartItemIds the dishes that came from the
 * basket. No amount: every price is read on the server.
 */
final readonly class PlaceTableBookingData
{
    /**
     * @param  array<int|string, mixed>  $plates
     * @param  list<int>  $cartItemIds
     * @param  string  $tableTitle  how the page named the table, only to say which one is gone
     */
    public function __construct(
        public int $customerId,
        public int $sellerId,
        public CarbonImmutable $startsAt,
        public int $guests,
        public int $tableId,
        public string $contactName,
        public string $contactPhone,
        public ?string $note = null,
        public bool $withFood = false,
        public array $plates = [],
        public array $cartItemIds = [],
        public string $tableTitle = '',
    ) {}
}
