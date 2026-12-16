<?php

declare(strict_types=1);

namespace App\Actions\Payout;

use App\Actions\Payout\Data\SettlementPeriod;
use App\Models\Booking;
use App\Models\Order;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Support\Collection;

/**
 * Everything one settlement would cover: the store's delivered orders and
 * completed bookings of the period that no settlement has claimed
 * (requirement 9.3). The preview, the weekly minimum and the run itself all
 * read this list, so what an admin is shown is what gets built.
 */
final class UnsettledSales
{
    public function __construct(
        private readonly OrderRepositoryContract $orders,
        private readonly BookingRepositoryContract $bookings,
    ) {}

    /** @return Collection<int, Order|Booking> orders first, then bookings, each oldest first */
    public function in(int $sellerId, SettlementPeriod $period): Collection
    {
        return collect([
            ...$this->orders->unsettledDeliveredQuery($sellerId, $period->from(), $period->to())->get(),
            ...$this->bookings->unsettledCompletedQuery($sellerId, $period->from(), $period->to())->get(),
        ]);
    }
}
