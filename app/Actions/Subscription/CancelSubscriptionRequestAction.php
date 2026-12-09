<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Models\SellerSubscription;
use Illuminate\Support\Facades\DB;

/**
 * A seller withdraws a request they have not paid for, so they can pick a
 * different plan. Kept as a closed row, never deleted: the history stays.
 */
final class CancelSubscriptionRequestAction
{
    /** @throws SubscriptionBlockedException */
    public function handle(SellerSubscription $subscription): SellerSubscription
    {
        return DB::transaction(function () use ($subscription): SellerSubscription {
            $fresh = SellerSubscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status !== SubscriptionStatus::Pending || $fresh->gateway_payment_id !== null) {
                throw new SubscriptionBlockedException('This request can no longer be cancelled.');
            }

            $fresh->status = SubscriptionStatus::Rejected;
            $fresh->decided_at = now();
            $fresh->decision_note = 'Cancelled by the seller before payment.';
            $fresh->save();

            return $fresh;
        });
    }
}
