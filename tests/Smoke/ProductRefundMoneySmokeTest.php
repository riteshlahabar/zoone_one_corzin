<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Payout\BuildSettlementAction;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Enums\LedgerHoldStatus;
use App\Enums\OrderStatus;
use App\Exceptions\RefundBlockedException;
use App\Models\Item;
use App\Models\Order;
use App\Models\SellerLedgerEntry;
use App\Repositories\Contracts\CustomerRepositoryContract;
use App\Repositories\Contracts\DashboardRepositoryContract;
use App\Repositories\Contracts\MarketplaceReportRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\RefundRequestRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use App\Support\Refund\RefundedLine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Order\Livewire\OrderDetail as AdminOrderDetail;
use Modules\Admin\Order\Livewire\OrderList;
use Modules\Admin\Payout\Livewire\SettlementRun;
use Modules\Admin\Report\Livewire\CategorySalesReport;
use Modules\Admin\Report\Livewire\CommissionReport;
use Modules\Admin\Report\Livewire\RefundReport;
use Modules\Admin\Report\Livewire\ReportsOverview;
use Modules\Admin\Report\Livewire\SalesReport;
use Modules\Admin\Report\Livewire\SellerReport;
use Modules\Customer\Order\Livewire\OrderDetail as CustomerOrderDetail;
use Modules\Customer\Order\Livewire\OrderHistory;
use Modules\Customer\Order\Livewire\OrderReturns;
use Modules\Seller\Order\Livewire\CompletedOrders;
use Modules\Seller\Order\Livewire\OrderDetail as SellerOrderDetail;
use Modules\Seller\Payout\Livewire\EarningsStatement;
use Modules\Seller\Payout\MonthlyEarnings;
use Tests\Smoke\Concerns\RefundsProducts;
use Tests\TestCase;

/**
 * The money of a product refund: rounding with coupon and GST, the store's
 * earning in each state, and every screen and report telling the same story.
 *
 *   php artisan test --filter=ProductRefund
 */
final class ProductRefundMoneySmokeTest extends TestCase
{
    use RefreshDatabase;
    use RefundsProducts;

    private Item $rice;

    private Item $dal;

    protected function setUp(): void
    {
        parent::setUp();

        config(['refunds.window_days' => 2]);
        $this->buildOrderFixture('refund-money');
        $this->rice = $this->makePublishedItem('Basmati rice', '199.99');
        $this->dal = $this->makePublishedItem('Toor dal', '150');
        $this->fakeRazorpay();
    }

    public function test_coupon_and_gst_rounding_never_exceeds_what_was_paid(): void
    {
        // 3 × ₹199.99 less ₹10.00 coupon = ₹589.97 paid, 5% GST inside.
        $order = $this->deliveredWith([[$this->rice, 3, 1000], [$this->dal, 1, 1]], gstBps: 500);
        $line = $order->lines->first();

        $this->assertSame(58997, RefundedLine::of($line, 3)->amountPaise);
        $this->assertSame((int) $line->gst_paise, RefundedLine::of($line, 3)->gstPaise);
        $this->assertSame((int) $line->commission_paise, RefundedLine::of($line, 3)->commissionPaise);
        $this->assertSame(19665, RefundedLine::of($line, 1)->amountPaise); // 19665.67, rounded down
        $this->assertSame(39331, RefundedLine::of($line, 2)->amountPaise); // 39331.33

        $all = $order->lines->sum(fn ($l): int => RefundedLine::of($l, (int) $l->quantity)->amountPaise);
        $this->assertSame((int) $order->grand_total_paise, $all + (int) $order->delivery_fee_paise);

        $this->approve($this->askFor($order, [$line->id => 2]));
        $this->assertSame(39331, $order->refresh()->refundedAmount()->toPaise());
    }

    public function test_a_held_earning_gives_back_only_the_product_and_the_rest_is_released(): void
    {
        $order = $this->deliveredWith([[$this->rice, 3], [$this->dal, 1]], paidWith: 'HELD');
        $share = $this->refundTwoRice($order);
        $left = (int) $order->seller_payout_paise - $share;

        $this->assertSame([$left, $left, 0], [$this->wallet()->balance->toPaise(), $this->wallet()->onHold->toPaise(), $this->wallet()->released()->toPaise()]);
        $this->assertSame(LedgerHoldStatus::OnHold, $this->earning($order)->hold_status);

        $this->travel(3)->days();
        $this->artisan('wallet:release-holds')->expectsOutput('1 held earning(s) released.');
        $this->assertSame([$left, 0, $left], [$this->wallet()->balance->toPaise(), $this->wallet()->onHold->toPaise(), $this->wallet()->available()->toPaise()]);
    }

