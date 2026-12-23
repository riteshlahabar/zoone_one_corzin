<?php

declare(strict_types=1);

namespace Tests\Smoke\Payment;

use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Actions\Order\RefundOrderAction;
use App\Actions\Payment\CancelUnpaidAction;
use App\Actions\Payment\RefundBookingPaymentAction;
use App\Actions\Payment\SendGatewayRefundAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentFailedException;
use App\Models\Order;
use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Gateways\RazorpayGateway;
use App\Payment\Gateways\SimulatedGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Payment\Livewire\PayNow;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * USE_RAZORPAY changed while payments exist: a real payment is never refunded
 * by the test gateway, and a test payment never reaches Razorpay.
 *
 *   php artisan test --filter=SwitchedGatewaySmokeTest
 */
final class SwitchedGatewaySmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use PaysOrdersOnRazorpay;
    use RefreshDatabase;

    private const REFERENCE = 'CHKSWITCH001';

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildBasketFixture('switched-gateway');
        $this->useFakeRazorpay();
    }

    public function test_a_real_payment_is_not_marked_refunded_while_the_test_gateway_is_on(): void
    {
        $order = $this->onlineOrder();
        $this->openPayment();
        $this->webhook(23000);
        $this->switchTo(SimulatedGateway::KEY);

        $this->assertNoRefundIsPossible($order, RazorpayGateway::KEY);

        // Back on Razorpay the same payment is refunded for real.
        $this->switchTo(RazorpayGateway::KEY);
        app(RefundOrderAction::class)->handle($order->refresh(), OrderActor::Admin, $this->marketplaceAdmin, 'Sent back.');
        $this->assertSame([23000], $this->refundsSent());
        $this->assertSame([PaymentStatus::Refunded, 'rfnd_M1'], [Payment::query()->sole()->status, Payment::query()->sole()->gateway_refund_id]);
    }

    public function test_a_test_payment_is_never_sent_to_razorpay(): void
    {
        $this->switchTo(SimulatedGateway::KEY);
        $order = $this->onlineOrder();
        $this->paySimulated($this->openPayment());
        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
        $this->switchTo(RazorpayGateway::KEY);

        $this->assertNoRefundIsPossible($order, SimulatedGateway::KEY);
        Http::assertNothingSent();
    }

    public function test_a_test_signature_is_worth_nothing_once_razorpay_is_on(): void
    {
        $this->switchTo(SimulatedGateway::KEY);
        $order = $this->onlineOrder();
        $page = $this->openPayment();
        $this->switchTo(RazorpayGateway::KEY);

        $this->paySimulated($page);

        $this->assertSame([OrderStatus::PendingPayment, PaymentStatus::Created], [$order->refresh()->status, Payment::query()->sole()->status]);
    }

    public function test_pay_now_opens_a_new_order_on_the_gateway_of_the_moment(): void
    {
        $this->switchTo(SimulatedGateway::KEY);
        $order = $this->onlineOrder();
        $this->openPayment();
        $test = Payment::query()->sole();

        $this->switchTo(RazorpayGateway::KEY);
        $this->openPayment()->assertDispatched('zo-pay-open', fn (string $event, array $sent): bool => $sent['options']['order_id'] === self::GATEWAY_ORDER
            && ! isset($sent['options']['simulated']));
        $this->webhook(23000);
        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
        $this->assertSame([RazorpayGateway::KEY], $order->payments()->captured()->pluck('gateway')->all());
        $this->assertNotSame(PaymentStatus::Paid, $test->refresh()->status);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url().$request->body(), (string) $test->gateway_order_id));
    }

    /** The Razorpay window was open when the switch was turned to false, and the customer paid in it. */
    public function test_real_money_arriving_after_the_switch_is_still_recorded(): void
    {
        $order = $this->onlineOrder();
        $page = $this->openPayment();
        $this->switchTo(SimulatedGateway::KEY);

        $this->confirmInBrowser($page);
        $this->assertSame(OrderStatus::PendingPayment, $order->refresh()->status);

        $this->webhook(23000);
        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
        $this->assertSame([RazorpayGateway::KEY, 'pay_M1'], [Payment::query()->sole()->gateway, Payment::query()->sole()->gateway_payment_id]);
    }

    public function test_the_unpaid_check_asks_razorpay_about_its_own_payments_only(): void
    {
        $real = $this->onlineOrder();
        $this->openPayment();
        $this->onRazorpay = [['id' => 'pay_M1', 'status' => 'captured', 'amount' => 23000, 'created_at' => now()->getTimestamp()]];
        $this->switchTo(SimulatedGateway::KEY);
        $test = $this->onlineOrder('CHKSWITCH002');
        $this->openPayment('CHKSWITCH002');
        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();

        $this->assertSame(['cancelled' => 1, 'paid' => 1], app(CancelUnpaidAction::class)->run());

        $this->assertSame([OrderStatus::Placed, OrderStatus::Cancelled], [$real->refresh()->status, $test->refresh()->status]);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'sim_order_'));
    }

    /** Every way money goes back: the automatic refund of a cancelled order, admin's Refund, one product, and a booking or an extra payment. */
    private function assertNoRefundIsPossible(Order $order, string $holder): void
    {
        $refunds = count($this->refundsSent());
        app(CancelOrderAction::class)->handle($order->refresh(), OrderActor::Customer, 'I ordered this by mistake.', $this->customer);
        $this->assertSame(['Automatic refund failed; refund from the admin order screen.'], array_column($this->errorsLogged, 0));
        $payment = Payment::query()->sole();

        foreach ([
            fn () => app(RefundOrderAction::class)->handle($order->refresh(), OrderActor::Admin, $this->marketplaceAdmin, 'Sent back.'),
            fn () => app(SendGatewayRefundAction::class)->handle($payment, 100, 'request-1'),
            fn () => app(RefundBookingPaymentAction::class)->handle($payment, 'Booking cancelled.'),
        ] as $refund) {
            try {
                $refund();
                $this->fail('The gateway that did not take the money must not refund it.');
            } catch (PaymentFailedException $e) {
                $this->assertStringContainsString("held by {$holder}", $e->getMessage());
            }
        }

        $payment->refresh();
        $this->assertSame([PaymentStatus::Paid, null, null], [$payment->status, $payment->gateway_refund_id, $payment->refunded_at]);
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
        $this->assertCount($refunds, $this->refundsSent());
    }

    private function switchTo(string $driver): void
    {
        config(['payment.driver' => $driver]);
        $this->app->forgetInstance(PaymentGateway::class);
    }

    private function onlineOrder(string $reference = self::REFERENCE): Order
    {
        $this->actingAs($this->customer);
        $cart = $this->addToBasket($this->makePublishedItem('Pack '.uniqid(), '200'), 1);

        return app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $this->makeAddress())->paidBy(PlaceOrderData::ONLINE, $reference));
    }

    private function openPayment(string $reference = self::REFERENCE): Testable
    {
        return Livewire::test(PayNow::class, ['reference' => $reference])->call('pay')->assertDispatched('zo-pay-open');
    }

    private function paySimulated(Testable $page): Testable
    {
        $orderId = (string) Payment::query()->latest('id')->firstOrFail()->gateway_order_id;
        $paid = SimulatedGateway::paymentFor($orderId);

        return $page->call('confirmPayment', $orderId, $paid['payment_id'], $paid['signature']);
    }
}
