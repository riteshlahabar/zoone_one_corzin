<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\AcceptOrderAction;
use App\Actions\Order\DeliverOrderAction;
use App\Actions\Order\DispatchOrderAction;
use App\Actions\Order\MarkOrderReadyAction;
use App\Actions\Order\StartPreparingOrderAction;
use App\Actions\Payout\BuildSettlementAction;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Actions\Payout\MarkPayoutPaidAction;
use App\Enums\PayoutStatus;
use App\Exceptions\PayoutBlockedException;
use App\Models\Order;
use App\Models\Payout;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * Settlement: turning a store delivered orders into one payout, and marking
 * that payout paid.
 *
 * The rules worth a test each:
 *
 *   1. Only delivered orders paid online settle, and only this store orders.
 *   2. Every figure is the order own snapshot, copied and never recomputed.
 *   3. An order settles once, ever.
 *   4. A period means Indian calendar days, not UTC ones.
 *
 *   php artisan test --testsuite=Smoke
 */
final class PayoutSettlementSmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The return-window gate is tested in SellerPaymentHoldSmokeTest.
        config(['refunds.window_days' => 0]);
        $this->buildOrderFixture('smoke-payout');
    }

    /**
     * An evening delivery belongs to the day it was delivered on.
     *
     * The window was being converted to UTC before the query while
     * delivered_at is stored as IST, so a day ended at 18:29:59 and every
     * delivery after half past six fell out of its own settlement. Peak trade
     * for a food marketplace, and the suite only caught it because it was run
     * after 18:30 IST — the rest of the day it passed. This pins the hour, so
     * the clock cannot decide whether the test is honest.
     */
    public function test_an_order_delivered_late_in_the_evening_still_settles_that_day(): void
    {
        // Run at 23:30 so the 23:10 delivery is in the past: a settlement
        // never claims an order delivered after "now".
        $this->travelTo(IstDate::today()->setTime(23, 30));
        $order = $this->deliveredOrder('Dinner thali', '400');

        // 23:10 IST is past the old 18:29:59 ceiling, and well inside the day.
        $order->forceFill([
            'delivered_at' => IstDate::today()->setTime(23, 10),
        ])->save();

        $payout = $this->settleToday();

        $this->assertSame(1, (int) $payout->orders_count);
        $this->assertSame(
            (int) $order->seller_payout_paise,
            (int) $payout->net_paise,
        );
    }

    public function test_a_settlement_is_the_sum_of_the_orders_own_snapshots(): void
    {
        $first = $this->deliveredOrder('Thali', '300');
        $second = $this->deliveredOrder('Biryani', '250');

        $payout = $this->settleToday();

        $this->assertSame(PayoutStatus::Pending, $payout->status);
        $this->assertSame(2, (int) $payout->orders_count);
        $this->assertCount(2, $payout->lines);

        $this->assertSame(
            (int) $first->items_total_paise + (int) $second->items_total_paise,
            (int) $payout->gross_paise,
        );
        $this->assertSame(
            (int) $first->commission_total_paise + (int) $second->commission_total_paise,
            (int) $payout->commission_paise,
        );
        $this->assertSame(
            (int) $first->seller_payout_paise + (int) $second->seller_payout_paise,
            (int) $payout->net_paise,
        );

        // The line carries its own copy, so a paid statement cannot change.
        $line = $payout->lines->firstWhere('order_id', $first->id);
        $this->assertNotNull($line);
        $this->assertSame((int) $first->seller_payout_paise, $line->net()->toPaise());
    }

    /** OrderStatus::isPayoutEligible() says delivered, and only delivered. */
    public function test_an_order_still_in_the_queue_is_not_settled(): void
    {
        $this->deliveredOrder();

        // Placed, accepted but not delivered: owed nothing yet.
        $working = $this->paidOnline($this->makePlacedOrder([[$this->makePublishedItem('Pending pack', '400'), 1]]));
        app(AcceptOrderAction::class)->handle($working, $this->owner);

        $payout = $this->settleToday();

        $this->assertSame(1, (int) $payout->orders_count);
        $this->assertNull($payout->lines->firstWhere('order_id', $working->id));
    }

    public function test_an_order_settles_once_and_a_second_run_finds_nothing(): void
    {
        $this->deliveredOrder();

        $first = $this->settleToday();
        $this->assertSame(1, (int) $first->orders_count);

        // Same window, nothing new delivered: refused, and no second payout.
        try {
            $this->settleToday();
            $this->fail('The same orders were settled twice.');
        } catch (PayoutBlockedException) {
            $this->assertSame(1, Payout::query()->count());
        }
    }

    /** A later delivery gets its own settlement; the paid one is untouched. */
    public function test_a_later_delivery_settles_in_the_next_run(): void
    {
        $this->deliveredOrder();
        $first = $this->settleToday();

        $this->deliveredOrder('Second round', '500');

        $second = app(BuildSettlementAction::class)->handle(
            $this->store,
            // A different window, because the unique key is per store per period.
            SettlementPeriod::between(
                IstDate::date(IstDate::today()->subDay()),
                IstDate::date(IstDate::today()),
            ),
        );

        $this->assertSame(1, (int) $second->orders_count);
        $this->assertSame(1, (int) $first->refresh()->orders_count);
    }

    public function test_another_stores_delivered_orders_are_not_in_this_settlement(): void
    {
        $mine = $this->deliveredOrder();
        $rival = $this->makeRivalStore('smoke-payout-rival');

        $payout = $this->settleToday();

        $this->assertSame(1, (int) $payout->orders_count);
        $this->assertSame((int) $mine->id, (int) $payout->lines->first()->order_id);

        // And the rival has nothing to settle at all.
        $this->expectException(PayoutBlockedException::class);
        app(BuildSettlementAction::class)->handle($rival, $this->todayPeriod());
    }

    public function test_a_store_with_nothing_delivered_cannot_be_settled(): void
    {
        $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        $this->expectException(PayoutBlockedException::class);

        $this->settleToday();
    }

    public function test_marking_paid_records_who_and_the_bank_reference(): void
    {
        $this->deliveredOrder();
        $payout = $this->settleToday();

        $paid = app(MarkPayoutPaidAction::class)->handle(
            $payout,
            $this->marketplaceAdmin,
            'UTR12345678',
        );

        $this->assertSame(PayoutStatus::Paid, $paid->status);
        $this->assertTrue($paid->isPaid());
        $this->assertSame('UTR12345678', $paid->reference);
        $this->assertSame((int) $this->marketplaceAdmin->id, (int) $paid->paid_by);
        $this->assertNotNull($paid->paid_at);
    }

    public function test_a_transfer_with_no_reference_is_refused(): void
    {
        $this->deliveredOrder();
        $payout = $this->settleToday();

        $this->expectException(PayoutBlockedException::class);

        app(MarkPayoutPaidAction::class)->handle($payout, $this->marketplaceAdmin, '   ');
    }

    /**
     * The admin floor inside the Action, not only on the screen. Menu 8 is
     * behind EnsureAdmin and is the one caller today — this is what keeps a
     * second caller added later from paying money out without the check.
     */
    public function test_only_an_administrator_may_mark_a_settlement_paid(): void
    {
        $this->deliveredOrder();
        $payout = $this->settleToday();

        $this->expectException(PayoutBlockedException::class);

        app(MarkPayoutPaidAction::class)->handle($payout, $this->customer, 'UTR1');
    }

    /** And the refusal happens before anything is written. */
    public function test_a_refused_transfer_leaves_the_settlement_pending(): void
    {
        $this->deliveredOrder();
        $payout = $this->settleToday();

        try {
            app(MarkPayoutPaidAction::class)->handle($payout, $this->customer, 'UTR1');
        } catch (PayoutBlockedException) {
            // The assertion is the state afterwards, not the message.
        }

        $fresh = $payout->fresh();

        $this->assertSame(PayoutStatus::Pending, $fresh->status);
        $this->assertNull($fresh->paid_at);
        $this->assertNull($fresh->paid_by);
        $this->assertNull($fresh->reference);
    }

    public function test_a_settlement_cannot_be_paid_twice(): void
    {
        $this->deliveredOrder();
        $payout = $this->settleToday();

        app(MarkPayoutPaidAction::class)->handle($payout, $this->marketplaceAdmin, 'UTR1');

        $this->expectException(PayoutBlockedException::class);

        app(MarkPayoutPaidAction::class)->handle($payout->fresh(), $this->marketplaceAdmin, 'UTR2');
    }

    /** The period is IST days, and it has to have finished. */
    public function test_the_period_is_ist_days_and_cannot_end_in_the_future(): void
    {
        $period = SettlementPeriod::between('01-11-2026', '30-11-2026');

        $this->assertSame(
            ['period_start' => '2026-11-01', 'period_end' => '2026-11-30'],
            $period->toAttributes(),
        );

        /*
         * The bounds are the IST day as written, not its UTC instants.
         * delivered_at is stored as an IST wall-clock reading, so a UTC bound
         * ended the day at 18:29:59 and lost every evening delivery.
         */
        $this->assertSame('2026-11-01 00:00:00', $period->from()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-30 23:59:59', $period->to()->format('Y-m-d H:i:s'));
        $this->assertSame('01/11/2026 to 30/11/2026', $period->label());

        $this->expectException(PayoutBlockedException::class);
        SettlementPeriod::between(
            IstDate::date(IstDate::today()),
            IstDate::date(IstDate::today()->addDay()),
        );
    }

    public function test_a_period_ending_before_it_starts_is_refused(): void
    {
        $this->expectException(PayoutBlockedException::class);

        SettlementPeriod::between('30-11-2026', '01-11-2026');
    }

    private function settleToday(): Payout
    {
        return app(BuildSettlementAction::class)->handle($this->store, $this->todayPeriod());
    }

    private function todayPeriod(): SettlementPeriod
    {
        $today = IstDate::date(IstDate::today());

        return SettlementPeriod::between($today, $today);
    }

    /** Paid online; each step through its own Action, so the state machine is consulted. */
    private function deliveredOrder(string $item = 'Family pack', string $price = '200'): Order
    {
        $order = $this->paidOnline($this->makePlacedOrder([[$this->makePublishedItem($item, $price), 2]]));

        app(AcceptOrderAction::class)->handle($order, $this->owner);
        app(StartPreparingOrderAction::class)->handle($order, $this->owner);
        app(MarkOrderReadyAction::class)->handle($order, $this->owner);
        app(DispatchOrderAction::class)->handle($order, $this->owner);
        app(DeliverOrderAction::class)->handle($order, $this->owner);

        return $order->refresh();
    }
}
