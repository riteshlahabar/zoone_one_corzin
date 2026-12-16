<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Subscription\ActivateSubscriptionAction;
use App\Actions\Subscription\ConfirmSubscriptionPaymentAction;
use App\Actions\Subscription\RejectSubscriptionAction;
use App\Actions\Subscription\RenewSubscriptionAction;
use App\Actions\Subscription\RequestSubscriptionAction;
use App\Actions\SubscriptionCoupon\QuoteSubscriptionCouponAction;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionCouponRejectedException;
use App\Models\SellerAccountEvent;
use App\Models\SellerSubscription;
use App\Payment\Gateways\SimulatedGateway;
use App\Repositories\Contracts\DashboardRepositoryContract;
use App\Repositories\Contracts\SubscriptionReportRepositoryContract;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Subscription\Livewire\SubscriptionPlans;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesPlanCoupons;
use Tests\TestCase;

/**
 * Paying for a plan with a plan coupon: one use per paid plan, limits that
 * hold while several sellers pay, and the agreed price kept to the end.
 *
 *   php artisan test --filter=PlanCouponPaymentSmokeTest
 */
final class PlanCouponPaymentSmokeTest extends TestCase
{
    use BuildsASellerCatalog, MakesPlanCoupons, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-plan-coupon-pay');
        $this->payOnline();
    }

    public function test_the_agreed_total_is_paid_and_counted_once_even_if_the_coupon_changes(): void
    {
        $plan = $this->plan();
        $coupon = $this->planCoupon();

        $this->applied($this->owner, $plan)->call('subscribe')
            ->assertDispatched('zo-razorpay-open', fn (string $event, array $data): bool => $data['options']['amount'] === 49950
                && $data['options']['timeout'] > 15 * 60 && $data['options']['timeout'] <= 20 * 60);

        $request = $this->latestRequest($this->store);
        $this->assertSame([49950, 49950, 'PLAN50'], [$request->price_paise, $request->coupon_discount_paise, $request->coupon_code]);
        $this->assertSame(0, $this->uses(), 'starting a payment uses nothing');

        // Edited, ended, switched off, and the plan's price raised while the seller pays.
        $coupon->update(['percent_off' => 1, 'is_active' => false, 'ends_on' => IstDate::today()->subDay()]);
        $plan->update(['price_paise' => 200000]);

        // The window can be reopened at the agreed price.
        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)->assertSee('took ₹499.50 off ₹999.00')
            ->call('resumePayment')->assertDispatched('zo-razorpay-open', fn (string $event, array $data): bool => $data['options']['amount'] === 49950);

        $this->payFor($this->owner, $request);
        $paid = $request->refresh();
        $this->assertSame([SubscriptionStatus::Active, 49950], [$paid->status, $paid->price_paise]);
        $this->assertSame(1, $this->uses());

        // The webhook tells of the same payment again, twice.
        foreach ([1, 2] as $again) {
            app(ConfirmSubscriptionPaymentAction::class)->fromWebhook($paid->gateway_order_id, $paid->gateway_payment_id, 49950);
        }
        $this->assertSame(1, $this->uses());
        $this->assertSame(1, SellerSubscription::query()->count());

        $this->assertSame(['PLAN50', 49950], [
            ($meta = SellerAccountEvent::query()->latest('id')->firstOrFail()->meta)['plan_coupon'], $meta['paid_paise'],
        ]);
    }

    public function test_the_webhook_is_matched_against_the_discounted_amount(): void
    {
        $this->planCoupon();
        $this->applied($this->owner, $this->plan())->call('subscribe');
        $request = $this->latestRequest($this->store);
        $confirm = app(ConfirmSubscriptionPaymentAction::class);

        $this->assertNull($confirm->fromWebhook($request->gateway_order_id, 'sim_pay_abc1', 99900));
        $this->assertSame(SubscriptionStatus::Active, $confirm->fromWebhook($request->gateway_order_id, 'sim_pay_abc1', 49950)?->status);
    }

    public function test_a_failed_or_abandoned_payment_leaves_the_coupon_unused(): void
    {
        $plan = $this->plan();
        $coupon = $this->planCoupon(['usage_limit' => 1]);
        $rival = $this->anotherStore();

        $this->applied($this->owner, $plan)->call('subscribe');
        $first = $this->latestRequest($this->store);

        // A forged answer fails; the seller gives up and cancels.
        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)
            ->call('confirmRazorpay', $first->gateway_order_id, 'sim_pay_x1', 'forged')
            ->call('cancelRequest');
        $this->assertSame(0, $this->uses());

        // So the one use is there for someone else, who walks away as well.
        $this->applied($rival->owner, $plan)->assertHasNoErrors()->call('subscribe')->assertDispatched('zo-razorpay-open');
        $this->applied($this->owner, $plan)->assertSee('another seller&#039;s payment', false);
        $this->travel(31)->minutes();
        $this->applied($this->owner, $plan)->assertHasNoErrors()->call('subscribe');
        $this->payFor($this->owner, $this->latestRequest($this->store));
        $this->assertSame(1, $this->uses());

        // The one who walked away comes back: no coupon is left, and they are told so.
        Livewire::actingAs($rival->owner)->test(SubscriptionPlans::class)->call('resumePayment')->assertNotDispatched('zo-razorpay-open');
        $this->assertStringContainsString('usage limit', (string) session('error'));
        $this->assertSame(1, (int) $coupon->redemptions()->count());
    }

    public function test_two_sellers_paying_at_once_cannot_share_the_last_use(): void
    {
        $plan = $this->plan();
        $this->planCoupon(['usage_limit' => 1]);
        $rival = $this->anotherStore();
        $quote = app(QuoteSubscriptionCouponAction::class);
        $request = app(RequestSubscriptionAction::class);

        // Both were shown the discount; the first to start paying keeps the use.
        $mine = $quote->handle($this->store, $plan, 'PLAN50');
        $theirs = $quote->handle($rival, $plan, 'PLAN50');
        $request->handle($this->store, $plan, null, $this->owner, $mine);

        $this->expectException(SubscriptionCouponRejectedException::class);
        $request->handle($rival, $plan, null, $rival->owner, $theirs);
    }

    public function test_the_per_seller_limit_covers_all_stores_of_the_seller(): void
    {
        $plan = $this->plan();
        $this->planCoupon();
        $sister = $this->anotherStore($this->owner, 'Sister Store');

        $this->applied($this->owner, $plan)->call('subscribe');
        app(CurrentStore::class)->select((int) $sister->id);
        $this->applied($this->owner, $plan)->assertSee('another store of yours');

        app(CurrentStore::class)->select((int) $this->store->id);
        $this->payFor($this->owner, $this->latestRequest($this->store));
        $this->applied($this->owner, $plan)->assertSee('already used this coupon');
        app(CurrentStore::class)->select((int) $sister->id);
        $this->applied($this->owner, $plan)->assertSee('already used this coupon');

        // Another seller still has a use of their own.
        session()->flush();
        $this->applied($this->anotherStore()->owner, $plan)->assertHasNoErrors();
    }

    public function test_a_coupon_for_the_whole_price_starts_the_plan_without_a_gateway(): void
    {
        $this->planCoupon(['code' => 'FREE100', 'percent_off' => 100]);

        $this->applied($this->owner, $this->plan(), 'FREE100')
            ->assertSee('nothing to pay')->assertSee('Start plan')
            ->call('subscribe')->assertNotDispatched('zo-razorpay-open');

        $row = $this->latestRequest($this->store);
        $this->assertSame([SubscriptionStatus::Active, 0, 99900], [$row->status, $row->price_paise, $row->coupon_discount_paise]);
        $this->assertNull($row->gateway_order_id);
        $this->assertSame('Paid ₹0.00 with plan coupon FREE100.', $row->decision_note);
        $this->assertSame(1, $this->uses());
    }

    public function test_a_bank_transfer_is_counted_only_when_admin_confirms_it(): void
    {
        $plan = $this->plan();
        $this->planCoupon(['usage_limit' => 1]);
        $quote = app(QuoteSubscriptionCouponAction::class)->handle($this->store, $plan, 'PLAN50');
        $request = app(RequestSubscriptionAction::class);

        $refused = $request->handle($this->store, $plan, 'UTR111222', $this->owner, $quote);
        $this->travel(3)->days();
        // Days later the money may still be real, so its use stays kept until ZooneOne decides.
        $this->applied($this->anotherStore()->owner, $plan)->assertHasErrors('couponCode');
        app(RejectSubscriptionAction::class)->handle($refused, 'No payment was found.', $this->marketplaceAdmin);
        $this->assertSame(0, $this->uses());

        $paid = $request->handle($this->store, $plan, 'UTR333444', $this->owner, $quote);
        app(ActivateSubscriptionAction::class)->handle($paid, $this->marketplaceAdmin);
        $this->assertSame(1, $this->uses());
    }

    public function test_revenue_and_reports_count_what_was_paid_and_renewal_is_at_the_full_price(): void
    {
        $plan = $this->plan();
        $this->planCoupon();
        $this->applied($this->owner, $plan)->call('subscribe');
        $this->payFor($this->owner, $this->latestRequest($this->store));

        $totals = app(SubscriptionReportRepositoryContract::class)->totals();
        $this->assertSame([49950, 49950], [$totals['revenuePaise'], $totals['couponDiscountPaise']]);
        $this->assertSame(49950, app(DashboardRepositoryContract::class)->subscriptionStats(now()->subDay(), now()->addDay())['revenue']->toPaise());
        $this->assertSame(99900, $plan->refresh()->price_paise, 'the plan itself is not repriced');

        // The same length and queueing as any paid plan, and the coupon ends with this payment.
        $row = $this->latestRequest($this->store);
        $this->assertTrue($row->ends_at->equalTo($row->starts_at->addMonthNoOverflow()));
        $row->forceFill(['auto_renew' => true, 'ends_at' => now()->addHour()])->save();
        $this->assertSame(1, app(RenewSubscriptionAction::class)->runSimulated());
        $renewed = $this->latestRequest($this->store);
        $this->assertSame([99900, null, 1], [$renewed->price_paise, $renewed->coupon_code, $this->uses()]);

        $this->actingAs($this->marketplaceAdmin);
        $this->get(route('admin.report.subscriptions'))->assertOk()->assertSee('after ₹499.50 of plan coupons');
        $this->get(route('admin.subscription.show', ['id' => $row->id]))->assertOk()->assertSee('Plan price')->assertSee('₹999.00')->assertSee('PLAN50');
        $this->get(route('admin.subscription.index'))->assertOk()->assertSee('PLAN50');
        $this->actingAs($this->owner)->get(route('seller.subscription.index'))->assertOk()->assertSee('₹999.00 − ₹499.50 (PLAN50)');
    }

    public function test_a_seller_cannot_settle_another_sellers_request(): void
    {
        $this->planCoupon();
        $rival = $this->anotherStore();
        $this->applied($rival->owner, $this->plan())->call('subscribe');
        $theirs = $this->latestRequest($rival);
        $paid = SimulatedGateway::paymentFor((string) $theirs->gateway_order_id);

        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)
            ->call('confirmRazorpay', $theirs->gateway_order_id, $paid['payment_id'], $paid['signature']);

        $this->assertSame(SubscriptionStatus::Pending, $theirs->refresh()->status);
        $this->assertSame(0, $this->uses());
    }
}