    public function test_a_released_earning_is_debited_and_the_settlement_pays_the_rest(): void
    {
        $order = $this->deliveredWith([[$this->rice, 3], [$this->dal, 1]], paidWith: 'FREE');
        $this->earning($order)->forceFill(['hold_status' => LedgerHoldStatus::Released->value])->save();
        $left = (int) $order->seller_payout_paise - $this->refundTwoRice($order);
        $this->assertSame([$left, $left], [$this->wallet()->balance->toPaise(), $this->wallet()->available()->toPaise()]);

        $day = IstDate::today()->format(IstDate::INPUT_DATE);
        $this->travel(3)->days();
        $this->actingAs($this->marketplaceAdmin);
        $run = Livewire::test(SettlementRun::class)->set('form.seller_id', $this->store->id)->set('form.period_from', $day)->set('form.period_to', $day);
        $this->assertSame($left, $run->instance()->previewNet()->toPaise());

        $payout = app(BuildSettlementAction::class)->handle($this->store, SettlementPeriod::between($day, $day));
        $this->assertSame([$left, 0], [(int) $payout->net_paise, $payout->reduction()->toPaise()], 'A refund is not taken off twice.');
        $this->assertSame((int) $payout->gross_paise + (int) $order->delivery_fee_paise - (int) $payout->commission_paise, (int) $payout->net_paise);
        $this->assertSame(0, $this->wallet()->available()->toPaise());
    }

    /** As a whole refund is: a payout already built cannot be unwound here. */
    public function test_a_settled_order_is_refused_and_nothing_is_sent(): void
    {
        $order = $this->deliveredWith([[$this->rice, 3], [$this->dal, 1]], paidWith: 'SETTLED');
        $request = $this->askFor($order, [$order->lines->first()->id => 1]);
        $request->forceFill(['status' => 'rejected'])->save();
        $day = IstDate::today()->format(IstDate::INPUT_DATE);
        $this->travel(3)->days();
        $this->artisan('wallet:release-holds')->expectsOutput('1 held earning(s) released.');
        app(BuildSettlementAction::class)->handle($this->store, SettlementPeriod::between($day, $day));
        $request->forceFill(['status' => 'pending'])->save();

        $this->expectException(RefundBlockedException::class);
        $this->expectExceptionMessage('already settled');
        $this->approve($request);
    }

    public function test_dashboard_reports_earnings_and_wallet_agree(): void
    {
        $order = $this->deliveredWith([[$this->rice, 3, 1010], [$this->dal, 1, 1]], gstBps: 500, paidWith: 'AGREE');
        $line = $order->lines->first();
        $back = RefundedLine::of($line, 2);
        $this->refundTwoRice($order);

        $gmv = (int) $order->grand_total_paise - $back->amountPaise;
        $commission = (int) $order->commission_total_paise - $back->commissionPaise;
        $this->assertGreaterThan(0, (int) $line->commission_paise * 2 % 3, 'The commission share must need rounding.');

        $finance = app(DashboardRepositoryContract::class)->financeStats(IstDate::today()->startOfMonth(), IstDate::today()->endOfMonth());
        $this->assertSame([$gmv, $commission, $back->amountPaise], [$finance['gross']->toPaise(), $finance['commission']->toPaise(), $finance['refunds']->toPaise()]);

        $earnings = app(MonthlyEarnings::class)->month((int) $this->store->id);
        $this->assertSame([$gmv, $commission, $gmv - $commission], [$earnings->sales()->toPaise(), $earnings->commission->toPaise(), $earnings->net->toPaise()]);
        $this->assertSame($gmv - $commission, $this->wallet()->balance->toPaise());
        $this->assertSame($gmv - $commission, $order->refresh()->netPayout()->toPaise());

        $this->actingAs($this->marketplaceAdmin);
        foreach ([SalesReport::class, SellerReport::class] as $report) {
            $row = Livewire::test($report)->viewData('rows')->sole();
            $this->assertSame([$gmv, $commission], [(int) $row->gmv_paise, (int) $row->commission_paise], $report);
        }
        $row = Livewire::test(CommissionReport::class)->viewData('rows')->sole();
        $this->assertSame([$gmv, $commission, $gmv - $commission], [(int) $row->grand_total_paise, (int) $row->commission_paise, (int) $row->seller_payout_paise]);
        Livewire::test(ReportsOverview::class)->assertSee(Money::fromPaise($gmv)->format())->assertSee(Money::fromPaise($commission)->format());

        $category = Livewire::test(CategorySalesReport::class)->viewData('rows')->firstWhere('id', $this->marketplaceCategory->id);
        $this->assertSame([$gmv - 3000, $commission, 2], [(int) $category->sales_paise, (int) $category->commission_paise, (int) $category->units]);

        $items = app(MarketplaceReportRepositoryContract::class)->itemTotals();
        $this->assertSame([2, 19999 + 15000, $commission], [$items['units'], $items['revenuePaise'], $items['commissionPaise']]);
        $rice = app(MarketplaceReportRepositoryContract::class)->itemQuery()->find($this->rice->id);
        $this->assertSame([1, 19999], [(int) $rice->units_sold, (int) round($rice->revenue_rupees * 100)]);
        $spent = app(CustomerRepositoryContract::class)->listQuery()->find($this->customer->id);
        $this->assertSame($gmv, (int) round($spent->delivered_total_rupees * 100));

        $online = app(RefundRequestRepositoryContract::class)->onlineRefunds(null, null);
        $this->assertSame([$back->amountPaise, 1], [$online['amount']->toPaise(), $online['count']]);
        Livewire::test(RefundReport::class)->assertSee($back->amount()->format());
    }

