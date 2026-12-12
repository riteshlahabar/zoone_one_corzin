<?php

declare(strict_types=1);

namespace App\Actions\Payout;

use App\Actions\Payout\Data\SettlementPeriod;
use App\Enums\BookingStatus;
use App\Exceptions\PayoutBlockedException;
use App\Models\Booking;
use App\Models\Order;
use App\Models\Payout;
use App\Models\PayoutLine;
use App\Models\Seller;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Turn one store's unsettled delivered orders into one settlement.
 *
 * It computes nothing. Every figure is copied from the snapshot columns the
 * order already carries, so a settlement can never disagree with the store's
 * earnings statement or with the commission that was actually charged — those
 * two screens read the same columns.
 *
 * An order reaches a settlement once: payout_lines.order_id is unique, and the
 * query excludes anything already lined. Both, deliberately — the query keeps
 * the run correct and the constraint keeps a concurrent run from paying twice.
 */
final class BuildSettlementAction
{
    public function __construct(private readonly OrderRepositoryContract $orders) {}

    /** @throws PayoutBlockedException */
    public function handle(Seller $seller, SettlementPeriod $period): Payout
    {
        $lines = $this->orders
            ->unsettledDeliveredQuery((int) $seller->id, $period->from(), $period->to())
            ->get()
            ->map(fn (Order $order): array => PayoutLine::attributesFromOrder($order))
            ->all();

        // Completed bookings of the period that are not settled yet (requirement 9.3).
        $lines = [...$lines, ...Booking::query()
            ->where('seller_id', $seller->id)
            ->where('status', BookingStatus::Completed->value)
            ->whereBetween('completed_at', [$period->from(), $period->to()])
            ->whereNotIn('id', PayoutLine::query()->whereNotNull('booking_id')->select('booking_id'))
            ->orderBy('completed_at')->get()
            ->map(fn (Booking $b): array => PayoutLine::attributesFromBooking($b))
            ->all()];

        if ($lines === []) {
            throw PayoutBlockedException::nothingToSettle((string) $seller->store_name);
        }

        try {
            return DB::transaction(fn (): Payout => $this->write($seller, $period, $lines));
        } catch (QueryException) {
            // The unique keys are the real guard against a double run; this
            // turns either of them into the message an admin can act on.
            throw PayoutBlockedException::alreadyBuilt((string) $seller->store_name);
        }
    }

    /** @param  list<array<string, int>>  $lines */
    private function write(Seller $seller, SettlementPeriod $period, array $lines): Payout
    {
        $payout = Payout::query()->create([
            'seller_id' => $seller->id,
            ...$period->toAttributes(),
            'orders_count' => count($lines),
            'gross_paise' => array_sum(array_column($lines, 'gross_paise')),
            'commission_paise' => array_sum(array_column($lines, 'commission_paise')),
            'net_paise' => array_sum(array_column($lines, 'net_paise')),
        ]);

        foreach ($lines as $line) {
            $payout->lines()->create($line);
        }

        return $payout->refresh()->load('lines');
    }
}
