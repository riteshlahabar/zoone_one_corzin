<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\CancelBookingAction;
use App\Actions\Payout\RunWeeklySettlementsAction;
use App\Enums\OrderStatus;
use App\Models\Payout;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Booking\Livewire\BookingList;
use Modules\Admin\Order\Livewire\OrderList;
use Modules\Admin\Payout\Livewire\SettlementRun;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\RecordsMoney;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\Smoke\Concerns\MakesAnAdmin;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * The settlement preview lists exactly what the run builds, bookings paid online included,
 * and the admin lists show no commission on a row that earned none (point 79).
 *
 *   php artisan test --filter=SettlementRunBookingsSmokeTest
 */
final class SettlementRunBookingsSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use MakesAnAdmin;
    use ReadsAnExport;
    use RecordsMoney;
    use RefreshDatabase;
    use SetsBookingRules;

    protected function setUp(): void
    {
        parent::setUp();
        config(['refunds.window_days' => 0]);
        $this->buildServiceProvider('settle-bookings');
        $this->serviceSlab();
        $this->actingAs($this->anAdmin());
    }

    public function test_the_preview_matches_the_settlement_the_run_builds(): void
    {
        $booking = $this->completedOnlineBooking();
        $cash = $this->completedBooking('17:00');
        $open = $this->pricedBooking('13:00');
        $order = $this->deliveredOnlineSale();
        $today = IstDate::today()->format(IstDate::INPUT_DATE);

        $run = Livewire::test(SettlementRun::class)
            ->set('form.seller_id', (string) $this->store->id)
            ->set('form.period_from', $today)->set('form.period_to', $today)
            ->assertSee($booking->reference)->assertSee($order->order_number)->assertDontSee($open->reference)
            ->assertDontSee($cash->reference)
            ->assertSee('1 order and 1 booking');
        $preview = $run->instance()->previewNet()->toPaise();
        // The store owes ₹74.85 commission on the booking it was paid for in cash.
        $this->assertSame(655500 + 47415 - 7485, $preview);
        $run->assertSee(Money::fromPaise(655500 + 47415)->format())
            ->assertSee('Less: already withdrawn, waiting to be paid, or commission owed')
            ->assertSee(Money::fromPaise(7485)->format())->assertSee(Money::fromPaise($preview)->format());

        $run->call('submit')->assertHasNoErrors();
        $payout = Payout::query()->sole();
        $this->assertSame([$preview, 2], [(int) $payout->net_paise, (int) $payout->orders_count]);

        // Settled once: the next preview has neither.
        Livewire::test(SettlementRun::class)->set('form.seller_id', (string) $this->store->id)
            ->set('form.period_from', $today)->set('form.period_to', $today)
            ->assertDontSee($booking->reference)->assertDontSee($order->order_number);
    }

    /** The provider already has the cash: 23/12/2026, 1,720 was wrongly settled on such a booking. */
    public function test_a_booking_paid_after_the_service_is_never_settled(): void
    {
        $this->completedBooking();
        $this->assertSame([], app(PayoutRepositoryContract::class)->settleableStoreOptions());

        $this->travel(8)->days();
        $this->assertSame(['built' => 0, 'skipped' => 0], app(RunWeeklySettlementsAction::class)->run());
    }

    public function test_the_order_list_shows_no_commission_on_a_row_that_earned_none(): void
    {
        $commission = Money::fromPaise(72500)->format();

        foreach ([OrderStatus::Cancelled, OrderStatus::Rejected, OrderStatus::Refunded, OrderStatus::PendingPayment] as $status) {
            $order = $this->orderWithStatus($status);
            $list = Livewire::test(OrderList::class)->set('search', $order->order_number)
                ->assertSee($order->order_number)->assertDontSee($commission);
            $this->assertStringNotContainsString($commission, $this->csvFrom($list->call('export', 'csv')));
        }

        foreach ([OrderStatus::Accepted, OrderStatus::Delivered] as $status) {
            Livewire::test(OrderList::class)->set('search', $this->orderWithStatus($status)->order_number)->assertSee($commission);
        }

        Livewire::test(OrderList::class)->call('sortBy', 'shown_commission_paise')->assertOk()->assertSee($commission);
    }

    public function test_the_booking_list_shows_no_commission_on_a_cancelled_booking(): void
    {
        $commission = Money::fromPaise(7485)->format();
        $cancelled = app(CancelBookingAction::class)->handle($this->pricedBooking(), 'Booked by mistake');
        $open = $this->pricedBooking('13:00');

        Livewire::test(BookingList::class)->set('search', $cancelled->reference)->assertSee($cancelled->reference)->assertDontSee($commission);
        Livewire::test(BookingList::class)->set('search', $open->reference)->assertSee($commission);
        Livewire::test(BookingList::class)->call('sortBy', 'shown_commission_paise')->assertOk();
    }
}
