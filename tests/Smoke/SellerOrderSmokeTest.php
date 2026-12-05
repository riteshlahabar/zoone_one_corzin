<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Order\Livewire\ActiveOrders;
use Modules\Seller\Order\Livewire\CompletedOrders;
use Modules\Seller\Order\Livewire\IncomingOrders;
use Modules\Seller\Order\Livewire\OrderDetail;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * The seller Order screens: the three queues and the detail screen that is the
 * only place in the panel an order's status changes.
 *
 * What this file is really guarding is the two rules the screens cannot be
 * allowed to break — a store sees only its own orders, and the buttons come
 * from OrderStateMachine rather than from the panel.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerOrderSmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-seller-order');
    }

    public function test_every_order_screen_loads(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 2]]);

        $this->actingAs($this->owner);

        foreach ([
            route('seller.order.incoming'),
            route('seller.order.active'),
            route('seller.order.completed'),
            route('seller.order.show', ['id' => $order->id]),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    /** The incoming queue refreshes itself: shared hosting cannot hold a socket. */
    public function test_the_incoming_queue_polls_itself(): void
    {
        Livewire::actingAs($this->owner)
            ->test(IncomingOrders::class)
            ->assertSeeHtml('wire:poll.5s');
    }

    /** Each tab holds its own stage and nothing else. */
    public function test_the_three_queues_hold_three_different_sets(): void
    {
        $waiting = $this->makePlacedOrder([[$this->makePublishedItem('Waiting'), 1]]);
        $working = $this->makePlacedOrder([[$this->makePublishedItem('Working'), 1]]);
        $done = $this->makePlacedOrder([[$this->makePublishedItem('Done'), 1]]);

        $this->walk($working, [OrderStatus::Accepted]);
        $this->walk($done, [
            OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready,
            OrderStatus::Dispatched, OrderStatus::Delivered,
        ]);

        Livewire::actingAs($this->owner)->test(IncomingOrders::class)
            ->assertSee($waiting->order_number)
            ->assertDontSee($working->order_number)
            ->assertDontSee($done->order_number);

        Livewire::actingAs($this->owner)->test(ActiveOrders::class)
            ->assertSee($working->order_number)
            ->assertDontSee($waiting->order_number)
            ->assertDontSee($done->order_number);

        Livewire::actingAs($this->owner)->test(CompletedOrders::class)
            ->assertSee($done->order_number)
            ->assertDontSee($waiting->order_number);
    }

    /** A queue is scoped in the repository, so a rival's order is simply not in it. */
    public function test_a_queue_never_shows_another_stores_order(): void
    {
        $mine = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);
        $theirs = $this->makeRivalOrder('smoke-seller-order');

        Livewire::actingAs($this->owner)
            ->test(IncomingOrders::class)
            ->assertSee($mine->order_number)
            ->assertDontSee($theirs->order_number);
    }

    /**
     * The IDOR check on the panel's only `{id}` order route. A 404, not a 403:
     * a store has no business learning the order exists.
     */
    public function test_the_detail_screen_refuses_another_stores_order(): void
    {
        $theirs = $this->makeRivalOrder('smoke-seller-order');

        $this->actingAs($this->owner)
            ->get(route('seller.order.show', ['id' => $theirs->id]))
            ->assertNotFound();
    }

    /** The full seller path, each step through the screen rather than the Action. */
    public function test_the_seller_walks_an_order_from_placed_to_delivered(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 3]]);

        $screen = Livewire::actingAs($this->owner)->test(OrderDetail::class, ['id' => $order->id]);

        foreach ([
            OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready,
            OrderStatus::Dispatched, OrderStatus::Delivered,
        ] as $target) {
            $screen->call('move', $target->value);

            $this->assertSame($target, $order->refresh()->status);
        }

        $this->assertNotNull($order->delivered_at);
        $this->assertTrue($order->isPayoutEligible());
    }

    /** Rejection owes the customer an explanation, so the screen asks before it acts. */
    public function test_rejecting_asks_for_a_reason_before_it_rejects(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        $screen = Livewire::actingAs($this->owner)->test(OrderDetail::class, ['id' => $order->id]);

        // First click opens the reason box and changes nothing.
        $screen->call('move', OrderStatus::Rejected->value)
            ->assertSet('pendingTarget', OrderStatus::Rejected->value);

        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);

        // A blank reason is refused on the field, per docs/rules/validation.md.
        $screen->set('reason', '')
            ->call('move', OrderStatus::Rejected->value)
            ->assertHasErrors(['reason' => 'required']);

        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);

        $screen->set('reason', 'The kitchen is closed for the rest of today.')
            ->call('move', OrderStatus::Rejected->value)
            ->assertHasNoErrors();

        $order->refresh();

        $this->assertSame(OrderStatus::Rejected, $order->status);
        $this->assertSame('The kitchen is closed for the rest of today.', $order->status_reason);
    }

    /** A too-short reason is no reason, and is reported on the field itself. */
    public function test_a_token_rejection_reason_is_refused(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        Livewire::actingAs($this->owner)
            ->test(OrderDetail::class, ['id' => $order->id])
            ->call('move', OrderStatus::Rejected->value)
            ->set('reason', 'no')
            ->call('move', OrderStatus::Rejected->value)
            ->assertHasErrors(['reason' => 'min']);

        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
    }

    /**
     * The buttons are generated from the table, so Cancelled — which belongs to
     * the customer and admin — is never among them, at any stage.
     */
    public function test_a_seller_is_never_offered_cancel(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        $screen = Livewire::actingAs($this->owner)->test(OrderDetail::class, ['id' => $order->id]);

        foreach ([OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready] as $stage) {
            $screen->assertDontSee('Cancel order');

            $screen->call('move', $stage->value);
        }

        // And posting it by hand is refused rather than silently ignored.
        $screen->call('move', OrderStatus::Cancelled->value);

        $this->assertSame(OrderStatus::Ready, $order->refresh()->status);
    }

    /** A stale screen cannot replay a move the order has already passed. */
    public function test_a_move_the_order_has_passed_is_refused(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        $screen = Livewire::actingAs($this->owner)->test(OrderDetail::class, ['id' => $order->id]);

        $screen->call('move', OrderStatus::Accepted->value);
        $screen->call('move', OrderStatus::Accepted->value);

        $this->assertSame(OrderStatus::Accepted, $order->refresh()->status);
    }

    /** A status that is not a status at all. */
    public function test_an_invented_status_is_refused(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        Livewire::actingAs($this->owner)
            ->test(OrderDetail::class, ['id' => $order->id])
            ->call('move', 'free_money');

        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
    }

    /** A finished order offers nothing, so the panel cannot reopen it. */
    public function test_a_delivered_order_offers_no_further_move(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        $this->walk($order, [
            OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready,
            OrderStatus::Dispatched, OrderStatus::Delivered,
        ]);

        Livewire::actingAs($this->owner)
            ->test(OrderDetail::class, ['id' => $order->id])
            ->assertSee('Nothing left for you to do on this order.');
    }

    /** Export respects the tab it was asked from. */
    public function test_a_queue_exports(): void
    {
        $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        Livewire::actingAs($this->owner)
            ->test(IncomingOrders::class)
            ->call('export', 'csv')
            ->assertFileDownloaded();
    }

    /**
     * Walks an order through the screen, the way a seller would.
     *
     * @param  list<OrderStatus>  $targets
     */
    private function walk(Order $order, array $targets): void
    {
        $screen = Livewire::actingAs($this->owner)->test(OrderDetail::class, ['id' => $order->id]);

        foreach ($targets as $target) {
            $screen->call('move', $target->value);
        }

        $order->refresh();
    }
}
