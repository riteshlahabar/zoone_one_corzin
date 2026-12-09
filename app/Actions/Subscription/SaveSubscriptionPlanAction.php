<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Actions\Subscription\Data\SubscriptionPlanData;
use App\Models\SubscriptionPlan;

/**
 * Create a plan, or edit one in place. Editing is safe because every store's
 * subscription snapshots the name, price and length it was sold at.
 */
final class SaveSubscriptionPlanAction
{
    public function handle(SubscriptionPlanData $data, ?SubscriptionPlan $plan = null): SubscriptionPlan
    {
        $plan ??= new SubscriptionPlan;
        $plan->fill($data->toAttributes())->save();

        return $plan;
    }
}
