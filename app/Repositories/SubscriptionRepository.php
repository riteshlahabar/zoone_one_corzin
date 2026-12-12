<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\SubscriptionStatus;
use App\Models\SellerSubscription;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class SubscriptionRepository implements SubscriptionRepositoryContract
{
    public function planQuery(): Builder
    {
        return SubscriptionPlan::query()->withCount('subscriptions');
    }

    public function findPlan(int $id): ?SubscriptionPlan
    {
        return SubscriptionPlan::query()->find($id);
    }

    public function findActivePlan(int $id): ?SubscriptionPlan
    {
        return SubscriptionPlan::query()->active()->whereKey($id)->first();
    }

    public function activePlans(): Collection
    {
        return SubscriptionPlan::query()->active()
            ->orderBy('price')->orderBy('duration_days')->get();
    }

    public function hasActivePlans(): bool
    {
        return SubscriptionPlan::query()->active()->exists();
    }

    public function planOptions(): array
    {
        return SubscriptionPlan::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    public function subscriptionCount(SubscriptionPlan $plan): int
    {
        return $plan->subscriptions()->count();
    }

    public function subscriptionQuery(): Builder
    {
        return SellerSubscription::query()->with(['seller:id,seller_account_id,is_published,store_name,city', 'decidedBy:id,name']);
    }

    public function find(int $id): ?SellerSubscription
    {
        return $this->subscriptionQuery()->whereKey($id)->first();
    }

    public function runningFor(int $sellerId): ?SellerSubscription
    {
        return SellerSubscription::query()
            ->where('seller_id', $sellerId)
            ->runningAt(now())
            ->orderByDesc('ends_at')
            ->first();
    }

    public function pendingFor(int $sellerId): ?SellerSubscription
    {
        return SellerSubscription::query()
            ->where('seller_id', $sellerId)
            ->where('status', SubscriptionStatus::Pending->value)
            ->latest('id')
            ->first();
    }

    public function latestEndFor(int $sellerId): ?CarbonInterface
    {
        $row = SellerSubscription::query()
            ->where('seller_id', $sellerId)
            ->where('status', SubscriptionStatus::Active->value)
            ->where('ends_at', '>', now())
            ->orderByDesc('ends_at')
            ->first(['ends_at']);

        return $row?->ends_at;
    }

    public function historyFor(int $sellerId, int $limit = 20): Collection
    {
        return SellerSubscription::query()
            ->where('seller_id', $sellerId)
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function pendingCount(): int
    {
        return SellerSubscription::query()
            ->where('status', SubscriptionStatus::Pending->value)
            ->count();
    }
}
