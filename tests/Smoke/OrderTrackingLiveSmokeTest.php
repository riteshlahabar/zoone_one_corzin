<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\AcceptOrderAction;
use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\ForceOrderStatusAction;
use App\Actions\Order\RefundOrderAction;
use App\Actions\Order\RejectOrderAction;
use App\Actions\Refund\ApproveRefundRequestAction;
use App\Actions\Refund\RequestRefundAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Enums\RefundReason;
use App\Enums\RefundRequestType;
use App\Exceptions\OrderTransitionDeniedException;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderStatusEvent;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Customer\Order\Livewire\OrderDetail;
use Modules\Customer\Order\Livewire\OrderTracking;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * Live order tracking: the screen polls while an order can still move, every
 * status change leaves exactly one order_status_events row (written by
 * ChangesOrderStatus::write()), and the timeline dates each step in IST.
 *
 *   php artisan test --filter=OrderTrackingLiveSmokeTest
 */
final class OrderTrackingLiveSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use RefreshDatabase;

    private const POLL = 'wire:poll.15s.visible';

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->buildOrderFixture('smoke-tracking-live');
        $this->item = $this->makePublishedItem();
    }

    public function test_an_active_order_polls_and_a_final_one_does_not(): void
    {
        $active = $this->makePlacedOrder([[$this->item, 1]]);
        $this->tracking($active)->assertSeeHtml(self::POLL);

        $delivered = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDelivered($delivered);
        $this->tracking($delivered)->assertDontSeeHtml(self::POLL);

        $cancelled = $this->makePlacedOrder([[$this->item, 1]]);
        app(CancelOrderAction::class)->handle($cancelled, OrderActor::Customer, 'Ordered the wrong size.', $this->customer);
        $this->tracking($cancelled)->assertDontSeeHtml(self::POLL);
    }

    public function test_every_seller_move_writes_exactly_one_event(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDelivered($order);

        $this->assertTrail($order, [
            ['pending_payment', 'placed', 'system'],
            ['placed', 'accepted', 'seller'],
            ['accepted', 'preparing', 'seller'],
            ['preparing', 'ready', 'seller'],
            ['ready', 'dispatched', 'seller'],
            ['dispatched', 'delivered', 'seller'],
        ]);
    }

    public function test_seller_reject_and_customer_cancel_each_write_one_event_with_reason(): void
    {
        $rejected = $this->makePlacedOrder([[$this->item, 1]]);
        app(RejectOrderAction::class)->handle($rejected, $this->owner, 'Out of stock today.');
        $this->assertTrail($rejected, [['pending_payment', 'placed', 'system'], ['placed', 'rejected', 'seller']]);
        $this->assertSame('Out of stock today.', $rejected->statusEvents()->where('to_status', 'rejected')->value('reason'));

        $cancelled = $this->makePlacedOrder([[$this->item, 1]]);
        app(AcceptOrderAction::class)->handle($cancelled, $this->owner);
        app(CancelOrderAction::class)->handle($cancelled, OrderActor::Customer, 'Ordered the wrong size.', $this->customer);
        $this->assertTrail($cancelled, [
            ['pending_payment', 'placed', 'system'],
            ['placed', 'accepted', 'seller'],
            ['accepted', 'cancelled', 'customer'],
        ]);
    }

    public function test_admin_force_cancel_and_refund_each_write_one_event(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        app(ForceOrderStatusAction::class)->handle($order, OrderStatus::Accepted, $this->marketplaceAdmin, 'Store phoned it in.');
        app(CancelOrderAction::class)->handle($order, OrderActor::Admin, 'Customer asked by phone.', $this->marketplaceAdmin);
        app(RefundOrderAction::class)->handle($order->refresh(), OrderActor::Admin, $this->marketplaceAdmin, 'Paid back in cash.');

        $this->assertTrail($order, [
            ['pending_payment', 'placed', 'system'],
            ['placed', 'accepted', 'admin'],
            ['accepted', 'cancelled', 'admin'],
            ['cancelled', 'refunded', 'admin'],
        ]);
    }

    public function test_an_approved_refund_request_writes_one_refunded_event(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDelivered($order);
        $request = app(RequestRefundAction::class)
            ->handle(
                $order->refresh(), $this->customer, RefundRequestType::RefundOnly, RefundReason::WrongItem,
                [$order->lines()->value('id') => 1], 'Got the wrong pack entirely.',
            )
            ->load('order');

        app(ApproveRefundRequestAction::class)->handle($request, Money::fromPaise(100), $this->marketplaceAdmin);

        $this->assertSame(1, $order->statusEvents()->where('to_status', 'refunded')->count());
        $this->assertSame(7, $order->statusEvents()->count());
    }

    public function test_a_refused_move_writes_no_event(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        try {
            app(ForceOrderStatusAction::class)->handle($order, OrderStatus::Delivered, $this->marketplaceAdmin, 'Skipping ahead.');
            $this->fail('A skipped step must be refused.');
        } catch (OrderTransitionDeniedException) {
        }

        $this->assertSame(1, $order->statusEvents()->count());
    }

    public function test_the_timeline_dates_each_reached_step_and_the_stop_step(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        app(AcceptOrderAction::class)->handle($order, $this->owner);
        app(CancelOrderAction::class)->handle($order, OrderActor::Customer, 'Ordered the wrong size.', $this->customer);

        $times = $order->statusEvents()->get()->map(fn (OrderStatusEvent $e): string => IstDate::dateTime($e->created_at));

        foreach ([OrderTracking::class, OrderDetail::class] as $screen) {
            Livewire::actingAs($this->customer)
                ->test($screen, ['id' => $order->id])
                ->assertSee($times->all())
                ->assertSee('Cancelled')
                ->assertSee('Ordered the wrong size.')
                ->assertDontSee('Preparing');
        }
    }

    public function test_an_active_order_greys_the_steps_it_has_not_reached(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        app(AcceptOrderAction::class)->handle($order, $this->owner);

        $this->tracking($order)
            ->assertSeeHtml('milestone current')
            ->assertSee(['Preparing', 'In progress', 'Pending']);
    }

    public function test_an_order_without_events_falls_back_to_its_stamps(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDelivered($order);
        $order->statusEvents()->delete();
        $order->refresh();

        $this->tracking($order)
            ->assertSee(IstDate::dateTime($order->placed_at))
            ->assertSee(IstDate::dateTime($order->delivered_at))
            ->assertSee('Time not recorded');
    }

    public function test_another_customers_order_trail_is_a_404(): void
    {
        $theirs = $this->makeStrangersOrder();

        $this->actingAs($this->customer)
            ->get(route('customer.order.tracking', ['id' => $theirs->id]))
            ->assertNotFound();
    }

    private function tracking(Order $order): mixed
    {
        return Livewire::actingAs($this->customer)->test(OrderTracking::class, ['id' => $order->id]);
    }

    /** @param  list<array{0: string, 1: string, 2: string}>  $expected  from, to, actor */
    private function assertTrail(Order $order, array $expected): void
    {
        $actual = $order->statusEvents()->get()
            ->map(fn (OrderStatusEvent $e): array => [$e->from_status?->value, $e->to_status->value, $e->actor->value])
            ->all();

        $this->assertSame($expected, $actual);
    }
}
