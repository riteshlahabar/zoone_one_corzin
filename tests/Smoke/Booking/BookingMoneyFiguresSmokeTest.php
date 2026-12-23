<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\CancelBookingAction;
use App\Actions\Payout\BuildSettlementAction;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Enums\OrderStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\Payout;
use App\Models\SellerLedgerEntry;
use App\Models\SellerSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Repositories\Contracts\DashboardRepositoryContract;
use App\Repositories\Contracts\ReportRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Payout\Livewire\PayoutLedger;
use Modules\Admin\Payout\Livewire\PayoutStatement;
use Modules\Admin\Report\Livewire\CommissionReport;
use Modules\Admin\Report\Livewire\ReportsOverview;
use Modules\Seller\Payout\Livewire\EarningsSummary;
use Modules\Seller\Payout\MonthlyEarnings;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\RecordsMoney;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/**
 * Completed bookings are money everywhere: the dashboard, the reports, the
 * seller's earnings, the wallet and the settlement all count the same rows.
 *
 *   php artisan test --filter=BookingMoneyFiguresSmokeTest
 */
final class BookingMoneyFiguresSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RecordsMoney;
    use RefreshDatabase;
    use SetsBookingRules;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(IstDate::today()->setDate(2026, 12, 16)->setTime(10, 0));
        $this->buildServiceProvider('booking-money');
        $this->serviceSlab();
        $this->admin = User::query()->create([
            'name' => 'Money Admin', 'email' => 'money-admin@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]);
    }

    public function test_the_dashboard_counts_commission_on_completed_bookings_only(): void
    {
        $this->subscription();
        $this->orderWithStatus(OrderStatus::Delivered);
        $this->orderWithStatus(OrderStatus::Refunded);
        $this->orderWithStatus(OrderStatus::Cancelled);
        $this->completedBooking();
        app(CancelBookingAction::class)->handle($this->pricedBooking('13:00'), 'Booked by mistake');
        $this->pricedBooking('17:00');

        $finance = $this->finance();

        $this->assertSame('799.85', $finance['commission']->toDecimal());
        $this->assertSame('1798.85', $finance['platform']->toDecimal());
        $this->assertSame('7829.00', $finance['gross']->toDecimal());
    }

    public function test_the_reports_agree_with_the_dashboard(): void
    {
        $this->subscription();
        $this->orderWithStatus(OrderStatus::Delivered);
        $this->completedBooking();
        $finance = $this->finance();

        $window = [IstDate::today()->startOfMonth(), IstDate::today()->endOfMonth()];
        $reports = app(ReportRepositoryContract::class);
        $earned = $reports->totals(...$window)->plus($reports->bookingTotals(...$window));
        $this->assertSame($finance['commission']->toPaise(), $earned->commission->toPaise());
        $this->assertSame($finance['gross']->toPaise(), $earned->gmv->toPaise());
        $this->assertSame([1, 1], [$earned->orders, $earned->bookings]);

        $this->actingAs($this->admin);
        $overview = Livewire::test(ReportsOverview::class)
            ->assertSee($finance['platform']->format())
            ->assertSee($finance['commission']->format())
            ->assertSee($finance['gross']->format());
        $this->assertSame(
            $finance['commission']->toPaise(),
            array_sum(array_column($overview->viewData('series'), 'commission')),
        );

        Livewire::test(CommissionReport::class)
            ->assertSee($finance['commission']->format())
            ->assertSee('Orders '.Money::fromPaise(72500)->format().' + bookings '.Money::fromPaise(7485)->format());
        Livewire::test(CommissionReport::class)->set('filters.business_type', 'product')
            ->assertDontSee(Money::fromPaise(7485)->format());
    }

    public function test_the_sellers_earnings_row_adds_up_and_agrees_with_the_wallet(): void
    {
        $booking = $this->completedBooking();

        $month = app(MonthlyEarnings::class)->month((int) $this->store->id);

        $this->assertSame('74.85', $month->commission->toDecimal());
        $this->assertSame('474.15', $month->net->toDecimal());
        $this->assertSame('549.00', $month->sales()->toDecimal());

        // Paid in cash: the wallet is debited exactly the commission shown.
        $entry = SellerLedgerEntry::query()->where('booking_id', $booking->id)->sole();
        $this->assertSame($month->commission->toPaise(), (int) $entry->amount_paise);

        $this->orderWithStatus(OrderStatus::Delivered);
        $both = app(MonthlyEarnings::class)->month((int) $this->store->id);
        $this->assertSame($both->net->toPaise(), $both->sales()->subtract($both->commission)->toPaise());

        $reports = app(ReportRepositoryContract::class);
        $report = $reports->totals()->plus($reports->bookingTotals());
        $this->assertSame($report->commission->toPaise(), $both->commission->toPaise());
        $this->assertSame($report->gmv->toPaise(), $both->sales()->toPaise());

        Livewire::actingAs($this->owner)->test(EarningsSummary::class)
            ->assertSeeInOrder(['ZooneOne commission', $both->commission->format()])
            ->assertSeeInOrder(['December 2026', $both->sales()->format(), $both->commission->format(), $both->net->format()]);
    }

    public function test_a_settlement_counts_orders_and_bookings_apart(): void
    {
        $this->completedOnlineBooking();
        $payout = $this->settle();

        $this->assertSame('1 booking', $payout->contentsLabel());
        $this->actingAs($this->admin);
        Livewire::test(PayoutStatement::class, ['id' => $payout->id])->assertSee('1 booking')->assertDontSee('1 order');

        $row = Livewire::test(PayoutLedger::class)->assertSee('Bookings')->viewData('rows')->first();
        $this->assertSame([0, 1], [(int) $row->order_lines_count, (int) $row->booking_lines_count]);
        Livewire::test(PayoutLedger::class)->call('sortBy', 'order_lines_count')->call('sortBy', 'booking_lines_count')->assertOk();
    }

    public function test_a_mixed_settlement_names_both(): void
    {
        $this->completedOnlineBooking();
        $payout = $this->settle(withOrder: true);

        $this->assertSame('1 order and 1 booking', $payout->contentsLabel());
    }

    private function settle(bool $withOrder = false): Payout
    {
        if ($withOrder) {
            $this->deliveredOnlineSale();
        }
        $this->travel(30)->days();
        $this->artisan('wallet:release-holds')->assertSuccessful();

        return app(BuildSettlementAction::class)->handle($this->store, SettlementPeriod::between('2026-12-01', '2026-12-31'));
    }

    /** @return array<string, Money> */
    private function finance(): array
    {
        return app(DashboardRepositoryContract::class)->financeStats(IstDate::today()->startOfMonth(), IstDate::today()->endOfMonth());
    }

    private function subscription(): void
    {
        $plan = SubscriptionPlan::query()->create([
            'name' => 'Starter', 'price_paise' => 99900, 'duration_days' => 30, 'duration_months' => 1, 'is_active' => true,
        ]);
        $row = SellerSubscription::query()->create([
            'seller_id' => $this->store->id, 'subscription_plan_id' => $plan->id, 'plan_name' => 'Starter',
            'price_paise' => 99900, 'duration_days' => 30, 'duration_months' => 1,
        ]);
        $row->forceFill([
            'status' => SubscriptionStatus::Active->value, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(), 'decided_at' => now(),
        ])->save();
    }
}
