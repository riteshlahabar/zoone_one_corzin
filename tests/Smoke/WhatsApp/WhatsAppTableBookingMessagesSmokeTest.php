<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\Payment\CancelUnpaidAction;
use App\Actions\TableBooking\AcceptTableBookingAction;
use App\Actions\TableBooking\CancelTableBookingAction;
use App\Actions\TableBooking\CancelTableBookingAsStaffAction;
use App\Actions\TableBooking\ChangeTableBookingTimeAction;
use App\Actions\TableBooking\RecordTableVisitAction;
use App\Actions\TableBooking\RejectTableBookingAction;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Models\TableBooking;
use App\Models\WhatsAppMessage;
use App\Repositories\Contracts\WhatsAppMessageRepositoryContract;
use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\WhatsApp\Messages\MessageText;
use App\WhatsApp\Messages\MessageType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Smoke\TableBooking\PaysForTables;
use Tests\Smoke\TableBooking\SetsUpARestaurant;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * Table booking changes queue the right WhatsApp message for the right person,
 * in the change's own transaction. Nobody hears about their own action.
 *
 *   php artisan test --filter=WhatsAppTableBookingMessagesSmokeTest
 */
final class WhatsAppTableBookingMessagesSmokeTest extends TestCase
{
    use FakesWhatsAppEngine;
    use PaysForTables;
    use RefreshDatabase;
    use SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        $this->setUpRestaurant();
    }

    public function test_a_new_booking_tells_the_customer_and_the_restaurant(): void
    {
        $booking = $this->book('2026-12-23 19:00', 4);

        $this->assertSame(['table_booking_received', 'seller_new_table_booking'], $this->queuedTypes());

        $customer = $this->message('table_booking_received');
        $this->assertSame('919811122233', $customer->phone);
        $this->assertSame('customer', $customer->audience);
        $this->assertSame($booking->reference, $customer->reference);
        $this->assertSame(
            "Hi Asha, your table booking {$booking->reference} at Smoke Kitchen for 4 guests on 23/12/2026, 07:00 PM – 08:00 PM is received. "
            .'The table is held for you; the restaurant will accept it soon. Details: '.url('/table-bookings/'.$booking->id),
            $customer->body,
        );

        $seller = $this->message('seller_new_table_booking');
        $this->assertSame('919900110022', $seller->phone);
        $this->assertSame('seller', $seller->audience);
        $this->assertStringContainsString('4 guests on 23/12/2026, 07:00 PM – 08:00 PM', $seller->body);
        $this->assertStringContainsString('/seller/table-bookings/'.$booking->id, $seller->body);
    }

    public function test_accept_tells_only_the_customer_and_visits_send_nothing(): void
    {
        $booking = app(AcceptTableBookingAction::class)->handle($this->book('2026-12-21 12:00', 1));

        $this->assertSame(['table_booking_received', 'seller_new_table_booking', 'table_booking_confirmed'], $this->queuedTypes());
        $this->assertStringContainsString('Smoke Kitchen accepted your table booking '.$booking->reference.' for 1 guest on 21/12/2026, 12:00 PM', $this->message('table_booking_confirmed')->body);

        app(RecordTableVisitAction::class)->handle($booking, TableBookingStatus::Arrived);
        app(RecordTableVisitAction::class)->handle($booking->refresh(), TableBookingStatus::Completed);
        $this->assertSame(3, WhatsAppMessage::query()->count(), 'Arrived and completed send nothing.');
    }

    public function test_reject_reaches_the_customer_with_the_reason(): void
    {
        app(RejectTableBookingAction::class)->handle($this->book('2026-12-23 19:00'), 'Kitchen closed for a private party');

        $this->assertSame(['table_booking_received', 'seller_new_table_booking', 'table_booking_rejected'], $this->queuedTypes());
        $this->assertStringContainsString('Reason: Kitchen closed for a private party.', $this->message('table_booking_rejected')->body);
        $this->assertSame('919811122233', $this->message('table_booking_rejected')->phone);
    }

    public function test_a_changed_time_tells_both_sides_each_time(): void
    {
        $booking = app(AcceptTableBookingAction::class)->handle($this->book('2026-12-23 19:00'));
        $booking = app(ChangeTableBookingTimeAction::class)->handle($booking, $this->at('2026-12-23 20:30'));
        app(ChangeTableBookingTimeAction::class)->handle($booking, $this->at('2026-12-23 19:00'));

        $this->assertSame([
            'table_booking_received', 'seller_new_table_booking', 'table_booking_confirmed',
            'table_booking_time_changed', 'seller_table_booking_time_changed',
            'table_booking_time_changed', 'seller_table_booking_time_changed',
        ], $this->queuedTypes());

        $first = WhatsAppMessage::query()->where('message_type', 'seller_table_booking_time_changed')->orderBy('id')->first();
        $this->assertStringContainsString('moved table booking '.$booking->reference.' to 23/12/2026, 08:30 PM – 09:30 PM for 2 guests', $first->body);
        $this->assertStringContainsString('again soon', $this->message('table_booking_time_changed', last: true)->body);
    }

    public function test_cancels_tell_the_other_side_only(): void
    {
        app(CancelTableBookingAction::class)->handle($this->book('2026-12-23 19:00'));
        $this->assertSame(0, WhatsAppMessage::query()->where('message_type', 'table_booking_cancelled')->count(), 'The customer is not told of their own cancel.');
        $this->assertStringContainsString('was cancelled by the customer. Reason: not given.', $this->message('seller_table_booking_cancelled')->body);

        WhatsAppMessage::query()->delete();
        $booking = app(AcceptTableBookingAction::class)->handle($this->book('2026-12-23 20:30'));
        app(CancelTableBookingAsStaffAction::class)->handle($booking, BookingActor::Provider, 'Power cut tonight');
        $this->assertSame(0, WhatsAppMessage::query()->where('message_type', 'seller_table_booking_cancelled')->count(), 'The restaurant is not told of its own cancel.');
        $this->assertStringContainsString('was cancelled by the restaurant. Reason: Power cut tonight.', $this->message('table_booking_cancelled')->body);

        WhatsAppMessage::query()->delete();
        app(CancelTableBookingAsStaffAction::class)->handle($this->book('2026-12-23 22:00'), BookingActor::Admin, 'Restaurant asked us to close');
        $this->assertSame(['table_booking_received', 'seller_new_table_booking', 'table_booking_cancelled', 'seller_table_booking_cancelled'], $this->queuedTypes());
        $this->assertStringContainsString('Reason: Restaurant asked us to close.', $this->message('seller_table_booking_cancelled')->body);
    }

    public function test_a_switched_off_message_is_not_queued_and_edited_text_is_used(): void
    {
        $settings = app(WhatsAppMessageSettingRepositoryContract::class);
        $settings->save(MessageType::SellerNewTableBooking, false, null);
        $settings->save(MessageType::TableBookingReceived, true, 'Table {booking_no} for {guests}, thanks {name}!');

        $booking = $this->book('2026-12-23 19:00', 3);

        $this->assertSame(['table_booking_received'], $this->queuedTypes());
        $this->assertSame("Table {$booking->reference} for 3 guests, thanks Asha!", WhatsAppMessage::query()->sole()->body);
    }

    public function test_every_table_text_uses_only_its_own_placeholders(): void
    {
        foreach (MessageType::cases() as $type) {
            if (str_contains($type->value, 'table_booking')) {
                $this->assertContains('guests', $type->placeholders(), $type->value);
                $this->assertNotContains('service', $type->placeholders(), $type->value);
            }

            $this->assertSame([], MessageText::unknownPlaceholders($type->defaultText(), $type->placeholders()), $type->value);
        }
    }

    public function test_a_rolled_back_booking_leaves_no_message(): void
    {
        try {
            DB::transaction(function (): void {
                $this->book('2026-12-23 19:00');

                throw new RuntimeException('later step failed');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, TableBooking::query()->count());
        $this->assertSame(0, WhatsAppMessage::query()->count());
    }

    public function test_a_whatsapp_failure_never_stops_a_booking(): void
    {
        $this->mock(WhatsAppMessageRepositoryContract::class, fn ($outbox) => $outbox->shouldReceive('queue')->andThrow(new RuntimeException('outbox down')));

        $booking = app(AcceptTableBookingAction::class)->handle($this->book('2026-12-23 19:00'));

        $this->assertSame(TableBookingStatus::Confirmed, $booking->refresh()->status);
        $this->assertSame(0, WhatsAppMessage::query()->count());
    }

    public function test_a_paid_booking_is_announced_only_once_paid_and_an_unpaid_one_never(): void
    {
        $this->useSimulatedGateway();
        $this->charge('T2', 100);
        $booking = $this->book('2026-12-23 19:00', 4);
        $this->assertSame([], $this->queuedTypes(), 'Nothing while unpaid.');

        $this->pay($booking);
        $this->assertSame(['table_booking_received', 'seller_new_table_booking'], $this->queuedTypes());

        $unpaid = $this->book('2026-12-23 20:30', 4);
        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();
        app(CancelUnpaidAction::class)->run();
        $this->assertSame(TableBookingStatus::Cancelled, $unpaid->refresh()->status);
        $this->assertSame(2, WhatsAppMessage::query()->count(), 'Cancelled unpaid: nothing sent.');
    }

    private function message(string $type, bool $last = false): WhatsAppMessage
    {
        return WhatsAppMessage::query()->where('message_type', $type)->orderBy('id', $last ? 'desc' : 'asc')->firstOrFail();
    }
}
