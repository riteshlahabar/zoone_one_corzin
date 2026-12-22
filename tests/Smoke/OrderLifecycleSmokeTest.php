<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\AcceptOrderAction;
use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\DeliverOrderAction;
use App\Actions\Order\DispatchOrderAction;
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
 * The order lifecycle as the two panels drive it: checkout places it, the
 * seller walks it forward, and only the customer cancels. Admin has no move
 * on an order at all (decision 05-12).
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
            '/^\d{2}\/\d{2}\/\d{4} \d{2}:\d{2} (AM|PM)$/',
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
        $this->assertTrue($order->status->isSettled());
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

    public function test_a_status_cannot_be_posted_onto_an_order(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        $order->fill(['status' => OrderStatus::Delivered->value]);
        $order->save();

        $this->assertSame(OrderStatus::Placed, Order::query()->find($order->id)->status);
    }
}
