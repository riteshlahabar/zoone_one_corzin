<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\Payment\CancelUnpaidAction;
use App\Actions\TableBooking\AcceptTableBookingAction;
use App\Actions\TableBooking\CancelTableBookingAction;
use App\Actions\TableBooking\CancelTableBookingAsStaffAction;
use App\Actions\TableBooking\ChangeTableBookingTimeAction;
use App\Actions\TableBooking\RecordTableVisitAction;
use App\Actions\TableBooking\RejectTableBookingAction;
use App\Enums\BookingActor;
use App\Enums\PaymentStatus;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;
use App\Models\Payment;
use App\Models\SellerLedgerEntry;
use App\Models\TableBooking;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\TableBooking\TableBookingBill;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Table only pays the table's charge, table + food pays the food; both reach
 * the restaurant once paid, are cancelled unpaid after the window and are
 * refunded when rejected or cancelled, as service bookings are.
 *
 *   php artisan test --filter=TableBookingPaymentSmokeTest
 */
final class TableBookingPaymentSmokeTest extends TestCase
{
    use PaysForTables, RefreshDatabase, SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRestaurant();
        $this->useSimulatedGateway();
    }

    public function test_table_only_pays_the_charge_and_reaches_the_restaurant_once_paid(): void
    {
        $this->charge('T1', 100);
        $booking = $this->book('2026-12-22 19:00');

        $this->assertSame(TableBookingStatus::PendingPayment, $booking->status);
        $this->assertSame([10000, false], [$booking->total_paise, $booking->with_food]);
        $this->assertSame('Table only – ₹100.00 charge not paid', TableBookingBill::of($booking)->summary());
        $this->assertSame([1000, 9000], [$booking->commission_paise, $booking->seller_payout_paise], '10% on the charge.');
        $this->assertSame(0, app(TableBookingRepositoryContract::class)->sellerQuery($this->store->id)->count(), 'Unpaid: not the restaurant\'s yet.');

        $paid = $this->pay($booking);

        $this->assertSame(TableBookingStatus::Requested, $paid->status);
        $this->assertSame(PaymentStatus::Paid, Payment::query()->where('table_booking_id', $paid->id)->sole()->status);
        $this->assertSame(10000, Payment::query()->where('table_booking_id', $paid->id)->sole()->amount_paise);
        $this->assertSame(1, app(TableBookingRepositoryContract::class)->sellerQuery($this->store->id)->count());
        $this->assertSame('Table only – ₹100.00 charge paid', TableBookingBill::of($paid)->summary());
    }

    public function test_a_free_table_has_no_payment_step(): void
    {
        $booking = $this->book('2026-12-22 19:00');

        $this->assertSame(TableBookingStatus::Requested, $booking->status);
        $this->assertSame(0, $booking->total_paise);
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame('Table only – free', TableBookingBill::of($booking)->summary());
    }

    public function test_table_with_food_has_no_charge_and_pays_the_food_total(): void
    {
        $this->charge('T1', 100);
        $paneer = $this->dish('Paneer Tikka', 250);
        $naan = $this->dish('Butter Naan', 60);

        $booking = $this->bookWithFood('2026-12-22 19:00', [$paneer->id => 2, $naan->id => 3]);

        $this->assertSame([68000, true], [$booking->total_paise, $booking->with_food], 'No table charge: T1\'s ₹100 is not added.');
        $this->assertSame([['Paneer Tikka · 1 plate', 25000, 2, 50000], ['Butter Naan · 1 plate', 6000, 3, 18000]],
            $booking->dishes->map(fn ($d) => [$d->name, $d->unit_price_paise, $d->quantity, $d->line_total_paise])->all());
        $this->assertSame(TableBookingStatus::Requested, $this->pay($booking)->status);
        $this->assertSame(68000, Payment::query()->where('table_booking_id', $booking->id)->sole()->amount_paise);
    }

    public function test_food_needs_a_dish_from_this_menu_that_can_be_ordered_now(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        $soldOut = $this->dish('Kulfi', 90, ['is_in_stock' => false]);
        $draft = $this->dish('Secret Curry', 300, ['status' => 'draft']);
        $other = $this->dish('Elsewhere Thali', 10, store: $this->otherRestaurant());

        $this->refuses('dishes', fn () => $this->bookWithFood('2026-12-22 19:00', []), 'at least one dish');
        $this->refuses('dishes', fn () => $this->bookWithFood('2026-12-22 19:00', [$paneer->id => 0]), 'at least one dish');
        $this->refuses('dishes', fn () => $this->bookWithFood('2026-12-22 19:00', [$soldOut->id => 1]), '“Kulfi · 1 plate” cannot be ordered right now');
        $this->refuses('dishes', fn () => $this->bookWithFood('2026-12-22 19:00', [$draft->id => 1]), 'cannot be ordered right now');
        $this->refuses('dishes', fn () => $this->bookWithFood('2026-12-22 19:00', [$paneer->id => 1, $other->id => 1]), 'not on this restaurant');
        $this->refuses('dishes', fn () => $this->bookWithFood('2026-12-22 19:00', [$paneer->id => 100]), 'between 1 and 99');
        $this->refuses('dishes', fn () => $this->bookWithFood('2026-12-22 19:00', [$paneer->id => '1.5']), 'between 1 and 99');
        $this->assertSame(0, TableBooking::query()->count(), 'Nothing was booked.');
    }

    public function test_the_price_is_read_on_the_server_when_booked(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        $booking = $this->bookWithFood('2026-12-22 19:00', [$paneer->id => 1]);
        $paneer->forceFill(['price_paise' => 100])->save();

        $this->assertSame(25000, $booking->total_paise, 'Copied when booked.');
        $this->assertSame(25000, $this->pay($booking)->total_paise, 'A later price change does not change it.');
    }

    public function test_an_unpaid_booking_is_cancelled_after_the_window_and_frees_the_table(): void
    {
        $this->charge('T1', 100);
        $this->charge('T2', 150);
        $first = $this->book('2026-12-22 19:00');
        $this->startPayment($first);
        $second = $this->book('2026-12-22 19:00');
        $this->refuses('time', fn () => $this->book('2026-12-22 19:00'), 'not free any more');
        $this->assertSame(15000, $second->total_paise, 'T2 charges its own price.');

        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();
        app(CancelUnpaidAction::class)->run();

        foreach ([$first, $second] as $booking) {
            $this->assertSame(TableBookingStatus::Cancelled, $booking->refresh()->status);
            $this->assertSame(BookingActor::System, $booking->cancelled_by);
        }
        $this->assertSame(PaymentStatus::Failed, Payment::query()->where('table_booking_id', $first->id)->sole()->status);
        $this->assertSame('T1', $this->book('2026-12-22 19:00')->table_name, 'The table is free again.');
    }

    public function test_reject_and_every_cancel_refund_the_payment(): void
    {
        $this->charge('T1', 100);
        $this->charge('T2', 100);
        $this->charge('T3', 100);
        $rejected = app(RejectTableBookingAction::class)->handle($this->pay($this->book('2026-12-22 12:00')), 'Kitchen closed');
        $byCustomer = app(CancelTableBookingAction::class)->handle($this->pay($this->book('2026-12-22 13:30')));
        $confirmed = app(AcceptTableBookingAction::class)->handle($this->pay($this->book('2026-12-22 19:00')));
        $byRestaurant = app(CancelTableBookingAsStaffAction::class)->handle($confirmed, BookingActor::Provider, 'Private event');
        $byAdmin = app(CancelTableBookingAsStaffAction::class)->handle($this->pay($this->book('2026-12-22 20:30')), BookingActor::Admin, 'Store closed');

        foreach ([$rejected, $byCustomer, $byRestaurant, $byAdmin] as $booking) {
            $payment = Payment::query()->where('table_booking_id', $booking->id)->sole();
            $this->assertSame(PaymentStatus::Refunded, $payment->status, $booking->status->value);
            $this->assertNotNull($payment->gateway_refund_id);
        }
    }

    public function test_a_payment_that_arrives_after_cancelling_is_refunded(): void
    {
        $this->charge('T1', 100);
        $booking = $this->book('2026-12-22 19:00');
        $gatewayOrderId = $this->startPayment($booking);
        app(CancelTableBookingAction::class)->handle($booking);

        $this->pay($booking, $gatewayOrderId);

        $this->assertSame(TableBookingStatus::Cancelled, $booking->refresh()->status);
        $this->assertSame(PaymentStatus::Refunded, Payment::query()->where('table_booking_id', $booking->id)->sole()->status);
    }

    public function test_a_completed_paid_visit_credits_the_restaurant_and_a_new_time_keeps_the_money(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        $booking = $this->pay($this->bookWithFood('2026-12-21 13:30', [$paneer->id => 2]));
        $moved = app(ChangeTableBookingTimeAction::class)->handle($booking, $this->at('2026-12-21 12:00'));
        $this->assertSame([50000, TableBookingStatus::Requested], [$moved->total_paise, $moved->status], 'Food and amount stay.');
        $this->assertCount(1, $moved->dishes);

        $booking = app(AcceptTableBookingAction::class)->handle($moved);
        $this->travelTo($this->at('2026-12-21 12:05'));
        $booking = app(RecordTableVisitAction::class)->handle($booking, TableBookingStatus::Arrived);
        app(RecordTableVisitAction::class)->handle($booking, TableBookingStatus::Completed);

        $entry = SellerLedgerEntry::query()->where('table_booking_id', $booking->id)->sole();
        $this->assertSame([45000, 'order_earning', 'credit'], [$entry->amount_paise, $entry->type->value, $entry->direction->value]);
        $this->assertSame([], app(PayoutRepositoryContract::class)->settleableStoreOptions(), 'Paid out by withdrawal, never by settlement.');
    }

    public function test_an_unpaid_booking_cannot_change_its_time_but_can_be_withdrawn(): void
    {
        $this->charge('T1', 100);
        $booking = $this->book('2026-12-22 19:00');

        $this->refuses('date', fn () => app(ChangeTableBookingTimeAction::class)->handle($booking, $this->at('2026-12-22 20:30')), 'can no longer be changed');
        $this->assertSame(TableBookingStatus::Cancelled, app(CancelTableBookingAction::class)->handle($booking)->status);
    }

    public function test_two_customers_race_for_the_last_table_with_payments(): void
    {
        $this->charge('T3', 300);
        $ravi = $this->person('Ravi');
        $first = $this->book('2026-12-22 19:00', 5);

        $this->refuses('time', fn () => $this->book('2026-12-22 19:00', 5, $ravi), 'not free any more');
        $this->pay($first);
        $this->refuses('time', fn () => $this->book('2026-12-22 19:00', 5, $ravi), 'not free any more');

        $late = $this->book('2026-12-22 20:30', 5, $ravi);
        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();
        app(CancelUnpaidAction::class)->run();

        $this->assertSame(TableBookingStatus::Requested, $first->refresh()->status, 'Paid: kept.');
        $this->assertSame(TableBookingStatus::Cancelled, $late->refresh()->status, 'Unpaid: let go.');
        $this->assertSame('T3', $this->book('2026-12-22 20:30', 5)->table_name);
    }

    private function refuses(string $field, Closure $attempt, ?string $message = null): void
    {
        try {
            $attempt();
            $this->fail("Expected a refusal on {$field}.");
        } catch (TableBookingRefusedException $e) {
            $this->assertSame($field, $e->field, $e->getMessage());
            $message === null ? null : $this->assertStringContainsString($message, $e->getMessage());
        }
    }
}
