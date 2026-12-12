<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Actions\Subscription\Data\SubscriptionPlanData;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;

/**
 * Create a plan, or edit one in place. Editing is safe because every store's
 * subscription snapshots the name, price and length it was sold at.
 */
final class SaveSubscriptionPlanAction
{
    public function handle(SubscriptionPlanData $data, ?SubscriptionPlan $plan = null): SubscriptionPlan
    {
        $plan ??= new SubscriptionPlan;

        return DB::transaction(function () use ($plan, $data): SubscriptionPlan {
            $before = $plan->exists ? [(int) $plan->duration_months, (int) $plan->price_paise] : null;
            $plan->fill($data->toAttributes())->save();
            $plan->categories()->sync($data->categoryIds);

            // A Razorpay plan is fixed in price and period: a changed plan gets
            // a new one the next time a seller turns automatic renewal on.
            if ($before !== null && $before !== [(int) $plan->duration_months, (int) $plan->price_paise]) {
                $plan->forceFill(['gateway_plan_id' => null])->save();
            }

            return $plan;
        });
    }
}
