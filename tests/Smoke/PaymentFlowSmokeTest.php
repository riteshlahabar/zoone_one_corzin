<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\RejectOrderAction;
use App\Actions\Payment\InitiatePaymentAction;
use App\Actions\Payment\RefundPaymentAction;
use App\Actions\Payment\VerifyPaymentAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentFailedException;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Data\GatewayCallback;
use App\Payment\Gateways\OfflineGateway;
use App\Repositories\Contracts\PaymentRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * The payment flow, which is the one thing that moves an order out of
 * pending_payment and into a seller queue.
 *
 * Four rules get a test each, because money is the one thing the marketplace
 * may not get approximately right:
 *
 *   1. An attempt collects the order grand total and nothing else.
 *   2. A verified callback pays the attempt AND places the order, both.
 *   3. A callback that does not verify fails the attempt and places nothing.
 *   4. A refund only goes back on an order the state machine says died.
 *
 *   php artisan test --testsuite=Smoke
 */
final class PaymentFlowSmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-payment');
        $this->item = $this->makePublishedItem();
    }

    public function test_the_offline_driver_is_what_is_bound_until_razorpay_opens(): void
    {
        $gateway = app(PaymentGateway::class);

        $this->assertInstanceOf(OfflineGateway::class, $gateway);
        $this->assertSame('offline', $gateway->key());
    }

    public function test_initiating_opens_an_attempt_for_the_orders_grand_total(): void
    {
        $order = $this->makeOrder([[$this->item, 2]]);
        $payment = app(InitiatePaymentAction::class)->handle($order);

        $this->assertSame(PaymentStatus::Created, $payment->status);
        $this->assertSame('offline', $payment->gateway);
        $this->assertSame((int) $order->grand_total_paise, (int) $payment->amount_paise);
        $this->assertNotNull($payment->gateway_order_id);
        $this->assertNull($payment->paid_at);

        // Opening a payment is not paying one.
        $this->assertSame(OrderStatus::PendingPayment, $order->refresh()->status);
    }

    public function test_a_verified_callback_pays_the_attempt_and_places_the_order(): void
    {
        $order = $this->makeOrder([[$this->item, 1]]);
        $payment = app(InitiatePaymentAction::class)->handle($order);

        $paid = app(VerifyPaymentAction::class)->handle($payment, $this->callbackFor($payment));

        $this->assertSame(PaymentStatus::Paid, $paid->status);
        $this->assertSame('OFFPAY-1', $paid->gateway_payment_id);
        $this->assertNotNull($paid->paid_at);

        // The point of the whole flow: the seller now has something to accept.
        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
        $this->assertNotNull($order->placed_at);
    }

    /** A webhook arrives holding the provider reference and nothing of ours. */
    public function test_the_webhook_can_find_its_attempt_by_the_gateway_reference(): void
    {
        $order = $this->makeOrder([[$this->item, 1]]);
        $payment = app(InitiatePaymentAction::class)->handle($order);

        $payments = app(PaymentRepositoryContract::class);
        $found = $payments->findByGatewayOrderId((string) $payment->gateway_order_id);

        $this->assertNotNull($found);
        $this->assertSame((int) $payment->id, (int) $found->id);
        $this->assertTrue($found->relationLoaded('order'));

        $this->assertNull($payments->findByGatewayOrderId('OFF-DEADBEEFDEADBEEF'));
        $this->assertNull($payments->findByGatewayOrderId(''));
    }

    public function test_a_callback_naming_another_reference_fails_the_attempt(): void
    {
        $order = $this->makeOrder([[$this->item, 1]]);
        $payment = app(InitiatePaymentAction::class)->handle($order);

        $forged = new GatewayCallback('OFF-DEADBEEFDEADBEEF', 'OFFPAY-FORGED');

        try {
            app(VerifyPaymentAction::class)->handle($payment, $forged);
            $this->fail('A forged callback was accepted.');
        } catch (PaymentFailedException) {
            // The attempt is recorded as failed, with a reason to find later.
            $this->assertSame(PaymentStatus::Failed, $payment->refresh()->status);
            $this->assertNotNull($payment->failure_reason);
            $this->assertNull($payment->paid_at);
        }

        // And nothing reached the seller.
        $this->assertSame(OrderStatus::PendingPayment, $order->refresh()->status);
    }

    /** A confirmation with no payment id leaves nothing to reconcile against. */
    public function test_a_callback_with_no_payment_id_does_not_verify(): void
    {
        $order = $this->makeOrder([[$this->item, 1]]);
        $payment = app(InitiatePaymentAction::class)->handle($order);

        $this->expectException(PaymentFailedException::class);

        app(VerifyPaymentAction::class)->handle(
            $payment,
            new GatewayCallback((string) $payment->gateway_order_id, ''),
        );
    }

    public function test_an_order_already_in_the_queue_cannot_be_paid_again(): void
    {
        [$order] = $this->paidOrder();

        $this->expectException(PaymentFailedException::class);

        app(InitiatePaymentAction::class)->handle($order->refresh());
    }

    /** The same webhook delivered twice must not charge or place twice. */
    public function test_a_callback_cannot_be_replayed(): void
    {
        [, $paid] = $this->paidOrder();

        $this->expectException(PaymentFailedException::class);

        app(VerifyPaymentAction::class)->handle($paid->fresh(), $this->callbackFor($paid));
    }

    public function test_a_cancelled_order_refunds_and_lands_at_refunded(): void
    {
        [$order, $paid] = $this->paidOrder();

        app(CancelOrderAction::class)->handle(
            $order->refresh(),
            OrderActor::Customer,
            'Changed my mind',
            $this->customer,
        );

        $refunded = app(RefundPaymentAction::class)->handle($paid->fresh());

        $this->assertSame(PaymentStatus::Refunded, $refunded->status);
        $this->assertNotNull($refunded->gateway_refund_id);
        $this->assertNotNull($refunded->refunded_at);

        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);
    }

    /** A rejection is the seller version of the same thing. */
    public function test_a_rejected_order_refunds_too(): void
    {
        [$order, $paid] = $this->paidOrder();

        app(RejectOrderAction::class)->handle($order->refresh(), $this->owner, 'Out of stock');

        app(RefundPaymentAction::class)->handle($paid->fresh());

        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);
    }

    /** The state machine answers this, not a list inside the action. */
    public function test_an_order_the_seller_is_working_on_is_not_owed_a_refund(): void
    {
        [$order, $paid] = $this->paidOrder();

        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);

        $this->expectException(PaymentFailedException::class);

        app(RefundPaymentAction::class)->handle($paid->fresh());
    }

    public function test_an_attempt_that_never_took_money_cannot_be_refunded(): void
    {
        $order = $this->makeOrder([[$this->item, 1]]);
        $payment = app(InitiatePaymentAction::class)->handle($order);

        $this->expectException(PaymentFailedException::class);

        app(RefundPaymentAction::class)->handle($payment);
    }

    /** A failed attempt stays on the record; the retry is a second row. */
    public function test_a_retry_is_a_new_attempt_beside_the_failed_one(): void
    {
        $order = $this->makeOrder([[$this->item, 1]]);
        $first = app(InitiatePaymentAction::class)->handle($order);

        try {
            app(VerifyPaymentAction::class)->handle(
                $first,
                new GatewayCallback('OFF-0123456789ABCDEF', 'OFFPAY-NO'),
            );
        } catch (PaymentFailedException) {
            // The point of this test is what the next attempt does.
        }

        $second = app(InitiatePaymentAction::class)->handle($order->refresh());

        $this->assertNotSame((int) $first->id, (int) $second->id);
        $this->assertSame(2, $order->payments()->count());
        $this->assertSame(PaymentStatus::Failed, $first->refresh()->status);
        $this->assertSame(PaymentStatus::Created, $second->status);
    }

    /** @return array{0: Order, 1: Payment} the order placed, and the attempt that paid it */
    private function paidOrder(): array
    {
        $order = $this->makeOrder([[$this->item, 1]]);
        $payment = app(InitiatePaymentAction::class)->handle($order);

        return [$order, app(VerifyPaymentAction::class)->handle($payment, $this->callbackFor($payment))];
    }

    private function callbackFor(Payment $payment): GatewayCallback
    {
        return new GatewayCallback(
            gatewayOrderId: (string) $payment->gateway_order_id,
            gatewayPaymentId: 'OFFPAY-1',
        );
    }
}
