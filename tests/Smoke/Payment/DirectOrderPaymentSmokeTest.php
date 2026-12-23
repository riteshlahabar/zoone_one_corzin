<?php

declare(strict_types=1);

namespace Tests\Smoke\Payment;

use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Actions\Payment\CancelUnpaidAction;
use App\Actions\Payment\ConfirmCheckoutPaymentAction;
use App\Actions\Payment\StartCheckoutPaymentAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Gateways\SimulatedGateway;
use App\Payment\Razorpay\RazorpayClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Checkout\Livewire\CheckoutPage;
use Modules\Customer\Payment\Livewire\PayNow;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Products and food: the checkout button opens the payment there and then.
 * Paid goes to the success page; closed or failed goes to the order, which
 * has Pay now.
 *
 *   php artisan test --filter=DirectOrderPaymentSmokeTest
 */
final class DirectOrderPaymentSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildBasketFixture('direct-pay');
        config(['payment.driver' => SimulatedGateway::KEY]);
        $this->app->forgetInstance(PaymentGateway::class);
    }

    public function test_paying_goes_from_the_checkout_to_the_success_page(): void
    {
        $page = $this->checkOut();
        $order = Order::query()->sole();

        // The amount and the gateway order come from the server's own rows.
        $payment = Payment::query()->sole();
        $page->assertNoRedirect()->assertDispatched('zo-pay-open', fn (string $event, array $sent): bool => $sent['options']['amount'] === (int) $order->grand_total_paise
            && $sent['options']['order_id'] === $payment->gateway_order_id
            && $sent['back'] === route('customer.order', ['id' => $order->id]));
        $this->assertSame(OrderStatus::PendingPayment, $order->status);

        $this->confirm($page, (string) $payment->gateway_order_id)
            ->assertRedirect(route('customer.order.confirmation', ['id' => $order->id]));
        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
        $this->get(route('customer.order.confirmation', ['id' => $order->id]))->assertOk()->assertSee('Thank you for your order!');
    }

    public function test_closing_the_window_goes_to_the_order_which_can_be_paid_there(): void
    {
        $page = $this->checkOut();
        $order = Order::query()->sole();
        $page->call('paymentNotCompleted')->assertRedirect(route('customer.order', ['id' => $order->id]));

        $this->get(route('customer.order', ['id' => $order->id]))->assertOk()
            ->assertSee(['Payment not completed. Tap Pay now by', 'or the order is cancelled.'])->assertSeeLivewire(PayNow::class);

        $payNow = Livewire::test(PayNow::class, ['reference' => $order->checkout_reference])->call('pay')->assertDispatched('zo-pay-open');
        $payment = Payment::query()->sole();
        $this->confirm($payNow, (string) $payment->gateway_order_id)
            ->assertRedirect(route('customer.order.confirmation', ['id' => $order->id]));
        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
        $this->assertSame(PaymentStatus::Paid, $payment->refresh()->status, 'The retry used the same gateway order.');
    }

    public function test_the_script_that_opens_the_payment_is_on_every_page_with_the_button(): void
    {
        $this->addToBasket($this->makePublishedItem('Small pack'), 1);
        $this->actingAs($this->customer)->get(route('customer.checkout'))->assertOk()->assertSee('zo-pay-open', false);

        $this->checkOut();
        $order = Order::query()->sole();
        foreach ([route('customer.order', ['id' => $order->id]), route('customer.orders')] as $page) {
            $this->get($page)->assertOk()->assertSee('zo-pay-open', false);
        }
    }

    public function test_pressing_twice_places_one_order_and_opens_one_payment(): void
    {
        $page = $this->checkOut();
        $this->addToBasket($this->makePublishedItem('Another pack'), 1);
        $page->call('placeOrder')->assertNotDispatched('zo-pay-open')->assertNoRedirect();

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_a_payment_the_webhook_confirmed_first_is_not_called_unpaid(): void
    {
        $page = $this->checkOut();
        $order = Order::query()->sole();
        $payment = Payment::query()->sole();
        app(ConfirmCheckoutPaymentAction::class)->fromGateway((string) $payment->gateway_order_id, 'sim_pay_hook', (int) $payment->amount_paise);

        $page->call('paymentNotCompleted')->assertRedirect(route('customer.order.confirmation', ['id' => $order->id]));
        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);

        // The browser's own answer afterwards changes nothing and still ends on the success page.
        $this->confirm($page, (string) $payment->gateway_order_id)->assertRedirect(route('customer.order.confirmation', ['id' => $order->id]));
        $this->assertSame('sim_pay_hook', $payment->refresh()->gateway_payment_id);
        $this->assertSame(1, $order->statusEvents()->where('to_status', OrderStatus::Placed->value)->count());

        // A stale Pay now button opens nothing for a paid order.
        Livewire::test(PayNow::class, ['reference' => $order->checkout_reference])->call('pay')
            ->assertNotDispatched('zo-pay-open')->assertRedirect(route('customer.order.confirmation', ['id' => $order->id]));
    }

    public function test_a_forged_answer_or_another_customers_payment_pays_nothing(): void
    {
        $page = $this->checkOut();
        $mine = Order::query()->sole();
        $gatewayOrder = (string) Payment::query()->sole()->gateway_order_id;
        $toMyOrder = route('customer.order', ['id' => $mine->id]);

        $page->call('confirmPayment', $gatewayOrder, 'sim_pay_forged', 'bad')->assertRedirect($toMyOrder);
        $this->assertSame(OrderStatus::PendingPayment, $mine->refresh()->status);

        // A valid signature for somebody else's gateway order is refused here.
        $other = User::query()->create(['name' => 'Other', 'email' => 'other-direct@zooneone.test', 'password' => 'password', 'role' => UserRole::Customer, 'is_active' => true]);
        $cart = $this->addToBasket($this->makePublishedItem('Their pack'), 1, $other);
        $theirs = app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart, $this->makeAddress([], $other))->paidBy(PlaceOrderData::ONLINE, 'CHKTHEIRS001'));
        $theirGatewayOrder = (string) app(StartCheckoutPaymentAction::class)->forOrders('CHKTHEIRS001', (int) $other->id)->first()->gateway_order_id;
        $this->confirm($page, $theirGatewayOrder)->assertRedirect($toMyOrder);
        $this->assertSame(OrderStatus::PendingPayment, $theirs->refresh()->status);

        // Nor can their reference be paid, or put into this page.
        Livewire::test(PayNow::class, ['reference' => 'CHKTHEIRS001'])->call('pay')->assertNotFound();
        $this->expectException(CannotUpdateLockedPropertyException::class);
        $page->set('payReference', 'CHKTHEIRS001');
    }

    public function test_a_gateway_that_is_down_keeps_the_order_to_pay_later(): void
    {
        config(['payment.driver' => 'razorpay', 'payment.razorpay.key_id' => 'rzp_test_x', 'payment.razorpay.key_secret' => 'secret', 'payment.razorpay.base_url' => 'https://api.razorpay.test/v1']);
        $this->app->forgetInstance(PaymentGateway::class);
        $this->app->forgetInstance(RazorpayClient::class);
        Http::fake(fn () => throw new ConnectionException('down'));

        $page = $this->checkOut();
        $order = Order::query()->sole();
        $page->assertNotDispatched('zo-pay-open')->assertRedirect(route('customer.order', ['id' => $order->id]));

        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->get(route('customer.order', ['id' => $order->id]))->assertOk()
            ->assertSee(['Online payment is not available right now', 'Pay now']);
    }

    public function test_a_payment_closed_after_the_thirty_minutes_is_told_so(): void
    {
        $page = $this->checkOut();
        $order = Order::query()->sole();
        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();
        app(CancelUnpaidAction::class)->run();
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);

        $page->call('paymentNotCompleted')->assertRedirect(route('customer.order', ['id' => $order->id]));
        $this->get(route('customer.order', ['id' => $order->id]))
            ->assertSee('The order is not waiting for a payment any more.')->assertDontSee('Pay now');
    }

    public function test_one_payment_for_several_stores_ends_on_my_orders(): void
    {
        foreach (['ONE', 'TWO'] as $pack) {
            $cart = $this->addToBasket($this->makePublishedItem("Pack {$pack}"), 1);
            app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $this->makeAddress())->paidBy(PlaceOrderData::ONLINE, 'CHKSEVERAL01'));
        }
        $this->actingAs($this->customer);

        $payNow = Livewire::test(PayNow::class, ['reference' => 'CHKSEVERAL01'])->call('pay');
        $payNow->assertDispatched('zo-pay-open', fn (string $event, array $sent): bool => $sent['options']['amount'] === (int) Order::query()->get()->sum('grand_total_paise')
            && $sent['options']['description'] === '2 store order(s)');
        $payNow->call('paymentNotCompleted')->assertRedirect(route('customer.orders'));
        $this->get(route('customer.orders'))->assertSee('or the orders are cancelled.');

        $this->confirm($payNow, (string) Payment::query()->first()->gateway_order_id)->assertRedirect(route('customer.orders'));
        $this->get(route('customer.orders'))->assertSee('Payment received. 2 orders sent to the stores.');
        $this->assertSame(2, Order::query()->where('status', OrderStatus::Placed->value)->count());
    }

    public function test_cash_on_delivery_still_goes_straight_to_the_success_page(): void
    {
        $page = $this->checkOut('cod');
        $order = Order::query()->sole();

        $page->assertNotDispatched('zo-pay-open')->assertRedirect(route('customer.order.confirmation', ['id' => $order->id]));
        $this->assertSame(OrderStatus::Placed, $order->status);
    }

    private function checkOut(string $method = 'online'): Testable
    {
        $this->addToBasket($this->makePublishedItem(), 1);
        $address = $this->makeAddress();

        return Livewire::actingAs($this->customer)->test(CheckoutPage::class)
            ->set('paymentMethod', $method)
            ->set('addressId', $address->id)
            ->call('placeOrder');
    }

    private function confirm(Testable $page, string $gatewayOrderId): Testable
    {
        $paid = SimulatedGateway::paymentFor($gatewayOrderId);

        return $page->call('confirmPayment', $gatewayOrderId, $paid['payment_id'], $paid['signature']);
    }
}
