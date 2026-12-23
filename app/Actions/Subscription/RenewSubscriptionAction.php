<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\SellerEvent;
use App\Enums\SubscriptionStatus;
use App\Models\SellerSubscription;
use App\Models\SubscriptionPlan;
use App\Payment\OnlinePayments;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Requirement 6.9: automatic renewal. Each paid recurring charge adds the next
 * period, starting when the current one ends.
 *
 * Razorpay reports the charge (`subscription.charged` webhook); with the
 * simulated gateway `subscriptions:renew` stands in for that charge. Both are
 * idempotent on the payment id, so a repeated webhook adds nothing.
 */
final class RenewSubscriptionAction
{
    public function fromGateway(string $gatewaySubscriptionId, string $paymentId): ?SellerSubscription
    {
        if ($gatewaySubscriptionId === '' || $paymentId === '') {
            return null;
        }

        $current = SellerSubscription::query()
            ->where('gateway_subscription_id', $gatewaySubscriptionId)
            ->where('status', SubscriptionStatus::Active->value)
            ->orderByDesc('ends_at')
            ->first();

        if ($current === null) {
            Log::warning('Recurring charge matched no subscription.', ['subscription' => $gatewaySubscriptionId]);

            return null;
        }

        return $this->renew($current, $paymentId);
    }

    /** Simulated gateway: renew subscriptions due within a day. Returns how many renewed. */
    public function runSimulated(): int
    {
        if (! app(OnlinePayments::class)->isSimulated()) {
            return 0;
        }

        $count = 0;

        SellerSubscription::query()
            ->where('status', SubscriptionStatus::Active->value)
            ->where('auto_renew', true)
            // A real mandate (sub_…) is charged by Razorpay, so it is never renewed here.
            ->where(fn ($q) => $q->whereNull('gateway_subscription_id')->orWhere('gateway_subscription_id', 'not like', 'sub_%'))
            ->where('ends_at', '<=', now()->addDay())
            ->where('ends_at', '>', now()->subDays(30))
            ->each(function (SellerSubscription $s) use (&$count): void {
                $later = SellerSubscription::query()->where('seller_id', $s->seller_id)
                    ->where('status', SubscriptionStatus::Active->value)->where('starts_at', '>=', $s->ends_at)->exists();

                if (! $later && $this->renew($s, 'sim_pay_'.bin2hex(random_bytes(7))) !== null) {
                    $count++;
                }
            });

        return $count;
    }

    private function renew(SellerSubscription $current, string $paymentId): ?SellerSubscription
    {
        return DB::transaction(function () use ($current, $paymentId): ?SellerSubscription {
            if (SellerSubscription::query()->where('gateway_payment_id', $paymentId)->exists()) {
                return null;
            }

            $plan = SubscriptionPlan::query()->find($current->subscription_plan_id);
            $months = (int) ($plan?->duration_months ?? $current->duration_months ?? 1);
            $startsAt = $current->ends_at->greaterThan(now()) ? $current->ends_at->toImmutable() : now()->toImmutable();

            $next = SellerSubscription::query()->create([
                'seller_id' => $current->seller_id,
                'subscription_plan_id' => $current->subscription_plan_id,
                'plan_name' => $plan?->name ?? $current->plan_name,
                // A plan coupon was for one payment only: a renewal pays the plan's own price.
                'price_paise' => (int) ($plan?->price_paise ?? $current->plan_price_paise),
                'duration_days' => $months * 30,
                'duration_months' => $months,
                'payment_reference' => $paymentId,
            ]);

            $next->forceFill([
                'status' => SubscriptionStatus::Active->value,
                'gateway' => $current->gateway,
                'gateway_payment_id' => $paymentId,
                'gateway_subscription_id' => $current->gateway_subscription_id,
                'auto_renew' => true,
                'auto_renew_consented_at' => $current->auto_renew_consented_at,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addMonthsNoOverflow($months),
                'decided_at' => now(),
                'decision_note' => 'Renewed automatically.',
            ])->save();

            // The renewed row carries renewal on; the old one stops asking.
            $current->forceFill(['auto_renew' => false])->save();

            app(RecordSellerEventAction::class)->handle((int) $next->seller_id, SellerEvent::SubscriptionRenewed, null, null, [
                'plan' => $next->plan_name,
                'period' => IstDate::date($next->starts_at).' to '.IstDate::date($next->ends_at),
            ]);

            return $next;
        });
    }
}
