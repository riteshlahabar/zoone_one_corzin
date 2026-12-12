<?php

declare(strict_types=1);

namespace App\Actions\Payout;

use App\Actions\Payout\Data\SettlementPeriod;
use App\Enums\BookingStatus;
use App\Enums\OrderStatus;
use App\Exceptions\PayoutBlockedException;
use App\Models\Booking;
use App\Models\Order;
use App\Models\PayoutLine;
use App\Models\Seller;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

/**
 * Requirements 9.3, 9.7–9.8: settlements run weekly, store by store, for
 * everything delivered or completed up to last Sunday that is not settled yet
 * (and is past its return window). A store whose settlement would be under
 * ₹500 is skipped; its orders wait for a later week.
 */
final class RunWeeklySettlementsAction
{
    public const MINIMUM_PAISE = 50_000;

    public function __construct(private readonly BuildSettlementAction $build) {}

    /** @return array{built: int, skipped: int} */
    public function run(): array
    {
        $end = IstDate::today()->startOfWeek()->subDay(); // last Sunday
        $result = ['built' => 0, 'skipped' => 0];

        Seller::query()->orderBy('id')->each(function (Seller $store) use ($end, &$result): void {
            $start = $this->earliestUnsettled((int) $store->id);

            if ($start === null || $start->greaterThan($end)) {
                return;
            }

            $period = SettlementPeriod::between($start->format('Y-m-d'), $end->format('Y-m-d'));

            if ($this->previewNet($store, $period) < self::MINIMUM_PAISE) {
                $result['skipped']++;

                return;
            }

            try {
                $this->build->handle($store, $period);
                $result['built']++;
            } catch (PayoutBlockedException $e) {
                Log::info('Weekly settlement not built.', ['store' => $store->id, 'reason' => $e->getMessage()]);
            }
        });

        return $result;
    }

    private function earliestUnsettled(int $storeId): ?CarbonImmutable
    {
        $order = Order::query()->where('seller_id', $storeId)->where('status', OrderStatus::Delivered->value)
            ->whereDoesntHave('payoutLine')->min('delivered_at');
        $booking = Booking::query()->where('seller_id', $storeId)->where('status', BookingStatus::Completed->value)
            ->whereNotIn('id', PayoutLine::query()->whereNotNull('booking_id')->select('booking_id'))->min('completed_at');

        $dates = array_filter([$order, $booking]);

        return $dates === [] ? null : IstDate::parseDate(substr((string) min($dates), 0, 10));
    }

    private function previewNet(Seller $store, SettlementPeriod $period): int
    {
        $orders = app(OrderRepositoryContract::class)
            ->unsettledDeliveredQuery((int) $store->id, $period->from(), $period->to())->sum('seller_payout');
        $bookings = Booking::query()->where('seller_id', $store->id)->where('status', BookingStatus::Completed->value)
            ->whereBetween('completed_at', [$period->from(), $period->to()])
            ->whereNotIn('id', PayoutLine::query()->whereNotNull('booking_id')->select('booking_id'))->sum('seller_payout');

        return (int) round(((float) $orders + (float) $bookings) * 100);
    }
}
