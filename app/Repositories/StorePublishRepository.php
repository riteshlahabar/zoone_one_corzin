<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\RevenueModel;
use App\Enums\SubscriptionStatus;
use App\Models\Seller;
use App\Repositories\Contracts\StorePublishRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class StorePublishRepository implements StorePublishRepositoryContract
{
    public function lock(int $storeId): ?Seller
    {
        return Seller::query()->lockForUpdate()->find($storeId);
    }

    public function waitingCount(): int
    {
        return Seller::query()->awaitingPublishApproval()->count();
    }

    public function toInvite(Builder $stores): Collection
    {
        return $stores
            ->approved()
            ->where('sellers.is_published', false)
            ->whereNull('sellers.publish_requested_at')
            ->whereNull('sellers.publish_reject_reason')
            ->where('sellers.revenue_model', '!=', RevenueModel::CommissionOnly->value)
            ->whereHas('subscriptions', fn (Builder $plan) => $plan->runningAt(now()))
            ->whereHas('subscriptions', fn (Builder $plan) => $plan
                ->where('status', SubscriptionStatus::Active->value)
                ->where('ends_at', '>', now())
                ->whereNull('publish_prompted_at'))
            ->orderBy('sellers.id')
            ->get();
    }
}
