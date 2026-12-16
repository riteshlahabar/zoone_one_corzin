<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking\Concerns;

use App\Actions\Booking\AnswerBookingProposalAction;
use App\Actions\Booking\CompleteBookingAction;
use App\Actions\Booking\ConfirmBookingAction;
use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Actions\Booking\ProposeBookingChangeAction;
use App\Actions\Booking\StartBookingAction;
use App\Enums\ServiceLocation;
use App\Enums\ServicePriceType;
use App\Models\Booking;
use App\Support\Money;

/**
 * A ₹499 booking (₹50 visit fee) whose price the provider and the customer
 * then agree anew, through the real actions. Needs BuildsAServiceProvider,
 * PaysForBookingsOnline and SetsBookingRules.
 */
trait AgreesAPrice
{
    private function bookAt(int $pricePaise, bool $online = false, ?string $coupon = null, string $time = '09:00'): Booking
    {
        $this->basic->forceFill(['price_paise' => $pricePaise])->save();
        $this->service->forceFill(['visit_fee_paise' => 5000])->save();

        if ($online) {
            return $this->paidOnlineBooking($time);
        }

        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: $this->tomorrowAt($time),
            couponCode: $coupon,
        ));
    }

    /** A request with no price: the provider quotes it. */
    private function requestQuotation(): Booking
    {
        $this->service->forceFill(['price_type' => ServicePriceType::Quotation->value])->save();

        return $this->bookAt(0);
    }

    private function agree(Booking $booking, ?int $pricePaise, ?string $time = null): Booking
    {
        $proposed = app(ProposeBookingChangeAction::class)->handle(
            $booking,
            $time === null ? null : $this->tomorrowAt($time),
            $pricePaise === null ? null : Money::fromPaise($pricePaise),
            null,
        );

        return app(AnswerBookingProposalAction::class)->accept($proposed);
    }

    private function complete(Booking $booking): Booking
    {
        return app(CompleteBookingAction::class)->handle(app(StartBookingAction::class)->handle($this->onItsDay($booking)));
    }

    private function confirmAndComplete(Booking $booking): Booking
    {
        return $this->complete(app(ConfirmBookingAction::class)->handle($booking));
    }

    /** @return array{0: int, 1: int, 2: int} total, commission, payout */
    private function money3(Booking $booking): array
    {
        return [(int) $booking->total_paise, (int) $booking->commission_paise, (int) $booking->seller_payout_paise];
    }
}
