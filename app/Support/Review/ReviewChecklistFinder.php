<?php

declare(strict_types=1);

namespace App\Support\Review;

use App\Enums\ReviewSource;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;

/** The checklist of the customer's own order or booking; null for anybody else's id. */
final class ReviewChecklistFinder
{
    public function __construct(
        private readonly OrderRepositoryContract $orders,
        private readonly BookingRepositoryContract $bookings,
    ) {}

    public function find(ReviewSource $source, int $id, int $customerId): ?ReviewChecklist
    {
        $record = match ($source) {
            ReviewSource::Order => $this->orders->findForCustomer($id, $customerId),
            ReviewSource::Booking => $this->bookings->findForCustomer($id, $customerId),
        };

        return $record === null ? null : ReviewChecklist::of($record);
    }
}
