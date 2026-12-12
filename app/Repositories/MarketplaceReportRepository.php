<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ItemStatus;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\Item;
use App\Models\OrderLine;
use App\Models\Seller;
use App\Models\User;
use App\Repositories\Concerns\ScopesDeliveredWindow;
use App\Repositories\Contracts\MarketplaceReportRepositoryContract;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

final class MarketplaceReportRepository implements MarketplaceReportRepositoryContract
{
    use ScopesDeliveredWindow;

    public function sellerQuery(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): Builder
    {
        $window = fn (Builder $q) => $this->delivered($q, $from, $to);

        return Seller::query()
            ->with(['category:id,name,parent_id,business_type', 'runningSubscription'])
            ->withCount([
                'items as items_count' => fn (Builder $q) => $q->standalone(),
                'items as live_items_count' => fn (Builder $q) => $q->standalone()->where('status', ItemStatus::Published->value),
                'orders as delivered_count' => $window,
            ])
            ->withSum(['orders as gmv_rupees' => $window], 'grand_total')
            ->withSum(['orders as commission_rupees' => $window], 'commission_total');
    }

    public function sellerTotals(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): array
    {
        return [
            'stores' => Seller::query()->count(),
            'approved' => Seller::query()->where('status', SellerStatus::Approved->value)->count(),
            'onPlan' => Seller::query()->whereHas('subscriptions', fn (Builder $q) => $q->runningAt(now()))->count(),
            'selling' => Seller::query()->whereHas('orders', fn (Builder $q) => $this->delivered($q, $from, $to))->count(),
        ];
    }

    public function customerQuery(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): Builder
    {
        $window = fn (Builder $q) => $this->delivered($q, $from, $to);

        return User::query()
            ->role(UserRole::Customer)
            ->with('orderedStores:sellers.id,store_name')
            ->withCount(['orders as delivered_count' => $window])
            ->withSum(['orders as spend_rupees' => $window], 'grand_total')
            ->withMax(['orders as last_delivered_at' => $window], 'delivered_at')
            ->withCasts(['last_delivered_at' => 'datetime'])
            ->whereHas('orders', $window);
    }

    public function customerTotals(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): array
    {
        $window = fn (Builder $q) => $this->delivered($q, $from, $to);
        $customers = fn () => User::query()->role(UserRole::Customer);

        return [
            'customers' => $customers()->count(),
            'joined' => $customers()
                ->when($from !== null, fn (Builder $q) => $q->where('created_at', '>=', $from))
                ->when($to !== null, fn (Builder $q) => $q->where('created_at', '<=', $to))
                ->count(),
            'buyers' => $customers()->whereHas('orders', $window)->count(),
            'repeat' => $customers()->whereHas('orders', $window, '>=', 2)->count(),
        ];
    }

    public function itemQuery(?DateTimeInterface $from = null, ?DateTimeInterface $to = null, ?string $businessType = null): Builder
    {
        $sold = fn (Builder $q) => $q->whereHas('order', fn (Builder $o) => $this->inVertical($this->delivered($o, $from, $to), $businessType));

        return Item::query()
            ->with(['seller:id,seller_account_id,is_published,store_name', 'category:id,name'])
            ->withSum(['orderLines as units_sold' => $sold], 'quantity')
            ->withSum(['orderLines as revenue_rupees' => $sold], 'line_total')
            ->withSum(['orderLines as commission_rupees' => $sold], 'commission')
            ->whereHas('orderLines', $sold);
    }

    public function itemTotals(?DateTimeInterface $from = null, ?DateTimeInterface $to = null, ?string $businessType = null): array
    {
        $row = OrderLine::query()
            ->whereHas('order', fn (Builder $o) => $this->inVertical($this->delivered($o, $from, $to), $businessType))
            ->selectRaw('COALESCE(SUM(quantity), 0) as units')
            ->selectRaw('ROUND(COALESCE(SUM(line_total), 0) * 100) as revenue')
            ->selectRaw('ROUND(COALESCE(SUM(commission), 0) * 100) as commission')
            ->selectRaw('COUNT(DISTINCT item_id) as items')
            ->first();

        return [
            'units' => (int) ($row->units ?? 0),
            'revenuePaise' => (int) ($row->revenue ?? 0),
            'commissionPaise' => (int) ($row->commission ?? 0),
            'items' => (int) ($row->items ?? 0),
        ];
    }
}
