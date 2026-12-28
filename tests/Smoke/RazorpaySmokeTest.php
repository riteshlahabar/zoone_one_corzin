<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Payment\StartCheckoutPaymentAction;
use App\Actions\Subscription\AutoRenewAction;
use App\Actions\Subscription\Data\SubscriptionPlanData;
use App\Actions\Subscription\ManageStoreSubscriptionAction;
use App\Actions\Subscription\SaveSubscriptionPlanAction;
use App\Enums\OrderStatus;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Models\Payment;
use App\Models\SellerSubscription;
use App\Models\SubscriptionPlan;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Data\GatewayCallback;
use App\Payment\Gateways\RazorpayGateway;
use App\Payment\Razorpay\RazorpayClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Modules\Seller\Subscription\Livewire\SubscriptionPlans;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\TestCase;

/**
 * Razorpay without a live account: the API is faked, signatures are made
 * with test secrets exactly as Razorpay makes them.
 *
 *   php artisan test --testsuite=Smoke --filter=RazorpaySmokeTest
 */
final class RazorpaySmokeTest extends TestCase
{
    use BuildsASellerCatalog, RefreshDatabase;

    private const SECRET = 'test_key_secret';

    private const HOOK_SECRET = 'test_webhook_secret';

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-razorpay');
        config([
            'payment.driver' => 'razorpay',
            'payment.razorpay.key_id' => 'rzp_test_abc',
            'payment.razorpay.key_secret' => self::SECRET,
            'payment.razorpay.webhook_secret' => self::HOOK_SECRET,
        ]);
        app()->forgetInstance(RazorpayClient::class);
        app()->forgetInstance(PaymentGateway::class);
        Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_T1', 'amount' => 49900])]);
    }

    private function plan(): SubscriptionPlan
    {
        return app(SaveSubscriptionPlanAction::class)->handle(SubscriptionPlanData::fromArray([
            'name' => 'Starter', 'price_rupees' => '499', 'duration_months' => 1, 'is_active' => true,
        ]));
    }

    private function startCheckout(): SellerSubscription
    {
        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)
            ->call('choose', $this->plan()->id)
            ->call('subscribe')
            ->assertHasNoErrors()
            ->assertDispatched('zo-razorpay-open');

        return SellerSubscription::query()->sole();
    }

    /** A fresh fake: Laravel keeps earlier stubs first, so a test replacing them starts clean. */
    private function fakeRazorpay(array $stubs): void
    {
        Http::swap(new Factory);
        Http::fake($stubs);
    }

    private function sign(string $payload, string $secret): string
    {
        return hash_hmac('sha256', $payload, $secret);
    }

    public function test_the_razorpay_driver_is_bound_and_verifies_signatures(): void
    {
        $gateway = app(PaymentGateway::class);
        $this->assertInstanceOf(RazorpayGateway::class, $gateway);

        $payment = new Payment(['amount_paise' => 49900]);
        $payment->gateway_order_id = 'order_T1';

        $good = new GatewayCallback('order_T1', 'pay_X1', $this->sign('order_T1|pay_X1', self::SECRET));
        $forged = new GatewayCallback('order_T1', 'pay_X1', $this->sign('order_T1|pay_X1', 'wrong'));
        $otherOrder = new GatewayCallback('order_T2', 'pay_X1', $this->sign('order_T2|pay_X1', self::SECRET));

        $this->assertTrue($gateway->verify($payment, $good));
        $this->assertFalse($gateway->verify($payment, $forged));
        $this->assertFalse($gateway->verify($payment, $otherOrder));
    }

    public function test_checkout_opens_an_order_for_the_server_side_amount(): void
    {
        $subscription = $this->startCheckout();

        $this->assertSame('order_T1', $subscription->gateway_order_id);
        $this->assertSame(SubscriptionStatus::Pending, $subscription->status);
        $this->assertNull($subscription->payment_reference);
        Http::assertSent(fn ($r) => $r['amount'] === 49900 && $r['currency'] === 'INR');
    }

    public function test_a_signed_checkout_callback_activates_the_plan_and_a_forged_one_does_not(): void
    {
        $this->startCheckout();
        $page = Livewire::actingAs($this->owner)->test(SubscriptionPlans::class);

        $page->call('confirmRazorpay', 'order_T1', 'pay_X1', $this->sign('order_T1|pay_X1', 'forged'));
        $this->assertSame(SubscriptionStatus::Pending, SellerSubscription::query()->sole()->status);

        $page->call('confirmRazorpay', 'order_T1', 'pay_X1', $this->sign('order_T1|pay_X1', self::SECRET));
        $active = SellerSubscription::query()->sole();
        $this->assertSame(SubscriptionStatus::Active, $active->status);
        $this->assertSame('pay_X1', $active->gateway_payment_id);
        $this->assertNull($active->decided_by);
    }

    public function test_a_plan_payment_without_our_notes_is_found_by_its_gateway_order(): void
    {
        $this->startCheckout();
        $body = (string) json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => [
            'id' => 'pay_N1', 'order_id' => 'order_T1', 'amount' => 49900, 'notes' => [],
        ]]]]);

        $this->call('POST', '/seller/razorpay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $this->sign($body, self::HOOK_SECRET),
        ], $body)->assertOk();
        $this->assertSame(SubscriptionStatus::Active, SellerSubscription::query()->sole()->status);
    }

    public function test_the_webhook_needs_a_valid_signature_and_the_exact_amount(): void
    {
        $this->startCheckout();
        $body = fn (int $amount) => json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => [
            'id' => 'pay_W1', 'order_id' => 'order_T1', 'amount' => $amount, 'notes' => ['kind' => 'subscription'],
        ]]]]);
        $post = fn (string $raw, string $sig) => $this->call('POST', '/seller/razorpay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $sig,
        ], $raw);

        $post($body(49900), $this->sign($body(49900), 'forged'))->assertStatus(400);
        $post($body(100), $this->sign($body(100), self::HOOK_SECRET))->assertOk();
        $this->assertSame(SubscriptionStatus::Pending, SellerSubscription::query()->sole()->status);

        $post($body(49900), $this->sign($body(49900), self::HOOK_SECRET))->assertOk();
        $this->assertSame(SubscriptionStatus::Active, SellerSubscription::query()->sole()->status);

        // Razorpay retries: the second delivery changes nothing.
        $endsAt = SellerSubscription::query()->sole()->ends_at;
        $post($body(49900), $this->sign($body(49900), self::HOOK_SECRET))->assertOk();
        $this->assertEquals($endsAt, SellerSubscription::query()->sole()->ends_at);
    }

    public function test_an_unpaid_request_can_be_cancelled_by_its_owner(): void
    {
        $this->startCheckout();

        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)->call('cancelRequest');

        $this->assertSame(SubscriptionStatus::Rejected, SellerSubscription::query()->sole()->status);
    }

    public function test_offline_driver_keeps_the_manual_reference_flow(): void
    {
        config(['payment.driver' => 'offline']);

        Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)
            ->call('choose', $this->plan()->id)
            ->call('subscribe')
            ->assertHasErrors(['paymentReference' => 'required'])
            ->assertNotDispatched('zo-razorpay-open');
        Http::assertNothingSent();
    }

    /** Answer 9: one Razorpay plan per subscription plan; an API error is a clear message; renewal via webhook once. */
    public function test_auto_renew_makes_one_razorpay_plan_and_renews_from_the_webhook(): void
    {
        $plan = $this->plan();
        $s = app(ManageStoreSubscriptionAction::class)->assign($this->store, $plan, 'UTR-1', $this->marketplaceAdmin);

        $this->fakeRazorpay(['api.razorpay.com/v1/plans' => Http::response(['error' => ['description' => 'Bad plan']], 400)]);
        try {
            app(AutoRenewAction::class)->enable($s, true, $this->owner);
            $this->fail('A Razorpay error must be reported.');
        } catch (SubscriptionBlockedException $e) {
            $this->assertStringContainsString('try again', $e->getMessage());
        }
        $this->assertNull($plan->refresh()->gateway_plan_id);
        $this->assertFalse((bool) $s->refresh()->auto_renew);

        $this->fakeRazorpay([
            'api.razorpay.com/v1/plans' => Http::response(['id' => 'plan_P1']),
            'api.razorpay.com/v1/subscriptions' => Http::response(['id' => 'sub_S1', 'short_url' => 'https://rzp.io/i/x']),
        ]);
        $link = app(AutoRenewAction::class)->enable($s, true, $this->owner);
        $this->assertSame('https://rzp.io/i/x', $link);
        $this->assertSame('plan_P1', $plan->refresh()->gateway_plan_id);
        $this->assertSame('sub_S1', $s->refresh()->gateway_subscription_id);

        // A second store on the same plan reuses plan_P1: no duplicate Razorpay plan.
        $s->forceFill(['gateway_subscription_id' => null, 'auto_renew' => false])->save();
        app(AutoRenewAction::class)->enable($s, true, $this->owner);
        Http::assertSentCount(3); // plan once, subscription twice — never a second plan

        $body = json_encode(['event' => 'subscription.charged', 'payload' => [
            'subscription' => ['entity' => ['id' => 'sub_S1']], 'payment' => ['entity' => ['id' => 'pay_R1', 'amount' => 49900]],
        ]]);
        $post = fn () => $this->call('POST', '/seller/razorpay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $this->sign($body, self::HOOK_SECRET),
        ], $body);

        $post()->assertOk();
        $post()->assertOk();
        $this->assertSame(2, SellerSubscription::query()->where('seller_id', $this->store->id)->count(), 'renewed exactly once');
    }

    /** Requirement 7.3: a signed checkout webhook pays the store orders once, even when repeated. */
    public function test_a_checkout_webhook_pays_once(): void
    {
        $order = $this->makeOrder([[$this->makePublishedItem(), 1]]);
        $order->forceFill(['checkout_reference' => 'WHREF0001'])->save();
        $this->fakeRazorpay(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_C1', 'amount' => (int) $order->grand_total_paise])]);
        app(StartCheckoutPaymentAction::class)->forOrders('WHREF0001', (int) $order->customer_id);

        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => [
            'id' => 'pay_C1', 'order_id' => 'order_C1', 'amount' => (int) $order->grand_total_paise, 'notes' => ['kind' => 'checkout'],
        ]]]]);
        $post = fn () => $this->call('POST', '/seller/razorpay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $this->sign($body, self::HOOK_SECRET),
        ], $body);

        $post()->assertOk();
        $post()->assertOk();

        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
        $this->assertSame(1, Payment::query()->where('order_id', $order->id)->where('status', 'paid')->count());
    }

    public function test_a_paid_plan_says_live_only_when_the_store_is(): void
    {
        $this->store->forceFill(['is_published' => false])->save();
        $this->startCheckout();
        $pay = fn () => Livewire::actingAs($this->owner)->test(SubscriptionPlans::class)
            ->call('confirmRazorpay', 'order_T1', 'pay_X1', $this->sign('order_T1|pay_X1', self::SECRET));

        // The popup says the next step (PublishStorePopup), so the message only confirms the payment.
        $pay();
        $this->assertSame('Payment received — you are on the Starter plan.', session('success'));

        // Shown already: the message says it.
        SellerSubscription::query()->sole()->forceFill(['status' => SubscriptionStatus::Pending, 'publish_prompted_at' => now()])->save();
        $pay();
        $this->assertStringNotContainsString('is live', (string) session('success'));
        $this->assertMatchesRegularExpression('/not published yet.+Next step: add \d+ more products, then publish your store under Store Management/', (string) session('success'));

        SellerSubscription::query()->sole()->forceFill(['status' => SubscriptionStatus::Pending])->save();
        $this->store->forceFill(['is_published' => true])->save();

        $pay();
        $this->assertStringContainsString('Your store is live.', (string) session('success'));
    }
}
