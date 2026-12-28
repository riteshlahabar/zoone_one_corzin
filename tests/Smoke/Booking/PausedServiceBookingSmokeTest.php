<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\RequestRescheduleAction;
use App\Actions\Booking\SendEnquiryAction;
use App\Booking\ServiceBundler;
use App\Enums\BookingStatus;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Review;
use App\Payment\Gateways\SimulatedGateway;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Engagement\Livewire\ReviewsRatings;
use Modules\Customer\Payment\Livewire\PayNow;
use Modules\Customer\Service\Livewire\BookingCheckout;
use Modules\Customer\Service\Livewire\BookingDetail as CustomerBookingDetail;
use Modules\Customer\Service\Livewire\BookingForm;
use Modules\Customer\Service\Livewire\BookingSlot;
use Modules\Customer\Service\Livewire\ManageBooking;
use Modules\Customer\Service\Livewire\ServiceDetail;
use Modules\Customer\Service\Support\BookingDraft;
use Modules\Customer\Shell\SignIn\ContinueAfterSignIn;
use Modules\Seller\Booking\Livewire\BookingDetail as SellerBookingDetail;
use Modules\Seller\Booking\Livewire\EnquiryReply;
use Modules\Seller\Catalog\Livewire\ServiceList;
use Tests\Smoke\Booking\Concerns\BooksSeveralServices;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\PaysForBookingsOnline;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/**
 * "Taking bookings" switched off while its packages are still available: no
 * new booking starts or is placed, whatever step the customer had reached,
 * and every booking made before goes on to its end.
 *
 *   php artisan test --filter=PausedServiceBookingSmokeTest
 */
