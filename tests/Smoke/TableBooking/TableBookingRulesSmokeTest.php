<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\TableBooking\AcceptTableBookingAction;
use App\Actions\TableBooking\AddTableBookingClosureAction;
use App\Actions\TableBooking\CancelTableBookingAction;
use App\Actions\TableBooking\ChangeTableBookingTimeAction;
use App\Actions\TableBooking\DeleteDiningTableAction;
use App\Actions\TableBooking\RecordTableVisitAction;
use App\Actions\TableBooking\RejectTableBookingAction;
use App\Actions\TableBooking\SetDiningTableActiveAction;
use App\Enums\TableBookingStatus;
use App\Exceptions\DeleteBlockedException;
use App\Exceptions\TableBookingRefusedException;
use App\Models\SellerHoliday;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\TableBooking\TableCalendar;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Which table a party gets, when it gets none, and what each move does.
 *
 *   php artisan test --filter=TableBookingRulesSmokeTest
 */
final class TableBookingRulesSmokeTest extends TestCase
{
    use RefreshDatabase, SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRestaurant();
    }

    public function test_the_smallest_free_table_is_given_and_a_full_slot_is_refused(): void
    {
        $this->assertSame('T1', $this->book('2026-12-22 19:00')->table_name);
        $this->assertSame('T2', $this->book('2026-12-22 19:00')->table_name);
        $this->refuses('time', fn () => $this->book('2026-12-22 19:00'), 'not free any more');
        $this->assertSame('T1', $this->book('2026-12-22 20:30')->table_name, 'The next slot is free again.');
        $this->assertArrayNotHasKey('19:00', app(TableCalendar::class)->on($this->store->id, $this->at('2026-12-22'), 2)->times, 'A full slot is not offered.');
    }

    public function test_a_party_no_table_seats_is_asked_to_call(): void
    {
        $this->refuses('guests', fn () => $this->book('2026-12-22 12:00', 7), 'Please call the restaurant');
        app(SetDiningTableActiveAction::class)->handle($this->tables['T3'], false);
        $this->refuses('guests', fn () => $this->book('2026-12-22 12:00', 5));
    }

    public function test_only_the_slots_of_an_open_date_can_be_booked(): void
    {
        foreach (['2026-12-22 16:00', '2026-12-22 13:00', '2026-12-22 12:10', '2026-12-22 21:00'] as $when) {
            $this->refuses('time', fn () => $this->book($when));
        }

        foreach (['2026-12-20 12:00', '2026-12-27 12:00', '2027-02-01 12:00'] as $when) {
            $this->refuses('date', fn () => $this->book($when));
        }

        app(AddTableBookingClosureAction::class)->handle($this->store->id, $this->at('2026-12-25'), null);
        SellerHoliday::query()->create(['seller_id' => $this->store->id, 'closed_on' => '2026-12-24']);
        $this->refuses('date', fn () => $this->book('2026-12-25 12:00'));
        $this->refuses('date', fn () => $this->book('2026-12-24 12:00'));
        $this->travelTo($this->at('2026-12-21 13:40'));
        $this->refuses('time', fn () => $this->book('2026-12-21 13:30'));
        $this->assertSame(['19:00', '20:30', '22:00'], array_keys(app(TableCalendar::class)->on($this->store->id, $this->at('2026-12-21'), 2)->times));
    }

    public function test_the_seller_answers_and_a_changed_time_waits_again(): void
    {
        $booking = $this->book('2026-12-23 12:00');
        $this->assertSame(TableBookingStatus::Requested, $booking->status);
        $this->assertSame('2026-12-23 13:00', $booking->ends_at->format('Y-m-d H:i'), 'Held for the length of the slot.');

        $this->assertSame(TableBookingStatus::Confirmed, app(AcceptTableBookingAction::class)->handle($booking)->status);
        $changed = app(ChangeTableBookingTimeAction::class)->handle($booking->refresh(), $this->at('2026-12-23 13:30'));
        $this->assertSame(TableBookingStatus::Requested, $changed->status);
        $this->assertSame('T1', $changed->table_name, 'Its own old time does not stand in its way.');

        $this->refuses('reason', fn () => app(RejectTableBookingAction::class)->handle($changed, 'no'));
        app(RejectTableBookingAction::class)->handle($changed, 'Kitchen closed');
        $this->assertSame('T1', $this->book('2026-12-23 13:30')->table_name, 'A rejected booking lets go of its table.');
    }

    public function test_an_unanswered_request_expires_and_frees_the_table(): void
    {
        $booking = $this->book('2026-12-21 12:00');
        $this->travelTo($this->at('2026-12-21 12:01'));

        $repository = app(TableBookingRepositoryContract::class);
        $this->assertSame(TableBookingStatus::Expired, $booking->refresh()->current_status);
        $this->assertSame(0, $repository->waitingCount($this->store->id));
        $this->assertTrue($repository->holding($this->store->id, $this->at('2026-12-21 12:00'), $this->at('2026-12-21 13:30'))->isEmpty());
        $this->refuses(null, fn () => app(AcceptTableBookingAction::class)->handle($booking));
    }

    public function test_the_customer_cancels_until_an_hour_before(): void
    {
        $booking = $this->book('2026-12-21 13:30');
        $late = app(AcceptTableBookingAction::class)->handle($this->book('2026-12-21 12:00', 4));
        app(CancelTableBookingAction::class)->handle($booking);
        $this->assertSame('T1', $this->book('2026-12-21 13:30')->table_name);

        $this->travelTo($this->at('2026-12-21 11:30'));
        $this->refuses('cancel', fn () => app(CancelTableBookingAction::class)->handle($late));
        $this->refuses(null, fn () => app(RecordTableVisitAction::class)->handle($late, TableBookingStatus::NoShow));
        app(RecordTableVisitAction::class)->handle($late, TableBookingStatus::Arrived);
        app(RecordTableVisitAction::class)->handle($late->refresh(), TableBookingStatus::Completed);
        $this->assertSame(TableBookingStatus::Completed, $late->refresh()->status);
    }

    public function test_a_table_with_upcoming_bookings_is_not_deleted(): void
    {
        $booking = $this->book('2026-12-22 12:00');

        try {
            app(DeleteDiningTableAction::class)->handle($this->tables['T1']);
            $this->fail('The table was deleted.');
        } catch (DeleteBlockedException $e) {
            $this->assertStringContainsString('Switch it off', $e->getMessage());
        }

        app(CancelTableBookingAction::class)->handle($booking);
        app(DeleteDiningTableAction::class)->handle($this->tables['T1']);
        $this->assertSame('T1', $booking->refresh()->table_label, 'History keeps the name.');
    }

    private function refuses(?string $field, Closure $try, string $words = ''): void
    {
        try {
            $try();
        } catch (TableBookingRefusedException $e) {
            $this->assertSame($field ?? $e->field, $e->field, $e->getMessage());
            $this->assertStringContainsString($words, $e->getMessage());

            return;
        }

        $this->fail('Nothing was refused.');
    }
}
