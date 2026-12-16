<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Payout\BuildSettlementAction;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderLine;
use App\Repositories\Contracts\DashboardRepositoryContract;
use App\Repositories\Contracts\MarketplaceReportRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\RefundRequestRepositoryContract;
use App\Support\IstDate;
use App\Support\Refund\RefundedLine;
use App\Support\ReturnStreak;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Order\Livewire\OrderDetail as AdminOrderDetail;
use Modules\Admin\Order\Livewire\OrderList;
use Modules\Admin\Refund\Livewire\RefundRequestReview;
use Modules\Admin\Report\Livewire\CommissionReport;
use Modules\Admin\Report\Livewire\SalesReport;
use Modules\Admin\Wallet\Livewire\LedgerList;
use Modules\Customer\Order\Livewire\OrderDetail as CustomerOrderDetail;
use Modules\Customer\Order\Livewire\OrderHistory;
use Modules\Customer\Order\Livewire\OrderReturns;
use Modules\Seller\Order\Livewire\CompletedOrders;
use Modules\Seller\Order\Livewire\OrderDetail as SellerOrderDetail;
use Modules\Seller\Order\Livewire\RefundRequests;
use Modules\Seller\Payout\Livewire\EarningsStatement;
use Modules\Seller\Payout\MonthlyEarnings;
use Modules\Seller\Wallet\Livewire\WalletLedger;
use Tests\Smoke\Concerns\RefundsProducts;
use Tests\TestCase;

/**
 * Several refunds on one order: every total adds them up, and every screen
 * names each request and product.
 *
 *   php artisan test --filter=SeveralRefunds
 */
final class SeveralRefundsMoneySmokeTest extends TestCase
{
    use RefreshDatabase;
    use RefundsProducts;

    private Order $order;

    private OrderLine $rice;

    private OrderLine $dal;

    /** Two of three packs of rice, refunded one at a time. */
    protected function setUp(): void
    {
        parent::setUp();

        config(['refunds.window_days' => 2]);
        $this->buildOrderFixture('several-money');
        $rice = $this->makePublishedItem('Basmati rice', '199.99');
        $dal = $this->makePublishedItem('Toor dal', '150');
        $this->fakeRazorpay();
        $this->order = $this->deliveredWith([[$rice, 3, 1010], [$dal, 1, 1]], gstBps: 500, paidWith: 'TOTALS');
        $this->rice = $this->lineOf($rice);
        $this->dal = $this->lineOf($dal);

        $this->approve($this->askFor($this->order, [$this->rice->id => 1]));
        $this->approve($this->askFor($this->order->refresh(), [$this->rice->id => 1]));
        $this->order->refresh();
    }

    public function test_dashboard_reports_wallet_and_settlement_add_both_refunds(): void
    {
        $back = RefundedLine::of($this->rice, 2);
        $gmv = (int) $this->order->grand_total_paise - $back->amountPaise;
        $commission = (int) $this->order->commission_total_paise - $back->commissionPaise;
        $net = $gmv - $commission;

        $this->assertSame($back->amountPaise, $this->order->refundedAmount()->toPaise());
        $this->assertSame([$net, $net], [$this->wallet()->balance->toPaise(), $this->wallet()->onHold->toPaise()]);
        $this->assertSame($net, $this->order->netPayout()->toPaise());

        $finance = app(DashboardRepositoryContract::class)->financeStats(IstDate::today()->startOfMonth(), IstDate::today()->endOfMonth());
        $this->assertSame([$gmv, $commission, $back->amountPaise], [$finance['gross']->toPaise(), $finance['commission']->toPaise(), $finance['refunds']->toPaise()]);
        $month = app(MonthlyEarnings::class)->month((int) $this->store->id);
        $this->assertSame([$gmv, $commission, $net], [$month->sales()->toPaise(), $month->commission->toPaise(), $month->net->toPaise()]);
        $items = app(MarketplaceReportRepositoryContract::class)->itemTotals();
        $this->assertSame([2, 19999 + 15000, $commission], [$items['units'], $items['revenuePaise'], $items['commissionPaise']]);
        $online = app(RefundRequestRepositoryContract::class)->onlineRefunds(null, null);
        $this->assertSame([$back->amountPaise, 2], [$online['amount']->toPaise(), $online['count']]);

        $this->actingAs($this->marketplaceAdmin);
        $sales = Livewire::test(SalesReport::class)->viewData('rows')->sole();
        $this->assertSame([$gmv, $commission], [(int) $sales->gmv_paise, (int) $sales->commission_paise]);
        $row = Livewire::test(CommissionReport::class)->viewData('rows')->sole();
        $this->assertSame([$gmv, $commission, $net], [(int) $row->grand_total_paise, (int) $row->commission_paise, (int) $row->seller_payout_paise]);

        $day = IstDate::today()->format(IstDate::INPUT_DATE);
        $this->travel(3)->days();
        $this->artisan('wallet:release-holds')->expectsOutput('1 held earning(s) released.');
        $payout = app(BuildSettlementAction::class)->handle($this->store, SettlementPeriod::between($day, $day));
        $this->assertSame($net, (int) $payout->net_paise);
        $this->assertSame(0, $this->wallet()->available()->toPaise());
    }