final class PausedServiceBookingSmokeTest extends TestCase
{
    use BooksSeveralServices;
    use BuildsAServiceProvider;
    use PaysForBookingsOnline;
    use RefreshDatabase;
    use SetsBookingRules;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('paused-booking');
        $this->buildSofaCleaning();
    }

    public function test_the_server_refuses_to_place_it_alone_or_with_others(): void
    {
        $this->takingBookings($this->service, false);
        $this->assertRefused('This package can no longer be booked.', fn () => $this->bookTogether([]));
        $this->assertRefused('This package can no longer be booked.', fn () => $this->bookTogether([$this->withSofa()]));
        $this->takingBookings($this->service, true);

        $this->takingBookings($this->sofa, false);
        $this->assertRefused(ServiceBundler::GONE, fn () => $this->bookTogether([$this->withSofa()]));
        $this->assertSame(0, Booking::query()->count());

        $this->bookTogether([]);
        $this->takingBookings($this->sofa, true);
        $this->assertTrue($this->bookTogether([$this->withSofa()], '13:00')->hasSeveralServices());
    }

    public function test_switched_off_at_any_step_the_booking_stops_there(): void
    {
        $steps = [
            fn () => $this->servicePage()->set('date', $this->tomorrow())->call('selectSlot', '09:00'),
            fn () => Livewire::test(BookingForm::class, ['id' => $this->service->id]),
            fn () => Livewire::test(BookingSlot::class, ['id' => $this->service->id]),
            fn () => Livewire::test(BookingCheckout::class, ['id' => $this->service->id]),
        ];

        foreach (['bookNow', 'continue', 'continue', 'confirm'] as $i => $press) {
            $this->actingAs($this->customer);
            $screen = $steps[$i]();
            $this->takingBookings($this->service, false);
            $this->actingAs($this->customer);
            $screen->call($press)->assertNotFound();
            $this->assertSame(0, Booking::query()->count());

            // On again: the same step goes through, with the choices kept.
            $this->takingBookings($this->service, true);
            $this->actingAs($this->customer);
            $steps[$i]()->call($press)->assertHasNoErrors()->assertRedirect();
        }

        $this->assertSame(1, Booking::query()->count());
    }

    public function test_a_paused_one_is_not_offered_or_accepted_beside_an_open_one(): void
    {
        $this->takingBookings($this->sofa, false);
        $this->actingAs($this->customer);

        Livewire::test(BookingForm::class, ['id' => $this->service->id])->assertDontSee('Sofa Cleaning')
            ->set('moreServices', [$this->sofa->id])->assertHasErrors('moreServices')->assertSet('moreServices', []);
    }

    public function test_an_extra_paused_midway_is_named_and_the_rest_can_be_booked(): void
    {
        $this->actingAs($this->customer);
        Livewire::test(BookingForm::class, ['id' => $this->service->id])->set('moreServices', [$this->sofa->id])->call('continue');
        Livewire::test(BookingSlot::class, ['id' => $this->service->id])->set('date', $this->tomorrow())->set('time', '09:00')->call('continue')->assertHasNoErrors();
        $this->takingBookings($this->sofa, false);
        $this->actingAs($this->customer);

        Livewire::test(BookingCheckout::class, ['id' => $this->service->id])->assertSee('“Sofa Cleaning” can no longer be booked together')
            ->call('confirm')->assertHasErrors('moreServices');
        $this->assertSame(0, Booking::query()->count());

        Livewire::test(BookingForm::class, ['id' => $this->service->id])->assertSee('“Sofa Cleaning” was removed.')->call('continue')->assertHasNoErrors();
        Livewire::test(BookingCheckout::class, ['id' => $this->service->id])->call('confirm')->assertHasNoErrors();
        $this->assertFalse(Booking::query()->sole()->hasSeveralServices());
    }

    public function test_a_booking_held_through_sign_in_is_told_it_is_gone(): void
    {
        $this->servicePage()->set('date', $this->tomorrow())->call('selectSlot', '09:00')->call('bookNow')->assertRedirect(route('customer.login'));
        $this->service->forceFill(['is_in_stock' => false])->save();

        Livewire::test(LoginRegister::class)->set('via', 'email')->set('email', $this->customer->email)->set('password', 'password')
            ->call('signIn')->assertRedirect(route('customer.services'));
        $this->assertSame('That service is no longer available. Please choose another.', session(ContinueAfterSignIn::NOTICE)['message']);
        $this->assertSame([], app(BookingDraft::class)->get($this->service->id));
    }

    public function test_no_new_question_but_one_already_asked_is_answered(): void
    {
        $asked = app(SendEnquiryAction::class)->handle($this->customer->id, $this->service->id, 'Do you bring a vacuum?');
        $this->takingBookings($this->service, false);
        $this->assertRefused('This service is no longer available.', fn () => app(SendEnquiryAction::class)->handle($this->customer->id, $this->service->id, 'And now?'));

        Livewire::actingAs($this->owner)->test(EnquiryReply::class, ['id' => $asked->id])->set('reply', 'Yes, we do.')->call('send')->assertHasNoErrors();
        $this->assertSame('Yes, we do.', Enquiry::query()->sole()->reply);
    }

    /** Accepted, moved to another time, done and reviewed, all while the service is off. */
    public function test_a_booking_made_before_goes_on_to_its_end(): void
    {
        $booking = $this->bookTogether([$this->withSofa()]);
        $this->takingBookings($this->service, false);
        $this->takingBookings($this->sofa, false);
        $this->customerSees($booking);

        $this->sellerScreen($booking)->assertSee('Deep Home Cleaning')->call('move', BookingStatus::Confirmed->value);
        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);

        Livewire::actingAs($this->customer)->test(ManageBooking::class, ['id' => $booking->id])
            ->set('newDate', $this->tomorrow())->set('newTime', '13:00')->set('reason', 'Need a different time slot')
            ->call('submit')->assertHasNoErrors();
        $this->sellerScreen($booking)->call('approveReschedule');
        $this->assertTrue($this->tomorrowAt('13:00')->equalTo($booking->refresh()->starts_at));

        $this->onItsDay($booking);
        $this->sellerScreen($booking)->call('move', BookingStatus::InProgress->value)->call('move', BookingStatus::Completed->value);
        $this->assertSame(BookingStatus::Completed, $booking->refresh()->status);
        $this->customerSees($booking);

        Livewire::actingAs($this->customer)->test(ReviewsRatings::class)->call('startBookingReview', $booking->id)
            ->set('rating', 5)->set('body', 'The kitchen has never looked better.')->call('saveReview')->assertHasNoErrors();
        $this->assertSame((int) $this->service->id, (int) Review::query()->sole()->item_id);
    }

    public function test_a_price_proposed_after_it_is_off_can_be_accepted(): void
    {
        $booking = $this->bookTogether([]);
        $this->takingBookings($this->service, false);

        $this->sellerScreen($booking)->set('proposedPrice', '1600')->call('propose')->assertHasNoErrors();
        $this->assertSame(BookingStatus::AwaitingCustomer, $booking->refresh()->status);
        Livewire::actingAs($this->customer)->test(CustomerBookingDetail::class, ['id' => $booking->id])->call('answerProposal', 'accept');

        $this->assertSame([BookingStatus::Confirmed, 160000], [$booking->refresh()->status, (int) $booking->price_paise]);
    }

    /** Off while the payment window is open, and off before Pay now is pressed on the booking's page. */
    public function test_a_booking_waiting_for_its_online_payment_is_paid(): void
    {
        $this->useSimulatedGateway();
        $this->draftAtReview();
        $checkout = Livewire::test(BookingCheckout::class, ['id' => $this->service->id])->set('payOnline', true)->call('confirm')->assertDispatched('zo-pay-open');
        $later = $this->unpaidOnlineBooking('13:00');
        $this->takingBookings($this->service, false);
        $this->customerSees($later);

        $payNow = Livewire::test(PayNow::class, ['reference' => $later->reference])->call('pay')->assertDispatched('zo-pay-open');

        foreach ([[$checkout, Booking::query()->oldest('id')->firstOrFail()], [$payNow, $later]] as [$screen, $booking]) {
            $orderId = (string) Payment::query()->where('booking_id', $booking->id)->sole()->gateway_order_id;
            $paid = SimulatedGateway::paymentFor($orderId);
            $screen->call('confirmPayment', $orderId, $paid['payment_id'], $paid['signature'])
                ->assertRedirect(route('customer.booking.confirmation', ['id' => $booking->id]));
            $this->assertSame(BookingStatus::AwaitingProvider, $booking->refresh()->status);
        }
    }

    public function test_the_customer_can_cancel_and_a_waiting_time_can_be_declined(): void
    {
        $booking = $this->confirmedBooking();
        app(RequestRescheduleAction::class)->handle($booking, $this->tomorrowAt('17:00'), 'Personal schedule changed');
        $this->takingBookings($this->service, false);

        $this->sellerScreen($booking)->assertSee('This time is still free.')->call('declineReschedule');
        Livewire::actingAs($this->customer)->test(ManageBooking::class, ['id' => $booking->id])->call('setMode', 'cancel')
            ->set('reason', 'Booked by mistake')->call('submit')->assertHasNoErrors();
        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);
    }

    /** The seller's own row button on the services list. Its packages keep their own switch. */
    private function takingBookings(Item $service, bool $taking): void
    {
        if ($service->refresh()->is_in_stock !== $taking) {
            Livewire::actingAs($this->owner)->test(ServiceList::class)->call('rowAction', 'stock', $service->id);
        }

        $this->assertSame($taking, $service->refresh()->is_in_stock);
        $this->assertTrue($service->packages()->where('is_in_stock', true)->exists());
        auth()->logout();
    }

    private function assertRefused(string $message, callable $attempt): void
    {
        try {
            $attempt();
        } catch (BookingBlockedException $e) {
            $this->assertSame($message, $e->getMessage());

            return;
        }

        $this->fail('Expected: '.$message);
    }

    private function customerSees(Booking $booking): void
    {
        $this->actingAs($this->customer)->get(route('customer.bookings'))->assertOk()->assertSee($booking->reference);

        foreach (['customer.booking', 'customer.booking.confirmation', 'customer.booking.tracking', 'customer.booking.manage'] as $page) {
            $this->get(route($page, ['id' => $booking->id]))->assertOk()->assertSee('Deep Home Cleaning');
        }
    }

    /** Everything chosen: package, place, address and time. */
    private function draftAtReview(): void
    {
        $this->actingAs($this->customer);
        app(BookingDraft::class)->merge($this->service->id, [
            'package_id' => $this->basic->id, 'location' => 'at_customer', 'address_id' => $this->home->id,
            'starts_at' => $this->tomorrowAt('09:00')->toIso8601String(), 'answers' => [],
        ]);
    }

    private function sellerScreen(Booking $booking): Testable
    {
        return Livewire::actingAs($this->owner)->test(SellerBookingDetail::class, ['id' => $booking->id]);
    }

    private function servicePage(): Testable
    {
        return Livewire::test(ServiceDetail::class, ['id' => $this->service->id]);
    }

    private function tomorrow(): string
    {
        return IstDate::today()->addDay()->format('Y-m-d');
    }
}
