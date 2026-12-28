<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\SellerSubscription;
use App\Models\SubscriptionPlan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Subscription plans and the stores' periods on them. */
interface SubscriptionRepositoryContract
{
    /** Every plan, for the admin list. */
    public function planQuery(): Builder;

    public function findPlan(int $id): ?SubscriptionPlan;

    /** An active plan, or null — what a seller may pick. */
    public function findActivePlan(int $id, ?int $categoryId = null, bool $anyCategory = true): ?SubscriptionPlan;

    /** @return Collection<int, SubscriptionPlan> active plans, cheapest first */
    public function activePlans(?int $categoryId = null, bool $anyCategory = true): Collection;

    public function hasActivePlans(): bool;

    /** @return array<int|string, string> id => name, for filters */
    public function planOptions(): array;

    public function subscriptionCount(SubscriptionPlan $plan): int;

    /** Every request and period, with store and plan, for admin screens. */
    public function subscriptionQuery(): Builder;

    public function find(int $id): ?SellerSubscription;

    /** The period covering now for this store, or null. */
    public function runningFor(int $sellerId): ?SellerSubscription;

    /** Running, or ended within the grace period (requirement 6.14). */
    public function coveringFor(int $sellerId, int $graceDays): ?SellerSubscription;

    /** The open request for this store, or null. */
    public function pendingFor(int $sellerId): ?SellerSubscription;

    /** This store's period paid with that gateway order and already active, or null. */
    public function settledFor(int $sellerId, string $gatewayOrderId): ?SellerSubscription;

    /** The last day any confirmed period of this store runs to, or null. */
    public function latestEndFor(int $sellerId): ?CarbonInterface;

    /** @return Collection<int, SellerSubscription> this store's history, newest first */
    public function historyFor(int $sellerId, int $limit = 20): Collection;

    public function pendingCount(): int;
}
