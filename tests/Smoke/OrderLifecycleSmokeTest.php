<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\AcceptOrderAction;
use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\DeliverOrderAction;
use App\Actions\Order\DispatchOrderAction;
use App\Actions\Order\ForceOrderStatusAction;
use App\Actions\Order\MarkOrderPlacedAction;
use App\Actions\Order\MarkOrderReadyAction;
use App\Actions\Order\RejectOrderAction;
use App\Actions\Order\StartPreparingOrderAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\OrderTransitionDeniedException;
use App\Models\Item;
use App\Models\Order;
use App\StateMachine\OrderStateMachine;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * The order lifecycle as the two panels will drive it: the webhook places it,
 * the seller walks it forward, the customer or an admin cancels, and only an
 * admin forces.
 *
 *   php artisan test --testsuite=Smoke
 */
final class OrderLifecycleSmokeTest extends TestCase
{
    use BuildsAnOrder;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('lifecycle');
        $this->item = $this->makePublishedItem();
    }

    public function test_a_new_order_waits_on_payment_with_no_placed_stamp(): void
    {
        $order = $this->makeOrder([[$this->item, 2]]);

        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertNull($order->placed_at);
        $this->assertFalse($order->isPayoutEligible());
        $this->assertStringStartsWith('ZO-', $order->order_number);
    }

    public function test_the_payment_webhook_places_the_order_and_stamps_the_time(): void
    {
        $order = app(MarkOrderPlacedAction::class)->handle($this->makeOrder([[$this->item, 1]]));

        $this->assertSame(OrderStatus::Placed, $order->status);
        $this->assertNotNull($order->placed_at);
        $this->assertMatchesRegularExpression(
            '/^\d{2}-\d{2}-\d{4} \d{2}:\d{2}$/',
            IstDate::dateTime($order->placed_at),
        );

        // What the seller's queue will offer as buttons on a placed order.
        $this->assertSame(
            [OrderStatus::Accepted, OrderStatus::Rejected],
            app(OrderStateMachine::class)->next($order->status, OrderActor::Seller),
        );
    }

    public function test_a_seller_walks_an_order_through_to_delivered(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 2]]);
        $by = $this->owner;

        $order = app(AcceptOrderAction::class)->handle($order, $by);
        $this->assertSame(OrderStatus::Accepted, $order->status);
        $this->assertSame($by->id, $order->status_changed_by);

        $order = app(StartPreparingOrderAction::class)->handle($order, $by);
        $this->assertSame(OrderStatus::Preparing, $order->status);

        $order = app(MarkOrderReadyAction::class)->handle($order, $by);
        $this->assertSame(OrderStatus::Ready, $order->status);

        $order = app(DispatchOrderAction::class)->handle($order, $by);
        $this->assertSame(OrderStatus::Dispatched, $order->status);
        $this->assertNull($order->delivered_at);

        $order = app(DeliverOrderAction::class)->handle($order, $by);
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertNotNull($order->delivered_at);
        $this->assertTrue($order->isPayoutEligible());
        $this->assertTrue($order->status->isTerminal());
    }

    public function test_a_seller_cannot_skip_a_step(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        $this->expectException(OrderTransitionDeniedException::class);
        app(MarkOrderReadyAction::class)->handle($order, $this->owner);
    }

    public function test_a_seller_cannot_cancel_an_order(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        $this->expectException(OrderTransitionDeniedException::class);
        app(CancelOrderAction::class)->handle(
            $order,
            OrderActor::Seller,
            'Kitchen closed early.',
            $this->owner,
        );
    }

    public function test_a_customer_may_cancel_until_the_order_is_dispatched(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $order = app(AcceptOrderAction::class)->handle($order, $this->owner);
        $order = app(StartPreparingOrderAction::class)->handle($order, $this->owner);

        $cancelled = app(CancelOrderAction::class)->handle(
            $order,
            OrderActor::Customer,
            '  Ordered twice by mistake.  ',
            $this->customer,
        );

        $this->assertSame(OrderStatus::Cancelled, $cancelled->status);
        $this->assertSame('Ordered twice by mistake.', $cancelled->status_reason);
        $this->assertSame($this->customer->id, $cancelled->status_changed_by);
    }

    public function test_the_cancel_window_closes_at_dispatch(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $order = app(AcceptOrderAction::class)->handle($order, $this->owner);
        $order = app(StartPreparingOrderAction::class)->handle($order, $this->owner);
        $order = app(MarkOrderReadyAction::class)->handle($order, $this->owner);
        $order = app(DispatchOrderAction::class)->handle($order, $this->owner);

        $this->expectException(OrderTransitionDeniedException::class);
        app(CancelOrderAction::class)->handle(
            $order,
            OrderActor::Customer,
            'Changed my mind.',
            $this->customer,
        );
    }

    public function test_a_rejection_tells_the_customer_why(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        $rejected = app(RejectOrderAction::class)->handle(
            $order,
            $this->owner,
            '  Out of stock for today.  ',
        );

        $this->assertSame(OrderStatus::Rejected, $rejected->status);
        $this->assertSame('Out of stock for today.', $rejected->status_reason);

        // Not terminal: the money still has to go back, and only the refund
        // webhook may make that move.
        $this->assertSame(
            [OrderStatus::Refunded],
            $rejected->status->allowedTransitions(),
        );
        $this->assertSame(
            [],
            app(OrderStateMachine::class)->next($rejected->status, OrderActor::Seller),
        );
    }

    public function test_a_rejection_without_a_reason_is_refused(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        $this->expectException(OrderTransitionDeniedException::class);
        app(RejectOrderAction::class)->handle($order, $this->owner, '   ');
    }

    public function test_only_an_administrator_may_force_a_status(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        $this->expectException(OrderTransitionDeniedException::class);
        app(ForceOrderStatusAction::class)->handle(
            $order,
            OrderStatus::Refunded,
            $this->owner,
            'Settled over the phone.',
        );
    }

    public function test_an_admin_force_bypasses_the_table_but_records_a_reason(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        // placed -> refunded is in the table for no actor at all.
        $forced = app(ForceOrderStatusAction::class)->handle(
            $order,
            OrderStatus::Refunded,
            $this->marketplaceAdmin,
            'Chargeback settled with the bank.',
        );

        $this->assertSame(OrderStatus::Refunded, $forced->status);
        $this->assertSame('Chargeback settled with the bank.', $forced->status_reason);
        $this->assertSame($this->marketplaceAdmin->id, $forced->status_changed_by);
    }

    public function test_a_force_without_a_reason_is_refused(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        $this->expectException(OrderTransitionDeniedException::class);
        app(ForceOrderStatusAction::class)->handle(
            $order,
            OrderStatus::Delivered,
            $this->marketplaceAdmin,
            '  ',
        );
    }

    public function test_an_admin_force_cannot_rewrite_the_day_an_order_was_placed(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $placedAt = $order->placed_at;

        $order = app(ForceOrderStatusAction::class)->handle(
            $order,
            OrderStatus::Cancelled,
            $this->marketplaceAdmin,
            'Duplicate of an earlier order.',
        );

        $order = app(ForceOrderStatusAction::class)->handle(
            $order,
            OrderStatus::Placed,
            $this->marketplaceAdmin,
            'Cancelled the wrong one.',
        );

        $this->assertTrue($placedAt->equalTo($order->placed_at));
    }

    public function test_a_status_cannot_be_posted_onto_an_order(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        $order->fill(['status' => OrderStatus::Delivered->value]);
        $order->save();

        $this->assertSame(OrderStatus::Placed, Order::query()->find($order->id)->status);
    }
}
