<?php

declare(strict_types=1);

namespace Tests\Smoke\Payment;

use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\Data\PlaceOrderData;
use App\Actions\Order\PlaceOrderAction;
use App\Actions\Payment\CancelUnpaidAction;
use App\Actions\Payment\ConfirmCheckoutPaymentAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Gateways\SimulatedGateway;
use App\Repositories\Contracts\PaymentRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Payment\Livewire\PayNow;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * Store orders cancelled just before their payment arrives: the customer is
 * told so, and what happened to the money, instead of "sent to the store".
 *
 *   php artisan test --filter=CancelledOrderPaidSmokeTest
 */
final class CancelledOrderPaidSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    private const REFERENCE = 'CHKLATEPAID1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildBasketFixture('late-paid');
        config(['payment.driver' => SimulatedGateway::KEY]);
        $this->app->forgetInstance(PaymentGateway::class);
        $this->actingAs($this->customer);
    }

    public function test_one_order_cancelled_by_the_sweep_is_told_so_and_refunded(): void
    {
        $order = $this->onlineOrder('200');
        $page = $this->openPayment();
        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();
        app(CancelUnpaidAction::class)->run();
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);

        $this->pay($page)->assertRedirect(route('customer.order', ['id' => $order->id]));

        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);
        $this->assertSame(PaymentStatus::Refunded, Payment::query()->sole()->status);
        $this->assertTold(route('customer.order', ['id' => $order->id]), 'This order was cancelled before your payment arrived. Your online payment of ₹230.00 has been refunded to your original payment method.');
    }

    public function test_the_webhook_arriving_first_changes_nothing_in_what_is_said(): void
    {
        $order = $this->onlineOrder('200');
        $page = $this->openPayment();
        $this->cancel($order);
        $payment = Payment::query()->sole();
        app(ConfirmCheckoutPaymentAction::class)->fromGateway((string) $payment->gateway_order_id, 'sim_pay_hook', (int) $payment->amount_paise);

        $this->pay($page)->assertRedirect(route('customer.order', ['id' => $order->id]));
        $this->assertTold(route('customer.order', ['id' => $order->id]), 'This order was cancelled before your payment arrived. Your online payment of ₹230.00 has been refunded to your original payment method.');
    }

    public function test_a_refund_the_gateway_refused_is_not_called_refunded(): void
    {
        $order = $this->onlineOrder('200');
        $page = $this->openPayment();
        $this->cancel($order);
        $this->refuseRefunds();

        $this->pay($page)->assertRedirect(route('customer.order', ['id' => $order->id]));

        $this->assertSame(PaymentStatus::Paid, Payment::query()->sole()->status);
        $this->assertTold(route('customer.order', ['id' => $order->id]), 'This order was cancelled before your payment arrived. Your online payment of ₹230.00 has not been refunded yet. Please contact us through the Help Centre with your order number.');

        // The refund stays on record as owed: it is what the admin dashboard counts.
        $held = collect(app(PaymentRepositoryContract::class)->heldOnStoppedOrders())->firstWhere('status', OrderStatus::Cancelled);
        $this->assertSame([1, 23000], [$held['count'], $held['amount']->toPaise()]);
    }

    public function test_two_orders_with_one_cancelled_says_both(): void
    {
        [$kept, $cancelled] = [$this->onlineOrder('200'), $this->onlineOrder('350')];
        $page = $this->openPayment();
        $this->cancel($cancelled);

        $this->pay($page)->assertRedirect(route('customer.orders'));

        $this->assertSame(OrderStatus::Placed, $kept->refresh()->status);
        $this->assertSame(OrderStatus::Refunded, $cancelled->refresh()->status);
        $this->assertTold(route('customer.orders'), 'Payment received. 1 order sent to the store. 1 order was cancelled before your payment arrived. ₹380.00 of your online payment has been refunded to your original payment method.');
    }

    public function test_two_orders_both_cancelled_says_so(): void
    {
        $orders = [$this->onlineOrder('200'), $this->onlineOrder('350')];
        $page = $this->openPayment();
        array_map($this->cancel(...), $orders);

        $this->pay($page)->assertRedirect(route('customer.orders'));

        $this->assertSame(2, Order::query()->where('status', OrderStatus::Refunded->value)->count());
        $this->assertTold(route('customer.orders'), 'Your 2 orders were cancelled before your payment arrived. Your online payment of ₹610.00 has been refunded to your original payment method.');
    }

    public function test_an_order_cancelled_before_the_payment_was_opened_was_not_charged(): void
    {
        [$kept, $cancelled] = [$this->onlineOrder('200'), $this->onlineOrder('350')];
        $this->cancel($cancelled);
        $page = $this->openPayment();
        $this->assertSame((int) $kept->grand_total_paise, (int) Payment::query()->sole()->amount_paise);

        $this->pay($page)->assertRedirect(route('customer.orders'));
        $this->assertTold(route('customer.orders'), 'Payment received. 1 order sent to the store. 1 order was cancelled before your payment arrived. You were not charged for it.');
    }

    public function test_the_normal_paid_messages_are_unchanged(): void
    {
        $order = $this->onlineOrder('200');
        $this->pay($this->openPayment())->assertRedirect(route('customer.order.confirmation', ['id' => $order->id]));
        $this->assertSame('Payment received. 1 order sent to the store.', session('success'));
        $this->assertNull(session('error'));
        $this->get(route('customer.order.confirmation', ['id' => $order->id]))->assertOk()->assertSee('Thank you for your order!');

        $this->onlineOrder('200', 'CHKLATEPAID2');
        $this->onlineOrder('350', 'CHKLATEPAID2');
        $this->pay($this->openPayment('CHKLATEPAID2'), 'CHKLATEPAID2')->assertRedirect(route('customer.orders'));
        $this->get(route('customer.orders'))->assertOk()->assertSee('Payment received. 2 orders sent to the stores.')->assertDontSee('cancelled before');
    }

    private function onlineOrder(string $rupees, string $reference = self::REFERENCE): Order
    {
        $cart = $this->addToBasket($this->makePublishedItem("Pack {$rupees} {$reference}", $rupees), 1);

        return app(PlaceOrderAction::class)->handle(PlaceOrderData::delivery($cart->refresh(), $this->makeAddress())->paidBy(PlaceOrderData::ONLINE, $reference));
    }

    private function openPayment(string $reference = self::REFERENCE): Testable
    {
        return Livewire::test(PayNow::class, ['reference' => $reference])->call('pay')->assertDispatched('zo-pay-open');
    }

    private function cancel(Order $order): void
    {
        app(CancelOrderAction::class)->handle($order->refresh(), OrderActor::Customer, 'I ordered this by mistake.', $this->customer);
    }

    /** The gateway that took the money is no longer the one bound, so its refund is refused. */
    private function refuseRefunds(): void
    {
        Payment::query()->update(['gateway' => 'razorpay']);
    }

    private function pay(Testable $page, string $reference = self::REFERENCE): Testable
    {
        $gatewayOrderId = (string) Payment::query()->whereIn('order_id', Order::query()->where('checkout_reference', $reference)->pluck('id'))->first()->gateway_order_id;
        $paid = SimulatedGateway::paymentFor($gatewayOrderId);

        return $page->call('confirmPayment', $gatewayOrderId, $paid['payment_id'], $paid['signature']);
    }

    /** The page the customer is sent to shows exactly this, in the alert, and never the thank-you. */
    private function assertTold(string $url, string $message): void
    {
        $this->assertNull(session('success'));
        $this->get($url)->assertOk()
            ->assertSee('<div class="flash bad" role="alert">'.$message.'</div>', false)
            ->assertDontSee(['Thank you for your order', 'Pay now']);
    }
}
