<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\CancelBookingAction;
use App\Actions\Wallet\RecordOrderDeliveryAction;
use App\Enums\LedgerDirection;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Item;
use App\Models\Order;
use App\Models\SellerLedgerEntry;
use App\Models\User;
use App\Repositories\Contracts\DashboardRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Report\Livewire\BookingReport;
use Modules\Admin\Report\Livewire\CategorySalesReport;
use Modules\Admin\Report\Livewire\CommissionReport;
use Modules\Admin\Report\Livewire\ReportsOverview;
use Modules\Admin\Report\Livewire\SalesReport;
use Modules\Admin\Report\Livewire\SellerReport;
use Modules\Seller\Payout\MonthlyEarnings;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\RecordsMoney;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * Point 79, one definition of "earned" read by every screen: a delivered
 * order and a completed booking are, a cancelled booking and a refunded order
 * are not. Each screen is asked for the same data set.
 *
 *   php artisan test --filter=EarnedFiguresAgreeSmokeTest
 */
final class EarnedFiguresAgreeSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use ReadsAnExport;
    use RecordsMoney;
    use RefreshDatabase;
    use SetsBookingRules;

    private const GMV = 728000 + 54900;

    private const COMMISSION = 72500 + 7485;

    private Order $delivered;

    private Order $refunded;

    private Booking $completed;

    private Booking $cancelled;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(IstDate::today()->setDate(2026, 12, 16)->setTime(10, 0));
        $this->buildServiceProvider('earned-agree');
        $this->serviceSlab();

        $this->delivered = $this->deliveredOrder();
        $this->refunded = $this->deliveredOrder();
        $this->refunded->forceFill(['status' => OrderStatus::Refunded->value])->save();
        $this->completed = $this->completedBooking();
        $this->cancelled = app(CancelBookingAction::class)->handle($this->pricedBooking('13:00'), 'Booked by mistake');

        $this->actingAs(User::query()->create([
            'name' => 'Report Admin', 'email' => 'report-admin@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]));
    }

    public function test_dashboard_reports_seller_earnings_and_wallet_agree(): void
    {
        $finance = app(DashboardRepositoryContract::class)->financeStats(IstDate::today()->startOfMonth(), IstDate::today()->endOfMonth());
        $this->assertSame([self::GMV, self::COMMISSION], [$finance['gross']->toPaise(), $finance['commission']->toPaise()]);

        $earnings = app(MonthlyEarnings::class)->month((int) $this->store->id);
        $this->assertSame([self::GMV, self::COMMISSION], [$earnings->sales()->toPaise(), $earnings->commission->toPaise()]);
        $this->assertSame(self::GMV - self::COMMISSION, $earnings->net->toPaise());

        // All cash: what the wallet debited, less what the refund gave back, is the commission.
        $wallet = SellerLedgerEntry::query()->where('seller_id', $this->store->id)->get()
            ->sum(fn (SellerLedgerEntry $e): int => ($e->direction === LedgerDirection::Debit ? 1 : -1) * (int) $e->amount_paise);
        $this->assertSame(self::COMMISSION, $wallet);

        foreach ([SalesReport::class, SellerReport::class] as $report) {
            $row = Livewire::test($report)->viewData('rows')->sole();
            $this->assertSame([self::GMV, self::COMMISSION], [(int) $row->gmv_paise, (int) $row->commission_paise], $report);
            $this->assertSame([1, 1], [(int) $row->delivered_count, (int) $row->booked_count], $report);
        }

        $ledger = Livewire::test(CommissionReport::class)->viewData('rows');
        $this->assertEqualsCanonicalizing([$this->delivered->order_number, $this->completed->reference], $ledger->pluck('reference')->all());
        $this->assertSame([self::GMV, self::COMMISSION], [(int) $ledger->sum('grand_total_paise'), (int) $ledger->sum('commission_paise')]);
        $this->assertSame(self::GMV - self::COMMISSION, (int) $ledger->sum('seller_payout_paise'));

        foreach ([ReportsOverview::class, SalesReport::class, CommissionReport::class] as $report) {
            Livewire::test($report)->assertSee($this->money(self::GMV))->assertSee($this->money(self::COMMISSION));
        }

        $top = Livewire::test(ReportsOverview::class)->viewData('topStores')->sole();
        $this->assertSame(self::GMV, (int) $top->gmv_paise);
    }

    public function test_category_sales_counts_the_booking_in_its_category(): void
    {
        $row = $this->categoryRow();
        $this->assertSame([0, 1], [(int) $row->orders_count, (int) $row->bookings_count]);
        // After discounts, without the ₹50 visit fee, as order lines are without the delivery fee.
        $this->assertSame([49900, 7485], [(int) $row->sales_paise, (int) $row->commission_paise]);

        $this->soldItem($this->delivered, 725000, 72500);
        $this->soldItem($this->refunded, 725000, 72500);
        $row = $this->categoryRow();
        $this->assertSame([1, 1], [(int) $row->orders_count, (int) $row->bookings_count]);
        $this->assertSame([725000 + 49900, self::COMMISSION], [(int) $row->sales_paise, (int) $row->commission_paise]);
    }

    public function test_the_commission_stages_are_kept_apart(): void
    {
        $open = $this->pricedBooking('17:00');

        $rows = Livewire::test(CommissionReport::class)->set('filters.stage', 'estimated')
            ->assertSee('Estimated')->viewData('rows');
        $this->assertSame([$open->reference], $rows->pluck('reference')->all());
        $this->assertSame(7485, (int) $rows->sole()->commission_paise);

        $rows = Livewire::test(CommissionReport::class)->set('filters.stage', 'void')
            ->assertSee('Not earned')->assertDontSee($this->money(7250))->viewData('rows');
        $this->assertEqualsCanonicalizing([$this->refunded->order_number, $this->cancelled->reference], $rows->pluck('reference')->all());
        $this->assertSame([null, null], $rows->pluck('commission_paise')->all());
        $this->assertSame([null, null], $rows->pluck('seller_payout_paise')->all());

        // Two sources, one list: the row keys never collide.
        $this->assertCount(2, $rows->pluck('id')->unique());
    }

    public function test_the_bookings_report_shows_nothing_earned_on_a_cancelled_booking(): void
    {
        $open = $this->pricedBooking('17:00');

        $screen = Livewire::test(BookingReport::class)->assertSee('Earned')->assertSee('Estimated')->assertSee('Not earned');
        $rows = $screen->viewData('rows')->keyBy('reference');

        $this->assertSame([7485, 47415], $this->shown($rows[$this->completed->reference]));
        $this->assertSame([7485, 47415], $this->shown($rows[$open->reference]));
        $this->assertSame([null, null], $this->shown($rows[$this->cancelled->reference]));
        $this->assertSame($this->money(7485), collect($screen->viewData('kpis'))->firstWhere('label', 'Commission earned')['value']);

        Livewire::test(BookingReport::class)->call('sortBy', 'shown_commission_paise')->assertOk();
        Livewire::test(BookingReport::class)->set('filters.status', 'cancelled')
            ->assertSee('Not earned')->assertDontSee($this->money(47415));
    }

    public function test_the_exports_match_the_screens(): void
    {
        foreach ([SalesReport::class, SellerReport::class] as $report) {
            $csv = $this->csvFrom(Livewire::test($report)->call('export', 'csv'));
            $this->assertStringContainsString($this->money(self::GMV), $csv, $report);
            $this->assertStringContainsString($this->money(self::COMMISSION), $csv, $report);
        }

        $csv = $this->csvFrom(Livewire::test(CommissionReport::class)->call('export', 'csv'));
        $this->assertStringContainsString($this->completed->reference, $csv);
        $this->assertStringContainsString($this->delivered->order_number, $csv);
        $this->assertStringNotContainsString($this->cancelled->reference, $csv);

        $csv = $this->csvFrom(Livewire::test(CategorySalesReport::class)->call('export', 'csv'));
        $this->assertStringContainsString($this->money(49900), $csv);

        $csv = $this->csvFrom(Livewire::test(BookingReport::class)->set('filters.status', 'cancelled')->call('export', 'csv'));
        $this->assertStringContainsString('Not earned', $csv);
        $this->assertStringNotContainsString($this->money(7485), $csv);
    }

    public function test_the_ledger_filters_search_and_sort_both_kinds(): void
    {
        Livewire::test(CommissionReport::class)->set('search', $this->completed->reference)
            ->assertSee($this->completed->reference)->assertDontSee($this->delivered->order_number);
        Livewire::test(CommissionReport::class)->set('search', 'Smoke Kitchen')->assertSee($this->completed->reference);
        Livewire::test(CommissionReport::class)->set('filters.seller_id', '999999')->assertDontSee($this->completed->reference);
        Livewire::test(CommissionReport::class)->set('filters.business_type', 'product')->assertDontSee($this->completed->reference);
        Livewire::test(CommissionReport::class)->set('filters.delivered', ['from' => '2026-12-17', 'to' => ''])
            ->assertDontSee($this->completed->reference);
        Livewire::test(CommissionReport::class)->call('sortBy', 'commission_paise')
            ->assertSeeInOrder([$this->completed->reference, $this->delivered->order_number]);
        Livewire::test(SellerReport::class)->set('filters.status', 'approved')->call('sortBy', 'booked_count')->assertSee('Smoke Kitchen');
    }

    private function deliveredOrder(): Order
    {
        $order = $this->orderWithStatus(OrderStatus::Delivered);
        app(RecordOrderDeliveryAction::class)->handle($order);

        return $order->refresh();
    }

    /** One line of the order, filed under this category. */
    private function soldItem(Order $order, int $totalPaise, int $commissionPaise): void
    {
        $item = Item::query()->findOrFail($this->service->id);
        $order->lines()->create([
            'item_id' => $item->id, 'item_name' => $item->name, 'unit_label' => 'unit', 'quantity' => 1,
            'unit_price_paise' => $totalPaise, 'line_total_paise' => $totalPaise,
            'commission_rate_bps' => 1000, 'commission_paise' => $commissionPaise,
        ]);
    }

    private function categoryRow(): mixed
    {
        return Livewire::test(CategorySalesReport::class)->viewData('rows')->firstWhere('id', $this->marketplaceCategory->id);
    }

    /** @return array{0: ?int, 1: ?int} */
    private function shown(Booking $row): array
    {
        return [$row->shown_commission_paise, $row->shown_payout_paise];
    }

    private function money(int $paise): string
    {
        return Money::fromPaise($paise)->format();
    }
}
