<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Refund\RejectRefundRequestAction;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Refund\Livewire\RefundRequestList;
use Modules\Admin\Refund\Livewire\RefundRequestReview;
use Modules\Seller\Order\Livewire\CompletedOrders;
use Modules\Seller\Order\Livewire\OrderDetail;
use Modules\Seller\Order\Livewire\RefundRequests;
use Tests\Smoke\Concerns\RefundsProducts;
use Tests\TestCase;

/**
 * What the refund lists and the seller's order screens say about the money:
 * the figure of a request is what approving gives back, delivery fee included,
 * and an order refunded whole leaves the seller nothing, as in the wallet.
 *
 *   php artisan test tests/Smoke/RefundFiguresSmokeTest.php
 */
final class RefundFiguresSmokeTest extends TestCase
{
    use RefreshDatabase, RefundsProducts;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildOrderFixture('refund-figures');
        $this->fakeRazorpay();
        $this->order = $this->deliveredWith([[$this->makePublishedItem('Rice', '200'), 1], [$this->makePublishedItem('Dal', '104'), 1]], paidWith: 'FIGURES');
    }

    public function test_the_figure_is_what_approval_gives_before_and_after(): void
    {
        [$rice, $dal] = $this->order->lines->all();

        $first = $this->askFor($this->order, [$rice->id => 1]);
        $this->assertListsShow(20000);
        $this->approve($first);
        $this->assertListsShow(20000);

        // The last product takes the ₹30 delivery fee with it, pending already.
        $last = $this->askFor($this->order->refresh(), [$dal->id => 1]);
        $this->assertListsShow(13400);
        Livewire::actingAs($this->marketplaceAdmin)->test(RefundRequestReview::class, ['id' => $last->id])
            ->assertSeeInOrder(['Refund if approved', '134.00']);

        $this->assertSame(13400, $this->approve($last)->approved_paise);
        $this->assertListsShow(13400);
    }

    public function test_a_rejected_request_keeps_what_was_asked_for(): void
    {
        $request = $this->askFor($this->order, [$this->order->lines[1]->id => 1]);
        app(RejectRefundRequestAction::class)->handle($request, $this->marketplaceAdmin, 'Looks fine.');

        $this->assertListsShow(10400);
    }

    public function test_an_order_refunded_whole_leaves_the_seller_nothing(): void
    {
        [$rice, $dal] = $this->order->lines->all();
        $full = (int) $this->order->seller_payout_paise;
        $this->assertSellerSees($full);

        $this->approve($this->askFor($this->order, [$rice->id => 1]));
        $this->assertSellerSees($this->wallet()->onHold->toPaise());

        $this->approve($this->askFor($this->order->refresh(), [$dal->id => 1]));
        $this->assertSame(OrderStatus::Refunded, $this->order->refresh()->status);
        $this->assertSame(0, $this->wallet()->onHold->toPaise() + $this->wallet()->balance->toPaise());
        $this->assertSellerSees(0)
            ->assertSee('Given back with the refund')->assertSee('Payout after refund')->assertSee('Nothing is paid out for this order.');
    }

    public function test_a_cancelled_order_earns_nothing_either(): void
    {
        $this->order->forceFill(['status' => OrderStatus::Cancelled->value])->save();

        $this->assertSellerSees(0)->assertSee('Not earned: order cancelled');
    }

    private function assertListsShow(int $paise): void
    {
        foreach ([[$this->marketplaceAdmin, RefundRequestList::class], [$this->owner, RefundRequests::class]] as [$user, $screen]) {
            $row = Livewire::actingAs($user)->test($screen)->set('filters.status', '')->viewData('rows')->first();
            $this->assertSame($paise, $row->refund_figure_paise, $screen);
        }
    }

    private function assertSellerSees(int $payout): mixed
    {
        $row = Livewire::actingAs($this->owner)->test(CompletedOrders::class)->viewData('rows')->first();
        $this->assertSame($payout, (int) $row->net_payout_paise);
        $this->assertSame($payout, $this->order->refresh()->netPayout()->toPaise());

        return Livewire::actingAs($this->owner)->test(OrderDetail::class, ['id' => $this->order->id]);
    }
}
