<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BusinessType;
use App\Models\Booking;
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
        ?string $businessType = null,
    ): Builder {
        $window = fn (Builder $q) => $this->delivered($q, $from, $to);

        return Seller::query()
            ->with('category:id,name,parent_id,business_type')
            ->when(BusinessType::tryFrom((string) $businessType) !== null, fn (Builder $q) => $q->ofBusinessType(BusinessType::from((string) $businessType)))
            ->withCount(['orders as delivered_count' => $window])
            ->withSum(['orders as gmv_rupees' => $window], 'grand_total')
            ->withSum(['orders as commission_rupees' => $window], 'commission_total')
            ->withSum(['orders as payout_rupees' => $window], 'seller_payout')
            // A store that delivered nothing in the window is not a row in a
            // sales report; it is a store with no sales, and listing it would
            // bury the ones that did behind pages of zeroes.
            ->whereHas('orders', $window);
    }

    public function deliveredOrderQuery(
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?string $businessType = null,
    ): Builder {
        return $this->inVertical(
            $this->delivered(Order::query(), $from, $to),
            $businessType,
        )->with(['seller:id,seller_account_id,is_published,store_name,category_id', 'seller.category:id,name,parent_id,business_type']);
    }

    public function totals(
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?string $businessType = null,
    ): SalesTotals {
        $row = $this->inVertical($this->delivered(Order::query(), $from, $to), $businessType)
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw('ROUND(COALESCE(SUM(grand_total), 0) * 100) as gmv_paise')
            ->selectRaw('ROUND(COALESCE(SUM(commission_total), 0) * 100) as commission_paise')
            ->first();

        return SalesTotals::fromAggregate($row);
    }

    public function bookingTotals(
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?string $businessType = null,
    ): SalesTotals {
        // toBase(): on a Booking model "commission_paise" reads the commission
        // column (StoresRupees), not this aggregate, and would answer zero.
        $row = $this->inVertical($this->completed(Booking::query(), $from, $to), $businessType)
            ->toBase()
            ->selectRaw('COUNT(*) as bookings_count')
            ->selectRaw('ROUND(COALESCE(SUM(total), 0) * 100) as gmv_paise')
            ->selectRaw('ROUND(COALESCE(SUM(commission), 0) * 100) as commission_paise')
            ->first();

        return SalesTotals::fromAggregate($row);
    }

    public function deliveredFigures(DateTimeInterface $from, DateTimeInterface $to): Collection
    {
        $bookings = $this->completed(Booking::query(), $from, $to)
            ->toBase()
            ->selectRaw('completed_at as delivered_at, ROUND(total * 100) as grand_total_paise, ROUND(commission * 100) as commission_total_paise')
            ->get();

        return $this->delivered(Order::query(), $from, $to)
            ->toBase()
            ->selectRaw('delivered_at, ROUND(grand_total * 100) as grand_total_paise, ROUND(commission_total * 100) as commission_total_paise')
            ->get()
            ->concat($bookings);
    }

    public function inFlightCount(?string $businessType = null): int
    {
        return $this->inVertical(Order::query()->live(), $businessType)->count();
    }
}
