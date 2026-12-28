<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\RevenueModel;
use App\Models\Seller;
use App\Repositories\Contracts\StorePublishRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which store the "Now publish your store" popup is for (owner, 28-12-2026).
 * It opens by itself once per plan period, however the plan started: free, paid
 * online, or confirmed by ZooneOne while the seller was away.
 */
final class PublishInvitation
{
    public function __construct(private readonly StorePublishRepositoryContract $stores) {}

    /** The store the popup opens for by itself: $open when it is due, else another one of $stores. */
    public function due(Builder $stores, Seller $open): ?Seller
    {
        $due = $this->stores->toInvite($stores);

        return $due->firstWhere('id', $open->id) ?? $due->first();
    }

    public function isDue(Seller $store): bool
    {
        return $this->stands($store) && $this->stores->toInvite(Seller::query()->whereKey($store->id))->isNotEmpty();
    }

    /** Publishing is still the seller's step, for a store that sells on a plan. */
    public function stands(Seller $store): bool
    {
        return ! $store->is_published
            && ! $store->awaitsPublishApproval()
            && $store->status->canTrade()
            && ($store->revenue_model ?? RevenueModel::SubscriptionCommission)->needsSubscription();
    }
}
