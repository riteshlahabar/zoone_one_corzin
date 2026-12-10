<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\RefundOrderAction;
use App\Actions\Order\RejectOrderAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\OrderTransitionDeniedException;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Order\Livewire\OrderDetail;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * Admin moves on an order (reinstated 10-12-2026): cancel with a reason,
 * move one legal step, record a refund on a dead order. Every move is the
 * state machine's call as OrderActor::Admin.
 *
 *   php artisan test --testsuite=Smoke
 */
final class AdminOrderActionsSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-admin-order-actions');
        $this->item = $this->makePublishedItem();
        $this->item->forceFill(['stock_qty' => 10])->save();
        $this->actingAs($this->marketplaceAdmin);
    }

    public function test_admin_cancels_with_a_reason_and_stock_comes_back(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 2]]);
        $stockBefore = (int) $this->item->refresh()->stock_qty;

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->assertSee('Admin actions')
            ->call('openPanel', 'cancel')
            ->call('cancelOrder')
            ->assertHasErrors(['actionReason' => 'required'])
            ->set('actionReason', 'Store closed for the day')
            ->call('cancelOrder')
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame('Store closed for the day', $order->status_reason);
        $this->assertSame($this->marketplaceAdmin->id, (int) $order->status_changed_by);
        $this->assertSame($stockBefore + 2, (int) $this->item->refresh()->stock_qty);
    }

    public function test_admin_moves_one_legal_step_only(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->call('openPanel', 'status')
            ->set('targetStatus', OrderStatus::Delivered->value)
            ->set('actionReason', 'Skipping ahead')
            ->call('forceStatus')
            ->assertHasErrors(['targetStatus' => 'in'])
            ->set('targetStatus', OrderStatus::Accepted->value)
            ->call('forceStatus')
            ->assertHasNoErrors();

        $this->assertSame(OrderStatus::Accepted, $order->refresh()->status);
    }

    public function test_admin_marks_a_cancelled_cash_order_refunded(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        app(RejectOrderAction::class)->handle($order, $this->owner, 'Out of stock');

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->assertSee('Mark as refunded')
            ->call('openPanel', 'refund')
            ->set('actionReason', 'Cash returned at the counter')
            ->call('refundOrder')
            ->assertHasNoErrors();

        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);
    }

    /** A delivered order is refunded only through an approved refund request. */
    public function test_admin_cannot_refund_a_delivered_order_directly(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDelivered($order);

        $this->expectException(OrderTransitionDeniedException::class);

        app(RefundOrderAction::class)->handle($order->refresh(), OrderActor::Admin, $this->marketplaceAdmin, 'No');
    }

    public function test_a_seller_cannot_replay_an_admin_order_action(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        $this->actingAs($this->owner)
            ->get(route('admin.order.show', ['id' => $order->id]))
            ->assertForbidden();

        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
    }
}
