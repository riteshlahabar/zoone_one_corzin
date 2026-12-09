<?php

declare(strict_types=1);

namespace App\Support;

use App\Repositories\Contracts\SubscriptionRepositoryContract;

/**
 * May this store put products live? Yes while it has a running plan.
 *
 * Until an admin offers at least one active plan the gate stays open: a
 * marketplace with no plans to buy cannot ask anyone to buy one, and closing
 * it would freeze every catalog the day this shipped. Answers are cached per
 * store for the request, because a bulk publish asks once per row.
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

    public function allowsPublishing(int $sellerId): bool
    {
        if (! $this->enforced()) {
            return true;
        }

        return $this->answers[$sellerId] ??= $this->subscriptions->runningFor($sellerId) !== null;
    }
}
