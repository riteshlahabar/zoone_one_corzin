<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\Booking\AdminCancelBookingAction;
use App\Actions\Booking\ApproveRescheduleAction;
use App\Actions\Booking\CancelBookingAction;
use App\Actions\Booking\ConfirmBookingAction;
use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\DeclineBookingAction;
use App\Actions\Booking\PlaceBookingAction;
use App\Actions\Booking\RequestRescheduleAction;
use App\Actions\Payment\CancelUnpaidAction;
use App\Enums\ServiceLocation;
use App\Models\Booking;
use App\Models\WhatsAppMessage;
use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\Support\IstDate;
use App\WhatsApp\Messages\MessageType;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\PaysForBookingsOnline;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * Booking events queue the right WhatsApp message for the right person.
 * Online bookings are announced only once paid.
 *
 *   php artisan test --filter=WhatsAppBookingMessagesSmokeTest
 */
final class WhatsAppBookingMessagesSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use FakesWhatsAppEngine;
    use PaysForBookingsOnline;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        $this->buildServiceProvider('wa-booking');
    }

    public function test_a_pay_later_booking_tells_both_sides_with_date_and_time(): void
    {
        $booking = $this->place('09:00');

        $this->assertSame(['booking_received', 'seller_new_booking'], $this->queuedTypes());
        $customer = WhatsAppMessage::query()->where('audience', 'customer')->sole();
        $this->assertSame('919811122233', $customer->phone);
        $this->assertStringContainsString($booking->reference, $customer->body);
        $this->assertStringContainsString(IstDate::date($booking->starts_at), $customer->body);
        $this->assertStringContainsString('09:00 AM', $customer->body);
        $this->assertStringContainsString('/bookings/'.$booking->id, $customer->body);
    }

    public function test_confirm_reschedule_and_customer_cancel(): void
    {
        $booking = app(ConfirmBookingAction::class)->handle($this->place('09:00'));
        $booking = app(RequestRescheduleAction::class)->handle($booking, $this->tomorrowAt('13:00'), 'Not at home');
        $booking = app(ApproveRescheduleAction::class)->handle($booking);
        app(CancelBookingAction::class)->handle($booking, 'Changed my mind');

        $this->assertSame([
            'booking_received', 'seller_new_booking', 'booking_confirmed',
            'seller_reschedule_request', 'booking_reschedule_approved', 'seller_booking_cancelled',
        ], $this->queuedTypes());

        $request = WhatsAppMessage::query()->where('message_type', 'seller_reschedule_request')->sole();
        $this->assertStringContainsString('01:00 PM', $request->body);
        $this->assertStringContainsString('Not at home', $request->body);
        $this->assertStringContainsString('01:00 PM', WhatsAppMessage::query()->where('message_type', 'booking_reschedule_approved')->sole()->body);
    }

    public function test_decline_and_admin_cancel_reach_the_customer(): void
    {
        app(DeclineBookingAction::class)->handle($this->place('09:00'), 'Fully booked');
        $this->assertStringContainsString('Fully booked', WhatsAppMessage::query()->where('message_type', 'booking_declined')->sole()->body);

        app(AdminCancelBookingAction::class)->handle($this->place('13:00'), 'Provider unavailable');
        $this->assertSame(1, WhatsAppMessage::query()->where('message_type', 'booking_cancelled')->count());
        $this->assertSame(1, WhatsAppMessage::query()->where('message_type', 'seller_booking_cancelled')->count());
    }

    public function test_an_online_booking_is_announced_only_once_paid(): void
    {
        $this->unpaidOnlineBooking('09:00');
        $this->assertSame([], $this->queuedTypes(), 'nothing while unpaid');

        $this->paidOnlineBooking('13:00');
        $this->assertSame(['booking_received', 'seller_new_booking'], $this->queuedTypes());
    }

    public function test_an_unpaid_booking_cancelled_by_the_sweep_sends_nothing(): void
    {
        $this->unpaidOnlineBooking('09:00');
        CarbonImmutable::setTestNow(IstDate::now()->addHour());

        app(CancelUnpaidAction::class)->run();

        $this->assertSame(0, Booking::query()->where('status', 'pending_payment')->count());
        $this->assertSame([], $this->queuedTypes());
        CarbonImmutable::setTestNow();
    }

    /** Texts an admin saved before the fields got clear names. */
    public function test_a_text_saved_with_the_old_names_sends_the_same(): void
    {
        $settings = app(WhatsAppMessageSettingRepositoryContract::class);
        $settings->save(MessageType::BookingReceived, true, 'Hi {name}, {shop}: {booking_no}, {service}, {date} {time}, {amount}.');
        $settings->save(MessageType::SellerNewBooking, true, 'Dear {name}, {service} at {shop} on {date}.');
        $settings->save(MessageType::SellerBookingCancelled, true, '{name}, {shop}: {booking_no} stopped by {by}, {reason}.');

        $booking = $this->place('09:00');
        $day = IstDate::date($booking->starts_at);
        app(CancelBookingAction::class)->handle($booking, 'Changed my mind');

        $this->assertSame([
            "Hi Asha Customer, Smoke Kitchen: {$booking->reference}, Deep Home Cleaning — Basic, {$day} 09:00 AM, \u{20B9}1,548.00.",
            "Dear Smoke Kitchen, Deep Home Cleaning — Basic at Smoke Kitchen on {$day}.",
            "Smoke Kitchen, Smoke Kitchen: {$booking->reference} stopped by the customer, Changed my mind.",
        ], WhatsAppMessage::query()->orderBy('id')->pluck('body')->all());
    }

    private function place(string $time): Booking
    {
        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: $this->tomorrowAt($time),
        ));
    }

    private function tomorrowAt(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse(IstDate::today()->addDay()->format('Y-m-d').' '.$time, IstDate::TIMEZONE);
    }
}
