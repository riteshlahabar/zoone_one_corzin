<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Exceptions\DeleteBlockedException;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\SubscriptionRepositoryContract;

/** Delete a plan nobody has ever subscribed to. One with history is deactivated instead. */
final class DeleteSubscriptionPlanAction
{
    public function __construct(private readonly SubscriptionRepositoryContract $subscriptions) {}

    /** @throws DeleteBlockedException */
    public function handle(SubscriptionPlan $plan): void
    {
        $count = $this->subscriptions->subscriptionCount($plan);

        if ($count > 0) {
            throw DeleteBlockedException::because('plan', [str('store subscription')->plural($count)->toString() => $count]);
        }

        $plan->delete();
    }
}
