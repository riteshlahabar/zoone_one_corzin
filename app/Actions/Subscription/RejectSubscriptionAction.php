<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\SellerEvent;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Models\SellerSubscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Refuse a request — typically a payment that never arrived. The note is shown to the seller. */
final class RejectSubscriptionAction
{
    /** @throws SubscriptionBlockedException */
    public function handle(SellerSubscription $subscription, string $note, User $by): SellerSubscription
    {
        return DB::transaction(function () use ($subscription, $note, $by): SellerSubscription {
            $fresh = SellerSubscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status !== SubscriptionStatus::Pending) {
                throw new SubscriptionBlockedException('This request was already decided.');
            }

            $fresh->status = SubscriptionStatus::Rejected;
            $fresh->decided_at = now();
            $fresh->decided_by = $by->id;
            $fresh->decision_note = trim($note);
            $fresh->save();

            app(RecordSellerEventAction::class)->handle((int) $fresh->seller_id, SellerEvent::SubscriptionRejected, $by, $note, [
                'plan' => $fresh->plan_name,
            ]);

            return $fresh;
        });
    }
}
