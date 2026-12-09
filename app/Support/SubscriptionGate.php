<?php

declare(strict_types=1);

namespace App\Support;

use App\Repositories\Contracts\SubscriptionRepositoryContract;

/**
 * Does this store need a running plan, and has it got one?
 *
 * Once an admin offers at least one active plan, a store without a running
 * plan may not publish, and it disappears from the storefront entirely —
 * store page, products, services, cart and checkout (decided 09-12-2026:
 * "expired plan hides the store and all products"). The seller panel stays
 * open so the owner can renew.
 *
 * Until any plan is offered the gate is open: a marketplace with nothing to
 * buy cannot ask anyone to buy it. Answers are cached per instance, because a
 * bulk publish asks once per row.
 */
final class SubscriptionGate
{
    /** @var array<int, bool> */
    private array $answers = [];

    private ?bool $enforced = null;

    public function __construct(private readonly SubscriptionRepositoryContract $subscriptions) {}

    public function enforced(): bool
    {
        return $this->enforced ??= $this->subscriptions->hasActivePlans();
    }

    /** True when the store has a running plan, or no plan is required yet. */
    public function allowsPublishing(int $sellerId): bool
    {
        if (! $this->enforced()) {
            return true;
        }

        return $this->answers[$sellerId] ??= $this->subscriptions->runningFor($sellerId) !== null;
    }

    /** May customers see and buy from this store? The same answer as publishing. */
    public function allowsSelling(int $sellerId): bool
    {
        return $this->allowsPublishing($sellerId);
    }
}
