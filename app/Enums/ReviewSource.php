<?php

declare(strict_types=1);

namespace App\Enums;

/** What a customer finished and may now review. */
enum ReviewSource: string
{
    case Order = 'order';

    case Booking = 'booking';

    /** A restaurant visit: only the shop is rated. */
    case TableBooking = 'table_booking';

    /** The reviews and review_prompts column that points at it. */
    public function column(): string
    {
        return $this->value.'_id';
    }
}
