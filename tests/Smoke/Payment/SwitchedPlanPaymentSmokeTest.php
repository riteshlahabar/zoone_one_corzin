<?php

declare(strict_types=1);

namespace Tests\Smoke\Payment;

use App\Actions\Subscription\AutoRenewAction;
use App\Actions\Subscription\ManageStoreSubscriptionAction;
use App\Actions\Subscription\RenewSubscriptionAction;
use App\Enums\SubscriptionStatus;
use App\Models\SellerSubscription;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Gateways\RazorpayGateway;
use App\Payment\Gateways\SimulatedGateway;
use App\Payment\Razorpay\RazorpayClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Modules\Seller\Subscription\Livewire\SubscriptionPlans;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesPlanCoupons;
use Tests\TestCase;

/**
 * USE_RAZORPAY changed while a seller's plan is being paid or renews by
 * itself: each gateway keeps to what was opened on it.
 *
 *   php artisan test --filter=SwitchedPlanPaymentSmokeTest
 */
final class SwitchedPlanPaymentSmokeTest extends TestCase
{
    use BuildsASellerCatalog;
    use MakesPlanCoupons;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildOrderFixture('switched-plan');
        config(['payment.razorpay.key_id' => 'rzp_test_plan', 'payment.razorpay.key_secret' => 'made-up']);
        $this->app->forgetInstance(RazorpayClient::class);
        Http::preventStrayRequests();
        Http::fake(fn (Request $request) => match (true) {
            str_ends_with($request->url(), '/v1/orders') => Http::response(['id' => 'order_P1', 'amount' => $request['amount']]),
            str_ends_with($request->url(), '/v1/plans') => Http::response(['id' => 'plan_P1']),
            str_ends_with($request->url(), '/v1/subscriptions') => Http::response(['id' => 'sub_P1', 'short_url' => 'https://rzp.io/i/x']),
            default => Http::response([], 404),
        });
    }

    public function test_a_plan_opened_in_test_mode_is_paid_on_razorpay_after_the_switch(): void
    {
        $this->switchTo(SimulatedGateway::KEY);
        $this->choosePlan();
        $testOrder = (string) $this->request()->gateway_order_id;
        $this->assertStringStartsWith('sim_order_', $testOrder);

        $this->switchTo(RazorpayGateway::KEY);
        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)->call('resumePayment')
            ->assertDispatched('zo-razorpay-open', fn (string $event, array $sent): bool => $sent['options']['order_id'] === 'order_P1' && ! isset($sent['options']['simulated']));

        $this->assertSame([RazorpayGateway::KEY, 'order_P1'], [$this->request()->gateway, $this->request()->gateway_order_id]);
        $this->payTest($testOrder);
        $this->assertSame(SubscriptionStatus::Pending, $this->request()->status);
    }

    public function test_a_plan_opened_on_razorpay_is_not_paid_in_test_mode(): void
    {
        $this->switchTo(RazorpayGateway::KEY);
        $this->choosePlan();
        $this->switchTo(SimulatedGateway::KEY);

        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)->call('resumePayment')->assertNotDispatched('zo-razorpay-open');

        $this->assertStringContainsString('Cancel the request and choose the plan again.', (string) session('error'));
        $kept = $this->request();
        $this->assertSame([SubscriptionStatus::Pending, RazorpayGateway::KEY, 'order_P1'], [$kept->status, $kept->gateway, $kept->gateway_order_id]);

        // What the message says works: a new request is paid in the test window.
        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)->call('cancelRequest');
        $this->choosePlan('Second');
        $this->payTest((string) $this->request()->gateway_order_id);
        $this->assertSame([SubscriptionStatus::Active, SimulatedGateway::KEY], [$this->request()->status, $this->request()->gateway]);
    }

    public function test_a_real_renewal_mandate_is_not_renewed_for_free_in_test_mode(): void
    {
        $this->switchTo(RazorpayGateway::KEY);
        $running = $this->renewingPlan();
        $this->assertSame('sub_P1', $running->gateway_subscription_id);
        $this->switchTo(SimulatedGateway::KEY);

        $this->assertSame(0, app(RenewSubscriptionAction::class)->runSimulated());

        $this->assertSame(1, SellerSubscription::query()->count());
        $this->assertTrue((bool) $running->refresh()->auto_renew);

        // Razorpay's own charge still renews it, once.
        $this->assertNotNull(app(RenewSubscriptionAction::class)->fromGateway('sub_P1', 'pay_R1'));
        $this->assertSame(0, app(RenewSubscriptionAction::class)->runSimulated());
        $this->assertSame(2, SellerSubscription::query()->count());
    }

    public function test_a_renewal_set_up_in_test_mode_renews_there_and_never_reaches_razorpay(): void
    {
        $this->switchTo(SimulatedGateway::KEY);
        $running = $this->renewingPlan();
        $this->assertStringStartsWith('sim_sub_', (string) $running->gateway_subscription_id);

        $this->switchTo(RazorpayGateway::KEY);
        $this->assertSame(0, app(RenewSubscriptionAction::class)->runSimulated());
        $this->switchTo(SimulatedGateway::KEY);
        $this->assertSame(1, app(RenewSubscriptionAction::class)->runSimulated());

        $this->switchTo(RazorpayGateway::KEY);
        app(AutoRenewAction::class)->disable($this->request(), $this->owner);
        Http::assertNothingSent();
    }

    private function switchTo(string $driver): void
    {
        config(['payment.driver' => $driver]);
        $this->app->forgetInstance(PaymentGateway::class);
    }

    private function choosePlan(string $name = 'Growth'): void
    {
        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)
            ->call('choose', $this->plan($name)->id)->call('subscribe')->assertHasNoErrors()->assertDispatched('zo-razorpay-open');
    }

    private function payTest(string $orderId): void
    {
        $paid = SimulatedGateway::paymentFor($orderId);
        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)->call('confirmRazorpay', $orderId, $paid['payment_id'], $paid['signature']);
    }

    /** A running plan with automatic renewal on, due within the day. */
    private function renewingPlan(): SellerSubscription
    {
        $running = app(ManageStoreSubscriptionAction::class)->assign($this->store, $this->plan(), 'UTR-1', $this->marketplaceAdmin);
        app(AutoRenewAction::class)->enable($running, true, $this->owner);
        $running->forceFill(['ends_at' => now()->addHours(2)])->save();

        return $running->refresh();
    }

    private function request(): SellerSubscription
    {
        return SellerSubscription::query()->latest('id')->firstOrFail();
    }
}
