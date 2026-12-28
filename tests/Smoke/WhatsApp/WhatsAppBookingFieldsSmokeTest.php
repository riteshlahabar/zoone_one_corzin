<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\Booking\AdminCancelBookingAction;
use App\Actions\Booking\ApproveRescheduleAction;
use App\Actions\Booking\CancelBookingAction;
use App\Actions\Booking\DeclineBookingAction;
use App\Actions\Booking\DeclineRescheduleAction;
use App\Actions\Booking\ProposeBookingChangeAction;
use App\Actions\Booking\ProviderCancelBookingAction;
use App\Actions\Booking\RequestRescheduleAction;
use App\Models\WhatsAppMessage;
use App\Support\BusinessName;
use App\Support\IstDate;
use App\Support\Money;
use App\WhatsApp\Messages\MessageType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Booking\Concerns\BooksSeveralServices;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\Smoke\WhatsApp\Concerns\FillsEveryField;
use Tests\TestCase;

/**
 * Every field of every service booking message, filled from a real booking.
 *
 *   php artisan test --filter=WhatsAppBookingFieldsSmokeTest
 */
final class WhatsAppBookingFieldsSmokeTest extends TestCase
{
    use BooksSeveralServices;
    use BuildsAServiceProvider;
    use FakesWhatsAppEngine;
    use FillsEveryField;
    use RefreshDatabase;
    use SetsBookingRules;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        $this->buildServiceProvider('wa-fields');
    }

    public function test_every_field_of_every_booking_message_is_filled(): void
    {
        $this->writeEveryField();
        $this->rules(max: 5);

        $booking = $this->confirmedBooking('09:00');
        $this->assertSame([
            'customer_name' => 'Asha Customer',
            'customer_mobile' => '9811122233',
            'shop_name' => 'Smoke Kitchen',
            'shop_mobile' => '9900110022',
            'booking_no' => $booking->reference,
            'service' => 'Deep Home Cleaning — Basic',
            'date' => IstDate::date($booking->starts_at),
            'time' => '09:00 AM',
            'amount' => "\u{20B9}1,548.00",
            'link' => rtrim((string) config('app.url'), '/').'/seller/bookings/'.$booking->id,
        ], $this->sent(MessageType::SellerNewBooking));

        $booking = app(RequestRescheduleAction::class)->handle($booking, $this->tomorrowAt('13:00'), 'Not at home');
        $asked = $this->sent(MessageType::SellerRescheduleRequest);
        $this->assertSame(['01:00 PM', 'Not at home'], [$asked['time'], $asked['reason']]);
        $booking = app(DeclineRescheduleAction::class)->handle($booking, 'That time is taken');
        $this->assertSame(['09:00 AM', 'That time is taken'], array_values(array_intersect_key($this->sent(MessageType::BookingRescheduleDeclined), ['time' => 1, 'reason' => 1])));

        $booking = app(RequestRescheduleAction::class)->handle($booking->refresh(), $this->tomorrowAt('13:00'), 'Not at home');
        $booking = app(ApproveRescheduleAction::class)->handle($booking);
        app(ProviderCancelBookingAction::class)->handle($booking->refresh(), $this->store->id, 'Van broke down');
        $this->assertSame('the provider', $this->sent(MessageType::BookingCancelled)['cancelled_by']);

        app(AdminCancelBookingAction::class)->handle($this->confirmedBooking('13:00'), 'Provider away');
        $this->assertSame(BusinessName::current(), $this->sent(MessageType::BookingCancelled)['cancelled_by']);
        $this->assertSame(BusinessName::current(), $this->sent(MessageType::SellerBookingCancelled)['cancelled_by']);

        app(CancelBookingAction::class)->handle($this->confirmedBooking('13:00'), 'Changed my mind');
        $this->assertSame('the customer', $this->sent(MessageType::SellerBookingCancelled)['cancelled_by']);

        $this->buildSofaCleaning();
        $quoted = $this->bookTogether([], '17:00');
        app(ProposeBookingChangeAction::class)->handle($quoted, $this->tomorrowAt('13:00'), Money::fromRupees('1200'), 'Bigger team');
        $offer = $this->sent(MessageType::BookingChangeProposed);
        $this->assertSame(['01:00 PM', "\u{20B9}1,200.00"], [$offer['time'], $offer['amount']]);

        app(DeclineBookingAction::class)->handle($this->bookTogether([], '09:00'), 'Fully booked');
        $this->assertSame(['Fully booked', 'the provider'], array_values(array_intersect_key($this->sent(MessageType::BookingDeclined), ['reason' => 1, 'cancelled_by' => 1])));

        $this->assertEveryMessageWasFilled(MessageType::BOOKING);
    }

    public function test_several_services_are_all_named_and_the_seller_is_told_who_booked(): void
    {
        $this->buildSofaCleaning();
        $booking = $this->bookTogether([$this->withSofa()]);

        $this->assertSame(
            "New booking {$booking->reference} from Asha Customer at Smoke Kitchen: Deep Home Cleaning — Basic, Sofa Cleaning — Small on "
            .IstDate::date($booking->starts_at).' at 09:00 AM. Open it here: '.rtrim((string) config('app.url'), '/').'/seller/bookings/'.$booking->id,
            WhatsAppMessage::query()->where('message_type', 'seller_new_booking')->sole()->body,
        );
    }
}