    /** An order fully refunded in three steps counts once online, once as a return, and nothing as a sale. */
    public function test_after_the_last_refund_the_sale_is_gone_and_the_return_counts_once(): void
    {
        $this->approve($this->askFor($this->order, [$this->rice->id => 1, $this->dal->id => 1]));
        $paid = (int) $this->order->grand_total_paise;

        $online = app(RefundRequestRepositoryContract::class)->onlineRefunds(null, null);
        $this->assertSame([$paid, 3], [$online['amount']->toPaise(), $online['count']]);
        $listed = app(OrderRepositoryContract::class)->historyQuery((int) $this->customer->id)->sole();
        $this->assertSame($paid, (int) $listed->refunded_paise);
        $this->assertSame(0, app(MonthlyEarnings::class)->month((int) $this->store->id)->net->toPaise());
        $this->assertSame([0, 0], [$this->wallet()->balance->toPaise(), $this->wallet()->onHold->toPaise()]);
        $this->assertSame(1, app(ReturnStreak::class)->forCustomer((int) $this->customer->id));
    }

    public function test_the_customer_sees_each_request_and_asks_for_what_is_left(): void
    {
        $this->assertSame(1, app(ReturnStreak::class)->forCustomer((int) $this->customer->id));
        [$first, $second] = $this->order->refundRequests->all();

        Livewire::actingAs($this->customer)->test(CustomerOrderDetail::class, ['id' => $this->order->id])
            ->assertSee("Request #{$first->id}: Approved")->assertSee("Request #{$second->id}: Approved")
            ->assertSee('Return or refund another product')
            ->assertSeeHtml('Refunded &times; 2: '.$this->order->refundedAmount()->format());

        Livewire::actingAs($this->customer)->test(OrderReturns::class, ['id' => $this->order->id])
            ->assertSee("Request #{$first->id}")->assertSee("Request #{$second->id}")->assertSee('Request another product')
            ->assertSee('1 can still be requested')
            ->set("include.{$this->rice->id}", true)->set("quantities.{$this->rice->id}", 2)
            ->set('reason', 'damaged')->set('note', 'The last pack is torn as well.')
            ->call('submit')->assertHasErrors("quantities.{$this->rice->id}")->assertSee('Only 1 of this item can still be requested.')
            ->set("quantities.{$this->rice->id}", 1)->set("include.{$this->dal->id}", true)
            ->assertSee('Delivery')->assertSee(($this->order->grandTotal()->subtract($this->order->refundedAmount()))->format())
            ->call('submit')->assertHasNoErrors();

        Livewire::actingAs($this->customer)->test(OrderReturns::class, ['id' => $this->order->id])
            ->assertSee('Awaiting decision')->assertDontSee('Request another product')->assertSee('once this request is decided');
    }

    public function test_admin_and_seller_see_every_request_and_product(): void
    {
        $refunded = $this->order->refundedAmount()->format();
        [$first, $second] = $this->order->refundRequests->all();
        $last = $this->askFor($this->order, [$this->rice->id => 1, $this->dal->id => 1]);

        Livewire::actingAs($this->marketplaceAdmin)->test(RefundRequestReview::class, ['id' => $last->id])
            ->assertSee('Other requests on this order')->assertSee("Refunded so far {$refunded}")
            ->assertSee($first->approvedAmount()->format())->assertSee($second->approvedAmount()->format())
            ->assertSee('Nothing else of the order is left, so it becomes Refunded.')->assertSee('delivery fee of ₹30.00');
        Livewire::test(AdminOrderDetail::class, ['id' => $this->order->id])
            ->assertSee($first->gateway_refund_id)->assertSee($second->gateway_refund_id)
            ->assertSee("Refund request #{$last->id}: Awaiting decision")->assertSeeHtml("Refunded &times; 2: {$refunded}");
        Livewire::test(OrderList::class)->assertSee($refunded);
        Livewire::test(LedgerList::class)->assertSee($this->order->order_number);

        $this->actingAs($this->owner);
        Livewire::test(SellerOrderDetail::class, ['id' => $this->order->id])->assertSeeHtml("Refunded &times; 2: {$refunded}");
        Livewire::test(RefundRequests::class)->assertSee('Approved')->assertSee('Awaiting decision');
        $entries = Livewire::test(WalletLedger::class)->viewData('rows');
        $this->assertSame([$this->order->order_number], $entries->pluck('order_number')->unique()->values()->all());
        foreach ([CompletedOrders::class, EarningsStatement::class] as $list) {
            Livewire::test($list)->assertSee($refunded);
        }
        Livewire::actingAs($this->customer)->test(OrderHistory::class)->assertSee($refunded);

        $order = app(OrderRepositoryContract::class)->findForCustomer($this->order->id, $this->customer->id)->loadMissing('seller', 'customer');
        $invoice = view('invoice.gst', [
            'order' => $order, 'registered' => true, 'interState' => false, 'taxablePaise' => 0, 'gstPaise' => 0, 'cgstPaise' => 0, 'sgstPaise' => 0, 'refund' => $order->refundGiven(),
        ])->render();
        $this->assertSame(2, substr_count($invoice, '<th>Refunded '));
        $this->assertStringContainsString('Rs. '.str_replace('₹', '', $refunded), $invoice);
        $this->get(route('customer.order.invoice', $order->id))->assertOk();
    }

    private function lineOf(Item $item): OrderLine
    {
        return $this->order->lines->firstWhere('item_id', $item->id);
    }
}
