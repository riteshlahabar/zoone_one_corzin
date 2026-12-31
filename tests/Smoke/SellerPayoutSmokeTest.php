<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\AcceptOrderAction;
use App\Actions\Order\DeliverOrderAction;
use App\Actions\Order\DispatchOrderAction;
use App\Actions\Order\MarkOrderPlacedAction;
use App\Actions\Order\MarkOrderReadyAction;
use App\Actions\Order\StartPreparingOrderAction;
use App\Enums\OrderStatus;
use App\Enums\SellerStatus;
use App\Models\Order;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Order\Livewire\OrderDetail;
use Modules\Seller\Payout\Livewire\EarningsStatement;
use Modules\Seller\Payout\Livewire\EarningsSummary;
use Modules\Seller\Payout\MonthlyEarnings;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * The seller Earnings screens.
 *
 * Three rules are worth a test each, because money is the one thing a panel
 * may not get approximately right:
 *
 *   1. Delivered orders only — what OrderStatus::isPayoutEligible() says.
 *   2. This store's orders only, scoped in the repository.
 *   3. A month means an Indian calendar month, not a UTC one.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerPayoutSmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-seller-payout');
    }

    public function test_both_earnings_screens_load(): void
    {
        $this->deliveredOrder();

        $this->actingAs($this->owner);

        foreach ([route('seller.payout.index'), route('seller.payout.statements')] as $url) {
            $this->get($url)->assertOk();
        }
    }

    /** The figures are the order's own snapshot columns, summed and nothing else. */
    public function test_the_totals_are_the_orders_own_snapshots(): void
    {
        $first = $this->deliveredOrder('Thali', '300');
        $second = $this->deliveredOrder('Biryani', '450');

        $totals = $this->earnings()->lifetime($this->storeId());

        $this->assertSame(2, $totals->orders);
        $this->assertSame(
            $first->items_total_paise + $second->items_total_paise,
            $totals->gross->toPaise(),
        );
        $this->assertSame(
            $first->commission_total_paise + $second->commission_total_paise,
            $totals->commission->toPaise(),
        );
        $this->assertSame(
            $first->seller_payout_paise + $second->seller_payout_paise,
            $totals->net->toPaise(),
        );
    }

    /**
     * An order the store has not delivered has earned nothing yet, whatever
     * else happened to it. A rejected one is absent rather than counted as
     * zero, so a seller cannot read a rejection as a sale.
     */
    public function test_only_delivered_orders_count(): void
    {
        $delivered = $this->deliveredOrder();
        $waiting = $this->makePlacedOrder([[$this->makePublishedItem('Waiting'), 1]]);
        $rejected = $this->makePlacedOrder([[$this->makePublishedItem('Rejected'), 1]]);

        $this->move($rejected, OrderStatus::Rejected, 'The kitchen is closed for the rest of today.');

        $this->assertSame(1, $this->earnings()->lifetime($this->storeId())->orders);

        Livewire::actingAs($this->owner)
            ->test(EarningsStatement::class)
            ->assertSee($delivered->order_number)
            ->assertDontSee($waiting->order_number)
            ->assertDontSee($rejected->order_number);
    }

    /** The scoping rule, on money: a rival's delivered order is not in the sum. */
    public function test_another_stores_earnings_are_never_counted(): void
    {
        $mine = $this->deliveredOrder();

        $theirs = $this->makeRivalOrder('smoke-seller-payout');
        $this->deliverAsRival($theirs);

        $totals = $this->earnings()->lifetime($this->storeId());

        $this->assertSame(1, $totals->orders);
        $this->assertSame($mine->seller_payout_paise, $totals->net->toPaise());

        Livewire::actingAs($this->owner)
            ->test(EarningsStatement::class)
            ->assertSee($mine->order_number)
            ->assertDontSee($theirs->order_number);
    }

    /**
     * The reason the month windows are built in IST and converted, rather than
     * grouped by a SQL month function: an order delivered at half past midnight
     * on the 1st in Kolkata is stored as the evening of the last of the month
     * before in UTC. It belongs to the new month, and to no other.
     */
    public function test_a_month_is_an_indian_calendar_month(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-01 00:30:00', IstDate::TIMEZONE));

        $order = $this->deliveredOrder();

        // Stored UTC is still November — which is exactly the trap.
        $this->assertSame('2026-11-30', $order->delivered_at->utc()->format('Y-m-d'));

        $earnings = $this->earnings();

        $this->assertSame('December 2026', $earnings->label());
        $this->assertSame(1, $earnings->month($this->storeId())->orders);
        $this->assertSame(0, $earnings->month($this->storeId(), 1)->orders);

        $this->travelBack();
    }

    /**
     * The other edge: a delivery on the evening of the last day belongs to
     * that month. With UTC bounds it slid into the next one (fixed 09-12).
     */
    public function test_an_evening_delivery_on_the_last_day_stays_in_its_month(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 20:00:00', IstDate::TIMEZONE));
        $this->deliveredOrder();

        $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00:00', IstDate::TIMEZONE));
        $earnings = $this->earnings();

        $this->assertSame(0, $earnings->month($this->storeId())->orders, 'December');
        $this->assertSame(1, $earnings->month($this->storeId(), 1)->orders, 'November');

        $this->travelBack();
    }

    /** Six months, newest first, and a month with no trade still has a row. */
    public function test_the_breakdown_covers_six_months_newest_first(): void
    {
        $this->deliveredOrder();

        $earnings = $this->earnings();
        $months = $earnings->lastMonths($this->storeId());

        $this->assertCount(MonthlyEarnings::MONTHS_SHOWN, $months);
        $this->assertSame($earnings->label(), $months[0]['label']);
        $this->assertSame(1, $months[0]['totals']->orders);
        $this->assertTrue($months[MonthlyEarnings::MONTHS_SHOWN - 1]['totals']->isEmpty());
    }

    /** A seller reconciles a month, so the statement filters on delivery date. */
    public function test_the_statement_filters_by_delivery_date(): void
    {
        $order = $this->deliveredOrder();
        $today = IstDate::now();

        $screen = Livewire::actingAs($this->owner)->test(EarningsStatement::class);

        $screen->set('filters.delivered_at', [
            'from' => $today->format(IstDate::DATE),
            'to' => $today->format(IstDate::DATE),
        ])->assertSee($order->order_number);

        $screen->set('filters.delivered_at', [
            'from' => $today->subMonths(3)->format(IstDate::DATE),
            'to' => $today->subMonths(2)->format(IstDate::DATE),
        ])->assertDontSee($order->order_number);
    }

    /** The statement is what a seller hands their accountant. */
    public function test_the_statement_exports(): void
    {
        $this->deliveredOrder();

        Livewire::actingAs($this->owner)
            ->test(EarningsStatement::class)
            ->call('export', 'csv')
            ->assertFileDownloaded();
    }

    /** A store that may not trade cannot read its earnings either. */
    public function test_a_store_that_cannot_trade_is_sent_to_its_status_page(): void
    {
        $this->store->forceFill(['status' => SellerStatus::Suspended->value])->save();

        $this->actingAs($this->owner)
            ->get(route('seller.payout.index'))
            ->assertRedirect(route('seller.stores.index'));
    }

    /** Read-only: looking at the summary cannot change what it reports. */
    public function test_the_summary_screen_only_reads(): void
    {
        $this->deliveredOrder();

        $before = $this->earnings()->lifetime($this->storeId())->net->toPaise();

        Livewire::actingAs($this->owner)->test(EarningsSummary::class)->assertOk();

        $this->assertSame($before, $this->earnings()->lifetime($this->storeId())->net->toPaise());
    }

    /** One order walked the whole way, the way the seller panel walks it. */
    private function deliveredOrder(string $item = 'Family pack', string $price = '200'): Order
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem($item, $price), 2]]);

        foreach ([
            OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready,
            OrderStatus::Dispatched, OrderStatus::Delivered,
        ] as $target) {
            $this->move($order, $target);
        }

        return $order->refresh();
    }

    private function move(Order $order, OrderStatus $target, ?string $reason = null): void
    {
        Livewire::actingAs($this->owner)
            ->test(OrderDetail::class, ['id' => $order->id])
            ->set('reason', $reason ?? '')
            ->call('move', $target->value);
    }

    /**
     * The rival's order, walked to delivered by the rival's own owner through
     * the legal path — admin has no override any more (decision 05-12).
     */
    private function deliverAsRival(Order $order): void
    {
        $rivalOwner = $order->seller->owner;

        app(MarkOrderPlacedAction::class)->handle($order);

        foreach ([
            AcceptOrderAction::class,
            StartPreparingOrderAction::class,
            MarkOrderReadyAction::class,
            DispatchOrderAction::class,
            DeliverOrderAction::class,
        ] as $action) {
            app($action)->handle($order, $rivalOwner);
        }
    }

    private function earnings(): MonthlyEarnings
    {
        return new MonthlyEarnings(app(OrderRepositoryContract::class), app(BookingRepositoryContract::class), app(LodgingBookingRepositoryContract::class), app(TableBookingRepositoryContract::class));
    }

    private function storeId(): int
    {
        return (int) $this->store->id;
    }
}
