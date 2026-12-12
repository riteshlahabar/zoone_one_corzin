<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Order\AcceptOrderAction;
use App\Actions\Order\Data\OrderLineData;
use App\Enums\OrderStatus;
use App\Models\CommissionSlab;
use App\Models\Item;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\GstSplit;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * The two rules a payout statement depends on: a line is a snapshot that later
 * slab edits cannot touch, and a seller can only ever read its own orders.
 *
 *   php artisan test --testsuite=Smoke
 */
final class OrderSnapshotSmokeTest extends TestCase
{
    use BuildsAnOrder;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('snapshot');

        // 200 rupees a kilo, against the vertical's 1000 bps default slab.
        $this->item = $this->makePublishedItem(price: '200');
    }

    public function test_a_line_copies_the_slab_that_was_live_and_the_amount_it_charged(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 2]]);
        $line = $order->lines->first();

        $this->assertSame(20000, $line->unit_price_paise);
        $this->assertSame(2, $line->quantity);
        $this->assertSame(40000, $line->line_total_paise);

        $this->assertSame($this->slab->id, $line->commission_slab_id);
        $this->assertSame(1000, $line->commission_rate_bps);
        $this->assertSame('10.00%', $line->commissionRatePercent());
        $this->assertSame(4000, $line->commission_paise);
        $this->assertSame(36000, $line->netToSeller()->toPaise());
    }

    public function test_the_order_totals_are_paise_and_display_as_rupees(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 2]]);

        $this->assertSame(40000, $order->items_total_paise);
        $this->assertSame(3000, $order->delivery_fee_paise);
        $this->assertSame(43000, $order->grand_total_paise);
        $this->assertSame(4000, $order->commission_total_paise);

        // Goods less commission, plus the delivery fee the store earned by
        // driving it: 40000 − 4000 + 3000.
        $this->assertSame(39000, $order->seller_payout_paise);

        $this->assertSame("\u{20B9}430.00", $order->grandTotal()->format());
        $this->assertSame("\u{20B9}390.00", $order->sellerPayout()->format());
    }

    public function test_raising_the_slab_later_never_reprices_a_placed_order(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 2]]);

        $this->slab->update(['rate_bps' => 2500]);

        // A seller override landing today must not reach backwards either.
        CommissionSlab::query()->create([
            'name' => 'Snapshot override',
            'seller_id' => $this->store->id,
            'rate_bps' => 1,
            'effective_from' => IstDate::today(),
            'is_active' => true,
        ]);

        $line = $order->fresh()->lines->first();

        $this->assertSame(1000, $line->commission_rate_bps);
        $this->assertSame(4000, $line->commission_paise);
        $this->assertSame(4000, $order->fresh()->commission_total_paise);
    }

    public function test_a_flat_fee_can_never_exceed_the_line_it_is_charged_on(): void
    {
        $heavy = CommissionSlab::query()->create([
            'name' => 'Flat fee heavier than the line',
            'rate_bps' => 500,
            'flat_fee_paise' => 100000,
            'effective_from' => IstDate::today(),
            'is_active' => true,
        ]);

        $line = OrderLineData::fromItem($this->item, 1, $heavy);

        $this->assertSame(20000, $line->lineTotal->toPaise());
        $this->assertSame(20000, $line->commission->toPaise());
        $this->assertSame(0, $line->netToSeller()->toPaise());
        $this->assertFalse($line->netToSeller()->isNegative());
    }

    public function test_a_line_needs_a_quantity_of_at_least_one(): void
    {
        $this->expectException(InvalidArgumentException::class);
        OrderLineData::fromItem($this->item, 0, $this->slab);
    }

    public function test_a_seller_cannot_load_another_stores_order(): void
    {
        $mine = $this->makePlacedOrder([[$this->item, 1]]);
        $rival = $this->makeRivalOrder('snapshot');

        $orders = app(OrderRepositoryContract::class);

        $this->assertNotNull($orders->findForSeller($mine->id, $this->store->id));
        $this->assertNull($orders->findForSeller($rival->id, $this->store->id));

        // Admin legitimately reaches both, which is why the panels use
        // different load paths rather than one shared find().
        $this->assertNotNull($orders->find($rival->id));
    }

    public function test_the_queue_and_badges_count_only_this_stores_orders(): void
    {
        $orders = app(OrderRepositoryContract::class);

        $waiting = $this->makePlacedOrder([[$this->item, 1]]);
        $this->makeRivalOrder('snapshot');

        $this->assertSame(1, $orders->awaitingSellerCount($this->store->id));
        $this->assertSame(0, $orders->liveCountForSeller($this->store->id));

        app(AcceptOrderAction::class)->handle($waiting, $this->owner);

        $this->assertSame(0, $orders->awaitingSellerCount($this->store->id));
        $this->assertSame(1, $orders->liveCountForSeller($this->store->id));
        $this->assertSame(1, $orders->queueQuery($this->store->id)->count());
    }

    public function test_the_status_filter_lists_every_status_including_the_empty_ones(): void
    {
        $this->makePlacedOrder([[$this->item, 1]]);

        $counts = app(OrderRepositoryContract::class)->countsByStatus();

        $this->assertCount(count(OrderStatus::cases()), $counts);
        $this->assertSame(1, $counts[OrderStatus::Placed->value]);
        $this->assertSame(0, $counts[OrderStatus::Delivered->value]);
    }

    /** Requirements 8.1–8.3: commission is on the discounted price without GST. */
    public function test_commission_leaves_gst_out_of_its_base(): void
    {
        $line = OrderLineData::fromItem($this->item, 1, $this->slab, 1800);
        $taxable = GstSplit::ofInclusive($line->lineTotal->toPaise(), 1800)->taxablePaise;

        $this->assertSame($this->slab->commissionOn(Money::fromPaise($taxable))->toPaise(), $line->commission->toPaise());
        $this->assertLessThan($this->slab->commissionOn($line->lineTotal)->toPaise(), $line->commission->toPaise());

        $discounted = $line->withDiscount(1000, $this->slab);
        $base = GstSplit::ofInclusive($line->lineTotal->toPaise() - 1000, 1800)->taxablePaise;
        $this->assertSame($this->slab->commissionOn(Money::fromPaise($base))->toPaise(), $discounted->commission->toPaise());
    }
}
