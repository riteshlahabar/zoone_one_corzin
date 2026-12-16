<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\CancelBookingAction;
use App\Actions\Booking\CompleteBookingAction;
use App\Actions\Booking\ConfirmBookingAction;
use App\Actions\Booking\ProposeBookingChangeAction;
use App\Actions\Booking\StartBookingAction;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Booking\Livewire\BookingDetail as AdminBooking;
use Modules\Customer\Service\Livewire\BookingDetail as CustomerBooking;
use Modules\Customer\Service\Livewire\ManageBooking;
use Modules\Seller\Booking\Livewire\BookingDetail as SellerBooking;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\PaysForBookingsOnline;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\Smoke\Concerns\MakesAnAdmin;
use Tests\TestCase;

/**
 * What a cancelled booking's screens say about the money: pay after service,
 * unpaid online, refunded, and a refund that did not go through — for the
 * customer, the provider and the admin.
 *
 *   php artisan test --filter=BookingPaymentWordingSmokeTest
 */
final class BookingPaymentWordingSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use MakesAnAdmin;
    use PaysForBookingsOnline;
    use RefreshDatabase;
    use SetsBookingRules;

    private const TOTAL = 154800;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('booking-money-words');
    }

    public function test_a_pay_after_service_booking_was_not_charged(): void
    {
        $booking = $this->confirmedBooking();

        $this->cancelAsCustomer($booking, 'You have not been charged')
            ->assertSee('Nothing was charged')->assertDontSee('refunded');
        $this->customerPage($booking)->assertSee('Nothing charged')->assertDontSee('refunded');
        $this->providerPage($booking)->assertSee('Nothing was collected')->assertDontSee('Collect after service');
        $this->adminPage($booking)->assertSee('Nothing was collected');
    }

    /** "Next step" on the provider's screen, at every status. */
    public function test_the_next_step_text_is_true_at_every_status(): void
    {
        $later = 'your share reaches your wallet when you complete the job';
        $decline = 'Decline with a reason';

        $booking = $this->paidOnlineBooking();
        $this->providerPage($booking)->assertSee($later)->assertSee($decline);

        $booking = app(ConfirmBookingAction::class)->handle($booking);
        $this->providerPage($booking)->assertSee($later)->assertDontSee($decline);

        $booking = app(StartBookingAction::class)->handle($this->onItsDay($booking));
        $this->providerPage($booking)->assertSee($later)->assertDontSee($decline);

        $booking = app(CompleteBookingAction::class)->handle($booking);
        $this->providerPage($booking)->assertDontSee($later)->assertDontSee($decline)
            ->assertSee('your share was added to your wallet');

        $cancelled = app(CancelBookingAction::class)->handle($this->paidOnlineBooking('13:00'), 'Booked by mistake');
        $this->providerPage($cancelled)->assertDontSee($later)->assertDontSee($decline)
            ->assertSeeInOrder(['Next step', 'was refunded']);
    }

    public function test_a_finished_pay_after_service_booking_does_not_ask_to_decline(): void
    {
        $booking = app(CompleteBookingAction::class)->handle(app(StartBookingAction::class)->handle($this->onItsDay($this->confirmedBooking())));

        $this->providerPage($booking)->assertDontSee('Decline with a reason')
            ->assertSee('commission was taken from your wallet');
    }

    public function test_an_unpaid_online_booking_says_no_payment_was_received(): void
    {
        $booking = $this->unpaidOnlineBooking();

        $this->cancelAsCustomer($booking, 'You have not paid for this booking yet')
            ->assertSee('No online payment was received')->assertDontSee('refunded');
        $this->customerPage($booking)->assertSee('Not paid')->assertDontSee('Awaiting payment');
        $this->adminPage($booking)->assertSee('No online payment was received');
    }

    public function test_a_paid_booking_says_it_was_refunded_and_how_much(): void
    {
        $booking = $this->paidOnlineBooking();

        $this->cancelAsCustomer($booking, 'You paid '.$this->total().' online')
            ->assertDontSee('Nothing was charged')->assertDontSee('Nothing has been charged')
            ->assertSee($this->total().' has been refunded');
        $this->assertSame(PaymentStatus::Refunded, Payment::query()->sole()->status);
        $this->customerPage($booking)->assertSee($this->total().' has been refunded');
        $this->providerPage($booking)->assertSee($this->total().' was refunded')->assertDontSee('Collect after service');
        $this->adminPage($booking)->assertSee($this->total().' was refunded');
    }

    /** The booking is cancelled either way; the customer is not told the money is back. */
    public function test_a_failed_refund_is_reported_and_never_an_error_page(): void
    {
        $booking = $this->paidOnlineBooking();
        $this->breakRefunds();

        $this->cancelAsCustomer($booking, 'You paid')
            ->assertDontSee('Nothing was charged')->assertDontSee('has been refunded')
            ->assertSee($this->total().' has not been refunded yet');
        $this->assertSame(PaymentStatus::Paid, Payment::query()->sole()->status);
        $this->customerPage($booking)->assertSee('Refund pending')->assertSee('has not been refunded yet');
        $this->providerPage($booking)->assertSee('has not been refunded yet');
        $this->adminPage($booking)->assertSee('has not been refunded yet');
    }

    public function test_declining_a_proposal_on_a_paid_booking_tells_the_truth(): void
    {
        $booking = $this->paidOnlineBooking();
        app(ProposeBookingChangeAction::class)->handle($booking, $this->tomorrowAt('13:00'), null, null);

        Livewire::actingAs($this->customer)->test(CustomerBooking::class, ['id' => $booking->id])
            ->assertSee('Cancelling refunds the full amount')
            ->call('answerProposal', 'decline')
            ->assertDontSee('nothing was charged')
            ->assertSee($this->total().' has been refunded');
    }

    public function test_the_provider_and_the_admin_are_told_when_they_cancel(): void
    {
        $this->rules();
        $booking = app(ConfirmBookingAction::class)->handle($this->paidOnlineBooking());
        Livewire::actingAs($this->owner)->test(SellerBooking::class, ['id' => $booking->id])
            ->assertDontSee('Collect after service')
            ->call('startCancel')->assertSee('Cancelling refunds it in full')
            ->set('cancelReason', 'Van broke down')->call('cancelBooking')->assertHasNoErrors();
        $this->assertStringContainsString($this->total().' was refunded', (string) session('success'));

        $declined = $this->paidOnlineBooking('13:00');
        $this->breakRefunds();
        Livewire::actingAs($this->owner)->test(SellerBooking::class, ['id' => $declined->id])
            ->call('move', BookingStatus::Declined->value)
            ->set('reason', 'Fully booked')->call('move', BookingStatus::Declined->value)->assertHasNoErrors();
        $this->assertSame(BookingStatus::Declined, $declined->refresh()->status);
        $this->assertStringContainsString('has not been refunded yet', (string) session('success'));

        $third = $this->paidOnlineBooking('17:00');
        $this->breakRefunds();
        session()->forget(['success', 'error']);
        Livewire::actingAs($this->anAdmin())->test(AdminBooking::class, ['id' => $third->id])
            ->assertSee('Cancelling refunds it in full')
            ->set('reason', 'Provider unavailable')->call('cancel')->assertHasNoErrors();
        $this->assertNull(session('success'));
        $this->assertStringContainsString('has not been refunded yet', (string) session('error'));
    }

    /** A cancelled pay-after-service booking is still cancelled through the action alone. */
    public function test_the_action_survives_a_refused_refund(): void
    {
        $booking = $this->paidOnlineBooking();
        $this->breakRefunds();

        $this->assertSame(BookingStatus::Cancelled, app(CancelBookingAction::class)->handle($booking, 'Booked by mistake')->status);
    }

    private function cancelAsCustomer(Booking $booking, string $before): Testable
    {
        return Livewire::actingAs($this->customer)->test(ManageBooking::class, ['id' => $booking->id])
            ->call('setMode', 'cancel')->assertSee($before)
            ->set('reason', 'Booked by mistake')->call('submit')->assertHasNoErrors();
    }

    private function customerPage(Booking $booking): Testable
    {
        return Livewire::actingAs($this->customer)->test(CustomerBooking::class, ['id' => $booking->id]);
    }

    private function providerPage(Booking $booking): Testable
    {
        return Livewire::actingAs($this->owner)->test(SellerBooking::class, ['id' => $booking->id]);
    }

    private function adminPage(Booking $booking): Testable
    {
        return Livewire::actingAs($this->anAdmin())->test(AdminBooking::class, ['id' => $booking->id]);
    }

    private function total(): string
    {
        return Money::fromPaise(self::TOTAL)->format();
    }
}
