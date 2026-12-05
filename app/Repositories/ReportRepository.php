<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Seller;
use App\Repositories\Contracts\ReportRepositoryContract;
use App\Support\SalesTotals;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

final class ReportRepository implements ReportRepositoryContract
{
    public function storeBreakdownQuery(
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?int $superCategoryId = null,
    ): Builder {
        $window = fn (Builder $q) => $this->delivered($q, $from, $to);

        return Seller::query()
            ->with('superCategory:id,name')
            ->when($superCategoryId !== null, fn (Builder $q) => $q->where('super_category_id', $superCategoryId))
            ->withCount(['orders as delivered_count' => $window])
            ->withSum(['orders as gmv_paise' => $window], 'grand_total_paise')
            ->withSum(['orders as commission_paise' => $window], 'commission_total_paise')
            ->withSum(['orders as payout_paise' => $window], 'seller_payout_paise')
            // A store that delivered nothing in the window is not a row in a
            // sales report; it is a store with no sales, and listing it would
            // bury the ones that did behind pages of zeroes.
            ->whereHas('orders', $window);
    }

    public function totals(
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?int $superCategoryId = null,
    ): SalesTotals {
        $row = $this->delivered(Order::query(), $from, $to)
            ->when(
                $superCategoryId !== null,
                fn (Builder $q) => $q->whereHas(
                    'seller',
                    fn (Builder $s) => $s->where('super_category_id', $superCategoryId),
                ),
            )
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw('COALESCE(SUM(grand_total_paise), 0) as gmv_paise')
            ->selectRaw('COALESCE(SUM(commission_total_paise), 0) as commission_paise')
            ->first();

        return SalesTotals::fromAggregate($row);
    }

    public function inFlightCount(?int $superCategoryId = null): int
    {
        return Order::query()
            ->live()
            ->when(
                $superCategoryId !== null,
                fn (Builder $q) => $q->whereHas(
                    'seller',
                    fn (Builder $s) => $s->where('super_category_id', $superCategoryId),
                ),
            )
            ->count();
    }

    /**
     * The one definition of a reportable order, applied to every figure here.
     *
     * Delivered, and dated by `delivered_at` rather than `placed_at`: a report
     * is read as "what did we earn in this window", and an order placed on the
     * last of the month and delivered on the first belongs to the month the
     * money was earned in — the same day settlement would claim it.
     */
    private function delivered(
        Builder $query,
        ?DateTimeInterface $from,
        ?DateTimeInterface $to,
    ): Builder {
        return $query
            ->where('status', OrderStatus::Delivered->value)
            ->when($from !== null, fn (Builder $q) => $q->where('delivered_at', '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->where('delivered_at', '<=', $to));
    }
}
