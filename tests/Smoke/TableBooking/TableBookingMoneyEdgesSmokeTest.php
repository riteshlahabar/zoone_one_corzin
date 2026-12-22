<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\TableBooking\AcceptTableBookingAction;
use App\Actions\TableBooking\CancelTableBookingAsStaffAction;
use App\Actions\TableBooking\RecordTableVisitAction;
use App\Actions\TableBooking\RejectTableBookingAction;
use App\Enums\BookingActor;
use App\Enums\PaymentStatus;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;
use App\Models\Payment;
use App\Models\SellerLedgerEntry;
use App\TableBooking\TableBookingBill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\TableBooking\Livewire\TableBookingPage;
use Modules\Seller\TableBooking\Livewire\TableBookingDetail as SellerDetail;
use Modules\Seller\TableBooking\Livewire\TableBookingQueue;
use Tests\TestCase;

/**
 * Where the money of a table booking ends up when nobody answers, nobody
 * comes, or a dish runs short, and how each screen words it.
 *
 *   php artisan test --filter=TableBookingMoneyEdgesSmokeTest
 */
final class TableBookingMoneyEdgesSmokeTest extends TestCase
{
    use PaysForTables, RefreshDatabase, SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRestaurant();
        $this->useSimulatedGateway();
    }

    public function test_a_paid_request_left_unanswered_is_refunded_once_its_time_comes(): void
    {
        $this->charge('T1', 100);
        $waiting = $this->pay($this->book('2026-12-21 12:00'));
        $later = $this->pay($this->book('2026-12-21 19:00'));
        $this->artisan('table-bookings:refund-expired')->expectsOutput('0 expired table booking(s) refunded.');

        $this->travelTo($this->at('2026-12-21 12:01'));
        $this->artisan('table-bookings:refund-expired')->expectsOutput('1 expired table booking(s) refunded.');
        $this->artisan('table-bookings:refund-expired')->expectsOutput('0 expired table booking(s) refunded.');

        $this->assertSame(TableBookingStatus::Expired, $waiting->refresh()->current_status);
        $this->assertSame(PaymentStatus::Refunded, Payment::query()->where('table_booking_id', $waiting->id)->sole()->status);
        $this->assertSame(PaymentStatus::Paid, Payment::query()->where('table_booking_id', $later->id)->sole()->status, 'Not its time yet.');
        $this->assertStringStartsWith('Refunded ₹100.00', TableBookingBill::of($waiting->load('payments'))->forCustomer());
    }

    public function test_a_no_show_keeps_the_payment_for_the_restaurant(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        $booking = app(AcceptTableBookingAction::class)->handle($this->pay($this->bookWithFood('2026-12-21 12:00', [$paneer->id => 2])));
        $this->travelTo($this->at('2026-12-21 12:30'));
        app(RecordTableVisitAction::class)->handle($booking, TableBookingStatus::NoShow);

        $this->assertSame(PaymentStatus::Paid, Payment::query()->where('table_booking_id', $booking->id)->sole()->status);
        $entry = SellerLedgerEntry::query()->where('table_booking_id', $booking->id)->sole();
        $this->assertSame([45000, 'credit'], [$entry->amount_paise, $entry->direction->value], '₹500 less 10% commission.');
    }

    public function test_a_counted_dish_cannot_be_ordered_beyond_what_is_left(): void
    {
        $biryani = $this->dish('Biryani', 300, ['stock_qty' => 2]);

        try {
            $this->bookWithFood('2026-12-21 19:00', [$biryani->id => 3]);
            $this->fail('Expected a refusal.');
        } catch (TableBookingRefusedException $e) {
            $this->assertSame(['dishes', 'Only 2 of “Biryani · 1 plate” left. Order fewer plates.'], [$e->field, $e->getMessage()]);
        }

        $this->assertSame(60000, $this->bookWithFood('2026-12-21 19:00', [$biryani->id => 2])->total_paise);
    }

    public function test_the_screens_say_where_the_money_stands(): void
    {
        $this->charge('T1', 100);
        $rejected = $this->pay($this->book('2026-12-21 12:00'));
        $unpaid = app(CancelTableBookingAsStaffAction::class)->handle($this->book('2026-12-21 13:30'), BookingActor::Admin, 'Testing an unpaid stop');

        Livewire::actingAs($this->owner)->test(SellerDetail::class, ['id' => $rejected->id])
            ->call('move', TableBookingStatus::Rejected->value)
            ->assertSee('The customer paid ₹100.00 online. It is refunded in full.');
        app(RejectTableBookingAction::class)->handle($rejected, 'Kitchen closed');

        Livewire::test(TableBookingQueue::class)->set('filters.status', '')
            ->assertSee(['Table only – ₹100.00 charge refunded', 'Table only – ₹100.00 charge not paid'])
            ->assertDontSee('Awaiting payment');
        Livewire::actingAs($this->diner)->test(TableBookingPage::class, ['id' => $unpaid->id])->assertSee('Not paid. Nothing was charged.');
        Livewire::test(TableBookingPage::class, ['id' => $rejected->id])->assertSee('Refunded ₹100.00 to your original payment method');
    }
}
