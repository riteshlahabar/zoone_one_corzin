<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\SellerEvent;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Models\Seller;
use App\Models\SellerSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Payment\Razorpay\RazorpayClient;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Requirements 6.7–6.8 and 11.10: admin assigns, extends and cancels a
 * store's subscription, and records manual payments for it (a UPI / bank
 * reference). Each change is written to the store's history.
 */
final class ManageStoreSubscriptionAction
{
    public function __construct(private readonly SubscriptionRepositoryContract $subscriptions) {}

    /** Assign a plan to a store with a manual payment record; it starts when the current period ends. */
    public function assign(Seller $store, SubscriptionPlan $plan, ?string $paymentReference, User $admin, ?string $note = null): SellerSubscription
    {
        $this->assertFits($store, $plan);

        return DB::transaction(function () use ($store, $plan, $paymentReference, $admin, $note): SellerSubscription {
            Seller::query()->whereKey($store->id)->lockForUpdate()->first();

            $latestEnd = $this->subscriptions->latestEndFor((int) $store->id);
            $startsAt = $latestEnd !== null && $latestEnd->greaterThan(now()) ? $latestEnd->toImmutable() : now()->toImmutable();

            $subscription = SellerSubscription::query()->create([
                'seller_id' => $store->id,
                'subscription_plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'price_paise' => $plan->price_paise,
                'duration_days' => $plan->duration_days,
                'duration_months' => $plan->duration_months,
                'payment_reference' => $this->clean($paymentReference),
            ]);

            $subscription->forceFill([
                'status' => SubscriptionStatus::Active->value,
                'gateway' => 'manual',
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addMonthsNoOverflow((int) $plan->duration_months),
                'decided_at' => now(),
                'decided_by' => $admin->id,
                'decision_note' => $this->clean($note) ?? 'Assigned by ZooneOne.',
            ])->save();

            $this->history($subscription, SellerEvent::SubscriptionAssigned, $admin, $paymentReference);

            return $subscription->refresh();
        });
    }

    /** Extend a running or scheduled period by whole months, with an optional payment record. */
    public function extend(SellerSubscription $subscription, int $months, ?string $paymentReference, User $admin): SellerSubscription
    {
        if ($months < 1 || $months > 120) {
            throw new SubscriptionBlockedException('Extend by 1 to 120 months.');
        }

        if ($subscription->status !== SubscriptionStatus::Active || $subscription->ends_at === null) {
            throw new SubscriptionBlockedException('Only an active subscription can be extended.');
        }

        return DB::transaction(function () use ($subscription, $months, $paymentReference, $admin): SellerSubscription {
            $fresh = SellerSubscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $from = $fresh->ends_at->greaterThan(now()) ? $fresh->ends_at->toImmutable() : now()->toImmutable();
            $reference = $this->clean($paymentReference);

            $fresh->forceFill([
                'ends_at' => $from->addMonthsNoOverflow($months),
                'reminder_sent_at' => null,
                'decision_note' => trim(($fresh->decision_note ? $fresh->decision_note.' ' : '')
                    ."Extended by {$months} month(s) on ".IstDate::date(now()).($reference ? " (payment {$reference})." : '.')),
            ])->save();

            $this->history($fresh, SellerEvent::SubscriptionExtended, $admin, $reference, ['months' => (string) $months]);

            return $fresh->refresh();
        });
    }

    /** Cancel at once; the store loses coverage and any automatic renewal stops. */
    public function cancel(SellerSubscription $subscription, string $reason, User $admin): SellerSubscription
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new SubscriptionBlockedException('Enter the reason for cancelling.');
        }

        if (! in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::Pending], true)) {
            throw new SubscriptionBlockedException('This subscription is already closed.');
        }

        $this->stopGatewayRenewal($subscription);

        return DB::transaction(function () use ($subscription, $reason, $admin): SellerSubscription {
            $subscription->forceFill([
                'status' => SubscriptionStatus::Cancelled->value,
                'auto_renew' => false,
                'decided_at' => now(),
                'decided_by' => $admin->id,
                'decision_note' => $reason,
            ])->save();

            $this->history($subscription, SellerEvent::SubscriptionCancelled, $admin, null, ['reason' => $reason]);

            return $subscription->refresh();
        });
    }

    private function assertFits(Seller $store, SubscriptionPlan $plan): void
    {
        $fits = SubscriptionPlan::query()->whereKey($plan->id)->forCategory($store->category_id === null ? null : (int) $store->category_id)->exists();

        if (! $fits) {
            throw new SubscriptionBlockedException('This plan is not offered for the store\'s main category.');
        }
    }

    private function stopGatewayRenewal(SellerSubscription $subscription): void
    {
        $id = (string) $subscription->gateway_subscription_id;

        if ($subscription->auto_renew && str_starts_with($id, 'sub_')) {
            try {
                app(RazorpayClient::class)->cancelSubscription($id);
            } catch (Throwable $e) {
                Log::error('Razorpay subscription could not be cancelled.', ['subscription' => $subscription->id, 'error' => $e->getMessage()]);
            }
        }
    }

    private function history(SellerSubscription $s, SellerEvent $event, User $admin, ?string $reference, array $extra = []): void
    {
        app(RecordSellerEventAction::class)->handle((int) $s->seller_id, $event, $admin, null, array_filter([
            'plan' => $s->plan_name,
            'period' => $s->starts_at && $s->ends_at ? IstDate::date($s->starts_at).' to '.IstDate::date($s->ends_at) : null,
            'payment' => $this->clean($reference),
            ...$extra,
        ]));
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, 100);
    }
}
