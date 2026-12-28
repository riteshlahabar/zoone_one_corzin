<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\TableBooking\AcceptTableBookingAction;
use App\Actions\TableBooking\CancelTableBookingAction;
use App\Actions\TableBooking\CancelTableBookingAsStaffAction;
use App\Actions\TableBooking\ChangeTableBookingTimeAction;
use App\Actions\TableBooking\RejectTableBookingAction;
use App\Enums\BookingActor;
use App\Models\WhatsAppMessage;
use App\WhatsApp\Messages\MessageType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\TableBooking\PaysForTables;
use Tests\Smoke\TableBooking\SetsUpARestaurant;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\Smoke\WhatsApp\Concerns\FillsEveryField;
use Tests\TestCase;

/**
 * Every field of every table booking message, filled from a real booking.
 *
 *   php artisan test --filter=WhatsAppTableBookingFieldsSmokeTest
 */
final class WhatsAppTableBookingFieldsSmokeTest extends TestCase
{
    use FakesWhatsAppEngine;
    use FillsEveryField;
    use PaysForTables;
    use RefreshDatabase;
    use SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        $this->setUpRestaurant();
    }

    public function test_every_field_of_every_table_message_is_filled(): void
    {
        $this->writeEveryField();
        $booking = $this->book('2026-12-23 19:00', 1);

        $this->assertSame([
            'customer_name' => 'Asha',
            'customer_mobile' => '9811122233',
            'shop_name' => 'Smoke Kitchen',
            'shop_mobile' => '9900110022',
            'booking_no' => $booking->reference,
            'date' => '23/12/2026',
            'time' => '07:00 PM – 08:00 PM',
            'guests' => '1 guest',
            'amount' => 'free',
            'link' => rtrim((string) config('app.url'), '/').'/seller/table-bookings/'.$booking->id,
        ], $this->sent(MessageType::SellerNewTableBooking));

        $booking = app(AcceptTableBookingAction::class)->handle($booking);
        $booking = app(ChangeTableBookingTimeAction::class)->handle($booking, $this->at('2026-12-23 20:30'));
        app(RejectTableBookingAction::class)->handle($booking, 'Kitchen closed');
        $rejected = $this->sent(MessageType::TableBookingRejected);
        $this->assertSame(['Kitchen closed', 'the restaurant'], [$rejected['reason'], $rejected['cancelled_by']]);

        $booking = app(AcceptTableBookingAction::class)->handle($this->book('2026-12-23 19:00'));
        app(CancelTableBookingAsStaffAction::class)->handle($booking, BookingActor::Provider, 'Power cut');
        $this->assertSame('the restaurant', $this->sent(MessageType::TableBookingCancelled)['cancelled_by']);

        app(CancelTableBookingAction::class)->handle($this->book('2026-12-23 19:00'));
        $cancelled = $this->sent(MessageType::SellerTableBookingCancelled);
        $this->assertSame(['not given', 'the customer'], [$cancelled['reason'], $cancelled['cancelled_by']]);

        $this->assertEveryMessageWasFilled(MessageType::TABLE);
    }

    public function test_a_paid_table_says_its_amount(): void
    {
        $this->writeEveryField();
        $this->useSimulatedGateway();
        $this->charge('T2', 100);
        $this->pay($this->book('2026-12-23 19:00', 4));

        $this->assertSame("\u{20B9}100.00", $this->sent(MessageType::SellerNewTableBooking)['amount']);
        $this->assertSame("\u{20B9}100.00", $this->sent(MessageType::TableBookingReceived)['amount']);
    }

    public function test_the_restaurant_is_told_who_booked(): void
    {
        $booking = $this->book('2026-12-23 19:00', 4);

        $this->assertStringStartsWith(
            "New table booking {$booking->reference} from Asha at Smoke Kitchen: 4 guests on 23/12/2026, 07:00 PM – 08:00 PM.",
            WhatsAppMessage::query()->where('message_type', 'seller_new_table_booking')->sole()->body,
        );
    }
}
