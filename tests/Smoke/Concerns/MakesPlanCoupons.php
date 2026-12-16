<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Subscription\Data\SubscriptionPlanData;
use App\Actions\Subscription\SaveSubscriptionPlanAction;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\SellerSubscription;
use App\Models\SubscriptionCoupon;
use App\Models\SubscriptionCouponRedemption;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Gateways\SimulatedGateway;
use App\Payment\OnlinePayments;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Subscription\Livewire\SubscriptionPlans;

/** Plans, plan coupons and paying for one, shared by the plan coupon tests. */
trait MakesPlanCoupons
{
    private function payOnline(): void
    {
        config(['payment.driver' => SimulatedGateway::KEY]);
        app()->forgetInstance(PaymentGateway::class);
        app()->forgetInstance(OnlinePayments::class);
    }

    private function plan(string $name = 'Growth', string $price = '999'): SubscriptionPlan
    {
        return app(SaveSubscriptionPlanAction::class)->handle(SubscriptionPlanData::fromArray([
            'name' => $name, 'price_rupees' => $price, 'duration_months' => 1, 'is_active' => true,
        ]));
    }

    /** @param  array<string, mixed>  $extra */
    private function planCoupon(array $extra = []): SubscriptionCoupon
    {
        return SubscriptionCoupon::query()->create([
            'code' => 'PLAN50', 'title' => 'Half price', 'type' => 'percent', 'percent_off' => 50,
            'applies_to_all_plans' => true, 'per_seller_limit' => 1, 'is_active' => true, ...$extra,
        ]);
    }

    /** The seller's plan screen with the plan picked and the code applied. */
    private function applied(User $seller, SubscriptionPlan $plan, string $code = 'PLAN50'): Testable
    {
        return Livewire::actingAs($seller)->test(SubscriptionPlans::class)
            ->call('choose', $plan->id)->set('couponCode', $code)->call('applyCoupon');
    }

    /** The gateway's signed answer for a request, as its checkout posts it back. */
    private function payFor(User $seller, SellerSubscription $request): void
    {
        $paid = SimulatedGateway::paymentFor((string) $request->gateway_order_id);

        Livewire::actingAs($seller)->test(SubscriptionPlans::class)
            ->call('confirmRazorpay', $request->gateway_order_id, $paid['payment_id'], $paid['signature']);
    }

    /** Another store: of a new seller, or of $owner. */
    private function anotherStore(?User $owner = null, string $name = 'Second Store'): Seller
    {
        $owner ??= User::query()->create([
            'name' => $name.' Owner', 'email' => str($name)->slug().'@zooneone.test', 'password' => 'password',
            'role' => UserRole::Seller, 'is_active' => true,
        ]);

        $copy = $this->store->replicate();
        $copy->forceFill([
            'user_id' => $owner->id, 'store_name' => $name, 'slug' => str($name)->slug()->value(),
            'seller_account_id' => $owner->id === $this->owner->id ? $this->store->seller_account_id : null,
        ])->save();

        return $copy->refresh();
    }

    private function latestRequest(Seller $store): SellerSubscription
    {
        return SellerSubscription::query()->where('seller_id', $store->id)->latest('id')->firstOrFail();
    }

    private function uses(): int
    {
        return SubscriptionCouponRedemption::query()->count();
    }
}
