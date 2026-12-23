<?php

declare(strict_types=1);

namespace Tests\Smoke\Payment;

use App\Actions\Payment\CancelUnpaidAction;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Payment\Gateways\SimulatedGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Payment\Livewire\PayNow;
use Modules\Customer\Service\Livewire\BookingCheckout;
use Modules\Customer\Service\Support\BookingDraft;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\PaysForBookingsOnline;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/**
 * Services: Confirm booking opens the payment there and then. Paid goes to
 * the success page; closed goes to the booking, which has Pay now.
 *
 *   php artisan test --filter=DirectBookingPaymentSmokeTest
 */
final class DirectBookingPaymentSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use PaysForBookingsOnline;
    use RefreshDatabase;
    use SetsBookingRules;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('direct-booking');
        $this->useSimulatedGateway();
    }

    public function test_paying_goes_from_the_review_step_to_the_success_page(): void
    {
        $page = $this->confirmBooking(online: true);
        $booking = Booking::query()->sole();
        $page->assertNoRedirect()->assertDispatched('zo-pay-open', fn (string $event, array $sent): bool => $sent['options']['amount'] === (int) $booking->total_paise
            && $sent['back'] === route('customer.booking', ['id' => $booking->id]));
        $this->assertSame(BookingStatus::PendingPayment, $booking->status);

        // The draft is gone by now: pressing again books nothing and breaks nothing.
        $page->call('confirm')->assertNotDispatched('zo-pay-open')->assertHasNoErrors();
        $this->assertSame(1, Booking::query()->count());

        $this->confirm($page)->assertRedirect(route('customer.booking.confirmation', ['id' => $booking->id]));
        $this->assertSame(BookingStatus::AwaitingProvider, $booking->refresh()->status);
    }

    public function test_closing_the_window_goes_to_the_booking_which_can_be_paid_there(): void
    {
        $page = $this->confirmBooking(online: true);
        $booking = Booking::query()->sole();
        $page->call('paymentNotCompleted')->assertRedirect(route('customer.booking', ['id' => $booking->id]));

        $this->get(route('customer.booking', ['id' => $booking->id]))->assertOk()
            ->assertSee(['Payment not completed. Tap Pay now by', 'or the booking is cancelled.'])->assertSeeLivewire(PayNow::class);

        $payNow = Livewire::test(PayNow::class, ['reference' => $booking->reference])->call('pay')->assertDispatched('zo-pay-open');
        $this->confirm($payNow)->assertRedirect(route('customer.booking.confirmation', ['id' => $booking->id]));
        $this->get(route('customer.booking', ['id' => $booking->id]))->assertOk()->assertDontSeeLivewire(PayNow::class);
        $this->get(route('customer.pay', ['reference' => $booking->reference]))->assertRedirect(route('customer.booking', ['id' => $booking->id]));
    }

    public function test_paid_after_the_booking_was_cancelled_is_said_and_refunded(): void
    {
        $page = $this->confirmBooking(online: true);
        $booking = Booking::query()->sole();
        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();
        app(CancelUnpaidAction::class)->run();
        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);

        $this->confirm($page)->assertRedirect(route('customer.booking', ['id' => $booking->id]));
        $this->assertSame(PaymentStatus::Refunded, Payment::query()->sole()->status);
        $this->get(route('customer.booking', ['id' => $booking->id]))
            ->assertSee(['This booking was cancelled before your payment arrived.', 'has been refunded']);
    }

    public function test_paying_after_the_service_still_goes_straight_to_the_success_page(): void
    {
        $page = $this->confirmBooking(online: false);
        $booking = Booking::query()->sole();

        $page->assertNotDispatched('zo-pay-open')->assertRedirect(route('customer.booking.confirmation', ['id' => $booking->id]));
        $this->assertSame(BookingStatus::AwaitingProvider, $booking->status);
    }

    private function confirmBooking(bool $online): Testable
    {
        $this->actingAs($this->customer);
        app(BookingDraft::class)->merge($this->service->id, [
            'package_id' => $this->basic->id, 'location' => 'at_customer', 'address_id' => $this->home->id,
            'starts_at' => $this->tomorrowAt('09:00')->toIso8601String(), 'answers' => [],
        ]);

        $this->get(route('customer.book.review', ['id' => $this->service->id]))->assertOk()->assertSee('zo-pay-open', false);

        return Livewire::test(BookingCheckout::class, ['id' => $this->service->id])
            ->set('payOnline', $online)->call('confirm')->assertHasNoErrors();
    }

    private function confirm(Testable $page): Testable
    {
        $gatewayOrderId = (string) Payment::query()->sole()->gateway_order_id;
        $paid = SimulatedGateway::paymentFor($gatewayOrderId);

        return $page->call('confirmPayment', $gatewayOrderId, $paid['payment_id'], $paid['signature']);
    }
}
