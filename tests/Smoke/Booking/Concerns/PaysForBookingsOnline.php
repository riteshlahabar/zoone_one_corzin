<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking\Concerns;

use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Actions\Payment\ConfirmCheckoutPaymentAction;
use App\Actions\Payment\StartCheckoutPaymentAction;
use App\Enums\ServiceLocation;
use App\Models\Booking;
use App\Models\Payment;
use App\Payment\Contracts\PaymentGateway;
use App\Payment\Data\GatewayCallback;
use App\Payment\Gateways\SimulatedGateway;

/** Bookings paid through the simulated gateway. Needs BuildsAServiceProvider and SetsBookingRules. */
trait PaysForBookingsOnline
{
    private function useSimulatedGateway(): void
    {
        config(['payment.driver' => SimulatedGateway::KEY]);
        $this->app->forgetInstance(PaymentGateway::class);
    }

    private function unpaidOnlineBooking(string $time = '09:00'): Booking
    {
        $this->useSimulatedGateway();

        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: $this->tomorrowAt($time),
            payOnline: true,
        ));
    }

    private function paidOnlineBooking(string $time = '09:00'): Booking
    {
        $booking = $this->unpaidOnlineBooking($time);
        $orderId = (string) app(StartCheckoutPaymentAction::class)->forBooking($booking)->first()->gateway_order_id;
        $paid = SimulatedGateway::paymentFor($orderId);
        app(ConfirmCheckoutPaymentAction::class)->fromCheckout(new GatewayCallback($orderId, $paid['payment_id'], $paid['signature']));

        return $booking->refresh();
    }

    /** The gateway that took the money is no longer the one bound, so its refund is refused. */
    private function breakRefunds(): void
    {
        Payment::query()->update(['gateway' => 'razorpay']);
    }
}
