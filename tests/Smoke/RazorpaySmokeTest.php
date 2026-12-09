<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Subscription\Data\SubscriptionPlanData;
use App\Actions\Subscription\SaveSubscriptionPlanAction;
use App\Enums\SubscriptionStatus;
use App\Models\Payment;
use App\Models\SellerSubscription;
use App\Models\SubscriptionPlan;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Data\GatewayCallback;
use App\Payment\Gateways\RazorpayGateway;
use App\Payment\Razorpay\RazorpayClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'name' => 'Starter', 'price_rupees' => '499', 'duration_days' => 30, 'is_active' => true,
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
}
