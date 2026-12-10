<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking\Concerns;

use App\Actions\Booking\ConfirmBookingAction;
use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Actions\Booking\SaveBookingRulesAction;
use App\Booking\BookingRules;
use App\Enums\ServiceLocation;
use App\Models\Booking;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/** Helpers for the booking-rules smoke tests. Needs BuildsAServiceProvider. */
trait SetsBookingRules
{
    private function rules(int $cancel = 2, int $reschedule = 2, int $max = 2, bool $providerCancel = true): void
    {
        app(SaveBookingRulesAction::class)->handle($this->store->id, new BookingRules($cancel, $reschedule, $max, $providerCancel));
    }

    private function confirmedBooking(string $time = '09:00'): Booking
    {
        $booking = app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: $this->tomorrowAt($time),
        ));

        return app(ConfirmBookingAction::class)->handle($booking);
    }

    private function tomorrowAt(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse(IstDate::today()->addDay()->format('Y-m-d').' '.$time, IstDate::TIMEZONE);
    }

    /** Freeze "now" at N minutes before the booking starts (UTC instant). */
    private function minutesBefore(Booking $booking, int $minutes): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::instance($booking->starts_at)->utc()->subMinutes($minutes));
    }
}
