<?php

declare(strict_types=1);

namespace App\Actions\Payout;

use App\Actions\Payout\Data\SettlementDraft;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Models\Booking;
use App\Models\Order;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\Wallet\SellerWallet;
use Illuminate\Support\Collection;

/**
 * Everything one settlement would cover: the store's delivered orders and
 * completed bookings of the period that were paid online and that no
 * settlement has claimed (requirement 9.3). The preview, the weekly minimum
 * and the run itself all read draft(), so what an admin is shown is what gets
 * built: only online money the store has not already withdrawn.
 */
final class UnsettledSales
{
    public function __construct(
        private readonly OrderRepositoryContract $orders,
        private readonly BookingRepositoryContract $bookings,
        private readonly SellerWallet $wallet,
    ) {}

    public function draft(int $sellerId, SettlementPeriod $period): SettlementDraft
    {
        return new SettlementDraft(
            $this->in($sellerId, $period),
            $this->wallet->summary($sellerId)->available(),
        );
    }

    /** @return Collection<int, Order|Booking> orders first, then bookings, each oldest first */
    private function in(int $sellerId, SettlementPeriod $period): Collection
    {
        return collect([
            ...$this->orders->unsettledDeliveredQuery($sellerId, $period->from(), $period->to())->get(),
            ...$this->bookings->unsettledCompletedQuery($sellerId, $period->from(), $period->to())->get(),
        ]);
    }
}
