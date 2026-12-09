<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Subscription\ActivateSubscriptionAction;
use App\Actions\Subscription\Data\SubscriptionPlanData;
use App\Actions\Subscription\RequestSubscriptionAction;
use App\Actions\Subscription\SaveSubscriptionPlanAction;
use App\Models\Item;
use App\Models\Order;
use App\Repositories\Contracts\MarketplaceReportRepositoryContract;
use App\Repositories\Contracts\SubscriptionReportRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Customer\Livewire\CustomerList;
use Modules\Admin\Report\Livewire\CommissionReport;
use Modules\Admin\Report\Livewire\CustomerReport;
use Modules\Admin\Report\Livewire\ProductReport;
use Modules\Admin\Report\Livewire\ReportsOverview;
use Modules\Admin\Report\Livewire\SellerReport;
use Modules\Admin\Report\Livewire\SubscriptionReport;
use Modules\Admin\Report\ReportCatalog;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * The Reports menu: every report loads for an admin only, its figures agree
 * with the delivered rule, each exports, and the customer list names the
 * stores a customer bought from.
 *
 *   php artisan test --testsuite=Smoke --filter=AdminReportsMenuSmokeTest
 */
final class AdminReportsMenuSmokeTest extends TestCase
{
    use DrivesCustomerOrders, ReadsAnExport, RefreshDatabase;

    private Item $item;

    private Order $delivered;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-reports-menu');
        $this->item = $this->makePublishedItem('Veg biryani');
        $this->delivered = $this->makePlacedOrder([[$this->item, 3]]);
        $this->walkToDelivered($this->delivered);
        $this->delivered->refresh();

        $this->actingAs($this->marketplaceAdmin);
    }

    public function test_every_report_loads_for_an_admin_and_nobody_else(): void
    {
        foreach (ReportCatalog::all() as $report) {
            $this->get(route($report['route']))->assertOk()->assertSee($report['label']);
        }

        $this->actingAs($this->owner);
        foreach (ReportCatalog::all() as $report) {
            $this->get(route($report['route']))->assertForbidden();
        }

        auth()->logout();
        foreach (ReportCatalog::all() as $report) {
            $this->get(route($report['route']))->assertRedirect(route('admin.login'));
        }
    }

    public function test_the_sidebar_has_a_separate_reports_section(): void
    {
        $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('<h6>Reports</h6>', $html);
        foreach (ReportCatalog::all() as $report) {
            $this->assertStringContainsString(route($report['route']), $html);
        }
    }

    public function test_the_commission_ledger_lists_delivered_orders_and_exports(): void
    {
        $this->makeOrder([[$this->item, 1]]); // never paid: not in the ledger

        $screen = Livewire::test(CommissionReport::class)
            ->assertSee($this->delivered->order_number)
            ->assertSee($this->delivered->commissionTotal()->format());

        $csv = $this->csvFrom($screen->call('export', 'csv'));
        $this->assertStringContainsString($this->delivered->order_number, $csv);
        $this->assertSame(2, substr_count(trim($csv), "\n") + 1);
    }

    public function test_seller_customer_and_product_reports_agree_with_the_order(): void
    {
        Livewire::test(SellerReport::class)->assertSee('Smoke Kitchen')->assertSee($this->delivered->grandTotal()->format());
        Livewire::test(CustomerReport::class)->assertSee('Smoke Customer')->assertSee('Smoke Kitchen');
        Livewire::test(ProductReport::class)->assertSee('Veg biryani');

        $items = app(MarketplaceReportRepositoryContract::class)->itemTotals();
        $this->assertSame(3, $items['units']);
        $this->assertSame((int) $this->delivered->commission_total_paise, $items['commissionPaise']);

        foreach ([SellerReport::class, CustomerReport::class, ProductReport::class, CommissionReport::class, SubscriptionReport::class] as $report) {
            foreach (['csv', 'xlsx', 'xls'] as $format) {
                $this->assertNotNull(Livewire::test($report)->call('export', $format)->effects['download'] ?? null, "{$report} {$format}");
            }
        }
    }

    public function test_subscription_revenue_counts_confirmed_plans_only(): void
    {
        $plan = app(SaveSubscriptionPlanAction::class)->handle(SubscriptionPlanData::fromArray([
            'name' => 'Starter', 'price_rupees' => '499', 'duration_days' => 30, 'is_active' => true,
        ]));
        $request = app(RequestSubscriptionAction::class)->handle($this->store, $plan, 'UTR123456', $this->owner);

        $this->assertSame(0, app(SubscriptionReportRepositoryContract::class)->totals()['revenuePaise']);

        app(ActivateSubscriptionAction::class)->handle($request, $this->marketplaceAdmin);
        $totals = app(SubscriptionReportRepositoryContract::class)->totals();

        $this->assertSame(49900, $totals['revenuePaise']);
        $this->assertSame(1, $totals['running']);
        Livewire::test(SubscriptionReport::class)->assertSee('Starter')->assertSee('₹499');
        Livewire::test(SellerReport::class)->assertSee('Starter');
    }

    public function test_the_overview_sums_platform_revenue_and_takes_only_known_ranges(): void
    {
        Livewire::test(ReportsOverview::class)
            ->assertSee($this->delivered->grandTotal()->format())
            ->assertSee('Veg biryani')
            ->set('range', 'not-a-range')
            ->assertSet('range', '30d')
            ->set('range', '7d')
            ->assertOk();
    }

    public function test_the_customer_list_shows_the_stores_a_customer_bought_from(): void
    {
        $rivalOrder = $this->makeRivalOrder('smoke-reports-menu');

        // One customer, two stores: both named, once each, in one cell.
        Livewire::test(CustomerList::class)->assertSee('Rival Kitchen, Smoke Kitchen');

        Livewire::test(CustomerList::class)
            ->set('filters.seller', (string) $rivalOrder->seller_id)
            ->assertSee('Smoke Customer');

        Livewire::test(CustomerList::class)
            ->set('filters.seller', '999999') // a store nobody bought from
            ->assertDontSee('Smoke Customer');

        Livewire::test(CustomerList::class)
            ->set('search', 'Smoke Kitchen')
            ->assertSee('Smoke Customer');
    }
}
