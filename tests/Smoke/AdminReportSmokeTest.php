<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Item;
use App\Payment\Razorpay\RazorpayClient;
use App\Repositories\Contracts\ReportRepositoryContract;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Report\Livewire\SalesReport;
use Modules\Admin\Setting\Livewire\SystemSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Menus 10 and 11 — the sales report and the read-only settings map.
 *
 * The report's one real obligation is that it cannot disagree with the rest of
 * the panel, so that is what is tested:
 *
 *   1. GMV counts delivered orders only — the rule settlement uses.
 *   2. An order is counted in the window it was *delivered* in, not placed in.
 *   3. The tiles and the store breakdown are the same window.
 *   4. The vertical filter narrows both together.
 *
 *   php artisan test --testsuite=Smoke
 */
final class AdminReportSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use ReadsAnExport;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-admin-report');
        $this->item = $this->makePublishedItem();
        $this->actingAs($this->marketplaceAdmin);
    }

    public function test_the_report_and_settings_screens_load(): void
    {
        $this->get(route('admin.report.sales'))->assertOk();
        $this->get(route('admin.setting.index'))->assertOk();
    }

    public function test_a_guest_and_a_non_admin_cannot_reach_them(): void
    {
        auth()->logout();
        $this->get(route('admin.report.sales'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.setting.index'))->assertRedirect(route('admin.login'));

        $this->actingAs($this->owner)
            ->get(route('admin.report.sales'))
            ->assertForbidden();
    }

    /** The rule that keeps the report honest against settlement. */
    public function test_gmv_counts_delivered_orders_only(): void
    {
        $delivered = $this->makePlacedOrder([[$this->item, 2]]);
        $this->walkToDelivered($delivered);

        // One still in flight and one that died: neither is revenue.
        $live = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDispatched($live);
        $this->makeOrder([[$this->item, 5]]);

        $totals = app(ReportRepositoryContract::class)->totals();

        $this->assertSame(1, $totals->orders);
        $this->assertSame((int) $delivered->refresh()->grand_total_paise, $totals->gmv->toPaise());
        $this->assertSame(
            (int) $delivered->commission_total_paise,
            $totals->commission->toPaise(),
        );

        // The pipeline is reported beside the figures, never inside them.
        $this->assertSame(1, app(ReportRepositoryContract::class)->inFlightCount());
    }

    public function test_average_order_value_is_gmv_over_the_orders_behind_it(): void
    {
        foreach ([2, 4] as $quantity) {
            $order = $this->makePlacedOrder([[$this->item, $quantity]]);
            $this->walkToDelivered($order);
        }

        $totals = app(ReportRepositoryContract::class)->totals();

        $this->assertSame(2, $totals->orders);
        $this->assertSame(
            intdiv($totals->gmv->toPaise(), 2),
            $totals->averageOrderValue()->toPaise(),
        );

        // An empty window answers zero rather than dividing by it.
        $empty = app(ReportRepositoryContract::class)->totals(
            from: IstDate::today()->addYear(),
        );

        $this->assertTrue($empty->isEmpty());
        $this->assertTrue($empty->averageOrderValue()->isZero());
    }

    /** Dated by delivery, so the money lands in the window it was earned in. */
    public function test_an_order_counts_in_the_window_it_was_delivered_in(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDelivered($order);

        $reports = app(ReportRepositoryContract::class);
        $today = IstDate::today();

        $this->assertSame(
            1,
            $reports->totals(from: $today, to: $today->endOfDay())->orders,
        );

        $this->assertSame(
            0,
            $reports->totals(
                from: $today->subMonth()->startOfMonth(),
                to: $today->subMonth()->endOfMonth(),
            )->orders,
        );
    }

    /** A store that sold nothing in the window is not a row in a sales report. */
    public function test_the_breakdown_lists_only_stores_that_delivered(): void
    {
        $reports = app(ReportRepositoryContract::class);

        $this->assertSame(0, $reports->storeBreakdownQuery()->count());

        $order = $this->makePlacedOrder([[$this->item, 3]]);
        $this->walkToDelivered($order);

        $row = $reports->storeBreakdownQuery()->firstOrFail();

        $this->assertSame($this->store->id, $row->id);
        $this->assertSame(1, (int) $row->delivered_count);
        $this->assertSame((int) $order->refresh()->grand_total_paise, (int) $row->gmv_paise);
        $this->assertSame((int) $order->seller_payout_paise, (int) $row->payout_paise);
    }

    /** The tiles and the table read the same repository with the same window. */
    public function test_the_screen_shows_the_same_figures_as_the_repository(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 2]]);
        $this->walkToDelivered($order);

        $totals = app(ReportRepositoryContract::class)->totals();

        Livewire::test(SalesReport::class)
            ->assertSee($totals->gmv->format())
            ->assertSee($totals->commission->format())
            ->assertSee($totals->averageOrderValue()->format())
            ->assertSee($this->store->store_name);
    }

    public function test_the_window_filter_narrows_the_tiles_and_the_table_together(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDelivered($order);

        $lastMonth = IstDate::today()->subMonth();

        Livewire::test(SalesReport::class)
            ->set('filters', ['delivered' => [
                'from' => $lastMonth->startOfMonth()->format(IstDate::INPUT_DATE),
                'to' => $lastMonth->endOfMonth()->format(IstDate::INPUT_DATE),
            ]])
            ->assertSee('No store delivered an order or completed a booking in this window.')
            ->assertDontSee($this->store->store_name);
    }

    public function test_the_breakdown_exports(): void
    {
        $order = $this->makePlacedOrder([[$this->item, 2]]);
        $this->walkToDelivered($order);

        $csv = $this->csvFrom(Livewire::test(SalesReport::class)->call('export', 'csv'));

        $this->assertStringContainsString('GMV', $csv);
        $this->assertStringContainsString($this->store->store_name, $csv);
        $this->assertStringContainsString($order->refresh()->grandTotal()->format(), $csv);
    }

    /**
     * Menu 11 reports where a setting lives and never a key. The offline driver
     * is what is bound until the merchant account opens.
     */
    public function test_the_settings_screen_says_payments_are_off_and_shows_no_secret(): void
    {
        Livewire::test(SystemSettings::class)
            ->assertSee('Off — cash / offline')
            ->assertSee('GST rates')
            // The per-vertical settings card is gone with the super categories (decision #63).
            ->assertDontSee('Minimum order')
            ->assertDontSee('secret')
            ->assertDontSee((string) config('app.key'));
    }

    #[DataProvider('paymentModes')]
    public function test_the_settings_screen_names_the_payment_mode_in_use(string $driver, ?string $keyId, string $label, string $badge): void
    {
        config(['payment.driver' => $driver, 'payment.razorpay.key_id' => $keyId, 'payment.razorpay.key_secret' => $keyId === null ? null : 'hidden-value']);
        app()->forgetInstance(RazorpayClient::class);

        Livewire::test(SystemSettings::class)
            ->assertSee($label)->assertSeeHtml('">'.$badge.'</span>')
            ->assertDontSee('hidden-value')->assertDontSee($keyId ?? 'rzp_');
    }

    /** @return array<string, array{0: string, 1: ?string, 2: string, 3: string}> */
    public static function paymentModes(): array
    {
        return [
            'offline' => ['offline', 'rzp_live_abc', 'Off — cash / offline', 'Off'],
            'simulated' => ['simulated', 'rzp_live_abc', 'Practice mode — no real money is taken', 'Practice'],
            'no keys' => ['razorpay', null, 'Off — the Razorpay account is not set up yet', 'Off'],
            'test keys' => ['razorpay', 'rzp_test_abc', 'On — Razorpay test mode', 'Test'],
            'live keys' => ['razorpay', 'rzp_live_abc', 'On — Razorpay', 'Live'],
        ];
    }
}
