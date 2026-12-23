<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Payout\RunWeeklySettlementsAction;
use App\Enums\PayoutStatus;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payout;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Payout\Livewire\PayoutLedger;
use Modules\Admin\Payout\Livewire\PayoutStatement;
use Modules\Admin\Payout\Livewire\SettlementRun;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Menu 8 — the settlement ledger, the run and the statement.
 *
 * The domain is already covered by PayoutSettlementSmokeTest; what these add is
 * the screens' own obligations:
 *
 *   1. The run offers only stores that have something unsettled.
 *   2. A refusal from the domain lands on a field, never on a 500.
 *   3. Marking paid insists on a reference, and happens once.
 *   4. The statement lists the lines and exports them.
 *
 *   php artisan test --testsuite=Smoke
 */
final class AdminPayoutSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use ReadsAnExport;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        // These test the run itself; the return-window gate has its own test
        // (SellerPaymentHoldSmokeTest), so same-day deliveries settle here.
        config(['refunds.window_days' => 0]);
        $this->buildOrderFixture('smoke-admin-payout');
        $this->item = $this->makePublishedItem();
        $this->actingAs($this->marketplaceAdmin);
    }

    public function test_the_settlement_screens_load(): void
    {
        $payout = $this->settledPayout();

        $this->get(route('admin.payout.index'))->assertOk();
        $this->get(route('admin.payout.run'))->assertOk();
        $this->get(route('admin.payout.show', ['id' => $payout->id]))->assertOk();
    }

    public function test_a_guest_and_a_non_admin_cannot_reach_them(): void
    {
        auth()->logout();
        $this->get(route('admin.payout.index'))->assertRedirect(route('admin.login'));

        // A seller must not read the ledger: it spans every store's payouts.
        $this->actingAs($this->owner)
            ->get(route('admin.payout.index'))
            ->assertForbidden();
    }

    public function test_a_settlement_that_does_not_exist_is_a_404(): void
    {
        $this->get(route('admin.payout.show', ['id' => 9999]))->assertNotFound();
    }

    /** A run against a store with nothing owing can only raise an error. */
    public function test_only_stores_with_something_unsettled_are_offered(): void
    {
        $payouts = app(PayoutRepositoryContract::class);

        $this->assertSame([], $payouts->settleableStoreOptions());

        $order = $this->paidOnline($this->makePlacedOrder([[$this->item, 2]]));
        $this->walkToDelivered($order);

        $this->assertSame(
            [$this->store->id => $this->store->store_name],
            $payouts->settleableStoreOptions(),
        );

        // Once it is settled the store drops back out of the list.
        $this->settleLastMonthOrToday();

        $this->assertSame([], $payouts->settleableStoreOptions());
    }

    public function test_the_run_previews_the_orders_it_is_about_to_claim(): void
    {
        $order = $this->paidOnline($this->makePlacedOrder([[$this->item, 2]]));
        $this->walkToDelivered($order);

        $today = IstDate::today()->format(IstDate::INPUT_DATE);

        $screen = Livewire::test(SettlementRun::class)
            ->set('form.seller_id', (string) $this->store->id)
            ->set('form.period_from', $today)
            ->set('form.period_to', $today);

        $preview = $screen->instance()->preview();

        $this->assertCount(1, $preview);
        $this->assertSame(
            (int) $order->seller_payout_paise,
            $screen->instance()->previewNet()->toPaise(),
        );
    }

    public function test_the_run_builds_one_settlement_from_the_orders_snapshots(): void
    {
        $order = $this->paidOnline($this->makePlacedOrder([[$this->item, 2]]));
        $this->walkToDelivered($order);

        $today = IstDate::today()->format(IstDate::INPUT_DATE);

        Livewire::test(SettlementRun::class)
            ->set('form.seller_id', (string) $this->store->id)
            ->set('form.period_from', $today)
            ->set('form.period_to', $today)
            ->call('submit')
            ->assertHasNoErrors();

        $payout = Payout::query()->firstOrFail();

        $this->assertSame(PayoutStatus::Pending, $payout->status);
        $this->assertSame(1, (int) $payout->orders_count);
        $this->assertSame((int) $order->items_total_paise, (int) $payout->gross_paise);
        $this->assertSame((int) $order->commission_total_paise, (int) $payout->commission_paise);
        $this->assertSame((int) $order->seller_payout_paise, (int) $payout->net_paise);
    }

    /** Nothing to settle is the operator's choice of store, so it lands there. */
    public function test_a_store_with_nothing_to_settle_is_refused_on_the_store_field(): void
    {
        $today = IstDate::today()->format(IstDate::INPUT_DATE);

        Livewire::test(SettlementRun::class)
            ->set('form.seller_id', (string) $this->store->id)
            ->set('form.period_from', $today)
            ->set('form.period_to', $today)
            ->call('submit')
            ->assertHasErrors('form.seller_id');

        $this->assertSame(0, Payout::query()->count());
    }

    /** A period still running would settle orders still arriving in it. */
    public function test_a_period_ending_in_the_future_is_refused_on_the_end_date(): void
    {
        $order = $this->paidOnline($this->makePlacedOrder([[$this->item, 1]]));
        $this->walkToDelivered($order);

        Livewire::test(SettlementRun::class)
            ->set('form.seller_id', (string) $this->store->id)
            ->set('form.period_from', IstDate::today()->format(IstDate::INPUT_DATE))
            ->set('form.period_to', IstDate::today()->addWeek()->format(IstDate::INPUT_DATE))
            ->call('submit')
            ->assertHasErrors('form.period_to');

        $this->assertSame(0, Payout::query()->count());
    }

    /** The same store and period twice must not pay a store twice. */
    public function test_a_second_run_over_the_same_period_is_refused(): void
    {
        $this->settledPayout();

        $today = IstDate::today()->format(IstDate::INPUT_DATE);

        Livewire::test(SettlementRun::class)
            ->set('form.seller_id', (string) $this->store->id)
            ->set('form.period_from', $today)
            ->set('form.period_to', $today)
            ->call('submit')
            ->assertHasErrors();

        $this->assertSame(1, Payout::query()->count());
    }

    public function test_marking_paid_insists_on_a_reference(): void
    {
        $payout = $this->settledPayout();

        Livewire::test(PayoutStatement::class, ['id' => $payout->id])
            ->call('openTransfer')
            ->set('reference', '')
            ->call('markPaid')
            ->assertHasErrors('reference')
            ->assertDispatched('crud-focus-invalid', field: 'reference');

        $this->assertSame(PayoutStatus::Pending, $payout->refresh()->status);
    }

    public function test_marking_paid_records_the_reference_the_operator_and_the_time(): void
    {
        $payout = $this->settledPayout();

        Livewire::test(PayoutStatement::class, ['id' => $payout->id])
            ->call('openTransfer')
            ->set('reference', 'NEFT-99881234')
            ->call('markPaid')
            ->assertHasNoErrors()
            ->assertSet('confirming', false);

        $payout->refresh();

        $this->assertSame(PayoutStatus::Paid, $payout->status);
        $this->assertSame('NEFT-99881234', $payout->reference);
        $this->assertSame($this->marketplaceAdmin->id, (int) $payout->paid_by);
        $this->assertNotNull($payout->paid_at);
    }

    /** A stale button must not overwrite the reference already recorded. */
    public function test_a_settlement_already_paid_is_not_marked_paid_again(): void
    {
        $payout = $this->settledPayout();

        $screen = Livewire::test(PayoutStatement::class, ['id' => $payout->id])
            ->call('openTransfer')
            ->set('reference', 'NEFT-FIRST')
            ->call('markPaid');

        $screen->set('reference', 'NEFT-SECOND')->call('markPaid');

        $this->assertSame('NEFT-FIRST', $payout->refresh()->reference);
    }

    public function test_the_statement_lists_its_lines_and_exports_them(): void
    {
        $order = $this->paidOnline($this->makePlacedOrder([[$this->item, 2]]));
        $this->walkToDelivered($order);
        $payout = $this->settleLastMonthOrToday();

        $screen = Livewire::test(PayoutStatement::class, ['id' => $payout->id]);

        $screen->assertSee($order->order_number)
            ->assertSee($payout->net()->format());

        $csv = $this->csvFrom($screen->call('export', 'csv'));

        $this->assertStringContainsString($order->order_number, $csv);
        $this->assertStringContainsString('To the store', $csv);
    }

    /** The ledger header figure an operator plans a payment round from. */
    public function test_the_ledger_totals_what_is_still_owed(): void
    {
        $payout = $this->settledPayout();
        $payouts = app(PayoutRepositoryContract::class);

        $this->assertSame(1, $payouts->pendingCount());
        $this->assertSame((int) $payout->net_paise, $payouts->pendingTotal()->toPaise());

        Livewire::test(PayoutLedger::class)->assertSee($this->store->store_name);
    }

    /** One delivered order, settled for today, pending. */
    /** Requirements 9.7–9.8: the weekly run settles a store only from ₹500. */
    public function test_the_weekly_run_settles_from_five_hundred_rupees(): void
    {
        $order = $this->paidOnline($this->makePlacedOrder([[$this->item, 1]]));
        $this->walkToDelivered($order);
        $this->travel(8)->days();

        $net = (int) $order->refresh()->seller_payout_paise;
        $run = app(RunWeeklySettlementsAction::class)->run();

        if ($net < RunWeeklySettlementsAction::MINIMUM_PAISE) {
            $this->assertSame(['built' => 0, 'skipped' => 1], $run);
            $this->assertSame(0, Payout::query()->count());
        } else {
            $this->assertSame(1, $run['built']);
        }

        // Enough sales to pass the minimum: the week is settled once.
        $big = $this->paidOnline($this->makePlacedOrder([[$this->item, 5]]));
        $this->walkToDelivered($big);
        $this->travel(8)->days();
        app(RunWeeklySettlementsAction::class)->run();
        $this->assertSame(1, Payout::query()->count());
        $this->assertSame(0, app(RunWeeklySettlementsAction::class)->run()['built'], 'nothing settles twice');
    }

    private function settledPayout(): Payout
    {
        $order = $this->paidOnline($this->makePlacedOrder([[$this->item, 1]]));
        $this->walkToDelivered($order);

        return $this->settleLastMonthOrToday();
    }

    private function settleLastMonthOrToday(): Payout
    {
        $today = IstDate::today()->format(IstDate::INPUT_DATE);

        Livewire::test(SettlementRun::class)
            ->set('form.seller_id', (string) $this->store->id)
            ->set('form.period_from', $today)
            ->set('form.period_to', $today)
            ->call('submit')
            ->assertHasNoErrors();

        return Payout::query()->latest('id')->firstOrFail();
    }
}