    public function test_every_screen_names_the_refunded_product_and_the_order_stays_delivered(): void
    {
        $order = $this->deliveredWith([[$this->rice, 3], [$this->dal, 1]], gstBps: 500, paidWith: 'SCREEN');

        Livewire::actingAs($this->customer)->test(OrderReturns::class, ['id' => $order->id])
            ->set('include.'.$order->lines->first()->id, true)->assertSee('Refund if approved')->assertDontSee('Final eligible')
            ->set('quantities.'.$order->lines->first()->id, 2)->assertSee('₹399.98')
            ->set('include.'.$order->lines->last()->id, true)->set('quantities.'.$order->lines->first()->id, 3)
            ->assertSee($order->grandTotal()->format());

        $this->refundTwoRice($order);
        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);

        $screens = [
            [$this->customer, CustomerOrderDetail::class, 'Refunded &times; 2: ₹399.98'],
            [$this->customer, OrderReturns::class, '₹399.98 refunded'],
            [$this->marketplaceAdmin, AdminOrderDetail::class, 'Refunded &times; 2: ₹399.98'],
            [$this->owner, SellerOrderDetail::class, 'Refunded &times; 2: ₹399.98'],
        ];
        foreach ($screens as [$user, $screen, $text]) {
            $page = Livewire::actingAs($user)->test($screen, ['id' => $order->id])->assertSeeHtml($text)->assertSee('Delivered');
            $user === $this->customer ?: $page->assertSee($order->netPayout()->format());
        }

        foreach ([[$this->customer, OrderHistory::class], [$this->marketplaceAdmin, OrderList::class], [$this->owner, CompletedOrders::class], [$this->owner, EarningsStatement::class]] as [$user, $list]) {
            Livewire::actingAs($user)->test($list)->assertSee('₹399.98');
        }
        Livewire::actingAs($this->owner)->test(EarningsStatement::class)->call('sortBy', 'net_payout_paise')->assertSee($order->netPayout()->format());
        Livewire::actingAs($this->marketplaceAdmin)->test(OrderList::class)->call('sortBy', 'refunded_paise')->set('filters.payment', 'refunded')->assertSee($order->order_number);

        $invoice = view('invoice.gst', [
            'order' => app(OrderRepositoryContract::class)->findForCustomer($order->id, $this->customer->id)->loadMissing('seller', 'customer'),
            'registered' => true, 'interState' => false, 'taxablePaise' => 0, 'gstPaise' => 0, 'cgstPaise' => 0, 'sgstPaise' => 0, 'refund' => $order->refundGiven(),
        ])->render();
        $this->assertStringContainsString('Total refunded', $invoice);
        $this->assertStringContainsString('Rs. 399.98', $invoice);
        $this->actingAs($this->customer)->get(route('customer.order.invoice', $order->id))->assertOk();
    }

    /** Two of the three packs of rice. @return int the store's share given back */
    private function refundTwoRice(Order $order): int
    {
        $line = $order->lines->first();
        $this->approve($this->askFor($order, [$line->id => 2]));
        $back = RefundedLine::of($line, 2);

        return $back->amountPaise - $back->commissionPaise;
    }

    private function earning(Order $order): SellerLedgerEntry
    {
        return SellerLedgerEntry::query()->where('order_id', $order->id)->where('type', 'order_earning')->sole();
    }
}
