<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Payout\BuildSettlementAction;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payout;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Order\Livewire\OrderDetail;
use Modules\Admin\Order\Livewire\OrderList;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * Menu 7 — the admin order console: the list, who may reach it, and the panel
 * discipline on the detail screen.
 *
 * The three powers an operator holds over an order are tested next door, in
 * AdminOrderPowersSmokeTest. What is worth a test here is the thing that makes
 * this screen different from every other order screen in the application: it
 * is unscoped, so what stands between a seller and every rival's orders is
 * EnsureAdmin and nothing else.
 *
 *   php artisan test --testsuite=Smoke
 */
final class AdminOrderSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-admin-order');
        $this->item = $this->makePublishedItem();
        $this->actingAs($this->marketplaceAdmin);
    }

    public function test_the_order_screens_load(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 2]]);

        $this->get(route('admin.order.index'))->assertOk();
        $this->get(route('admin.order.show', ['id' => $order->id]))->assertOk();
    }

    public function test_a_guest_and_a_non_admin_cannot_reach_the_console(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        auth()->logout();
        $this->get(route('admin.order.index'))->assertRedirect(route('admin.login'));

        // The store's own owner is a seller, not an operator: the console is
        // unscoped, so a seller reaching it would see every rival's orders.
        $this->actingAs($this->owner)
            ->get(route('admin.order.show', ['id' => $order->id]))
            ->assertForbidden();
    }

    public function test_an_order_that_does_not_exist_is_a_404(): void
    {
        $this->get(route('admin.order.show', ['id' => 9999]))->assertNotFound();
    }

    /** The list shows every store's orders — that is the point of the screen. */
    public function test_the_list_spans_every_store(): void
    {
        $this->makePlacedOrder([[$this->item, 1]]);
        $rival = $this->makeRivalOrder('smoke-admin-order');

        Livewire::test(OrderList::class)
            ->assertSee($rival->order_number)
            ->assertSee('Rival Kitchen')
            ->assertSee('Smoke Kitchen');
    }

    /** A line count per row, counted once as an aggregate and not per row. */
    public function test_the_list_query_carries_a_line_count(): void
    {
        $order = $this->makePlacedOrder([
            [$this->item, 2],
            [$this->makePublishedItem('Side salad', '80'), 1],
        ]);

        $row = app(OrderRepositoryContract::class)
            ->query()
            ->whereKey($order->id)
            ->firstOrFail();

        $this->assertSame(2, (int) $row->lines_count);
    }

    public function test_only_a_declared_panel_opens_and_only_one_at_a_time(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->call('openPanel', 'cancel')
            ->assertSet('panel', 'cancel')
            ->call('openPanel', 'force')
            ->assertSet('panel', 'force')
            ->call('openPanel', 'delete-everything')
            ->assertSet('panel', 'force')
            ->call('closePanel')
            ->assertSet('panel', '');
    }

    /** An order already settled says so, because that payout cannot be unwound. */
    public function test_a_settled_order_names_the_payout_it_was_paid_through(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDelivered($order);

        $payout = $this->settleTodayFor($order);

        Livewire::test(OrderDetail::class, ['id' => $order->id])
            ->assertSee('Already settled on payout #'.$payout->id);
    }

    private function settleTodayFor(Order $order): Payout
    {
        $today = IstDate::today()->format(IstDate::DATE);

        return app(BuildSettlementAction::class)->handle(
            $order->seller,
            SettlementPeriod::between($today, $today),
        );
    }
}
