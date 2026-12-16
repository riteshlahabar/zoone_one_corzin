<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Actions\Seller\RecordSellerEventAction;
use App\Actions\SubscriptionCoupon\RecordSubscriptionCouponUseAction;
use App\Enums\SellerEvent;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Models\SellerSubscription;
use App\Models\User;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/**
 * Confirm a request and give it its window. A store that is still inside a
 * period gets the new one queued behind it, so paying early never loses days.
 */
final class ActivateSubscriptionAction
{
    public function __construct(private readonly SubscriptionRepositoryContract $subscriptions) {}

    /** @throws SubscriptionBlockedException */
    /** @param  User|null  $by  The admin who confirmed, or null when a verified online payment did. */
    public function handle(SellerSubscription $subscription, ?User $by, ?string $note = null): SellerSubscription
    {
        return DB::transaction(function () use ($subscription, $by, $note): SellerSubscription {
            $fresh = SellerSubscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status !== SubscriptionStatus::Pending) {
                throw new SubscriptionBlockedException('This request was already decided.');
            }

            $latestEnd = $this->subscriptions->latestEndFor((int) $fresh->seller_id);
            $startsAt = $latestEnd !== null && $latestEnd->greaterThan(now()) ? $latestEnd->toImmutable() : now()->toImmutable();

            $fresh->status = SubscriptionStatus::Active;
            $fresh->starts_at = $startsAt;
            // Requirement 6.4: plans run in months.
            $fresh->ends_at = $fresh->duration_months !== null
                ? $startsAt->addMonthsNoOverflow((int) $fresh->duration_months)
                : $startsAt->addDays((int) $fresh->duration_days);
            $fresh->decided_at = now();
            $fresh->decided_by = $by?->id;
            $fresh->decision_note = $note;
            $fresh->save();

            app(RecordSellerEventAction::class)->handle((int) $fresh->seller_id, SellerEvent::SubscriptionActivated, $by, $note, [
                'plan' => $fresh->plan_name,
                'period' => IstDate::date($fresh->starts_at).' to '.IstDate::date($fresh->ends_at),
                ...($fresh->coupon_code === null ? [] : [
                    'plan_coupon' => $fresh->coupon_code,
                    'discount_paise' => $fresh->coupon_discount_paise,
                    'paid_paise' => $fresh->price_paise,
                ]),
            ]);

            // Last, so every transaction locks the store before the coupon.
            app(RecordSubscriptionCouponUseAction::class)->handle($fresh);

            return $fresh;
        });
    }
}
