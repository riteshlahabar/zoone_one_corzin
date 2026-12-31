<?php

declare(strict_types=1);

namespace App\Actions\Lodging\Data;

use Carbon\CarbonImmutable;

/**
 * What the customer chose; who they are comes from the session, never the
 * form. The room type, the rooms and the coupon are looked up among the lodge's
 * own. No amount: the price and the discount are worked out on the server.
 */
final readonly class PlaceLodgingBookingData
{
    /**
     * @param  int  $rooms  how many rooms of the type, all for the same dates
     * @param  list<int>  $roomIds  the rooms picked, as many as $rooms
     */
    public function __construct(
        public int $customerId,
        public int $sellerId,
        public int $roomTypeId,
        public CarbonImmutable $checkIn,
        public CarbonImmutable $checkOut,
        public int $guests,
        public int $rooms,
        public array $roomIds,
        public string $contactName,
        public string $contactPhone,
        public ?int $couponId = null,
    ) {}
}
