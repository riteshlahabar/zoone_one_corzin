<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\AnswerBookingProposalAction;
use App\Actions\Booking\ProposeBookingChangeAction;
use App\Actions\Payment\ConfirmCheckoutPaymentAction;
use App\Actions\Payment\StartCheckoutPaymentAction;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServicePriceType;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Service\Livewire\BookingDetail as CustomerBooking;
use Modules\Seller\Booking\Livewire\BookingDetail as SellerBooking;
use Tests\Smoke\Booking\Concerns\AgreesAPrice;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\PaysForBookingsOnline;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/**
 * Owner's decision, 16-12-2026: a booking already paid for online keeps its
 * price. The provider may only propose a new time.
 *
 *   php artisan test --filter=PaidBookingPriceSmokeTest
 */
final class PaidBookingPriceSmokeTest extends TestCase
{
    use AgreesAPrice;
    use BuildsAServiceProvider;
    use PaysForBookingsOnline;
    use RefreshDatabase;
    use SetsBookingRules;

    private const WHY = 'The customer has already paid online, so the price cannot be changed. You can propose a new time.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(IstDate::today()->setDate(2026, 12, 16)->setTime(10, 0));
        $this->buildServiceProvider('paid-price');
    }

    public function test_a_new_price_is_refused_with_or_without_a_new_time(): void
    {
        $booking = $this->bookAt(49900, online: true);

        foreach ([null, '13:00'] as $time) {
            $this->assertPriceRefused($booking, $time);
        }

        $booking->refresh();
        $this->assertSame([BookingStatus::AwaitingProvider, null, null], [$booking->status, $booking->proposed_price_paise, $booking->proposed_starts_at]);
        $this->assertFalse($booking->events()->where('kind', BookingEventKind::ChangeProposed->value)->exists());
    }

    public function test_a_new_time_is_still_agreed_and_changes_no_money(): void
    {
        $booking = $this->bookAt(49900, online: true);
        $before = $this->money3($booking);

        // The same price typed again is not a change.
        $agreed = $this->agree($booking, 49900, '13:00');

        $this->assertSame([BookingStatus::Confirmed, $before], [$agreed->status, $this->money3($agreed)]);
        $this->assertTrue($this->tomorrowAt('13:00')->equalTo($agreed->starts_at));
        $this->assertSame(PaymentStatus::Paid, Payment::query()->sole()->status);
    }

    public function test_the_provider_is_not_offered_the_price_and_is_told_why(): void
    {
        $paid = $this->bookAt(49900, online: true);
        $this->providerPage($paid)->assertSee(self::WHY)->assertDontSeeHtml('id="proposedPrice"')->assertSeeHtml('id="proposedDate"')
            ->assertDontSee('a revised price or both')
            ->set('proposedDate', $this->tomorrowAt('13:00')->format('Y-m-d'))->set('proposedTime', '13:00')->call('propose')->assertHasNoErrors();
        $this->assertSame(BookingStatus::AwaitingCustomer, $paid->refresh()->status);
        $this->providerPage($paid)->assertSee(self::WHY)->assertDontSeeHtml('id="proposedPrice"');

        $later = $this->bookAt(49900, time: '17:00');
        $this->providerPage($later)->assertDontSee(self::WHY)->assertSeeHtml('id="proposedPrice"')
            ->set('proposedPrice', '2000')->call('propose')->assertHasNoErrors();
        $this->assertSame(200000, (int) $later->refresh()->proposed_price_paise);
    }

    public function test_a_tampered_request_cannot_send_a_price(): void
    {
        $booking = $this->bookAt(49900, online: true);

        $this->providerPage($booking)->set('proposedPrice', '2000')
            ->set('proposedDate', $this->tomorrowAt('13:00')->format('Y-m-d'))->set('proposedTime', '13:00')
            ->call('propose')->assertHasErrors('proposedPrice')->assertSee(self::WHY)->assertNoRedirect();

        $this->assertSame([BookingStatus::AwaitingProvider, null], [$booking->refresh()->status, $booking->proposed_price_paise]);
    }

    /** Proposals sent before the decision: the row is kept, the price is not applied. */
    public function test_an_old_price_and_time_proposal_is_accepted_at_the_paid_price(): void
    {
        $booking = $this->oldProposal($this->bookAt(49900, online: true), '13:00');
        $before = $this->money3($booking);
        $proposed = Money::fromPaise(200000)->format();

        $this->providerPage($booking)->assertDontSee($proposed)->assertSee('01:00 PM');
        $this->customerPage($booking)->assertDontSee($proposed)->assertSee('The price stays the same')
            ->call('answerProposal', 'accept')->assertSee('Your booking is confirmed')->assertSee('The price stays the same');

        $booking->refresh();
        $this->assertSame([BookingStatus::Confirmed, 49900, $before], [$booking->status, (int) $booking->price_paise, $this->money3($booking)]);
        $this->assertTrue($this->tomorrowAt('13:00')->equalTo($booking->starts_at));
        $this->assertNull($booking->proposed_price_paise);
        $this->assertStringContainsString($proposed.' was not applied', (string) $booking->events()->where('kind', BookingEventKind::ProposalAccepted->value)->sole()->note);
    }

    public function test_an_old_price_only_proposal_keeps_the_booked_time_and_the_paid_price(): void
    {
        $booking = $this->oldProposal($this->bookAt(49900, online: true), null);
        $before = $this->money3($booking);

        $this->providerPage($booking)->assertSee('Your earlier price no longer applies');
        $this->customerPage($booking)->assertSee('Accept to keep your booked time')->call('answerProposal', 'accept');

        $booking->refresh();
        $this->assertSame([BookingStatus::Confirmed, $before], [$booking->status, $this->money3($booking)]);
        $this->assertTrue($this->tomorrowAt('09:00')->equalTo($booking->starts_at));
    }

    public function test_an_old_price_proposal_can_be_declined_with_a_full_refund(): void
    {
        $booking = $this->oldProposal($this->bookAt(49900, online: true), '13:00');

        $this->customerPage($booking)->call('answerProposal', 'decline')->assertSee('has been refunded');

        $payment = Payment::query()->sole();
        $this->assertSame([BookingStatus::Cancelled, PaymentStatus::Refunded, 54900], [$booking->refresh()->status, $payment->status, (int) $payment->amount_paise]);
    }

    /** A waiting price never meets a captured payment: the money goes back, or the price stays. */
    public function test_a_payment_captured_while_a_price_waits_is_never_short(): void
    {
        $booking = $this->waitingWithAnOpenPayment('09:00');
        $this->capture($booking);
        $this->assertSame(PaymentStatus::Refunded, $this->paymentOf($booking)->status);
        $agreed = app(AnswerBookingProposalAction::class)->accept($booking);
        $this->assertSame(200000, (int) $agreed->price_paise);

        // The refund is refused, so the payment is still held.
        $booking = $this->waitingWithAnOpenPayment('13:00');
        $this->breakRefunds();
        $this->capture($booking);
        $this->assertSame(PaymentStatus::Paid, $this->paymentOf($booking)->status);
        $agreed = app(AnswerBookingProposalAction::class)->accept($booking);
        $this->assertSame([49900, 54900], [(int) $agreed->price_paise, (int) $agreed->total_paise]);
        $this->assertPriceRefused($this->oldProposal($agreed, null), null);
    }

    public function test_a_booking_still_being_paid_gets_no_proposal_at_all(): void
    {
        $booking = $this->unpaidOnlineBooking();
        app(StartCheckoutPaymentAction::class)->forBooking($booking);

        foreach ([[null, 200000], ['13:00', null]] as [$time, $price]) {
            try {
                $this->agree($booking, $price, $time);
                $this->fail('Not paid yet: the provider has not been given this booking.');
            } catch (BookingBlockedException $e) {
                $this->assertStringContainsString('not confirmed yet', $e->getMessage());
            }
        }
        $this->providerPage($booking)->assertDontSeeHtml('id="proposedDate"');
        $this->assertSame(BookingStatus::PendingPayment, $booking->refresh()->status);
    }

    /** The service moved to quotations after this booking was paid at its listed price. */
    public function test_a_paid_booking_is_not_treated_as_a_quotation(): void
    {
        $booking = $this->bookAt(49900, online: true);
        $this->service->forceFill(['price_type' => ServicePriceType::Quotation->value])->save();

        $this->providerPage($booking)->assertSee('Propose a change')->assertDontSee('Send quotation')->assertSee(self::WHY);
        $agreed = $this->agree($booking->fresh(), null, '13:00');
        $this->assertSame([BookingStatus::Confirmed, 49900], [$agreed->status, (int) $agreed->price_paise]);
    }

    /** Two tabs: what was loaded before the other side acted is read again under the lock. */
    public function test_a_stale_copy_cannot_propose_or_accept(): void
    {
        $booking = $this->bookAt(49900);
        $staleProvider = $booking->fresh();
        $proposed = app(ProposeBookingChangeAction::class)->handle($booking, null, Money::fromPaise(60000), null);
        $staleCustomer = $proposed->fresh();
        app(AnswerBookingProposalAction::class)->accept($proposed);

        foreach ([
            fn () => app(ProposeBookingChangeAction::class)->handle($staleProvider, null, Money::fromPaise(200000), null),
            fn () => app(AnswerBookingProposalAction::class)->accept($staleCustomer),
        ] as $late) {
            try {
                $late();
                $this->fail('The booking is already confirmed.');
            } catch (BookingBlockedException) {
            }
        }
        $this->assertSame([BookingStatus::Confirmed, 60000], [$booking->refresh()->status, (int) $booking->price_paise]);
    }

    private function assertPriceRefused(Booking $booking, ?string $time): void
    {
        try {
            $this->agree($booking, 200000, $time);
            $this->fail('The price of a paid booking was changed.');
        } catch (BookingBlockedException $e) {
            $this->assertSame([self::WHY, 'proposed_price'], [$e->getMessage(), $e->field]);
        }
    }

    /** As the provider's screen stored it before 16-12-2026. */
    private function oldProposal(Booking $booking, ?string $time): Booking
    {
        $booking->forceFill([
            'status' => BookingStatus::AwaitingCustomer->value, 'proposed_price_paise' => 200000,
            'proposed_starts_at' => $time === null ? null : $this->tomorrowAt($time),
        ])->save();

        return $booking->refresh();
    }

    private function waitingWithAnOpenPayment(string $time): Booking
    {
        $this->basic->forceFill(['price_paise' => 49900])->save();
        $this->service->forceFill(['visit_fee_paise' => 5000])->save();
        $booking = $this->unpaidOnlineBooking($time);
        app(StartCheckoutPaymentAction::class)->forBooking($booking);

        return $this->oldProposal($booking, null);
    }

    private function capture(Booking $booking): void
    {
        app(ConfirmCheckoutPaymentAction::class)->fromGateway((string) $this->paymentOf($booking)->gateway_order_id, 'pay_late_'.$booking->id, 54900);
    }

    private function paymentOf(Booking $booking): Payment
    {
        return Payment::query()->where('booking_id', $booking->id)->sole();
    }

    private function providerPage(Booking $booking): Testable
    {
        return Livewire::actingAs($this->owner)->test(SellerBooking::class, ['id' => $booking->id]);
    }

    private function customerPage(Booking $booking): Testable
    {
        return Livewire::actingAs($this->customer)->test(CustomerBooking::class, ['id' => $booking->id]);
    }
}
