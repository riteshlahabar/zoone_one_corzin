<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\RevenueModel;
use App\Models\BusinessSetting;
use App\Models\Seller;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

/**
 * Does this store need a running plan, and has it got one?
 *
 * Consolidated requirements 6: the answer depends on the store's revenue
 * model. A Commission-only store never needs a plan. The other two need one
 * once an admin offers at least one active plan (until then the gate is open:
 * a marketplace with nothing to buy cannot ask anyone to buy it).
 *
 * - Publishing needs a paid, running period — a pending or failed payment
 *   never counts (4.12).
 * - Selling (store visible, cart, checkout) carries on through the grace
 *   period after expiry (6.14–6.15); after it the store is unpublished by
 *   `subscriptions:enforce` (6.16).
 *
 * Answers are cached per instance, because a bulk check asks once per row.
 */
final class SubscriptionGate
{
    /** @var array<string, bool> */
    private array $answers = [];

    private ?bool $enforced = null;

    public function __construct(private readonly SubscriptionRepositoryContract $subscriptions) {}

    public function enforced(): bool
    {
        return $this->enforced ??= $this->subscriptions->hasActivePlans();
    }

    public function graceDays(): int
    {
        $days = app(BusinessSettingRepositoryContract::class)->current()->subscription_grace_days ?? null;

        return max(0, (int) ($days ?? BusinessSetting::DEFAULTS['subscription_grace_days']));
    }

    public function needsPlan(int $sellerId): bool
    {
        if (! $this->enforced()) {
            return false;
        }

        $store = Seller::query()->whereKey($sellerId)->first(['id', 'revenue_model', 'category_id']);

        if (! ($store?->revenue_model ?? RevenueModel::SubscriptionCommission)->needsSubscription()) {
            return false;
        }

        // Plans are category-linked (6.5): a store is asked for one only when a
        // plan is offered for its main category; otherwise it could never comply.
        return SubscriptionPlan::query()->active()
            ->forCategory($store?->category_id === null ? null : (int) $store->category_id)->exists();
    }

    public function allowsPublishing(int $sellerId): bool
    {
        return $this->answers['p'.$sellerId] ??= ! $this->needsPlan($sellerId)
            || $this->subscriptions->runningFor($sellerId) !== null;
    }

    public function allowsSelling(int $sellerId): bool
    {
        return $this->answers['s'.$sellerId] ??= ! $this->needsPlan($sellerId)
            || $this->subscriptions->coveringFor($sellerId, $this->graceDays()) !== null;
    }

    /** The storefront's version of allowsSelling, for a sellers query. */
    public function constrainToSelling(Builder $sellers): void
    {
        if (! $this->enforced()) {
            return;
        }

        $grace = $this->graceDays();

        $sellers->where(fn (Builder $q) => $q
            ->where('sellers.revenue_model', RevenueModel::CommissionOnly->value)
            ->orWhereHas('subscriptions', fn (Builder $plan) => $plan->coversAt(now(), $grace))
            // No active plan offered for the store's main category: nothing to buy.
            ->orWhereNotExists(fn ($plans) => $plans->selectRaw('1')->from('subscription_plans')
                ->where('subscription_plans.is_active', true)
                ->where(fn ($fit) => $fit
                    ->whereNotExists(fn ($any) => $any->selectRaw('1')->from('subscription_plan_categories')
                        ->whereColumn('subscription_plan_categories.subscription_plan_id', 'subscription_plans.id'))
                    ->orWhereExists(fn ($own) => $own->selectRaw('1')->from('subscription_plan_categories')
                        ->whereColumn('subscription_plan_categories.subscription_plan_id', 'subscription_plans.id')
                        ->whereColumn('subscription_plan_categories.category_id', 'sellers.category_id')))));
    }
}
