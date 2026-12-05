<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Payment\InitiatePaymentAction;
use App\Actions\Payment\VerifyPaymentAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Payment\Data\GatewayCallback;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Order\Livewire\OrderDetail;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * Menu 7 — the three powers admin holds over an order: cancel, force, refund.
 *
 * Split from AdminOrderSmokeTest, which covers the console itself. These are
 * the moves that change an order or send money back, and each has its own
 * guard worth its own test:
 *
 *   1. Cancel goes through TransitionTable like any other move, so the window
 *      it is offered in is the table's decision and not the screen's.
 *   2. A force ignores the table — and so insists on a reason, refuses a
 *      no-op, and re-checks UserRole::Admin inside the Action.
 *   3. A refund needs money held AND an order dead enough to owe it back.
 *
 *   php artisan test --testsuite=Smoke
 */
final class AdminOrderPowersSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-admin-powers');
        $this->item = $this->makePublishedItem();
        $this->actingAs($this->marketplaceAdmin);
    }

    public function test_cancelling_needs_a_reason_and_focuses_the_field(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->call('openPanel', 'cancel')
            ->set('cancelReason', 'too short')
            ->call('cancelOrder')
            ->assertHasErrors('cancelReason')
            ->assertDispatched('crud-focus-invalid', field: 'cancelReason');

        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
    }

    public function test_an_admin_cancels_on_the_customers_behalf(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->call('openPanel', 'cancel')
            ->set('cancelReason', 'Customer rang the support desk and asked to cancel.')
            ->call('cancelOrder')
            ->assertHasNoErrors()
            ->assertSet('panel', '');

        $order->refresh();

        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame($this->marketplaceAdmin->id, $order->status_changed_by);
        $this->assertStringContainsString('support desk', (string) $order->status_reason);
    }

    /** Dispatched is past the cancel window — the goods have left the store. */
    public function test_cancel_is_not_offered_once_the_order_has_been_dispatched(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDispatched($order);

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->assertDontSee('Cancel this order')
            ->call('openPanel', 'cancel')
            ->call('cancelOrder');

        $this->assertSame(OrderStatus::Dispatched, $order->refresh()->status);
    }

    public function test_a_force_is_written_with_its_reason_and_its_author(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->call('openPanel', 'force')
            ->set('forceTarget', OrderStatus::Delivered->value)
            ->set('forceReason', 'Store confirmed delivery by phone; the app was offline.')
            ->call('forceStatus')
            ->assertHasNoErrors();

        $order->refresh();

        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame($this->marketplaceAdmin->id, $order->status_changed_by);
        $this->assertStringContainsString('offline', (string) $order->status_reason);
    }

    public function test_a_force_with_no_reason_is_refused(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->call('openPanel', 'force')
            ->set('forceTarget', OrderStatus::Delivered->value)
            ->set('forceReason', '')
            ->call('forceStatus')
            ->assertHasErrors('forceReason')
            ->assertDispatched('crud-focus-invalid', field: 'forceReason');

        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
    }

    /** force() refuses a no-op, so the current status is never offered. */
    public function test_the_status_the_order_already_holds_is_refused_on_the_field(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->call('openPanel', 'force')
            ->set('forceTarget', OrderStatus::Placed->value)
            ->set('forceReason', 'A reason long enough to pass the length rule.')
            ->call('forceStatus')
            ->assertHasErrors('forceTarget')
            ->assertDispatched('crud-focus-invalid', field: 'forceTarget');

        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
    }

    /** Money held plus a dead order is the only state a refund is drawn in. */
    public function test_a_refund_goes_back_once_the_order_is_cancelled(): void
    {
        [$order, $payment] = $this->paidOrder();

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->call('openPanel', 'cancel')
            ->set('cancelReason', 'Store shut unexpectedly and cannot fulfil this.')
            ->call('cancelOrder')
            ->call('openPanel', 'refund')
            ->call('refundOrder')
            ->assertSet('panel', '');

        $this->assertSame(PaymentStatus::Refunded, $payment->refresh()->status);
        $this->assertNotNull($payment->refunded_at);
        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);
    }

    /** A live order is owed nothing, so the button is not drawn and the call is inert. */
    public function test_a_refund_is_not_offered_on_a_live_order(): void
    {
        [$order, $payment] = $this->paidOrder();

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->call('openPanel', 'refund')
            ->call('refundOrder');

        $this->assertSame(PaymentStatus::Paid, $payment->refresh()->status);
        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
    }

    /** Nothing was ever captured, so there is no attempt to send back. */
    public function test_refunding_an_unpaid_order_reports_rather_than_fails(): void
    {
        $order = $this->makeOrder([[$this->item, 1]]);

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->call('openPanel', 'refund')
            ->call('refundOrder')
            ->assertOk()
            ->assertSet('panel', '');

        $this->assertSame(OrderStatus::PendingPayment, $order->refresh()->status);
    }

    /**
     * One panel at a time, so a cancellation reason cannot be sitting in one
     * box while a refund is confirmed in another.
     */
    /** @return array{0: Order, 1: Payment} */
    private function paidOrder(): array
    {
        $order = $this->makeOrder([[$this->item, 1]]);
        $payment = app(InitiatePaymentAction::class)->handle($order);

        $paid = app(VerifyPaymentAction::class)->handle($payment, new GatewayCallback(
            gatewayOrderId: (string) $payment->gateway_order_id,
            gatewayPaymentId: 'OFFPAY-POWERS-1',
        ));

        return [$order, $paid];
    }
}
