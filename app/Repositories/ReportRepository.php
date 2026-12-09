<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Order;
use App\Models\Seller;
use App\Repositories\Concerns\ScopesDeliveredWindow;
use App\Repositories\Contracts\ReportRepositoryContract;
use App\Support\SalesTotals;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class ReportRepository implements ReportRepositoryContract
{
    use ScopesDeliveredWindow;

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

    public function deliveredOrderQuery(
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?int $superCategoryId = null,
    ): Builder {
        return $this->inVertical(
            $this->delivered(Order::query(), $from, $to),
            $superCategoryId,
        )->with(['seller:id,store_name,super_category_id', 'seller.superCategory:id,name']);
    }

    public function totals(
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?int $superCategoryId = null,
    ): SalesTotals {
        $row = $this->inVertical($this->delivered(Order::query(), $from, $to), $superCategoryId)
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw('COALESCE(SUM(grand_total_paise), 0) as gmv_paise')
            ->selectRaw('COALESCE(SUM(commission_total_paise), 0) as commission_paise')
            ->first();

        return SalesTotals::fromAggregate($row);
    }

    public function deliveredFigures(DateTimeInterface $from, DateTimeInterface $to): Collection
    {
        return $this->delivered(Order::query(), $from, $to)
            ->toBase()
            ->get(['delivered_at', 'grand_total_paise', 'commission_total_paise']);
    }

    public function inFlightCount(?int $superCategoryId = null): int
    {
        return $this->inVertical(Order::query()->live(), $superCategoryId)->count();
    }
}
