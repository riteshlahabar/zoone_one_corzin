<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\ApproveRescheduleAction;
use App\Actions\Booking\ConfirmBookingAction;
use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Actions\Booking\ProposeBookingChangeAction;
use App\Actions\Booking\RequestRescheduleAction;
use App\Booking\DayTimes;
use App\Booking\SlotCalendar;
use App\Enums\BookingDayState;
use App\Enums\ServiceLocation;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;
use App\Models\ProviderSlot;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Customer\Service\Livewire\BookingSlot;
use Modules\Customer\Service\Livewire\ManageBooking;
use Modules\Customer\Service\Livewire\ServiceDetail;
use Modules\Customer\Service\Support\BookingDraft;
use Modules\Seller\Booking\Livewire\BookingDetail;
use Modules\Seller\Booking\Livewire\SlotSchedule;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\TestCase;

/**
 * A service may not run into the provider's break, and the customer reads why.
 * Slots of one hour, 09:00–13:00 and 14:00–18:00, so the break is 13:00–14:00.
 * Basic takes up to 3 hours and Premium up to 5.
 *
 *   php artisan test --filter=SlotBreakMessageSmokeTest
 */
final class SlotBreakMessageSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;

    private const LINE = 'The provider has a break from 01:00 PM to 02:00 PM, so a 3-hour service cannot start at 11:00 AM or 12:00 PM.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('slot-break');
        $this->actingAs($this->customer);
        $this->slots([9, 10, 11, 12, 14, 15, 16, 17]);
    }

    public function test_the_length_of_the_job_decides(): void
    {
        $this->assertSame([], $this->times(60)->notices());
        $this->assertCount(8, $this->times(60)->free);
        $this->assertSame(['The provider has a break from 01:00 PM to 02:00 PM, so a 2-hour service cannot start at 12:00 PM.'], $this->times(120)->notices());
        // 10:00 ends exactly as the break starts, and time after the last slot is no break.
        $this->assertSame(['09:00', '10:00', '14:00', '15:00', '16:00', '17:00'], $this->free(180));
        $this->assertSame([self::LINE], $this->times(180)->notices());
    }

    public function test_each_break_has_its_own_line_and_follows_the_slots(): void
    {
        $this->slot('15:00')->delete();
        $this->assertSame(['09:00', '10:00', '16:00', '17:00'], $this->free(180));
        $this->assertSame([self::LINE, 'The provider has a break from 03:00 PM to 04:00 PM, so a 3-hour service cannot start at 02:00 PM.'], $this->times(180)->notices());

        // The lunch hour is filled: no break left there.
        $this->slots([9, 10, 11, 12, 13, 14, 15, 16, 17]);
        $this->assertSame([], $this->times(180)->notices());

        // A slot moved to a later start leaves a gap before it.
        $this->slot('12:00')->forceFill(['starts_at' => '12:30:00', 'duration_minutes' => 30])->save();
        $this->assertSame('The provider has a break from 12:00 PM to 12:30 PM, so a 3-hour service cannot start at 10:00 AM or 11:00 AM.', $this->times(180)->notices()[0]);
    }

    public function test_a_switched_off_slot_is_not_called_a_break(): void
    {
        $this->slots([9, 10, 11, 12, 13, 14]);
        ProviderSlot::query()->whereIn('starts_at', ['11:00:00', '12:00:00'])->update(['is_active' => false]);

        $this->assertSame(['The provider is not available from 11:00 AM to 01:00 PM, so a 3-hour service cannot start at 09:00 AM or 10:00 AM.'], $this->times(180)->notices());

        // The last slot of the day switched off is the end of the day, as before.
        $this->slot('14:00')->forceFill(['is_active' => false])->save();
        $this->assertContains('13:00', $this->free(180));
    }

    public function test_a_slot_of_unknown_length_claims_nothing(): void
    {
        $this->slot('12:00')->forceFill(['duration_minutes' => null])->save();
        $this->assertSame([], $this->times(180)->notices());

        // Switched off with an unknown length it closes nothing either.
        $this->slot('12:00')->forceFill(['is_active' => false])->save();
        $this->assertSame([], $this->times(180)->notices());

        ProviderSlot::query()->update(['duration_minutes' => null]);
        $this->assertSame([], $this->times(300)->notices());
    }

    public function test_a_day_with_only_starts_before_a_break_left_is_not_open(): void
    {
        // The last slot always fits, so a day is only shut once that is booked.
        $this->slots([9, 11]);
        $this->assertSame(['11:00'], $this->free(120));
        $this->assertSame(BookingDayState::Open, $this->state(120));
        $this->book('11:00');
        $this->assertSame([], $this->free(120));
        $this->assertSame(BookingDayState::Full, $this->state(120));
        $this->assertSame(BookingDayState::Open, $this->state(60));

        DB::flushQueryLog();
        DB::enableQueryLog();
        app(SlotCalendar::class)->dayStates($this->store->id, $this->at('09:00')->startOfMonth(), $this->at('09:00')->endOfMonth()->startOfDay(), 180);
        $this->assertCount(2, DB::getQueryLog());
    }

    public function test_with_two_places_only_the_break_withholds(): void
    {
        ProviderSlot::query()->update(['capacity' => 2]);
        $this->book('09:00');
        $this->assertSame(['09:00', '10:00', '14:00', '15:00', '16:00', '17:00'], $this->free(180));
        $this->book('10:00');

        // 11:00 is booked up now, so the break is not its reason.
        $this->assertSame(['The provider has a break from 01:00 PM to 02:00 PM, so a 3-hour service cannot start at 12:00 PM.'], $this->times(180)->notices());
    }

    public function test_every_way_to_take_a_time_is_refused_with_the_reason(): void
    {
        $this->assertRefused(fn () => $this->book('11:00'));

        $booking = $this->book('14:00');
        $this->assertRefused(fn () => app(ProposeBookingChangeAction::class)->handle($booking, $this->at('11:00'), null, null));
        app(ConfirmBookingAction::class)->handle($booking);
        $this->assertRefused(fn () => app(RequestRescheduleAction::class)->handle($booking->refresh(), $this->at('11:00'), 'Other'));

        // Asked for before the break existed.
        app(RequestRescheduleAction::class)->handle($booking->refresh(), $this->at('10:00'), 'Other');
        $this->slot('12:00')->delete();
        $this->assertRefused(fn () => app(ApproveRescheduleAction::class)->handle($booking), 'break from 12:00 PM');
        Livewire::actingAs($this->owner)->test(BookingDetail::class, ['id' => $booking->id])->assertSee('The provider has a break from 12:00 PM to 02:00 PM');
    }

    public function test_a_booking_that_already_runs_into_a_break_can_be_moved(): void
    {
        $this->slots([9, 10, 11, 12, 13, 14, 15, 16, 17]);
        $booking = $this->book('11:00');
        $this->slot('13:00')->delete();

        app(ConfirmBookingAction::class)->handle($booking);
        app(RequestRescheduleAction::class)->handle($booking->refresh(), $this->at('14:00'), 'Other');
        $this->assertTrue($this->at('14:00')->equalTo(app(ApproveRescheduleAction::class)->handle($booking)->starts_at));
    }

    public function test_the_screens_show_the_line(): void
    {
        $date = $this->at('09:00')->format('Y-m-d');
        $card = Livewire::test(ServiceDetail::class, ['id' => $this->service->id])->set('date', $date)
            ->assertSee(self::LINE)
            ->call('selectSlot', '11:00')->assertSet('time', '')->assertHasErrors('time');
        $card->call('selectPackage', $this->deep->id)->assertDontSee(self::LINE)->assertSee('so a 5-hour service cannot start at 09:00 AM, 10:00 AM, 11:00 AM or 12:00 PM.');

        app(BookingDraft::class)->merge($this->service->id, [
            'package_id' => $this->basic->id, 'location' => ServiceLocation::AtCustomer->value, 'address_id' => $this->home->id,
        ]);
        Livewire::test(BookingSlot::class, ['id' => $this->service->id])->call('pickDate', $date)->assertSet('date', $date)->assertSee(self::LINE);

        $booking = $this->book('14:00');
        Livewire::test(ManageBooking::class, ['id' => $booking->id])->assertDontSee('has a break')->set('newDate', $date)->assertSee(self::LINE);
        Livewire::actingAs($this->owner)->test(BookingDetail::class, ['id' => $booking->id])->set('proposedDate', $date)->assertSee(self::LINE);
        Livewire::actingAs($this->owner)->test(SlotSchedule::class)->set('selected', $date)
            ->assertSee('Deep Home Cleaning – Premium takes up to 5 hours, so customers cannot book it from 09:00 AM to 01:00 PM.');
    }

    /** One-hour slots of the test day, in place of whatever it had. */
    private function slots(array $hours): void
    {
        ProviderSlot::query()->delete();

        foreach ($hours as $hour) {
            ProviderSlot::query()->create([
                'seller_id' => $this->store->id, 'weekday' => $this->at('09:00')->isoWeekday(),
                'starts_at' => sprintf('%02d:00:00', $hour), 'duration_minutes' => 60, 'capacity' => 1,
            ]);
        }
    }

    private function slot(string $time): ProviderSlot
    {
        return ProviderSlot::query()->where('starts_at', $time.':00')->sole();
    }

    private function times(int $minutes): DayTimes
    {
        return app(SlotCalendar::class)->timesOn($this->store->id, $this->at('09:00'), $minutes);
    }

    /** @return list<string> */
    private function free(int $minutes): array
    {
        return array_column($this->times($minutes)->free, 'time');
    }

    private function state(int $minutes): BookingDayState
    {
        $day = $this->at('09:00')->startOfDay();

        return app(SlotCalendar::class)->dayStates($this->store->id, $day, $day, $minutes)[$day->format('Y-m-d')];
    }

    private function book(string $time): Booking
    {
        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: $this->at($time),
        ));
    }

    private function assertRefused(callable $attempt, string $reason = 'break from 01:00 PM to 02:00 PM'): void
    {
        try {
            $attempt();
        } catch (BookingBlockedException $e) {
            $this->assertStringContainsString($reason, $e->getMessage());

            return;
        }

        $this->fail('A job was allowed into the break.');
    }

    private function at(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse(IstDate::today()->addDays(3)->format('Y-m-d').' '.$time, IstDate::TIMEZONE);
    }
}
